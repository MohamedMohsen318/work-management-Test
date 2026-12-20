<?php

namespace App\Services;

use App\Enums\MediaType;
use App\Models\Media;
use App\Models\Ticket;
use Illuminate\Http\UploadedFile;

class AttachmentService
{
    public function store(Ticket $ticket, UploadedFile $file): Media
    {
        return $ticket->setMedia($file, MediaType::File, 'tickets/'.$ticket->id);
    }

    public function destroy(Media $media): void
    {
        $media->delete();
    }
}
