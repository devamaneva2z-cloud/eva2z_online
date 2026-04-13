<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VaultStorageService
{
    /**
     * Store encrypted file like a normal upload (LOCAL DISK)
     */
    public function store($userId, $file)
    {
        // Same as normal Laravel upload, but encrypted file
        $path = $file->storeAs(
            "vault/user_{$userId}",
            Str::uuid() . '.enc',
            'local'
        );

        return $path;
    }

    /**
     * Get absolute path for download
     */
    public function getAbsolutePath($path)
    {
        return storage_path('app/' . $path);
    }
}
