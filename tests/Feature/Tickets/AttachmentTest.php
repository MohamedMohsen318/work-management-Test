<?php

namespace Tests\Feature\Tickets;

use App\Enums\MediaType;
use App\Models\Media;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AttachmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private User $other;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = $this->userWithRole(Role::ADMIN, 'سامي عبد الله', 'admin@work-management.test');
        $this->member = $this->userWithRole(Role::MEMBER, 'كريم حسن', 'member@work-management.test');
        $this->other = $this->userWithRole(Role::MEMBER, 'هدى سليم', 'other@work-management.test');

        Storage::fake(Media::disk());

        $this->ticket = Ticket::create([
            'number' => 1,
            'title' => 'الفاتورة لا تُحفظ عند إضافة خصم',
            'status' => Ticket::STATUS_OPEN,
            'priority' => Ticket::PRIORITY_HIGH,
            'assignee_id' => $this->member->id,
            'created_by' => $this->admin->id,
        ]);
    }

    private function userWithRole(string $role, string $name, string $email): User
    {
        $user = User::factory()->create(['name' => $name, 'email' => $email]);

        $user->assignRole($role);

        return $user;
    }

    private function upload(User $user, string $name = 'invoice.pdf'): TestResponse
    {
        return $this->actingAs($user)->post(route('tickets.attachments.store', $this->ticket), [
            'file' => UploadedFile::fake()->create($name, 40, 'application/pdf'),
        ]);
    }

    public function test_an_admin_uploads_a_file_and_the_page_lists_it(): void
    {
        $this->upload($this->admin)
            ->assertRedirect(route('tickets.show', ['ticket' => $this->ticket, 'tab' => 'attachments']));

        $media = Media::query()->firstOrFail();

        $this->assertSame('invoice.pdf', $media->name);
        $this->assertSame(MediaType::File, $media->type);
        $this->assertSame($this->ticket->id, (int) $media->model_id);
        $this->assertTrue(Storage::disk(Media::disk())->exists((string) $media->file));

        $this->actingAs($this->admin)
            ->get(route('tickets.show', ['ticket' => $this->ticket, 'tab' => 'attachments']))
            ->assertOk()
            ->assertSee('invoice.pdf')
            ->assertDontSee('لا توجد مرفقات بعد');
    }

    public function test_the_assignee_uploads_a_file(): void
    {
        $this->upload($this->member)->assertRedirect();

        $this->assertDatabaseCount('media', 1);
    }

    public function test_a_member_who_is_not_the_assignee_cannot_upload(): void
    {
        $this->upload($this->other)->assertNotFound();

        $this->assertDatabaseCount('media', 0);
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->post(route('tickets.attachments.store', $this->ticket), [])->assertRedirect(route('login'));
    }

    public function test_a_file_is_required(): void
    {
        $this->actingAs($this->admin)
            ->post(route('tickets.attachments.store', $this->ticket), [])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('media', 0);
    }

    public function test_a_file_type_outside_the_list_is_refused(): void
    {
        $this->actingAs($this->admin)
            ->post(route('tickets.attachments.store', $this->ticket), [
                'file' => UploadedFile::fake()->create('script.php', 4, 'text/x-php'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('media', 0);
    }

    public function test_the_tab_shows_the_empty_state_while_there_are_no_files(): void
    {
        $this->actingAs($this->admin)
            ->get(route('tickets.show', ['ticket' => $this->ticket, 'tab' => 'attachments']))
            ->assertOk()
            ->assertSee('لا توجد مرفقات بعد')
            ->assertSee('رفع الملف');
    }
}
