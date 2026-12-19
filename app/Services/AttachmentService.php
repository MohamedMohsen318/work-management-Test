<?php

namespace App\Services;

use App\Enums\MediaType;
use App\Models\Media;
use App\Models\Ticket;
use Illuminate\Http\UploadedFile;

class AttachmentService
{
    /**
     * Every ticket keeps its files in a folder of its own on the media disk, so
     * a ticket's files can be found and moved together.
     */
    public function store(Ticket $ticket, UploadedFile $file): Media
    {
        return $ticket->setMedia($file, MediaType::File, 'tickets/'.$ticket->id);
    }

    /**
     * The media model takes the file with the row, so a delete leaves nothing on
     * the disk.
     */
    public function destroy(Media $media): void
    {
        $media->delete();
    }
}
