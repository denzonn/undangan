<?php

namespace App\Support;

use App\Models\User;

/**
 * Satu tempat memeriksa "boleh membuat undangan ini?". Pembayaran sungguhan (gateway) belum ada:
 * paket diaktifkan admin secara manual. Nanti gateway cukup mengubah users.plan; aturan batas tetap di sini.
 */
class Paket
{
    /** Alasan penolakan (teks untuk pengguna), atau null bila boleh. */
    public static function cek(User $u, array $meta): ?string
    {
        $p = $u->paket();
        if (!empty($meta['premium']) && $u->paketKey() !== 'premium') {
            return 'Template ini khusus paket Premium.';
        }
        if ($u->invitations()->count() >= $p['maks_undangan']) {
            return "Paket {$p['label']} dibatasi {$p['maks_undangan']} undangan. Hapus undangan lama atau upgrade ke Premium.";
        }

        return null;
    }
}
