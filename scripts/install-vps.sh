#!/usr/bin/env bash
# Instalasi Sipokat di VPS Ubuntu 22.04/24.04 dari nol: PHP 8.3/8.4, Composer, Node.js,
# MySQL 8, Nginx, kode aplikasi, database, cron, dan HTTPS (opsional).
# Rincian tiap langkah: docs/deploy-vps.md
#
# Pakai (sebagai root):
#   curl -fsSL <url mentah skrip ini> -o install-vps.sh   (atau scp dari laptop)
#   nano install-vps.sh        # isi bagian KONFIGURASI
#   sudo bash install-vps.sh
#
# Aman dijalankan ulang: paket yang sudah ada dilewati, .env lama dipertahankan,
# kode di-pull ulang, migrasi hanya menjalankan yang belum.

set -euo pipefail

# ============================== KONFIGURASI ==============================
# Domain atau IP server. Kosongkan untuk melayani lewat IP apa pun.
DOMAIN="${DOMAIN:-}"
# Email untuk Let's Encrypt. Kosong = HTTPS dilewati (pasang manual nanti).
LETSENCRYPT_EMAIL="${LETSENCRYPT_EMAIL:-}"

REPO_URL="${REPO_URL:-https://github.com/RamaFaisal/sipokat.git}"
BRANCH="${BRANCH:-revisi-2026-09}"
# Isi bila repo privat: GitHub Personal Access Token (fine-grained, read-only Contents).
GIT_TOKEN="${GIT_TOKEN:-}"

APP_DIR="${APP_DIR:-/var/www/sipokat}"
DB_NAME="${DB_NAME:-sipokat}"
DB_USER="${DB_USER:-sipokat}"
# Kosong = dibuat acak (atau diambil dari .env bila sudah pernah dipasang).
DB_PASS="${DB_PASS:-}"

# Cara mengisi data:
#   seed : php artisan migrate --seed (data riil + simulasi, tanggal faktur digeser ke bulan ini)
#   dump : impor berkas mysqldump dari laptop (pakai ini bila angka Bab IV sudah dibekukan)
#   none : hanya migrasi, tanpa data
DATA_MODE="${DATA_MODE:-seed}"
DUMP_FILE="${DUMP_FILE:-}"   # wajib bila DATA_MODE=dump, contoh /root/sipokat.sql

# yes = zona waktu seluruh server diganti ke Asia/Jakarta. Bawaan no, karena server ini
# juga menjalankan aplikasi lain. Sipokat tidak bergantung padanya: Laravel, PHP, dan
# MySQL masing-masing sudah diatur ke Asia/Jakarta / +07:00.
SET_SERVER_TIMEZONE="${SET_SERVER_TIMEZONE:-no}"

# Kosong = otomatis: Ubuntu 24.04 memakai PHP 8.3 bawaan repo Ubuntu (tanpa PPA),
# rilis lain memakai PHP 8.4 dari PPA ondrej. Minimal 8.3 (syarat composer.lock).
PHP_VER="${PHP_VER:-}"
NODE_MAJOR="22"   # Vite 7 butuh Node 20.19+ atau 22.12+; Node 20 sudah EOL April 2026
# =========================================================================

log()  { printf '\n\033[1;32m==> %s\033[0m\n' "$*"; }
warn() { printf '\033[1;33m[!] %s\033[0m\n' "$*"; }
die()  { printf '\033[1;31m[x] %s\033[0m\n' "$*" >&2; exit 1; }

[[ $EUID -eq 0 ]] || die "Jalankan sebagai root: sudo bash $0"
. /etc/os-release
[[ "${ID:-}" == "ubuntu" ]] || warn "Diuji untuk Ubuntu; terdeteksi ${PRETTY_NAME:-tidak dikenal}."
case "$DATA_MODE" in
  seed|none) ;;
  dump) [[ -f "$DUMP_FILE" ]] || die "DATA_MODE=dump tetapi DUMP_FILE tidak ditemukan: '$DUMP_FILE'" ;;
  *) die "DATA_MODE harus seed, dump, atau none" ;;
esac

export DEBIAN_FRONTEND=noninteractive
export COMPOSER_ALLOW_SUPERUSER=1

# ------------------------------------------------------------------ sistem
if [[ "$SET_SERVER_TIMEZONE" == "yes" ]]; then
  log "Zona waktu server Asia/Jakarta"
  timedatectl set-timezone Asia/Jakarta
fi

log "Paket dasar"
apt-get update -y
apt-get install -y software-properties-common ca-certificates curl gnupg unzip git openssl

# Build aset (npm) bisa kehabisan memori di VPS 1 GB; tambahkan swap 2 GB bila belum ada.
mem_mb=$(awk '/MemTotal/ {print int($2/1024)}' /proc/meminfo)
if (( mem_mb < 2048 )) && ! swapon --show | grep -q .; then
  log "RAM ${mem_mb} MB tanpa swap: membuat /swapfile 2 GB"
  fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
  grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

# ------------------------------------------------------------------ PHP
if [[ -z "$PHP_VER" ]]; then
  if [[ "${VERSION_CODENAME:-}" == "noble" ]]; then PHP_VER="8.3"; else PHP_VER="8.4"; fi
fi

if apt-cache show "php${PHP_VER}-fpm" >/dev/null 2>&1; then
  log "PHP ${PHP_VER} (repo yang sudah ada)"
else
  # PPA ditambahkan manual, bukan lewat add-apt-repository: perintah itu memanggil
  # api.launchpad.net yang tidak selalu bisa dijangkau dari VPS (misalnya Tencent Cloud).
  log "PHP ${PHP_VER} (PPA ondrej/php)"
  curl -fsSL "https://keyserver.ubuntu.com/pks/lookup?op=get&search=0x14AA40EC0831756756D7F66C4F4EA0AAE5267A6C" \
    | gpg --dearmor --yes -o /usr/share/keyrings/ondrej-php.gpg
  echo "deb [signed-by=/usr/share/keyrings/ondrej-php.gpg] https://ppa.launchpadcontent.net/ondrej/php/ubuntu ${VERSION_CODENAME} main" \
    > /etc/apt/sources.list.d/ondrej-php.list
  apt-get update -y
fi
apt-get install -y \
  php${PHP_VER}-fpm php${PHP_VER}-cli php${PHP_VER}-mysql php${PHP_VER}-mbstring \
  php${PHP_VER}-xml php${PHP_VER}-zip php${PHP_VER}-gd php${PHP_VER}-intl \
  php${PHP_VER}-curl php${PHP_VER}-bcmath

# Batas unggah selaras client_max_body_size Nginx (impor Excel).
cat > /etc/php/${PHP_VER}/fpm/conf.d/99-sipokat.ini <<EOF
upload_max_filesize = 20M
post_max_size = 20M
memory_limit = 256M
date.timezone = Asia/Jakarta
EOF
cp /etc/php/${PHP_VER}/fpm/conf.d/99-sipokat.ini /etc/php/${PHP_VER}/cli/conf.d/99-sipokat.ini
update-alternatives --set php /usr/bin/php${PHP_VER} || true

# ------------------------------------------------------------------ Composer
if ! command -v composer >/dev/null; then
  log "Composer"
  expected=$(curl -fsSL https://composer.github.io/installer.sig)
  php -r "copy('https://getcomposer.org/installer', '/tmp/composer-setup.php');"
  actual=$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")
  [[ "$expected" == "$actual" ]] || die "Checksum installer Composer tidak cocok"
  php /tmp/composer-setup.php --quiet --install-dir=/usr/local/bin --filename=composer
  rm -f /tmp/composer-setup.php
fi

# ------------------------------------------------------------------ Node.js
if ! command -v node >/dev/null || [[ "$(node -v | cut -d. -f1 | tr -d v)" -lt "$NODE_MAJOR" ]]; then
  log "Node.js ${NODE_MAJOR}"
  curl -fsSL "https://deb.nodesource.com/setup_${NODE_MAJOR}.x" | bash -
  apt-get install -y nodejs
fi

# ------------------------------------------------------------------ MySQL, Nginx
log "MySQL 8 dan Nginx"
apt-get install -y mysql-server nginx
cat > /etc/mysql/mysql.conf.d/zz-sipokat.cnf <<'EOF'
[mysqld]
default-time-zone = '+07:00'
character-set-server = utf8mb4
collation-server = utf8mb4_unicode_ci
EOF
systemctl enable --now mysql
systemctl restart mysql

# ------------------------------------------------------------------ kode
log "Kode aplikasi (${BRANCH})"
git config --global --add safe.directory "$APP_DIR"
clone_url="$REPO_URL"
if [[ -n "$GIT_TOKEN" ]]; then
  clone_url="${REPO_URL/https:\/\//https://x-access-token:${GIT_TOKEN}@}"
fi
if [[ -d "$APP_DIR/.git" ]]; then
  git -C "$APP_DIR" remote set-url origin "$clone_url"
  git -C "$APP_DIR" fetch origin "$BRANCH"
  git -C "$APP_DIR" checkout "$BRANCH"
  git -C "$APP_DIR" reset --hard "origin/$BRANCH"
else
  mkdir -p "$(dirname "$APP_DIR")"
  git clone --branch "$BRANCH" "$clone_url" "$APP_DIR"
fi
# Token tidak disimpan di .git/config.
git -C "$APP_DIR" remote set-url origin "$REPO_URL"
cd "$APP_DIR"

# ------------------------------------------------------------------ .env
set_env() {  # set_env KUNCI NILAI : ganti baris yang ada, atau tambahkan
  local key="$1" val="$2"
  if grep -qE "^#?\s*${key}=" .env; then
    sed -i -E "s|^#?\s*${key}=.*|${key}=${val}|" .env
  else
    echo "${key}=${val}" >> .env
  fi
}

new_env=0
if [[ ! -f .env ]]; then
  cp .env.example .env
  new_env=1
fi
if [[ -z "$DB_PASS" ]]; then
  DB_PASS=$(grep -E '^DB_PASSWORD=' .env | cut -d= -f2- || true)
  [[ -z "$DB_PASS" ]] && DB_PASS=$(openssl rand -hex 16)
fi

if [[ -n "$DOMAIN" ]]; then
  scheme="http"; [[ -n "$LETSENCRYPT_EMAIL" ]] && scheme="https"
  app_url="${scheme}://${DOMAIN}"
else
  app_url="http://$(curl -fsS https://api.ipify.org || hostname -I | awk '{print $1}')"
fi

set_env APP_NAME Sipokat
set_env APP_ENV production
set_env APP_DEBUG false
set_env APP_URL "$app_url"
set_env LOG_LEVEL warning
set_env DB_CONNECTION mysql
set_env DB_HOST 127.0.0.1
set_env DB_PORT 3306
set_env DB_DATABASE "$DB_NAME"
set_env DB_USERNAME "$DB_USER"
set_env DB_PASSWORD "$DB_PASS"
set_env QUEUE_CONNECTION sync

# ------------------------------------------------------------------ database
log "Database ${DB_NAME}"
mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL

# ------------------------------------------------------------------ dependensi
log "composer install"
composer install --no-dev --optimize-autoloader --no-interaction

log "npm ci dan build aset"
npm ci --no-audit --no-fund
npm run build

[[ $new_env -eq 1 ]] && php artisan key:generate --force
grep -qE '^APP_KEY=base64:' .env || php artisan key:generate --force

# ------------------------------------------------------------------ migrasi dan data
php artisan config:clear
case "$DATA_MODE" in
  seed)
    log "Migrasi + seed"
    php artisan migrate --force --seed
    ;;
  dump)
    table_count=$(mysql -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${DB_NAME}'")
    if [[ "$table_count" -eq 0 ]]; then
      log "Impor dump ${DUMP_FILE}"
      mysql "$DB_NAME" < "$DUMP_FILE"
    else
      warn "Database ${DB_NAME} sudah berisi ${table_count} tabel; dump tidak diimpor ulang."
    fi
    php artisan migrate --force
    ;;
  none)
    log "Migrasi saja"
    php artisan migrate --force
    ;;
esac

php artisan storage:link || true
php artisan optimize
# Filament 4.0.0 baru mendaftarkan panel (dan komponen Livewire-nya) saat berkas rutenya
# dimuat. Dengan cache rute, permintaan /livewire/update tidak memuatnya, sehingga tombol
# login gagal dengan "Unable to find component: [filament.auth.pages.login]".
php artisan route:clear

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# ------------------------------------------------------------------ Nginx
log "Konfigurasi Nginx"
server_name="${DOMAIN:-_}"
cat > /etc/nginx/sites-available/sipokat <<EOF
server {
    listen 80;
    listen [::]:80;
    server_name ${server_name};
    root ${APP_DIR}/public;
    index index.php;

    client_max_body_size 20m;
    charset utf-8;

    location / { try_files \$uri \$uri/ /index.php?\$query_string; }

    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php${PHP_VER}-fpm.sock;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
EOF
ln -sf /etc/nginx/sites-available/sipokat /etc/nginx/sites-enabled/sipokat
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl enable --now php${PHP_VER}-fpm nginx
systemctl reload php${PHP_VER}-fpm
systemctl reload nginx

# ------------------------------------------------------------------ cron
log "Cron scheduler (notifikasi stok dan ED pukul 08:00)"
cron_line="* * * * * cd ${APP_DIR} && php artisan schedule:run >> /dev/null 2>&1"
( crontab -u www-data -l 2>/dev/null | grep -vF "artisan schedule:run" || true; echo "$cron_line" ) | crontab -u www-data -

# ------------------------------------------------------------------ HTTPS
if [[ -n "$DOMAIN" && -n "$LETSENCRYPT_EMAIL" ]]; then
  log "HTTPS Let's Encrypt untuk ${DOMAIN}"
  apt-get install -y certbot python3-certbot-nginx
  certbot --nginx -d "$DOMAIN" --non-interactive --agree-tos -m "$LETSENCRYPT_EMAIL" --redirect \
    || warn "certbot gagal. Pastikan DNS ${DOMAIN} sudah mengarah ke IP server, lalu jalankan: certbot --nginx -d ${DOMAIN}"
fi

# ------------------------------------------------------------------ ringkasan
cred_file=/root/sipokat-credentials.txt
cat > "$cred_file" <<EOF
Sipokat terpasang $(date '+%F %T')
URL       : ${app_url}/admin
Direktori : ${APP_DIR}
Database  : ${DB_NAME}
DB user   : ${DB_USER}
DB pass   : ${DB_PASS}
EOF
chmod 600 "$cred_file"

log "Selesai"
cat "$cred_file"
echo
php artisan schedule:list || true
echo
echo "Akun awal dari UserSeeder berpassword 'password': ganti lewat menu Users setelah login pertama."
echo "Kredensial database disimpan di ${cred_file} (hanya root yang bisa membaca)."
