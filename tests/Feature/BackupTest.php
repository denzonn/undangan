<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupTest extends TestCase
{
    public function test_backup_membuat_salinan_database_dan_uploads_dan_menyisakan_n_terbaru(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('uploads/' . str_repeat('a', 32) . '.png', 'x');
        $tmp = sys_get_temp_dir() . '/undangan-bk-' . uniqid();
        File::ensureDirectoryExists("$tmp/out/2020-01-01_000000");
        File::ensureDirectoryExists("$tmp/out/2020-01-02_000000");
        touch("$tmp/db.sqlite");
        config(['database.connections.bk' => ['driver' => 'sqlite', 'database' => "$tmp/db.sqlite", 'prefix' => '', 'foreign_key_constraints' => true],
            'database.default' => 'bk', 'undangan.backup_dir' => "$tmp/out"]);
        Artisan::call('migrate', ['--force' => true]);

        $this->artisan('undangan:backup', ['--keep' => 2])->assertSuccessful();

        $dirs = collect(File::directories("$tmp/out"))->map(fn ($d) => basename($d))->sort()->values();
        $this->assertCount(2, $dirs); // 2 terbaru: folder 2020-01-02 dan yang baru
        $this->assertSame('2020-01-02_000000', $dirs[0]);
        $baru = "$tmp/out/{$dirs[1]}";
        $this->assertFileExists("$baru/database.sqlite");
        $this->assertGreaterThan(0, filesize("$baru/database.sqlite"));
        $this->assertFileExists("$baru/uploads/" . str_repeat('a', 32) . '.png');

        DB::purge('bk');
        File::deleteDirectory($tmp);
    }
}
