<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('plan', 10)->default('gratis'); // gratis|premium
            $t->boolean('is_admin')->default(false);
            $t->timestamp('blocked_at')->nullable(); // terisi = tidak bisa login
        });
        Schema::table('invitations', function (Blueprint $t) {
            // null = undangan lama (dibuat dengan token), belum diklaim
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
        });
        Schema::table('rsvps', function (Blueprint $t) {
            $t->boolean('hidden')->default(false); // ucapan disembunyikan pemilik
        });
        // Hanya template yang dimatikan admin yang punya baris (enabled=false).
        Schema::create('template_settings', function (Blueprint $t) {
            $t->string('template')->primary();
            $t->boolean('enabled')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_settings');
        Schema::table('rsvps', fn (Blueprint $t) => $t->dropColumn('hidden'));
        Schema::table('invitations', function (Blueprint $t) {
            $t->dropConstrainedForeignId('user_id');
        });
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['plan', 'is_admin', 'blocked_at']));
    }
};
