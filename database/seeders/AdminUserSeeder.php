<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    /**
     * Membuat akun Administrator IT pertama bila belum ada user sama sekali.
     * Password diambil dari ADMIN_PASSWORD (.env) atau dibuat acak dan ditampilkan SEKALI di terminal.
     */
    public function run(): void
    {
        if (config('smileit.demo') || User::withTrashed()->exists()) {
            return;
        }
        $email = config('smileit.admin_email') ?: 'admin@smileit.local';
        $password = config('smileit.admin_password') ?: Str::password(14, symbols: false);

        User::create([
            'name' => 'Administrator IT', 'email' => $email, 'password' => $password,
            'role' => 'admin', 'is_active' => true, 'must_change_password' => true,
        ]);

        $this->command?->warn('==============================================');
        $this->command?->warn(' Akun Administrator IT dibuat:');
        $this->command?->warn(' Email    : '.$email);
        $this->command?->warn(' Password : '.$password);
        $this->command?->warn(' Wajib ganti password saat login pertama.');
        $this->command?->warn('==============================================');
    }
}
