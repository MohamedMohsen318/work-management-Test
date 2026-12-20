<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Comment;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentTest extends TestCase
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

    private function sendComment(string $body): void
    {
        $this->actingAs($this->member)
            ->post('/tickets/'.$this->ticket->id.'/comments', ['body' => $body]);
    }

    public function test_a_comment_is_stored_with_the_name_of_its_author(): void
    {
        $this->actingAs($this->member)
            ->post('/tickets/'.$this->ticket->id.'/comments', ['body' => 'أعدت المحاولة على النسخة الجديدة.'])
            ->assertRedirect(route('tickets.show', ['ticket' => $this->ticket, 'tab' => 'comments', 'comments_page' => 1]));

        $this->assertDatabaseCount('comments', 1);
        $this->assertDatabaseHas('comments', [
            'subject_type' => 'ticket',
            'subject_id' => $this->ticket->id,
            'author_id' => $this->member->id,
            'author_name' => 'كريم حسن',
            'body' => 'أعدت المحاولة على النسخة الجديدة.',
        ]);
    }

    public function test_an_admin_can_comment_on_a_ticket_assigned_to_someone_else(): void
    {
        $this->actingAs($this->admin)
            ->post('/tickets/'.$this->ticket->id.'/comments', ['body' => 'نتابعها غدًا.'])
            ->assertRedirect(route('tickets.show', ['ticket' => $this->ticket, 'tab' => 'comments', 'comments_page' => 1]));

        $this->assertDatabaseHas('comments', [
            'subject_id' => $this->ticket->id,
            'author_name' => 'سامي عبد الله',
            'body' => 'نتابعها غدًا.',
        ]);
    }

    public function test_the_tab_lists_the_comments_oldest_first(): void
    {
        $this->sendComment('التعليق الأول');
        $this->sendComment('التعليق الثاني');

        $this->actingAs($this->member)
            ->get('/tickets/'.$this->ticket->id.'?tab=comments')
            ->assertOk()
            ->assertSeeInOrder(['التعليق الأول', 'التعليق الثاني']);
    }

    public function test_the_page_offers_the_comments_tab_with_its_empty_state(): void
    {
        $this->actingAs($this->member)
            ->get('/tickets/'.$this->ticket->id.'?tab=comments')
            ->assertOk()
            ->assertSee(route('tickets.show', ['ticket' => $this->ticket, 'tab' => 'comments']), false)
            ->assertSee('لا توجد تعليقات بعد')
            ->assertSee('إضافة التعليق');
    }

    public function test_a_member_who_cannot_see_the_ticket_cannot_comment(): void
    {
        $this->actingAs($this->other)
            ->post('/tickets/'.$this->ticket->id.'/comments', ['body' => 'محاولة'])
            ->assertNotFound();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->post('/tickets/'.$this->ticket->id.'/comments', ['body' => 'محاولة'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_a_comment_needs_a_body(): void
    {
        $this->actingAs($this->member)
            ->post('/tickets/'.$this->ticket->id.'/comments', ['body' => '   '])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_a_comment_does_not_write_a_row_into_the_activity_log(): void
    {
        $this->sendComment('تعليق لا يخص النشاط');

        $this->assertDatabaseCount('comments', 1);
        $this->assertDatabaseCount('activities', 0);

        $this->actingAs($this->member)
            ->get('/tickets/'.$this->ticket->id.'?tab=activity')
            ->assertOk()
            ->assertSee('لا يوجد نشاط بعد')
            ->assertDontSee('تعليق لا يخص النشاط');
    }

    public function test_a_new_comment_opens_the_page_that_shows_it(): void
    {
        for ($index = 1; $index <= 15; $index++) {
            $this->sendComment('تعليق رقم '.$index);
        }

        $this->actingAs($this->member)
            ->post('/tickets/'.$this->ticket->id.'/comments', ['body' => 'التعليق السادس عشر'])
            ->assertRedirect(route('tickets.show', ['ticket' => $this->ticket, 'tab' => 'comments', 'comments_page' => 2]));

        $this->actingAs($this->member)
            ->get('/tickets/'.$this->ticket->id.'?tab=comments&comments_page=2')
            ->assertOk()
            ->assertSee('التعليق السادس عشر')
            ->assertDontSee('تعليق رقم 1');
    }

    public function test_a_comment_cannot_be_changed_or_removed(): void
    {
        $this->sendComment('تعليق ثابت');

        $comment = Comment::query()->firstOrFail();

        $this->assertFalse($comment->update(['body' => 'شيء آخر']));
        $this->assertSame('تعليق ثابت', $comment->fresh()?->body);

        $this->assertFalse($comment->delete());
        $this->assertDatabaseCount('comments', 1);
    }
}
