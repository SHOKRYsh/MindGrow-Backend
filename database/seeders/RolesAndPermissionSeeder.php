<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Modules\Auth\Models\SuperAdmin;

class RolesAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            'Parent',
            'Child',
            'Seller',
            'Teacher',
            'SuperAdmin',
        ];

        $superAdminUser = SuperAdmin::updateOrCreate([
            'email' => 'shokrymansor123@gmail.com',
        ], [
            'name' => 'Shokry Mansour',
            'phone' => '01014001055',
            'password' => bcrypt('123456789'),
            'gender' => 'male',
        ]);

        $superAdminUser->assignRole('SuperAdmin');
    }
}
