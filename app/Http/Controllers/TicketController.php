<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Http\Requests\CreateTicketRequest;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use App\Support\TicketTransitions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $canFilterByAssignee = $user->canFilterByAssignee();

        $assignable = $canFilterByAssignee ? $this->assignable() : collect();

        $assigneeIds = $assignable->pluck('id')->map(fn (int $id) => (string) $id)->all();

        $filters = [
            'status' => $this->known($request->query('status'), TicketStatus::values()),
            'priority' => $this->known($request->query('priority'), array_keys(Ticket::priorities())),
            'assignee' => $canFilterByAssignee ? $this->known($request->query('assignee'), $assigneeIds) : '',
            'search' => is_string($request->query('search')) ? trim($request->query('search')) : '',
        ];

        $query = Ticket::query()->visibleTo($user)->with('assignee');

        if ($filters['status'] !== '') {
            $query->status($filters['status']);
        }

        if ($filters['priority'] !== '') {
            $query->priority($filters['priority']);
        }

        if ($filters['assignee'] !== '') {
            $query->assignee((int) $filters['assignee']);
        }

        if ($filters['search'] !== '') {
            $query->search($filters['search']);
        }

        $tickets = $query->orderByDesc('number')->paginate(15)->withQueryString();

        return view('tickets.index', [
            'tickets' => $tickets,
            'filters' => $filters,
            'statuses' => TicketStatus::labels(),
            'priorities' => Ticket::priorities(),
            'assignees' => $assignable,
        ]);
    }

    public function show(Request $request, Ticket $ticket): View
    {
        abort_unless(Gate::allows('view', $ticket), 404);

        $ticket->load(['assignee', 'creator', 'category', 'media']);

        // The row already carries the actor's name, so the list needs no relation
        // loaded beside it.
        $activities = $ticket->activities()
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $tabs = [
            'activity' => [
                'label' => 'النشاط',
                'title' => 'لا يوجد نشاط بعد',
                'description' => 'سيظهر هنا كل تغيير على التذكرة: الحالة والأولوية والمسؤول، مع من غيّره ومتى.',
            ],
            'tasks' => [
                'label' => 'المهام',
                'title' => 'لا توجد مهام بعد',
                'description' => 'ستظهر هنا المهام المرتبطة بهذه التذكرة، ولكل مهمة مسؤول وموعد استحقاق وحالة.',
            ],
            'attachments' => [
                'label' => 'المرفقات',
                'title' => 'لا توجد مرفقات بعد',
                'description' => 'ستظهر هنا الملفات والصور المرفقة بهذه التذكرة، مع حجم كل ملف ومن رفعه.',
            ],
        ];

        $requested = $request->query('tab');

        $current = is_string($requested) && array_key_exists($requested, $tabs) ? $requested : 'activity';

        return view('tickets.show', [
            'ticket' => $ticket,
            'tabs' => $tabs,
            'current' => $current,
            'activities' => $activities,
            'moves' => $this->availableMoves($ticket),
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return view('tickets.create', [
            'statuses' => TicketTransitions::creatable(),
            'priorities' => Ticket::priorities(),
            'categories' => Category::query()->orderBy('name')->get(),
            'assignees' => $user->canAssignTickets() ? $this->assignable() : collect(),
            'defaults' => [
                'status' => Ticket::STATUS_OPEN,
                'priority' => Ticket::PRIORITY_MEDIUM,
            ],
        ]);
    }

    public function store(CreateTicketRequest $request, TicketService $service): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $ticket = $service->create($user, $request->validated());

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('status', 'تم إنشاء التذكرة رقم #'.$ticket->number);
    }

    /**
     * The buttons the page offers: the moves the workflow allows from the status
     * the ticket has now, narrowed to the ones this user may make.
     *
     * @return list<array{to: string, label: string, reason: bool}>
     */
    private function availableMoves(Ticket $ticket): array
    {
        $from = TicketStatus::tryFrom((string) $ticket->status);

        if (! $from instanceof TicketStatus) {
            return [];
        }

        $labels = TicketTransitions::labels();
        $moves = [];

        foreach (TicketTransitions::from($from) as $to => $move) {
            if (! Gate::allows('updateStatus', [$ticket, $move])) {
                continue;
            }

            $moves[] = [
                'to' => $to,
                'label' => $labels[$move],
                'reason' => TicketTransitions::requiresReason($move),
            ];
        }

        return $moves;
    }

    /**
     * @param  array<int, string>  $allowed
     */
    private function known(mixed $value, array $allowed): string
    {
        if (! is_string($value) || ! in_array($value, $allowed, true)) {
            return '';
        }

        return $value;
    }

    /**
     * @return Collection<int, User>
     */
    private function assignable(): Collection
    {
        return User::query()->assignable()->orderBy('name')->get();
    }
}
