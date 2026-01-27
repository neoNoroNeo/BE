<?php

namespace App\Helpers;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileUploadHelper
{
    /**
     * Upload file baru ke storage
     *
     * @param UploadedFile $file - File yang akan di-upload
     * @param string $folder - Folder tujuan (e.g., 'products')
     * @param string|null $prefix - Prefix untuk nama file (optional)
     * @return string - Path relatif dari file yang di-upload
     */
    public static function upload(UploadedFile $file, string $folder, ?string $prefix = null): string
    {
        // Generate unique filename dengan timestamp + random string
        $timestamp = now()->format('YmdHis');
        $random = Str::random(8);
        $extension = $file->getClientOriginalExtension();

        // Build filename dengan prefix jika ada
        $filename = $prefix
            ? "{$prefix}_{$timestamp}_{$random}.{$extension}"
            : "{$timestamp}_{$random}.{$extension}";

        // Store file di public disk dengan folder tujuan
        $path = $file->storeAs($folder, $filename, 'public');

        return $path; // Return path relatif
    }

    /**
     * Update file (hapus file lama, upload file baru)
     *
     * @param UploadedFile $newFile - File baru yang akan di-upload
     * @param string|null $oldPath - Path relatif dari file lama yang akan dihapus
     * @param string $folder - Folder tujuan
     * @param string|null $prefix - Prefix untuk nama file (optional)
     * @return string - Path relatif dari file baru yang di-upload
     */
    public static function update(UploadedFile $newFile, ?string $oldPath, string $folder, ?string $prefix = null): string
    {
        // Hapus file lama jika ada
        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        // Upload file baru
        return self::upload($newFile, $folder, $prefix);
    }

    /**
     * Hapus file dari storage
     *
     * @param string|null $path - Path relatif dari file yang akan dihapus
     * @return bool - True jika berhasil, false jika gagal
     */
    public static function delete(?string $path): bool
    {
        // Jika path null atau kosong, return false
        if (empty($path)) {
            return false;
        }

        // Hapus file dari public disk
        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->delete($path);
        }

        return false;
    }

    /**
     * Generate public URL dari path file
     *
     * @param string|null $path - Path relatif dari file
     * @return string|null - Public URL atau null jika path kosong
     */
    public static function getUrl(?string $path): ?string
    {
        // Jika path null atau kosong, return null
        if (empty($path)) {
            return null;
        }

        // Generate public URL menggunakan Storage facade
        return Storage::disk('public')->url($path);
    }
}
