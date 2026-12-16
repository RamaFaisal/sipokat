<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const RENAMES = [
        'super_admin' => 'admin',
        'staff' => 'petugas',
        'manajer' => 'pemilik',
    ];

    public function up(): void
    {
        $this->rename(self::RENAMES);
    }

    public function down(): void
    {
        $this->rename(array_flip(self::RENAMES));
    }

    private function rename(array $renames): void
    {
        foreach ($renames as $from => $to) {
            $exists = DB::table('roles')->where('name', $to)->exists();

            if ($exists) {
                continue;
            }

            DB::table('roles')->where('name', $from)->update(['name' => $to]);
        }
    }
};
