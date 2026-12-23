<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class Backup extends Command
{
    protected $signature = 'undangan:backup {--keep= : Jumlah backup terbaru yang disimpan (default config undangan.backup_keep)}';

    protected $description = 'Backup database SQLite + folder uploads ke storage/backups/<tanggal>';

    public function handle(): int
    {
        $dir = config('undangan.backup_dir') . '/' . date('Y-m-d_His');
        File::ensureDirectoryExists($dir);

        $db = config('database.connections.' . config('database.default') . '.database');
        if (config('database.connections.' . config('database.default') . '.driver') === 'sqlite' && $db !== ':memory:' && is_file($db)) {
            // VACUUM INTO = salinan konsisten walau database sedang dipakai (aman dengan WAL).
            DB::statement('VACUUM INTO ' . DB::getPdo()->quote($dir . '/database.sqlite'));
        } else {
            $this->warn('Database bukan file SQLite; hanya uploads yang dibackup.');
        }

        $up = Storage::disk('public')->path('uploads');
        if (is_dir($up)) {
            File::copyDirectory($up, $dir . '/uploads');
        }
        $this->info("Backup tersimpan di $dir");

        // Sisakan N terbaru (nama folder = tanggal, jadi urut abjad = urut waktu).
        $semua = collect(File::directories(config('undangan.backup_dir')))->sort()->values();
        $keep = max(1, (int) ($this->option('keep') ?: config('undangan.backup_keep')));
        foreach ($semua->slice(0, max(0, $semua->count() - $keep)) as $lama) {
            File::deleteDirectory($lama);
        }

        return self::SUCCESS;
    }
}
