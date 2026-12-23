<?php

namespace App\Http\Controllers;

use App\Support\Uploads;

/** Melayani file upload tanpa symlink public/storage (cadangan bila `php artisan storage:link` gagal, mis. Windows tanpa hak admin). */
class UploadController extends Controller
{
    public function show(string $file)
    {
        abort_unless(Uploads::isInternal(Uploads::PREFIX . $file), 404);
        $path = storage_path('app/public/uploads/' . $file);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => Uploads::MIME_TYPE[pathinfo($file, PATHINFO_EXTENSION)],
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
