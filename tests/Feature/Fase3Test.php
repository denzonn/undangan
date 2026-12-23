<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\User;
use App\Support\Templates;
use App\Support\Uploads;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Fase3Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Membuat undangan wajib login; premium agar batas paket tidak mengganggu uji upload (batas paket diuji di Fase4Test).
        $this->actingAs(User::factory()->create(['plan' => 'premium']));
    }

    private function buat(array $extra = [], string $slug = 'budi-sari'): Invitation
    {
        $this->post('/buat', array_merge(['template' => 'contoh-nikah', 'slug' => $slug, 'mempelai_pria' => 'Budi', 'mempelai_wanita' => 'Sari', 'tanggal' => '2027-02-14'], $extra))->assertSessionHasNoErrors();

        return Invitation::where('slug', $slug)->firstOrFail();
    }

    /** File upload sungguhan (fake() menebak MIME dari nama, padahal yang diuji adalah isi file). */
    private function real(string $nama, string $isi): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, $isi);

        return new UploadedFile($path, $nama, null, null, true);
    }

    private function mp3(): UploadedFile
    {
        return $this->real('lagu.mp3', str_repeat("\xFF\xFB\x90\x00" . str_repeat("\x00", 413), 8));
    }

    public function test_clean_menolak_url_berbahaya_dan_upload_milik_orang_lain(): void
    {
        $ok = Uploads::PREFIX . str_repeat('a', 32) . '.png';
        $this->assertSame('', Templates::clean('image', 'javascript:alert(1)'));
        $this->assertSame('', Templates::clean('image', '/storage/uploads/../../.env'));
        $this->assertSame($ok, Templates::clean('image', $ok)); // bebas (preview)
        $this->assertSame('', Templates::clean('image', $ok, [])); // bukan milik undangan ini
        $this->assertSame($ok, Templates::clean('image', $ok, [$ok]));
        $this->assertSame('', Templates::clean('audio', $ok)); // png bukan audio
        $this->assertSame('', Templates::clean('url', $ok)); // url biasa tidak boleh internal
    }

    public function test_upload_gambar_dan_mp3_valid_tersimpan_dengan_nama_acak(): void
    {
        Storage::fake('public');
        $inv = $this->buat(['cover_foto_file' => UploadedFile::fake()->image('foto-asli.png'), 'musik_file' => $this->mp3()]);

        $this->assertMatchesRegularExpression('#^/storage/uploads/[a-f0-9]{32}\.png$#', $inv->data['cover_foto']);
        $this->assertMatchesRegularExpression('#^/storage/uploads/[a-f0-9]{32}\.mp3$#', $inv->data['musik']);
        Storage::disk('public')->assertExists('uploads/' . basename($inv->data['cover_foto']));
    }

    public function test_upload_tolak_svg_ekstensi_palsu_dan_ukuran_besar(): void
    {
        Storage::fake('public');
        $svg = $this->real('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $palsu = $this->real('evil.png', '<?php echo "x";');
        $besar = UploadedFile::fake()->image('besar.jpg')->size(6000);
        $mp3Palsu = $this->real('lagu.mp3', 'bukan audio, hanya teks');

        foreach ([$svg, $palsu, $besar] as $file) {
            $this->post('/buat', ['template' => 'contoh-nikah', 'slug' => 'x' . mt_rand(), 'cover_foto_file' => $file])->assertSessionHasErrors('cover_foto_file');
        }
        $this->post('/buat', ['template' => 'contoh-nikah', 'slug' => 'y', 'musik_file' => $mp3Palsu])->assertSessionHasErrors('musik_file');
        $this->assertSame(0, Invitation::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_galeri_maksimal_12(): void
    {
        Storage::fake('public');
        $files = array_map(fn ($i) => UploadedFile::fake()->image("g$i.jpg"), range(1, 13));
        $this->post('/buat', ['template' => 'contoh-nikah', 'slug' => 'g', 'galeri_files' => $files])->assertSessionHasErrors('galeri_files');
        $this->assertSame(0, Invitation::count());
    }

    public function test_edit_hanya_pemilik_slug_dan_template_tetap(): void
    {
        $inv = $this->buat();
        $this->get('/dashboard/salah/edit')->assertNotFound();
        $this->put('/dashboard/salah/edit', ['mempelai_pria' => 'X'])->assertNotFound();
        $lain = User::factory()->create();
        $this->actingAs($lain)->get("/dashboard/{$inv->slug}/edit")->assertForbidden();
        $this->actingAs($lain)->put("/dashboard/{$inv->slug}/edit", ['mempelai_pria' => 'X'])->assertForbidden();
        $this->actingAs($inv->user);
        $this->get("/dashboard/{$inv->slug}/edit")->assertOk()->assertSee('enctype="multipart/form-data"', false)->assertSee('Budi');

        $this->put("/dashboard/{$inv->slug}/edit", ['mempelai_pria' => 'Andi', 'slug' => 'curang', 'template' => 'ulang-tahun'])->assertRedirect("/dashboard/{$inv->slug}");
        $inv->refresh();
        $this->assertSame('Andi', $inv->data['mempelai_pria']);
        $this->assertSame('budi-sari', $inv->slug);
        $this->assertSame('contoh-nikah', $inv->template);
    }

    public function test_upload_lama_dihapus_saat_diganti_dan_tidak_bisa_menunjuk_file_orang_lain(): void
    {
        Storage::fake('public');
        $a = $this->buat(['cover_foto_file' => UploadedFile::fake()->image('a.jpg')], 'a');
        $b = $this->buat(['cover_foto_file' => UploadedFile::fake()->image('b.jpg')], 'b');
        $lama = basename($a->data['cover_foto']);

        // A mencoba memakai file milik B lewat kolom teks: ditolak (menjadi kosong), file B aman.
        $this->put("/dashboard/{$a->slug}/edit", ['cover_foto' => $b->data['cover_foto'], 'cover_foto_file' => UploadedFile::fake()->image('baru.png')]);
        $a->refresh();
        $this->assertNotSame($b->data['cover_foto'], $a->data['cover_foto']);
        Storage::disk('public')->assertMissing("uploads/$lama");
        Storage::disk('public')->assertExists('uploads/' . basename($b->data['cover_foto']));

        $this->put("/dashboard/{$a->slug}/edit", ['cover_foto' => $b->data['cover_foto']]);
        $this->assertSame('', $a->refresh()->data['cover_foto']);
        Storage::disk('public')->assertExists('uploads/' . basename($b->data['cover_foto']));
    }

    public function test_options_warna_dan_font_divalidasi(): void
    {
        $this->post('/buat', ['template' => 'contoh-nikah', 'slug' => 'o1', 'opt_accent' => 'merah'])->assertSessionHasErrors('opt_accent');
        $this->post('/buat', ['template' => 'contoh-nikah', 'slug' => 'o2', 'opt_accent' => '#12345'])->assertSessionHasErrors('opt_accent');
        $this->post('/buat', ['template' => 'contoh-nikah', 'slug' => 'o3', 'opt_font' => 'Comic Sans'])->assertSessionHasErrors('opt_font');
        $this->assertSame(0, Invitation::count());

        $inv = $this->buat(['opt_accent' => '#AA5500', 'opt_font' => 'lora', 'sections' => ['galeri' => '0', 'rsvp' => '1', 'bukan-bagian' => '0']], 'o4');
        $this->assertSame(['accent' => '#aa5500', 'font' => 'lora', 'off' => ['galeri']], $inv->options);

        $html = $this->get('/o4')->getContent();
        $this->assertStringContainsString('--accent:#aa5500;', $html);
        $this->assertStringContainsString("--font:'Lora',serif;", $html);
        $this->assertStringNotContainsString('id="galeri"', $html);
        $this->assertStringContainsString('id="rsvp"', $html);
    }

    public function test_render_menyisipkan_og_ter_escape(): void
    {
        $inv = $this->buat(['mempelai_pria' => '"><script>alert(1)</script>', 'cover_foto' => '/storage/uploads/x.png']);
        $inv->update(['data' => array_merge($inv->data, ['cover_foto' => Uploads::PREFIX . str_repeat('b', 32) . '.jpg'])]);

        $html = $this->get('/budi-sari')->getContent();
        $this->assertStringContainsString('<meta property="og:title" content="Undangan Pernikahan &quot;&gt;&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringContainsString('<meta property="og:image" content="' . url(Uploads::PREFIX . str_repeat('b', 32) . '.jpg') . '">', $html);
        $this->assertStringContainsString('<meta name="description"', $html);
        $this->assertStringContainsString('<meta property="og:url" content="' . url('/budi-sari') . '">', $html);
    }

    public function test_bagian_mati_dibuang_termasuk_yang_bersarang(): void
    {
        $html = '<body><div data-section="a"><div>x</div><div>y</div></div><p>tetap</p><audio data-section="a"></audio></body>';
        $this->assertSame('<body><p>tetap</p></body>', Templates::stripSection($html, 'a'));

        $inv = $this->buat(['sections' => ['hitung' => '0', 'musik' => '0', 'rsvp' => '0', 'galeri' => '0']], 'mati');
        $out = $this->get('/mati')->getContent();
        foreach (['id="count"', 'id="audio"', 'id="rsvp"', 'id="galeri"'] as $s) {
            $this->assertStringNotContainsString($s, $out);
        }
    }

    public function test_preview_langsung_tidak_menyimpan_dan_escape(): void
    {
        $r = $this->post('/preview/contoh-nikah', ['mempelai_pria' => '<b>X</b>', 'opt_accent' => '#112233', 'cover_foto' => 'javascript:alert(1)']);
        $r->assertOk()->assertSee('&lt;b&gt;X&lt;/b&gt;', false)->assertSee('--accent:#112233', false)->assertDontSee('javascript:alert', false);
        $this->post('/preview/tidak-ada', [])->assertNotFound();
        $this->assertSame(0, Invitation::count());
    }

    public function test_csv_rsvp_dengan_bom_dan_anti_formula_injection(): void
    {
        $inv = $this->buat();
        $inv->rsvps()->create(['name' => '=HYPERLINK("http://x")', 'status' => 'hadir', 'guests' => 3, 'message' => '@SUM(1)']);
        $inv->rsvps()->create(['name' => '-1+1', 'status' => 'tidak', 'guests' => 1, 'message' => "+cmd"]);
        $inv->rsvps()->create(['name' => 'Aman', 'status' => 'ragu', 'guests' => 1, 'message' => "\tTab"]);

        $this->get('/dashboard/salah/rsvp.csv')->assertNotFound();
        $res = $this->get("/dashboard/{$inv->slug}/rsvp.csv")->assertOk();
        $csv = $res->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'@SUM(1)", $csv);
        $this->assertStringContainsString("'-1+1", $csv);
        $this->assertStringContainsString("'+cmd", $csv);
        $this->assertStringContainsString("'\tTab", $csv);
        $this->assertDoesNotMatchRegularExpression('/(^|,|")[=@]/m', str_replace(["'=", "'@"], '', $csv));

        $this->get("/dashboard/{$inv->slug}")->assertOk()->assertSee('Unduh CSV')->assertSee('Edit undangan')->assertSee('Total tamu hadir');
    }

    public function test_file_upload_dilayani_lewat_route_cadangan(): void
    {
        $nama = str_repeat('c', 32) . '.png';
        Storage::disk('public')->put("uploads/$nama", 'x');
        $this->get("/storage/uploads/$nama")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertContains($this->get('/storage/uploads/..%2F..%2F.env')->status(), [403, 404]);
        $this->get('/storage/uploads/' . str_repeat('d', 32) . '.png')->assertNotFound();
        Storage::disk('public')->delete("uploads/$nama");
    }
}
