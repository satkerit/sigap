<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['name' => 'Super Admin', 'email' => 'superadmin@sigap.test', 'role' => 'Super Admin', 'branch' => null],
            ['name' => 'Head of Legal', 'email' => 'headlegal@sigap.test', 'role' => 'Head of Legal', 'branch' => null],
            ['name' => 'Legal Officer Jakarta', 'email' => 'legal.jkt@sigap.test', 'role' => 'Legal Officer', 'branch' => 'KC-JKT'],
            ['name' => 'Legal Officer Bandung', 'email' => 'legal.bdg@sigap.test', 'role' => 'Legal Officer', 'branch' => 'KC-BDG'],
            ['name' => 'Pimpinan Cabang Jakarta', 'email' => 'pincab.jkt@sigap.test', 'role' => 'Pincab', 'branch' => 'KC-JKT'],
            ['name' => 'Direksi / Komite', 'email' => 'direksi@sigap.test', 'role' => 'Direksi', 'branch' => null],
        ];

        foreach ($accounts as $account) {
            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => 'password',
                    'email_verified_at' => now(),
                    'branch_id' => $account['branch']
                        ? Branch::where('code', $account['branch'])->value('id')
                        : null,
                ],
            );

            $user->syncRoles([$account['role']]);
        }
    }
}
