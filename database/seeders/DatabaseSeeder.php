<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\ExportProject;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ([
            ['Super Admin', 'superadmin', 'superadmin@memu.local', 'super_admin'],
            ['Admin Gudang', 'admin', 'admin@memu.local', 'admin_gudang'],
            ['Petugas Bea Cukai', 'bea_cukai', 'beacukai@memu.local', 'bea_cukai'],
        ] as [$name, $username, $email, $role]) {
            User::updateOrCreate(
                ['username' => $username],
                ['name' => $name, 'email' => $email, 'password' => Hash::make('password'), 'role' => $role, 'is_active' => true]
            );
        }

        ExportProject::updateOrCreate(
            ['code' => 'PRJ-MEMU-AF'],
            ['name' => 'MEMU Afrika', 'destination' => 'Afrika', 'customs_doc_label' => 'PEB / BC 3.0', 'status' => 'active']
        );

        $kjg = Company::updateOrCreate(['code' => 'KJG'], ['name' => 'PT Karunia Jaya Global']);
        $lnp = Company::updateOrCreate(['code' => 'LNP'], ['name' => 'PT LNP Mining Indonesia']);
        Item::updateOrCreate(
            ['company_id' => $kjg->id, 'item_code' => 'KJG4156'],
            ['name' => 'PLC Schneider', 'specification' => 'Schneider PLC', 'unit' => 'Unit']
        );
        Item::updateOrCreate(
            ['company_id' => $lnp->id, 'item_code' => 'KJG462'],
            ['name' => 'Kabel NYYHY 4x4 mm', 'specification' => 'NYYHY 4x4 mm', 'unit' => 'Meter']
        );
    }
}
