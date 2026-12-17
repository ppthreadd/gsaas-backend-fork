<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class GSSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admissions.gs.uplb@up.edu.ph'],
            [
                'password'  => Hash::make('TestPasswordGS'),
                'user_type' => 'gs',
            ]
        );

        $this->command->info('GS user seeded.');
    }
}