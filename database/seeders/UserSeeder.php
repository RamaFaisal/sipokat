<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    private const ACCOUNTS = [
        ['Admin', 'admin@sipokat.com', RoleSeeder::ADMIN],
        ['Siti Rahmawati', 'sitirahmawati@sipokat.com', RoleSeeder::PETUGAS],
        ['Hendra Wijaya', 'hendrawijaya@sipokat.com', RoleSeeder::PEMILIK],
    ];

    private const DUMMY_ACCOUNTS = [
        ['Dewi Lestari', 'dewilestari@sipokat.com', RoleSeeder::ADMIN],
        ['Agus Prasetyo', 'agusprasetyo@sipokat.com', RoleSeeder::PETUGAS],
        ['Rina Kurniawati', 'rinakurniawati@sipokat.com', RoleSeeder::PETUGAS],
        ['Fajar Nugroho', 'fajarnugroho@sipokat.com', RoleSeeder::PETUGAS],
        ['Yuni Astuti', 'yuniastuti@sipokat.com', RoleSeeder::PEMILIK],
    ];

    private const RENAMED_EMAILS = [
        'adminsipokat@gmail.com' => 'admin@sipokat.com',
        'staffsipokat@gmail.com' => 'sitirahmawati@sipokat.com',
        'manajersipokat@gmail.com' => 'hendrawijaya@sipokat.com',
    ];

    public function run(): void
    {
        foreach (self::RENAMED_EMAILS as $old => $new) {
            if (! User::where('email', $new)->exists()) {
                User::where('email', $old)->update(['email' => $new]);
            }
        }

        $accounts = app()->environment('production')
            ? self::ACCOUNTS
            : array_merge(self::ACCOUNTS, self::DUMMY_ACCOUNTS);

        foreach ($accounts as [$name, $email, $role]) {
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => 'password',
                    'email_verified_at' => now(),
                ]
            );

            if ($user->name !== $name) {
                $user->update(['name' => $name]);
            }

            $user->syncRoles([$role]);
        }
    }
}
