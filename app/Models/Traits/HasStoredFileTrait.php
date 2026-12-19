<?php

namespace App\Models\Traits;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;

trait HasStoredFileTrait
{
    /**
     * The disk the files live on, so a test can fake it and a deployment can
     * move it without touching code.
     */
    public static function disk(): string
    {
        return (string) config('media.disk');
    }

    /**
     * A row that is gone must not leave its file behind. A file that is already
     * missing is not an error: the row still has to go.
     */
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
