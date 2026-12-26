<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Uploads do painel ficam em storage/app/public/{pasta} com nome aleatório
 * e são servidos por /storage (php artisan storage:link).
 */
trait ManagesUploads
{
    protected function storeUpload(UploadedFile $file, string $directory): string
    {
        // hashName() gera nome aleatório; a extensão vem do tipo real (MIME) do arquivo.
        $path = $file->store($directory, 'public');

        return 'storage/'.$path;
    }

    /** Remove apenas arquivos enviados pelo painel (nunca as imagens padrão em public/images). */
    protected function deleteUpload(?string $path): void
    {
        if ($path && str_starts_with($path, 'storage/')) {
            Storage::disk('public')->delete(substr($path, strlen('storage/')));
        }
    }
}
