<?php

namespace Tests\Feature\Translations;

use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTranslationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'ar', 'app.fallback_locale' => 'ar']);

        $this->seed(RoleSeeder::class);
        $this->seed(CategorySeeder::class);
    }

    public function test_the_seeder_stores_the_english_name_and_keeps_the_column(): void
    {
        $category = Category::query()->where('name', 'دعم فني')->firstOrFail();

        $this->assertSame('دعم فني', $category->name);
        $this->assertSame('Technical support', $category->translationValue('name', 'en'));
    }

    public function test_the_category_answers_in_the_language_of_the_reader(): void
    {
        $category = Category::query()->where('name', 'دعم فني')->firstOrFail();

        $this->assertSame('دعم فني', $category->translated('name'));

        app()->setLocale('en');

        $this->assertSame('Technical support', $category->translated('name'));
    }

    public function test_the_create_form_offers_the_name_in_the_language_of_the_reader(): void
    {
        $admin = User::factory()->create(['email' => 'admin@work-management.test']);
        $admin->assignRole(Role::ADMIN);

        $this->actingAs($admin)
            ->get('/tickets/create')
            ->assertOk()
            ->assertSee('دعم فني');

        app()->setLocale('en');

        $this->actingAs($admin)
            ->get('/tickets/create')
            ->assertOk()
            ->assertSee('Technical support');
    }
}
