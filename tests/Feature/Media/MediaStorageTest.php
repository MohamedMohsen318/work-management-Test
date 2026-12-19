<?php

namespace Tests\Feature\Media;

use App\Enums\MediaType;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Media;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaStorageTest extends TestCase
{
    use RefreshDatabase;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(Media::disk());

        $this->ticket = Ticket::create([
            'number' => 1,
            'title' => 'الفاتورة لا تُحفظ عند إضافة خصم',
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::Medium->value,
        ]);
    }

    public function test_the_file_and_the_row_are_stored_together(): void
    {
        $media = $this->ticket->setMedia(
            UploadedFile::fake()->create('invoice.pdf', 40, 'application/pdf'),
            MediaType::File,
            'tickets/1',
        );

        $this->assertSame('invoice.pdf', $media->name);
        $this->assertSame(MediaType::File, $media->type);
        $this->assertSame($this->ticket->id, (int) $media->model_id);
        $this->assertSame($this->ticket->getMorphClass(), $media->model_type);
        $this->assertTrue(Storage::disk(Media::disk())->exists((string) $media->file));
        $this->assertDatabaseHas('media', ['id' => $media->id, 'type' => MediaType::File->value]);
    }

    public function test_a_path_can_be_stored_without_an_upload(): void
    {
        $media = $this->ticket->setMedia('tickets/1/imported.pdf', MediaType::File, 'tickets/1');

        $this->assertSame('tickets/1/imported.pdf', $media->file);
        $this->assertSame('imported.pdf', $media->name);
    }

    public function test_the_first_image_url_points_at_the_download_route(): void
    {
        $this->assertNull($this->ticket->getFirstImageUrl());

        $media = $this->ticket->setMedia(UploadedFile::fake()->image('photo.png'), MediaType::Image, 'tickets/1');

        $this->assertSame(
            route('tickets.attachments.download', ['ticket' => $this->ticket, 'media' => $media]),
            $this->ticket->getFirstImageUrl(),
        );
    }

    public function test_a_file_stored_a_moment_ago_is_the_first_image(): void
    {
        $this->ticket->load('media');

        $this->ticket->setMedia(UploadedFile::fake()->image('photo.png'), MediaType::Image, 'tickets/1');

        $this->assertNotNull($this->ticket->getFirstImageUrl());
    }

    public function test_a_loaded_relation_answers_without_a_query(): void
    {
        $this->ticket->setMedia(UploadedFile::fake()->image('photo.png'), MediaType::Image, 'tickets/1');
        $this->ticket->load('media');

        $queries = 0;

        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        $this->assertNotNull($this->ticket->getFirstImageUrl());
        $this->assertSame(0, $queries);
    }

    public function test_deleting_the_row_removes_the_file(): void
    {
        $media = $this->ticket->setMedia(
            UploadedFile::fake()->create('invoice.pdf', 10, 'application/pdf'),
            MediaType::File,
            'tickets/1',
        );

        $path = (string) $media->file;

        $media->delete();

        $this->assertDatabaseCount('media', 0);
        $this->assertFalse(Storage::disk(Media::disk())->exists($path));
    }

    public function test_deleting_the_owner_removes_its_rows_and_files(): void
    {
        $media = $this->ticket->setMedia(
            UploadedFile::fake()->create('invoice.pdf', 10, 'application/pdf'),
            MediaType::File,
            'tickets/1',
        );

        $path = (string) $media->file;

        $this->ticket->delete();

        $this->assertDatabaseCount('media', 0);
        $this->assertFalse(Storage::disk(Media::disk())->exists($path));
    }

    public function test_deleting_a_row_whose_file_is_already_gone_still_removes_the_row(): void
    {
        $media = $this->ticket->setMedia(
            UploadedFile::fake()->create('invoice.pdf', 10, 'application/pdf'),
            MediaType::File,
            'tickets/1',
        );

        Storage::disk(Media::disk())->delete((string) $media->file);

        $media->delete();

        $this->assertDatabaseCount('media', 0);
    }
}
