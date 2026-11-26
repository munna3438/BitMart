<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $branches = [
            [
                'name' => 'Main Branch — Dhaka HQ',
                'code' => 'MAIN-DHK',
                'phone' => '01700000001',
                'email' => 'dhaka.main@bitmart.test',
                'address' => 'House 42, Road 7, Dhanmondi',
                'district' => 'Dhaka',
                'is_active' => true,
            ],
            [
                'name' => 'Chittagong Hub',
                'code' => 'CTG-01',
                'phone' => '01700000002',
                'email' => 'ctg.hub@bitmart.test',
                'address' => 'Agrabad Commercial Area',
                'district' => 'Chittagong',
                'is_active' => true,
            ],
            [
                'name' => 'Sylhet Express',
                'code' => 'SYL-01',
                'phone' => '01700000003',
                'email' => 'sylhet@bitmart.test',
                'address' => 'Zindabazar',
                'district' => 'Sylhet',
                'is_active' => true,
            ],
        ];

        foreach ($branches as $branch) {
            Branch::updateOrCreate(['code' => $branch['code']], $branch);
        }
    }
}
