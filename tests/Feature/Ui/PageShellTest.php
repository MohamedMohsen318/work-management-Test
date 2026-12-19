<?php

namespace Tests\Feature\Ui;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageShellTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->member = User::factory()->create(['name' => 'كريم حسن']);

        $this->member->assignRole(Role::MEMBER);
    }

    public function test_the_layout_loads_the_app_script_with_defer(): void
    {
        $this->actingAs($this->member)->get('/home')
            ->assertSee('js/app.js', false)
            ->assertSee('defer', false);
    }

    public function test_the_create_form_carries_the_once_marker(): void
    {
        $this->actingAs($this->member)->get('/tickets/create')
            ->assertSee('data-once', false)
            ->assertSee('data-saving-label="جارٍ الحفظ…"', false);
    }

    public function test_a_flashed_error_is_shown_with_role_alert(): void
    {
        $this->actingAs($this->member)
            ->withSession(['error' => 'تعذّر حفظ التذكرة.'])
            ->get('/home')
            ->assertSee('role="alert"', false)
            ->assertSee('تعذّر حفظ التذكرة.');
    }
}
