<?php

namespace Tests\Feature\Localization;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScreenLocaleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = User::factory()->create(['name' => 'Sami Abdallah']);

        $this->admin->assignRole(Role::ADMIN);

        $this->ticket = Ticket::create([
            'number' => 1,
            'title' => 'Ticket one',
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::High->value,
            'assignee_id' => $this->admin->id,
            'created_by' => $this->admin->id,
        ]);
    }

    private function screens(): array
    {
        $ticket = '/tickets/'.$this->ticket->id;

        return [
            'dashboard' => '/home',
            'tickets' => '/tickets',
            'create' => '/tickets/create',
            'activity' => $ticket,
            'tasks' => $ticket.'?tab=tasks',
            'attachments' => $ticket.'?tab=attachments',
            'comments' => $ticket.'?tab=comments',
            'users' => '/admin/users',
        ];
    }

    public function test_every_screen_reads_in_arabic(): void
    {
        $expected = [
            'dashboard' => ['لوحة التحكم', 'المستخدمون', 'الأدوار'],
            'tickets' => ['التذاكر', 'كل التذاكر', 'تذكرة جديدة', 'المسؤول', 'الاستحقاق'],
            'create' => ['تذكرة جديدة', 'الرقم يتولد تلقائيًا', 'الوصف بالإنجليزية', 'حفظ'],
            'activity' => ['النشاط', 'المهام', 'المرفقات', 'التعليقات', 'لا يوجد نشاط بعد', 'رجوع إلى القائمة'],
            'tasks' => ['لا توجد مهام بعد', 'إضافة المهمة', 'مهمة جديدة'],
            'attachments' => ['لا توجد مرفقات بعد', 'رفع الملف', 'ملف جديد'],
            'comments' => ['لا توجد تعليقات بعد', 'إضافة التعليق', 'تعليق جديد'],
            'users' => ['المستخدمون', 'كل الحسابات', 'الصلاحية', 'البريد الإلكتروني', 'مدير النظام'],
        ];

        foreach ($this->screens() as $name => $url) {
            $response = $this->actingAs($this->admin)->withSession(['locale' => 'ar'])->get($url);

            $response->assertOk();
            $response->assertSee('lang="ar"', false);
            $response->assertSee('dir="rtl"', false);

            foreach ($expected[$name] as $text) {
                $response->assertSee($text);
            }
        }
    }

    public function test_every_screen_reads_in_english(): void
    {
        $expected = [
            'dashboard' => ['Dashboard', 'Users', 'Roles', 'Administrators'],
            'tickets' => ['Tickets', 'All tickets', 'New ticket', 'Assignee', 'Due'],
            'create' => ['New ticket', 'The number is generated automatically', 'Description in English', 'Save'],
            'activity' => ['Activity', 'Tasks', 'Attachments', 'Comments', 'No activity yet', 'Back to the list'],
            'tasks' => ['No tasks yet', 'Add task', 'New task'],
            'attachments' => ['No attachments yet', 'Upload file', 'New file'],
            'comments' => ['No comments yet', 'Add comment', 'New comment'],
            'users' => ['Users', 'Every account', 'Role', 'Email', 'Administrator'],
        ];

        foreach ($this->screens() as $name => $url) {
            $response = $this->actingAs($this->admin)->withSession(['locale' => 'en'])->get($url);

            $response->assertOk();
            $response->assertSee('lang="en"', false);
            $response->assertSee('dir="ltr"', false);

            foreach ($expected[$name] as $text) {
                $response->assertSee($text);
            }
        }
    }

    public function test_the_login_page_follows_the_locale(): void
    {
        $this->withSession(['locale' => 'en'])->get('/login')
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Log in')
            ->assertSee('Remember me on this device');

        $this->withSession(['locale' => 'ar'])->get('/login')
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('تسجيل الدخول')
            ->assertSee('تذكرني على هذا الجهاز');
    }

    public function test_the_switch_stores_the_language_on_the_user(): void
    {
        $this->actingAs($this->admin)
            ->post('/locale', ['locale' => 'en'])
            ->assertRedirect();

        $this->assertSame('en', $this->admin->fresh()?->locale);

        $this->actingAs($this->admin)->get('/home')
            ->assertOk()
            ->assertSee('dir="ltr"', false)
            ->assertSee('Dashboard');
    }

    public function test_the_session_carries_the_language_for_a_guest(): void
    {
        $this->post('/locale', ['locale' => 'en'])->assertRedirect();

        $this->get('/login')
            ->assertOk()
            ->assertSee('dir="ltr"', false);
    }

    public function test_an_unknown_language_is_refused(): void
    {
        $this->actingAs($this->admin)
            ->post('/locale', ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');

        $this->assertNull($this->admin->fresh()?->locale);
    }
}
