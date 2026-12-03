<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $branches = [
            ['code' => 'KC-JKT', 'name' => 'Kantor Cabang Jakarta'],
            ['code' => 'KC-BDG', 'name' => 'Kantor Cabang Bandung'],
            ['code' => 'KC-SBY', 'name' => 'Kantor Cabang Surabaya'],
            ['code' => 'KC-MDN', 'name' => 'Kantor Cabang Medan'],
        ];

        foreach ($branches as $branch) {
            Branch::updateOrCreate(['code' => $branch['code']], $branch);
        }
    }
}
