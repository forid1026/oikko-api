<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->admin();

        $this->call(OikkoContentSeeder::class);
    }

    /**
     * Creates the first admin only when it does not exist yet.
     * An existing admin (and its password) is never changed, so running the seeder again is safe.
     * Email and password come from ADMIN_EMAIL / ADMIN_PASSWORD in .env; without a password a random one is printed once.
     */
    private function admin(): void
    {
        $email = env('ADMIN_EMAIL') ?: 'admin@example.com';

        if (User::where('email', $email)->exists()) {
            return;
        }

        $password = env('ADMIN_PASSWORD') ?: Str::password(16);

        User::create(['name' => 'Admin', 'email' => $email, 'password' => $password])
            ->forceFill(['email_verified_at' => now()])
            ->save();

        $this->command?->warn("Admin created: {$email}" . (env('ADMIN_PASSWORD') ? '' : "  password: {$password}  (shown once, change it after login)"));
    }
}
