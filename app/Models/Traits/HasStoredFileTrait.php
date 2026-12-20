<?php

namespace App\Models\Traits;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;

trait HasStoredFileTrait
{
    public static function disk(): string
    {
        return (string) config('media.disk');
    }

    public function deleteFile(): void
    {
        $disk = Storage::disk(self::disk());
        $path = (string) $this->file;

        if ($disk->exists($path)) {
            $disk->delete($path);
        }
    }

    protected static function bootHasStoredFileTrait(): void
    {
        static::deleting(function (Media $media): void {
            $media->deleteFile();
        });
    }
}
