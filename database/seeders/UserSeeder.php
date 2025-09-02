<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'test1@gmail.com'],
            [
                'name' => 'test1',
                'password' => Hash::make('123456'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'test2@gmail.com'],
            [
                'name' => 'test2',
                'password' => Hash::make('123456'),
            ]
        );
    }
}
