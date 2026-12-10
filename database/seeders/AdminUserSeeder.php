<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $credentials = [
            'name' => env('SIREMON_ADMIN_NAME'),
            'email' => env('SIREMON_ADMIN_EMAIL'),
            'password' => env('SIREMON_ADMIN_PASSWORD'),
        ];
        $validator = Validator::make($credentials, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:12'],
        ]);
        if ($validator->fails()) {
            throw new RuntimeException('Set SIREMON_ADMIN_NAME, SIREMON_ADMIN_EMAIL, dan password kuat SIREMON_ADMIN_PASSWORD sebelum menjalankan seeder admin.');
        }

        $user = User::firstOrCreate(
            ['email' => $credentials['email']],
            [
                'name' => $credentials['name'],
                'password' => Hash::make($credentials['password']),
                'role' => 'admin',
            ],
        );
        if (!$user->isAdmin()) {
            throw new RuntimeException('Email administrator sudah dipakai akun non-admin; pilih email administrator yang lain.');
        }
    }
}
