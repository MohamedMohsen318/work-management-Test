<?php

namespace Tests\Feature\Tickets;

use App\Enums\MediaType;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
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
        Storage::fake('public');

        $this->ticket = Ticket::create([
            'number' => 1,
            'title' => 'الفاتورة لا تُحفظ عند إضافة خصم',
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::High->value,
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

    public function test_a_member_who_cannot_see_the_ticket_gets_404_before_the_body_is_validated(): void
    {
        $this->actingAs($this->other)
            ->post(route('tickets.attachments.store', $this->ticket), [])
            ->assertNotFound();

        $this->assertDatabaseCount('media', 0);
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

    public function test_an_attachment_is_deleted_with_its_file(): void
    {
        $this->upload($this->admin);

        $media = Media::query()->firstOrFail();
        $path = (string) $media->file;

        $this->actingAs($this->admin)
            ->delete(route('tickets.attachments.destroy', ['ticket' => $this->ticket, 'media' => $media]))
            ->assertRedirect(route('tickets.show', ['ticket' => $this->ticket, 'tab' => 'attachments']));

        $this->assertDatabaseCount('media', 0);
        $this->assertFalse(Storage::disk(Media::disk())->exists($path));
    }

    public function test_the_assignee_downloads_a_file_through_the_ticket_route(): void
    {
        $this->upload($this->admin);

        $media = Media::query()->firstOrFail();

        $this->actingAs($this->member)
            ->get(route('tickets.attachments.download', ['ticket' => $this->ticket, 'media' => $media]))
            ->assertOk()
            ->assertDownload('invoice.pdf');
    }

    public function test_a_member_who_cannot_see_the_ticket_cannot_download_its_file(): void
    {
        $this->upload($this->admin);

        $media = Media::query()->firstOrFail();

        $this->actingAs($this->other)
            ->get(route('tickets.attachments.download', ['ticket' => $this->ticket, 'media' => $media]))
            ->assertNotFound();
    }

    public function test_a_guest_is_sent_to_the_login_page_when_downloading(): void
    {
        $media = $this->ticket->setMedia(
            UploadedFile::fake()->create('invoice.pdf', 4, 'application/pdf'),
            MediaType::File,
            'tickets/1',
        );

        $this->get(route('tickets.attachments.download', ['ticket' => $this->ticket, 'media' => $media]))
            ->assertRedirect(route('login'));
    }

    public function test_a_file_of_another_ticket_cannot_be_downloaded_through_this_ticket(): void
    {
        $other = Ticket::create([
            'number' => 2,
            'title' => 'تذكرة أخرى',
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::Medium->value,
            'assignee_id' => $this->member->id,
            'created_by' => $this->admin->id,
        ]);

        $media = $other->setMedia(
            UploadedFile::fake()->create('other.pdf', 4, 'application/pdf'),
            MediaType::File,
            'tickets/2',
        );

        $this->actingAs($this->member)
            ->get(route('tickets.attachments.download', ['ticket' => $this->ticket, 'media' => $media]))
            ->assertNotFound();
    }

    public function test_a_stored_file_is_not_on_the_public_disk_and_its_old_path_serves_nothing(): void
    {
        $this->upload($this->admin);

        $media = Media::query()->firstOrFail();
        $path = (string) $media->file;

        $this->assertTrue(Storage::disk(Media::disk())->exists($path));
        $this->assertFalse(Storage::disk('public')->exists($path));
        $this->assertSame([], Storage::disk('public')->allFiles());

        // No route serves a stored file by path, so the old public address
        // cannot hand one out, whatever status the application answers with.
        $this->assertNotSame(200, $this->get('/storage/'.$path)->getStatusCode());
    }

    public function test_a_member_who_is_not_the_assignee_cannot_delete(): void
    {
        $this->upload($this->admin);

        $media = Media::query()->firstOrFail();

        $this->actingAs($this->other)
            ->delete(route('tickets.attachments.destroy', ['ticket' => $this->ticket, 'media' => $media]))
            ->assertNotFound();

        $this->assertDatabaseCount('media', 1);
    }

    public function test_a_file_of_another_ticket_cannot_be_deleted_through_this_ticket(): void
    {
        $other = Ticket::create([
            'number' => 2,
            'title' => 'تذكرة أخرى',
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::Medium->value,
            'assignee_id' => $this->member->id,
            'created_by' => $this->admin->id,
        ]);

        $media = $other->setMedia(
            UploadedFile::fake()->create('other.pdf', 4, 'application/pdf'),
            MediaType::File,
            'tickets/2',
        );

        $this->actingAs($this->admin)
            ->delete(route('tickets.attachments.destroy', ['ticket' => $this->ticket, 'media' => $media]))
            ->assertNotFound();

        $this->assertDatabaseCount('media', 1);
    }

    public function test_the_page_shows_a_delete_action_for_each_file(): void
    {
        $this->upload($this->admin);

        $media = Media::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('tickets.show', ['ticket' => $this->ticket, 'tab' => 'attachments']))
            ->assertOk()
            ->assertSee(route('tickets.attachments.destroy', ['ticket' => $this->ticket, 'media' => $media]), false);
    }
}
