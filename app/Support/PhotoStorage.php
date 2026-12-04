<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PhotoStorage
{
    /** Aturan validasi yang sama dipakai di semua tempat unggah foto. */
    public const RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=200,min_height=200'];

    public const MESSAGES = [
        'photo.required' => 'Foto wajib diunggah.',
        'photo.image' => 'File foto harus berupa gambar.',
        'photo.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
        'photo.max' => 'Ukuran foto maksimal 2 MB.',
        'photo.dimensions' => 'Foto minimal berukuran 200 x 200 piksel.',
    ];

    public static function store(UploadedFile $file, string $folder): string
    {
        return $file->store('photos/'.$folder, 'public');
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
