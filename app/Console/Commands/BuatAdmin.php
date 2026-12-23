<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class BuatAdmin extends Command
{
    protected $signature = 'undangan:admin {email : Email admin} {--name= : Nama (pengguna baru)} {--password= : Password (pengguna baru); bila kosong akan ditanya}';

    protected $description = 'Buat admin baru atau jadikan pengguna yang ada sebagai admin';

    public function handle(): int
    {
        $email = strtolower($this->argument('email'));
        $user = User::where('email', $email)->first();

        if (!$user) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->error('Email tidak valid.');

                return self::FAILURE;
            }
            // Password lewat prompt tersembunyi supaya tidak tersimpan di riwayat shell; --password untuk skrip.
            $pw = $this->option('password') ?: $this->secret('Password (min. 8 karakter)');
            if (strlen((string) $pw) < 8) {
                $this->error('Password minimal 8 karakter.');

                return self::FAILURE;
            }
            $user = User::create(['name' => $this->option('name') ?: strstr($email, '@', true), 'email' => $email, 'password' => $pw]);
            $this->info("Pengguna baru dibuat: $email");
        }
        $user->forceFill(['is_admin' => true, 'blocked_at' => null])->save();
        $this->info("$email sekarang admin.");

        return self::SUCCESS;
    }
}
