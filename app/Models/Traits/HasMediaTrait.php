<?php

namespace App\Models\Traits;

use App\Enums\MediaType;
use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

trait HasMediaTrait
{
    /**
     * @return MorphMany<Media, $this>
     */
    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'model');
    }

    /**
     * The row and the file land together or not at all. A row without a file is
     * a dead link, and a file without a row is an orphan nothing can find again,
     * so a store that fails after the file is written removes the file before
     * the failure goes on.
     */
    public function setMedia(UploadedFile|string $file, MediaType|string $type, string $directory): Media
    {
        $disk = Media::disk();
        $uploaded = $file instanceof UploadedFile;
        $name = $file instanceof UploadedFile ? $file->getClientOriginalName() : basename($file);
        $path = $file instanceof UploadedFile ? null : $file;

        try {
            return DB::transaction(function () use ($file, $type, $directory, $disk, $name, &$path): Media {
                if ($file instanceof UploadedFile) {
                    $path = (string) $file->store($directory, $disk);
                }

                return $this->media()->create([
                    'name' => $name,
                    'type' => $type instanceof MediaType ? $type : MediaType::from($type),
                    'file' => $path,
                ]);
            });
        } catch (Throwable $exception) {
            if ($uploaded && $path !== null) {
                Storage::disk($disk)->delete($path);
            }

            throw $exception;
        }
    }

    /**
     * The rows of a deleted owner go with it, and each row takes its file with
     * it through the deleting hook on the media model.
     */
    protected static function bootHasMediaTrait(): void
    {
        static::deleting(function ($model): void {
            if (! $model instanceof Model) {
                return;
            }

            Media::query()
                ->where('model_type', $model->getMorphClass())
                ->where('model_id', $model->getKey())
                ->get()
                ->each(function (Media $media): void {
                    $media->delete();
                });
        });
    }

    public function getFirstImageUrl(): ?string
    {
        $media = $this->media->firstWhere('type', MediaType::Image)
            ?? $this->media()->where('type', MediaType::Image->value)->first();

        return $media?->url();
    }
}
