<?php

namespace Tests\Feature\Roles;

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
use Tests\TestCase;

class RoleEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $member;

    private User $noRole;

    private Ticket $theirs;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        Storage::fake(Media::disk());

        $this->admin = $this->userWithRole(Role::ADMIN, 'admin@work-management.test');
        $this->manager = $this->userWithRole(Role::PROJECT_MANAGER, 'manager@work-management.test');
        $this->member = $this->userWithRole(Role::MEMBER, 'member@work-management.test');

        $this->noRole = User::factory()->create([
            'name' => 'بلا دور',
            'email' => 'norole@work-management.test',
        ]);

        $this->theirs = $this->ticket(1, 'تذكرة بلا دور', $this->noRole->id);
    }

    private function userWithRole(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);

        $user->assignRole($role);

        return $user;
    }

    private function ticket(int $number, string $title, ?int $assigneeId): Ticket
    {
        return Ticket::create([
            'number' => $number,
            'title' => $title,
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::Medium->value,
            'assignee_id' => $assigneeId,
            'created_by' => $this->admin->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'title' => 'تذكرة جديدة',
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::Medium->value,
        ];
    }

    public function test_a_user_without_a_role_cannot_open_the_ticket_list(): void
    {
        $this->actingAs($this->noRole)->get('/tickets')->assertForbidden();
    }

    public function test_a_user_without_a_role_cannot_open_the_create_form(): void
    {
        $this->actingAs($this->noRole)->get('/tickets/create')->assertForbidden();
    }

    public function test_a_user_without_a_role_cannot_create_a_ticket(): void
    {
        $this->actingAs($this->noRole)->post('/tickets', $this->payload())->assertForbidden();

        $this->assertDatabaseCount('tickets', 1);
    }

    public function test_a_user_without_a_role_gets_404_for_a_ticket_that_names_them(): void
    {
        $this->actingAs($this->noRole)
            ->get(route('tickets.show', $this->theirs))
            ->assertNotFound();
    }

    public function test_a_user_without_a_role_gets_404_for_an_attachment_on_that_ticket(): void
    {
        $media = $this->theirs->setMedia(
            UploadedFile::fake()->create('invoice.pdf', 4, 'application/pdf'),
            MediaType::File,
            'tickets/1',
        );

        $this->actingAs($this->noRole)
            ->get(route('tickets.attachments.download', ['ticket' => $this->theirs, 'media' => $media]))
            ->assertNotFound();
    }

    public function test_the_dashboard_shows_a_user_without_a_role_no_ticket_data(): void
    {
        $this->actingAs($this->noRole)
            ->get('/home')
            ->assertOk()
            ->assertDontSee('تذكرة بلا دور');
    }

    public function test_a_user_with_two_roles_sees_every_ticket_and_reaches_the_admin_pages(): void
    {
        $both = User::factory()->create(['email' => 'both@work-management.test']);

        $both->assignRole(Role::MEMBER);
        $both->assignRole(Role::ADMIN);

        $this->ticket(2, 'تذكرة عضو آخر', $this->member->id);

        $this->actingAs($both)
            ->get('/tickets')
            ->assertOk()
            ->assertSee('تذكرة عضو آخر');

        $this->actingAs($both)->get('/admin/users')->assertOk();
    }

    public function test_a_member_opening_a_ticket_with_no_assignee_gets_404(): void
    {
        $unassigned = $this->ticket(3, 'تذكرة بلا مسؤول', null);

        $this->actingAs($this->member)
            ->get(route('tickets.show', $unassigned))
            ->assertNotFound();
    }

    public function test_a_guest_is_redirected_to_login_on_the_ticket_pages(): void
    {
        $media = $this->theirs->setMedia(
            UploadedFile::fake()->create('invoice.pdf', 4, 'application/pdf'),
            MediaType::File,
            'tickets/1',
        );

        $this->get('/tickets/create')->assertRedirect(route('login'));

        $this->post('/tickets', $this->payload())->assertRedirect(route('login'));

        $this->post(route('tickets.attachments.store', $this->theirs))->assertRedirect(route('login'));

        $this->get(route('tickets.attachments.download', ['ticket' => $this->theirs, 'media' => $media]))
            ->assertRedirect(route('login'));
    }
}
