<?php

namespace Tests\Unit;

use App\Enums\MediaType;
use App\Models\Media;
use Tests\TestCase;

class MediaTest extends TestCase
{
    public function test_the_owner_columns_are_not_fillable(): void
    {
        $this->assertSame(['name', 'type', 'file'], (new Media)->getFillable());
    }

    public function test_the_type_is_cast_to_the_enum(): void
    {
        $media = new Media(['type' => MediaType::Image->value]);

        $this->assertSame(MediaType::Image, $media->type);
    }

    public function test_the_disk_comes_from_the_configuration(): void
    {
        config(['media.disk' => 'attachments']);

        $this->assertSame('attachments', Media::disk());
    }
}
