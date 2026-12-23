<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Rsvp;
use App\Models\User;
use App\Support\Templates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Fase4Test extends TestCase
{
    use RefreshDatabase;

    private function inv(User $u, string $slug = 'budi-sari', array $data = []): Invitation
    {
        return Invitation::create(['slug' => $slug, 'user_id' => $u->id, 'token' => bin2hex(random_bytes(16)), 'template' => 'contoh-nikah',
            'data' => array_merge(['mempelai_pria' => 'Budi', 'mempelai_wanita' => 'Sari'], $data)]);
    }

    // --- Akun ---

    public function test_daftar_login_logout(): void
    {
        $this->post('/register', ['name' => 'Ani', 'email' => 'Ani@Example.com', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])->assertRedirect('/dashboard');
        $u = User::firstOrFail();
        $this->assertSame('ani@example.com', $u->email);
        $this->assertTrue(Hash::check('rahasia123', $u->password));
        $this->assertNotSame('rahasia123', $u->password);
        $this->assertSame('gratis', $u->fresh()->plan);
        $this->assertFalse((bool) $u->fresh()->is_admin);
        $this->get('/dashboard')->assertOk()->assertSee('Undangan saya');

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect('/login');

        $this->post('/login', ['email' => 'ani@example.com', 'password' => 'rahasia123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($u);
    }

    public function test_validasi_daftar_dan_pesan_login_tidak_membocorkan_email(): void
    {
        $this->post('/register', ['name' => 'A', 'email' => 'a@x.com', 'password' => 'pendek', 'password_confirmation' => 'pendek'])->assertSessionHasErrors('password');
        $this->post('/register', ['name' => 'A', 'email' => 'a@x.com', 'password' => 'panjang123', 'password_confirmation' => 'beda1234'])->assertSessionHasErrors('password');
        $this->assertSame(0, User::count());

        User::factory()->create(['email' => 'ada@x.com', 'password' => 'benar-benar1']);
        $a = $this->post('/login', ['email' => 'ada@x.com', 'password' => 'salah-salah1'])->assertSessionHasErrors('email');
        $b = $this->post('/login', ['email' => 'tidak@x.com', 'password' => 'salah-salah1'])->assertSessionHasErrors('email');
        $this->assertSame(session('errors')->first('email'), 'Email atau password salah.');
        $this->assertGuest();
    }

    public function test_throttle_login_dan_daftar(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $this->post('/login', ['email' => 'x@x.com', 'password' => 'salah'])->assertStatus(302);
        }
        $this->post('/login', ['email' => 'x@x.com', 'password' => 'salah'])->assertStatus(429);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/register', ['name' => '', 'email' => '', 'password' => ''])->assertStatus(302);
        }
        $this->post('/register', ['name' => '', 'email' => '', 'password' => ''])->assertStatus(429);
    }

    public function test_pengguna_terblokir_tidak_bisa_login_dan_sesi_aktif_dikeluarkan(): void
    {
        $u = User::factory()->create(['password' => 'benar-benar1']);
        $u->forceFill(['blocked_at' => now()])->save();
        $this->post('/login', ['email' => $u->email, 'password' => 'benar-benar1'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($u)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    // --- Buat wajib login, kepemilikan ---

    public function test_buat_wajib_login_tapi_beranda_dan_preview_publik(): void
    {
        $this->get('/')->assertOk();
        $this->get('/preview/contoh-nikah')->assertOk();
        $this->get('/buat?template=contoh-nikah')->assertRedirect('/login');
        $this->post('/buat', ['template' => 'contoh-nikah', 'slug' => 'x'])->assertRedirect('/login');
        $this->assertSame(0, Invitation::count());

        $u = User::factory()->create();
        $this->actingAs($u)->post('/buat', ['template' => 'contoh-nikah', 'slug' => 'ok'])->assertRedirect('/dashboard/ok');
        $this->assertSame($u->id, Invitation::first()->user_id);
    }

    public function test_login_kembali_ke_form_buat(): void
    {
        $u = User::factory()->create(['password' => 'benar-benar1']);
        $this->get('/buat?template=contoh-nikah');
        $this->post('/login', ['email' => $u->email, 'password' => 'benar-benar1'])->assertRedirect('/buat?template=contoh-nikah');
    }

    public function test_bukan_pemilik_ditolak_untuk_semua_aksi_kelola(): void
    {
        $pemilik = User::factory()->create();
        $inv = $this->inv($pemilik);
        $r = $inv->rsvps()->create(['name' => 'Tamu', 'status' => 'hadir', 'guests' => 1, 'message' => 'Halo']);
        $lain = User::factory()->create();
        $this->actingAs($lain);

        $this->get('/dashboard/budi-sari')->assertForbidden();
        $this->get('/dashboard/budi-sari/edit')->assertForbidden();
        $this->put('/dashboard/budi-sari/edit', ['mempelai_pria' => 'X'])->assertForbidden();
        $this->get('/dashboard/budi-sari/rsvp.csv')->assertForbidden();
        $this->patch("/dashboard/budi-sari/rsvp/{$r->id}")->assertForbidden();
        $this->delete("/dashboard/budi-sari/rsvp/{$r->id}")->assertForbidden();
        $this->delete('/dashboard/budi-sari')->assertForbidden();
        $this->assertSame('Budi', $inv->fresh()->data['mempelai_pria']);
        $this->assertSame(1, Rsvp::count());

        // Dashboard hanya menampilkan miliknya sendiri.
        $this->get('/dashboard')->assertOk()->assertDontSee('/budi-sari');
        // Tamu (belum login) diarahkan ke login.
        auth()->logout();
        $this->get('/dashboard/budi-sari')->assertRedirect('/login');
    }

    public function test_klaim_undangan_lama_lewat_token(): void
    {
        $lama = Invitation::create(['slug' => 'lama', 'token' => str_repeat('a', 32), 'template' => 'contoh-nikah', 'data' => []]);
        $this->get('/kelola/' . $lama->token)->assertOk()->assertSee('Klaim undangan ini')->assertSee('Masuk untuk klaim');
        $this->get('/kelola/salah')->assertNotFound();
        $this->post("/kelola/{$lama->token}/klaim")->assertRedirect('/login');
        $this->assertNull($lama->fresh()->user_id);

        $u = User::factory()->create();
        $this->actingAs($u)->post("/kelola/{$lama->token}/klaim")->assertRedirect('/dashboard/lama');
        $this->assertSame($u->id, $lama->fresh()->user_id);
        $this->get('/dashboard/lama')->assertOk();

        // Setelah diklaim token tidak memberi akses apa pun lagi.
        $this->get('/kelola/' . $lama->token)->assertNotFound();
        $this->actingAs(User::factory()->create())->post("/kelola/{$lama->token}/klaim")->assertNotFound();
        $this->assertSame($u->id, $lama->fresh()->user_id);
        $this->get('/dashboard/lama')->assertForbidden();
    }

    public function test_hapus_undangan_menghapus_file_upload_dan_rsvp(): void
    {
        Storage::fake('public');
        $u = User::factory()->create(['plan' => 'premium']);
        $this->actingAs($u)->post('/buat', ['template' => 'contoh-nikah', 'slug' => 'hapusku', 'cover_foto_file' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasNoErrors();
        $inv = Invitation::firstOrFail();
        $file = 'uploads/' . basename($inv->data['cover_foto']);
        Storage::disk('public')->assertExists($file);
        $inv->rsvps()->create(['name' => 'T', 'status' => 'hadir', 'guests' => 1]);

        $this->delete('/dashboard/hapusku')->assertRedirect('/dashboard');
        Storage::disk('public')->assertMissing($file);
        $this->assertSame(0, Invitation::count());
        $this->assertSame(0, Rsvp::count());
        $this->get('/hapusku')->assertNotFound();
    }

    // --- Paket ---

    public function test_batas_paket_gratis_dan_premium(): void
    {
        Storage::fake('public');
        $u = User::factory()->create();
        $this->actingAs($u);
        $this->get('/paket')->assertOk()->assertSee('Premium');

        // Template premium ditolak untuk gratis.
        $this->get('/buat?template=nikah-elegan')->assertRedirect('/paket');
        $this->post('/buat', ['template' => 'nikah-elegan', 'slug' => 'e'])->assertRedirect('/paket');
        $this->assertSame(0, Invitation::count());

        // Galeri maks 4, musik tidak boleh.
        $foto = fn ($n) => array_map(fn ($i) => UploadedFile::fake()->image("g$i.jpg"), range(1, $n));
        $this->post('/buat', ['template' => 'contoh-nikah', 'slug' => 'g', 'galeri_files' => $foto(5)])->assertSessionHasErrors('galeri_files');
        $this->post('/buat', ['template' => 'contoh-nikah', 'slug' => 'm', 'musik' => 'https://x.com/a.mp3'])->assertSessionHasErrors('musik_file');
        $this->post('/buat', ['template' => 'contoh-nikah', 'slug' => 'ok', 'galeri_files' => $foto(4)])->assertSessionHasNoErrors();
        $this->assertSame(1, Invitation::count());

        // Undangan ke-2 ditolak.
        $this->post('/buat', ['template' => 'contoh-nikah', 'slug' => 'dua'])->assertRedirect('/paket');
        $this->get('/buat?template=contoh-nikah')->assertRedirect('/paket');
        $this->assertSame(1, Invitation::count());

        // Premium: boleh banyak, template premium, musik.
        $u->forceFill(['plan' => 'premium'])->save();
        $this->post('/buat', ['template' => 'nikah-elegan', 'slug' => 'e', 'musik' => 'https://x.com/a.mp3'])->assertRedirect('/dashboard/e');
        $this->assertSame(2, Invitation::count());
    }

    // --- Admin ---

    public function test_panel_admin_hanya_untuk_admin(): void
    {
        foreach (['/admin', '/admin/pengguna', '/admin/undangan', '/admin/template'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $biasa = User::factory()->create();
        $inv = $this->inv($biasa);
        $this->actingAs($biasa);
        foreach (['/admin', '/admin/pengguna', '/admin/undangan', '/admin/template'] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->patch("/admin/pengguna/{$biasa->id}", ['aksi' => 'jadikan_admin'])->assertNotFound();
        $this->delete("/admin/undangan/{$inv->id}")->assertNotFound();
        $this->patch('/admin/template/contoh-nikah')->assertNotFound();
        $this->assertFalse($biasa->fresh()->is_admin);
        $this->assertSame(1, Invitation::count());
    }

    public function test_admin_kelola_pengguna_undangan_dan_tidak_bisa_mencabut_diri(): void
    {
        $a = User::factory()->create();
        $a->forceFill(['is_admin' => true])->save();
        $u = User::factory()->create();
        $inv = $this->inv($u);
        $this->actingAs($a);

        $this->get('/admin')->assertOk()->assertSee('Pengguna');
        $this->get('/admin/pengguna')->assertOk()->assertSee($u->email);
        $this->get('/admin/undangan')->assertOk()->assertSee('/budi-sari');
        $this->get('/dashboard/budi-sari')->assertOk(); // admin boleh melihat kelola

        $this->patch("/admin/pengguna/{$u->id}", ['aksi' => 'premium']);
        $this->assertSame('premium', $u->fresh()->plan);
        $this->patch("/admin/pengguna/{$u->id}", ['aksi' => 'jadikan_admin']);
        $this->assertTrue($u->fresh()->is_admin);
        $this->patch("/admin/pengguna/{$u->id}", ['aksi' => 'cabut_admin']);
        $this->assertFalse($u->fresh()->is_admin);
        $this->patch("/admin/pengguna/{$u->id}", ['aksi' => 'blokir']);
        $this->assertNotNull($u->fresh()->blocked_at);
        $this->patch("/admin/pengguna/{$u->id}", ['aksi' => 'buka_blokir']);
        $this->assertNull($u->fresh()->blocked_at);

        // Tidak boleh mencabut/memblokir diri sendiri.
        $this->patch("/admin/pengguna/{$a->id}", ['aksi' => 'cabut_admin'])->assertSessionHas('error');
        $this->patch("/admin/pengguna/{$a->id}", ['aksi' => 'blokir'])->assertSessionHas('error');
        $this->assertTrue($a->fresh()->is_admin);
        $this->assertNull($a->fresh()->blocked_at);

        $this->delete("/admin/undangan/{$inv->id}");
        $this->assertSame(0, Invitation::count());
    }

    public function test_template_nonaktif_tersembunyi_tetapi_undangan_lama_tampil(): void
    {
        $a = User::factory()->create();
        $a->forceFill(['is_admin' => true])->save();
        $inv = $this->inv($a, 'lama');
        $this->actingAs($a);

        $this->get('/')->assertSee('Contoh Nikah');
        $this->patch('/admin/template/contoh-nikah');
        $this->assertArrayNotHasKey('contoh-nikah', Templates::available());
        $this->get('/')->assertDontSee('Contoh Nikah (Dasar)');
        $this->get('/buat?template=contoh-nikah')->assertNotFound();
        $this->post('/buat', ['template' => 'contoh-nikah', 'slug' => 'baru'])->assertNotFound();
        $this->get('/lama')->assertOk()->assertSee('Budi');
        $this->get('/dashboard/lama/edit')->assertOk();

        $this->patch('/admin/template/contoh-nikah'); // aktifkan lagi
        $this->assertArrayHasKey('contoh-nikah', Templates::available());
        $this->patch('/admin/template/tidak-ada')->assertNotFound();
    }

    // --- RSVP: anti-spam & moderasi ---

    public function test_honeypot_dan_kiriman_ganda_diabaikan(): void
    {
        $inv = $this->inv(User::factory()->create());
        $this->get('/budi-sari')->assertSee('name="website"', false);

        $this->post('/budi-sari/rsvp', ['name' => 'Bot', 'status' => 'hadir', 'website' => 'http://spam'])->assertRedirect('/budi-sari#rsvp');
        $this->assertSame(0, Rsvp::count());

        $data = ['name' => 'Asli', 'status' => 'hadir', 'message' => 'Selamat'];
        $this->post('/budi-sari/rsvp', $data)->assertRedirect('/budi-sari#rsvp');
        $this->post('/budi-sari/rsvp', $data); // sama persis, berturut-turut
        $this->assertSame(1, Rsvp::count());
        $this->post('/budi-sari/rsvp', ['name' => 'Lain', 'status' => 'tidak']);
        $this->assertSame(2, Rsvp::count());
    }

    public function test_batas_kiriman_rsvp_per_ip(): void
    {
        $this->inv(User::factory()->create());
        for ($i = 0; $i < 15; $i++) {
            $this->post('/budi-sari/rsvp', ['name' => "T$i", 'status' => 'hadir'])->assertRedirect();
        }
        $this->post('/budi-sari/rsvp', ['name' => 'Lagi', 'status' => 'hadir'])->assertStatus(429);
        $this->assertSame(15, Rsvp::count());
    }

    public function test_semua_template_punya_honeypot(): void
    {
        foreach (array_keys(Templates::all()) as $id) {
            $this->assertStringContainsString('{{honeypot}}', file_get_contents(resource_path("templates/$id/template.html")), $id);
        }
    }

    public function test_moderasi_sembunyikan_dan_hapus_ucapan(): void
    {
        $u = User::factory()->create();
        $inv = $this->inv($u);
        $a = $inv->rsvps()->create(['name' => 'Ani', 'status' => 'hadir', 'guests' => 2, 'message' => 'Ucapan-Ani']);
        $b = $inv->rsvps()->create(['name' => 'Budi', 'status' => 'hadir', 'guests' => 1, 'message' => 'Ucapan-Budi']);
        $this->get('/budi-sari')->assertSee('Ucapan-Ani')->assertSee('Ucapan-Budi');

        $this->actingAs($u)->patch("/dashboard/budi-sari/rsvp/{$a->id}")->assertRedirect();
        $this->get('/budi-sari')->assertDontSee('Ucapan-Ani')->assertSee('Ucapan-Budi');
        $this->assertSame(2, Rsvp::count()); // RSVP tetap ada, ikut terhitung
        $this->get('/dashboard/budi-sari')->assertSee('Ucapan-Ani')->assertSee('disembunyikan');
        $this->patch("/dashboard/budi-sari/rsvp/{$a->id}");
        $this->get('/budi-sari')->assertSee('Ucapan-Ani');

        $this->delete("/dashboard/budi-sari/rsvp/{$b->id}")->assertRedirect();
        $this->assertSame(1, Rsvp::count());
        // RSVP milik undangan lain tidak bisa disentuh lewat undangan sendiri.
        $lain = $this->inv(User::factory()->create(), 'lain');
        $x = $lain->rsvps()->create(['name' => 'X', 'status' => 'hadir', 'guests' => 1]);
        $this->delete("/dashboard/budi-sari/rsvp/{$x->id}")->assertNotFound();
        $this->assertSame(2, Rsvp::count());
    }

    // --- Header keamanan ---

    public function test_header_keamanan_dan_preview_tetap_bisa_di_iframe_same_origin(): void
    {
        foreach (['/', '/preview/contoh-nikah', '/login'] as $url) {
            $this->get($url)->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
        // Thumbnail beranda = iframe ke /preview pada domain yang sama.
        $this->get('/')->assertSee('<iframe src="' . route('preview', 'contoh-nikah') . '"', false);
        $this->post('/preview/contoh-nikah', [])->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }
}
