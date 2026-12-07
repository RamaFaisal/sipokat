<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    seedMasterFixtures();
    $this->seed(RoleSeeder::class);
});

function userWithRole(string $role): User
{
    $user = User::factory()->create();
    $user->syncRoles([$role]);

    return $user;
}

it('membuat tiga peran sesuai Tabel 3.2', function () {
    expect(Role::pluck('name'))
        ->toContain(RoleSeeder::ADMIN, RoleSeeder::PETUGAS, RoleSeeder::PEMILIK);
});

it('memberi Admin seluruh permission', function () {
    $admin = Role::findByName(RoleSeeder::ADMIN);

    expect($admin->permissions()->count())->toBe(Permission::count())
        ->and(Permission::count())->toBeGreaterThan(100);
});

it('memberi Petugas izin transaksi tetapi master obat hanya baca', function () {
    $petugas = userWithRole(RoleSeeder::PETUGAS);

    expect($petugas->can('Create:Order'))->toBeTrue()
        ->and($petugas->can('Delete:Order'))->toBeTrue()
        ->and($petugas->can('Create:ReceiveOrder'))->toBeTrue()
        ->and($petugas->can('Create:PurchaseOrder'))->toBeTrue()
        ->and($petugas->can('Create:MedicineStockOpname'))->toBeTrue()
        ->and($petugas->can('ViewAny:Medicine'))->toBeTrue()
        ->and($petugas->can('Create:Medicine'))->toBeFalse()
        ->and($petugas->can('Update:Medicine'))->toBeFalse()
        ->and($petugas->can('Delete:Medicine'))->toBeFalse();
});

it('tidak memberi Petugas akses pengguna, peran, bobot SAW, dan pengaturan', function () {
    $petugas = userWithRole(RoleSeeder::PETUGAS);

    expect($petugas->can('ViewAny:User'))->toBeFalse()
        ->and($petugas->can('ViewAny:Role'))->toBeFalse()
        ->and($petugas->can('Update:SawCriteria'))->toBeFalse()
        ->and($petugas->can('View:ManageGeneralSettings'))->toBeFalse();
});

it('memberi Petugas izin menjalankan perhitungan SPK', function () {
    $petugas = userWithRole(RoleSeeder::PETUGAS);

    expect($petugas->can('View:SawCalculation'))->toBeTrue();
});

it('memberi Pemilik hanya izin baca, tanpa satu pun izin tulis', function () {
    $pemilik = Role::findByName(RoleSeeder::PEMILIK);

    $menulis = $pemilik->permissions
        ->pluck('name')
        ->reject(fn (string $name) => str_starts_with($name, 'View:') || str_starts_with($name, 'ViewAny:'));

    expect($menulis)->toBeEmpty();
});

it('memberi Pemilik dashboard, hasil SAW, dan laporan', function () {
    $pemilik = userWithRole(RoleSeeder::PEMILIK);

    expect($pemilik->can('View:Dashboard'))->toBeTrue()
        ->and($pemilik->can('View:SawCalculation'))->toBeTrue()
        ->and($pemilik->can('View:LaporanRekap'))->toBeTrue()
        ->and($pemilik->can('View:LaporanMoving'))->toBeTrue()
        ->and($pemilik->can('View:SawTop10RestockWidget'))->toBeTrue()
        ->and($pemilik->can('Create:PurchaseOrder'))->toBeFalse();
});

it('tidak memberi Petugas menu Laporan karena use case Lihat Laporan milik Admin dan Pemilik', function () {
    $petugas = userWithRole(RoleSeeder::PETUGAS);

    expect($petugas->can('View:LaporanRekap'))->toBeFalse()
        ->and($petugas->can('View:LaporanMoving'))->toBeFalse()
        ->and($petugas->can('View:LaporanKedaluwarsa'))->toBeFalse()
        ->and($petugas->can('View:MedicineStockDetail'))->toBeTrue()
        ->and($petugas->can('ViewAny:MedicineStock'))->toBeTrue();
});

it('tidak membuka daftar transaksi dan master untuk Pemilik', function () {
    $pemilik = userWithRole(RoleSeeder::PEMILIK);

    expect($pemilik->can('ViewAny:Order'))->toBeFalse()
        ->and($pemilik->can('ViewAny:PurchaseOrder'))->toBeFalse()
        ->and($pemilik->can('ViewAny:ReceiveOrder'))->toBeFalse()
        ->and($pemilik->can('ViewAny:MedicineStockOpname'))->toBeFalse()
        ->and($pemilik->can('ViewAny:Medicine'))->toBeFalse()
        ->and($pemilik->can('ViewAny:Supplier'))->toBeFalse()
        ->and($pemilik->can('ViewAny:MedicineStock'))->toBeTrue()
        ->and($pemilik->can('View:MedicineStockDetail'))->toBeTrue();
});

it('menolak Petugas membuka halaman yang bukan haknya', function (string $path) {
    $this->actingAs(userWithRole(RoleSeeder::PETUGAS));

    $this->get('/admin/'.$path)->assertForbidden();
})->with([
    'tambah obat' => 'medicines/create',
    'daftar pengguna' => 'users',
    'pengaturan umum' => 'manage-general-settings',
    'laporan rekap' => 'laporan-rekap',
    'laporan kedaluwarsa' => 'laporan-kedaluwarsa',
]);

it('mengizinkan Petugas membuka halaman operasionalnya', function (string $path) {
    makeMedicine();
    $this->actingAs(userWithRole(RoleSeeder::PETUGAS));

    $this->get('/admin/'.$path)->assertOk();
})->with([
    'dashboard' => '',
    'penjualan baru' => 'orders/create',
    'penerimaan baru' => 'receive-orders/create',
    'daftar obat' => 'medicines',
]);

it('menolak Pemilik membuka halaman transaksi dan master', function (string $path) {
    $this->actingAs(userWithRole(RoleSeeder::PEMILIK));

    $this->get('/admin/'.$path)->assertForbidden();
})->with([
    'penjualan baru' => 'orders/create',
    'penerimaan baru' => 'receive-orders/create',
    'tambah obat' => 'medicines/create',
    'daftar penjualan' => 'orders',
    'daftar obat' => 'medicines',
]);

it('mengizinkan Pemilik melihat bobot SAW tetapi bukan mengubahnya', function () {
    $this->seed(\Database\Seeders\SawCriteriaSeeder::class);
    $kriteria = App\Models\SawCriteria::query()->firstOrFail();
    $this->actingAs(userWithRole(RoleSeeder::PEMILIK));

    $this->get('/admin/saw-criterias')->assertOk();
    $this->get("/admin/saw-criterias/{$kriteria->id}/edit")->assertForbidden();
});

it('mengizinkan Pemilik memantau tanpa mengubah', function (string $path) {
    $this->seed(\Database\Seeders\SawCriteriaSeeder::class);
    makeMedicine();
    $this->actingAs(userWithRole(RoleSeeder::PEMILIK));

    $this->get('/admin/'.$path)->assertOk();
})->with([
    'dashboard' => '',
    'hitung prioritas' => 'saw-calculation',
    'laporan rekap' => 'laporan-rekap',
    'stok obat' => 'medicine-stocks',
    'bobot SAW' => 'saw-criterias',
]);

it('mengizinkan Pemilik memuat ulang peringkat karena perhitungan tidak menulis apa pun', function () {
    $this->seed(\Database\Seeders\SawCriteriaSeeder::class);
    $m = makeMedicine();
    receiveInto($m, 10);
    $this->actingAs(userWithRole(RoleSeeder::PEMILIK));

    Livewire\Livewire::test(App\Filament\Pages\SawCalculation::class)
        ->call('recalculate')
        ->assertHasNoErrors();
});

it('mengganti nama peran lama menjadi istilah Tabel 3.2', function () {
    Role::query()->delete();
    DB::table('roles')->insert([
        ['name' => 'super_admin', 'guard_name' => 'web'],
        ['name' => 'staff', 'guard_name' => 'web'],
        ['name' => 'manajer', 'guard_name' => 'web'],
    ]);

    (require database_path('migrations/2026_09_24_000001_rename_roles_to_thesis_terms.php'))->up();

    expect(DB::table('roles')->pluck('name')->sort()->values()->all())
        ->toBe([RoleSeeder::ADMIN, RoleSeeder::PEMILIK, RoleSeeder::PETUGAS]);
});

it('idempoten: seeder peran dijalankan dua kali tidak menggandakan izin', function () {
    $sebelum = Role::findByName(RoleSeeder::PETUGAS)->permissions()->count();

    $this->seed(RoleSeeder::class);

    expect(Role::findByName(RoleSeeder::PETUGAS)->permissions()->count())->toBe($sebelum)
        ->and(Role::where('name', RoleSeeder::PETUGAS)->count())->toBe(1);
});

function sidebarMenu(string $html): array
{
    preg_match('/<aside.*?<\/aside>/s', $html, $aside);
    preg_match_all('/fi-sidebar-(?:group-label|item-label)[^>]*>\s*(.*?)\s*</s', $aside[0] ?? '', $labels);

    return array_map(fn (string $s) => trim(html_entity_decode($s)), $labels[1]);
}

it('menampilkan menu sesuai use case tiap peran', function (string $role, array $menu) {
    $this->seed(\Database\Seeders\SawCriteriaSeeder::class);

    $html = $this->actingAs(userWithRole($role))->get('/admin')->assertOk()->getContent();

    expect(sidebarMenu($html))->toBe($menu);
})->with([
    'petugas' => [RoleSeeder::PETUGAS, [
        'Dasbor',
        'Inventory', 'Kartu Stok Obat', 'Stok Opname',
        'SPK Restock', 'Kriteria SAW', 'Hitung Prioritas Restock',
        'Penjualan', 'Penjualan',
        'Pembelian', 'Purchase Order', 'Receive Order',
        'Master Data', 'Satuan Obat', 'Supplier', 'Obat',
    ]],
    'pemilik' => [RoleSeeder::PEMILIK, [
        'Dasbor',
        'Laporan',
        'Inventory', 'Kartu Stok Obat',
        'SPK Restock', 'Kriteria SAW', 'Hitung Prioritas Restock',
    ]],
]);
