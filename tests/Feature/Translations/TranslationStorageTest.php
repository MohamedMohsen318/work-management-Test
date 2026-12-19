<?php

namespace Tests\Feature\Translations;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationStorageTest extends TestCase
{
    use RefreshDatabase;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'ar', 'app.fallback_locale' => 'ar']);

        $this->ticket = Ticket::create([
            'number' => 1,
            'title' => 'الفاتورة لا تُحفظ عند إضافة خصم',
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::Medium->value,
        ]);
    }

    public function test_a_translation_is_stored_for_one_locale(): void
    {
        $this->ticket->setTranslation('en', [
            'title' => 'The invoice is not saved when a discount is added',
            'description' => 'It happens on the second save.',
        ]);

        $this->assertDatabaseHas('model_translations', [
            'model_id' => $this->ticket->id,
            'model_type' => $this->ticket->getMorphClass(),
            'locale' => 'en',
        ]);
        $this->assertSame('The invoice is not saved when a discount is added', $this->ticket->translationValue('title', 'en'));
    }

    public function test_storing_the_same_locale_twice_updates_the_one_row(): void
    {
        $this->ticket->setTranslation('en', ['title' => 'First wording']);
        $this->ticket->setTranslation('en', ['title' => 'Second wording']);

        $this->assertDatabaseCount('model_translations', 1);
        $this->assertSame('Second wording', $this->ticket->translationValue('title', 'en'));
    }

    public function test_the_unique_key_refuses_a_second_row_for_the_same_locale(): void
    {
        $this->ticket->setTranslation('en', ['title' => 'First wording']);

        $this->expectException(QueryException::class);

        $this->ticket->translations()->create([
            'locale' => 'en',
            'content' => ['title' => 'A second row'],
        ]);
    }

    public function test_the_base_column_is_not_shadowed(): void
    {
        $this->ticket->setTranslation('en', ['title' => 'The invoice is not saved']);

        $this->assertSame('الفاتورة لا تُحفظ عند إضافة خصم', $this->ticket->title);
        $this->assertSame('The invoice is not saved', $this->ticket->translated('title', 'en'));
        $this->assertSame('الفاتورة لا تُحفظ عند إضافة خصم', $this->ticket->translated('title', 'ar'));
    }

    public function test_the_configured_fallback_stands_behind_the_current_locale(): void
    {
        $this->ticket->setTranslation('en', ['title' => 'The invoice is not saved']);

        config(['app.fallback_locale' => 'en']);
        app()->setLocale('fr');

        $this->assertSame('The invoice is not saved', $this->ticket->translated('title'));

        config(['app.fallback_locale' => 'ar']);
        app()->setLocale('ar');

        $this->assertSame('الفاتورة لا تُحفظ عند إضافة خصم', $this->ticket->translated('title'));
    }

    public function test_a_reader_without_a_translation_gets_the_column(): void
    {
        $this->ticket->setTranslation('en', ['title' => 'The invoice is not saved']);

        app()->setLocale('fr');

        $this->assertSame('الفاتورة لا تُحفظ عند إضافة خصم', $this->ticket->translated('title'));
    }

    public function test_a_field_the_locale_does_not_carry_falls_back_to_the_column(): void
    {
        $this->ticket->setTranslation('en', ['description' => 'Only a description was translated']);

        $this->assertSame('الفاتورة لا تُحفظ عند إضافة خصم', $this->ticket->translated('title', 'en'));
    }
}
