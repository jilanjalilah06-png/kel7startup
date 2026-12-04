<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('admin.email');
        $password = config('admin.password');

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Set a valid ADMIN_EMAIL in .env before seeding the admin account.');
        }

        if (! is_string($password) || strlen($password) < 12) {
            throw new RuntimeException('Set an ADMIN_PASSWORD of at least 12 characters in .env before seeding the admin account.');
        }

        $email = Str::lower($email);
        $admin = User::query()->where('email', $email)->first();

        if ($admin instanceof User && $admin->role !== 'admin') {
            throw new RuntimeException('ADMIN_EMAIL is already assigned to a non-admin account. Choose a separate admin email.');
        }

        if (! $admin instanceof User) {
            $admin = new User;
            $admin->email = $email;
        }

        $admin->forceFill([
            'name' => 'Admin Reloop',
            'password' => $password,
            'role' => 'admin',
            'status' => 'aktif',
            'email_verified_at' => now(),
        ])->save();
    }
}
