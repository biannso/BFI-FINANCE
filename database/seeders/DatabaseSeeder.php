<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'company_name' => 'BFI Finance',
                'username' => 'admin',
                'password' => 'admin123',
                'role' => 'admin',
                'status' => 'active',
                'email_verified_at' => now(),
            ],
        );

        User::firstOrCreate(
            ['email' => 'operational@example.com'],
            [
                'name' => 'Rani Pratama',
                'company_name' => 'BFI Finance · Cabang Jakarta Timur',
                'username' => 'operational',
                'password' => 'operational123',
                'role' => 'operational_staff',
                'status' => 'active',
                'email_verified_at' => now(),
            ],
        );

        User::firstOrCreate(
            ['email' => 'support@example.com'],
            [
                'name' => 'Ardi Pratama',
                'company_name' => 'BFI Finance · Cabang Jakarta Timur',
                'username' => 'support',
                'password' => 'support123',
                'role' => 'support_staff',
                'status' => 'active',
                'email_verified_at' => now(),
            ],
        );

        $vendorUser = User::firstOrCreate(
            ['email' => 'vendor@example.com'],
            ['name' => 'Vendor Contoh', 'company_name' => 'BFI Finance · Cabang Jakarta Timur', 'username' => 'vendor.contoh', 'password' => 'vendor123', 'role' => 'vendor', 'status' => 'active', 'email_verified_at' => now()],
        );
        Vendor::firstOrCreate(['user_id' => $vendorUser->id], ['vendor_code' => 'VND-SEED-0001', 'name' => 'Vendor Contoh', 'contact_person' => 'Vendor Contoh', 'email' => $vendorUser->email, 'status' => 'active']);

        User::firstOrCreate(
            ['email' => 'manager@example.com'],
            [
                'name' => 'Ratna Wijaya',
                'company_name' => 'BFI Finance · Cabang Jakarta Timur',
                'username' => 'ratna.manager',
                'password' => 'manager123',
                'role' => 'operation_manager',
                'status' => 'active',
                'email_verified_at' => now(),
            ],
        );
    }
}
