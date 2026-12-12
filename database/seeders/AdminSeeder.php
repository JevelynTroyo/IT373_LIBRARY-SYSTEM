<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $name = config('app.admin.name');
        $email = config('app.admin.email');
        $password = config('app.admin.password');

        if (! is_string($name) || trim($name) === ''
            || ! is_string($email) || trim($email) === ''
            || ! is_string($password) || $password === '') {
            $this->command->error('Set ADMIN_NAME, ADMIN_EMAIL, and ADMIN_PASSWORD in .env before running AdminSeeder.');

            return;
        }

        $admin = User::updateOrCreate(
            ['email' => trim($email)],
            [
                'name' => trim($name),
                'password' => Hash::make($password),
            ],
        );
        $admin->forceFill(['role' => 'admin'])->save();

        User::where('role', 'admin')
            ->whereKeyNot($admin->id)
            ->get()
            ->each(function (User $otherAdmin): void {
                $otherAdmin->forceFill(['role' => 'user'])->save();
            });

        $this->command->info('Admin account ensured for '.$admin->email);
    }
}
