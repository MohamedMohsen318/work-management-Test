<?php

namespace Tests\Feature\Ui;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Tests\TestCase;

class BadgeStyleTest extends TestCase
{
    public function test_every_status_and_priority_has_a_badge_rule(): void
    {
        $path = public_path('css/app.css');

        $this->assertFileExists($path);

        $stylesheet = (string) file_get_contents($path);

        foreach ([...TicketStatus::cases(), ...TicketPriority::cases()] as $badge) {
            $this->assertStringContainsString('.badge.'.$badge->value, $stylesheet);
        }
    }
}
