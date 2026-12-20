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

    public function setMedia(UploadedFile|string $file, MediaType|string $type, string $directory): Media
    {
        $disk = Media::disk();
        $name = $file instanceof UploadedFile ? $file->getClientOriginalName() : basename($file);
        $path = $file instanceof UploadedFile ? (string) $file->store($directory, $disk) : $file;

        try {
            $media = DB::transaction(fn (): Media => $this->media()->create([
                'name' => $name,
                'type' => $type instanceof MediaType ? $type : MediaType::from($type),
                'file' => $path,
            ]));

            $this->unsetRelation('media');

            return $media;
        } catch (Throwable $exception) {
            if ($file instanceof UploadedFile) {
                Storage::disk($disk)->delete($path);
            }

            throw $exception;
        }
    }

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
        $media = $this->relationLoaded('media')
            ? $this->media->firstWhere('type', MediaType::Image)
            : $this->media()->where('type', MediaType::Image->value)->first();

        if (! $media instanceof Media) {
            return null;
        }

        return route('tickets.attachments.download', ['ticket' => $this->getKey(), 'media' => $media]);
    }
}
