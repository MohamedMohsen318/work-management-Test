<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Requests\CreateTicketRequest;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use App\Support\TaskStates;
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
            'priority' => $this->known($request->query('priority'), array_keys(TicketPriority::labels())),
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
            'priorities' => TicketPriority::labels(),
            'assignees' => $assignable,
        ]);
    }

    public function show(Request $request, Ticket $ticket): View
    {
        abort_unless(Gate::allows('view', $ticket), 404);

        $ticket->load(['assignee', 'creator', 'category', 'media']);

        $tabs = [
            'activity' => [
                'label' => __('tickets.tabs.activity.label'),
                'title' => __('tickets.tabs.activity.title'),
                'description' => __('tickets.tabs.activity.description'),
            ],
            'tasks' => [
                'label' => __('tickets.tabs.tasks.label'),
                'title' => __('tickets.tabs.tasks.title'),
                'description' => __('tickets.tabs.tasks.description'),
            ],
            'attachments' => [
                'label' => __('tickets.tabs.attachments.label'),
                'title' => __('tickets.tabs.attachments.title'),
                'description' => __('tickets.tabs.attachments.description'),
            ],
            'comments' => [
                'label' => __('tickets.tabs.comments.label'),
                'title' => __('tickets.tabs.comments.title'),
                'description' => __('tickets.tabs.comments.description'),
            ],
        ];

        $requested = $request->query('tab');

        $current = is_string($requested) && array_key_exists($requested, $tabs) ? $requested : 'activity';

        $activities = $current === 'activity'
            ? $ticket->activities()->orderByDesc('id')->paginate(15)->withQueryString()
            : null;

        $comments = $current === 'comments'
            ? $ticket->comments()->orderBy('id')->paginate(Ticket::COMMENTS_PER_PAGE, ['*'], 'comments_page')->withQueryString()
            : null;

        $tasks = null;
        $progress = null;
        $taskAssignees = collect();

        if ($current === 'tasks') {
            $tasks = $ticket->tasks()->with('assignee')->orderBy('id')->get();

            $ticket->setRelation('tasks', $tasks);

            $progress = $ticket->taskProgress();

            $user = $request->user();

            $taskAssignees = $user instanceof User && $user->canAssignTickets() ? $this->assignable() : collect();
        }

        return view('tickets.show', [
            'ticket' => $ticket,
            'tabs' => $tabs,
            'current' => $current,
            'activities' => $activities,
            'comments' => $comments,
            'tasks' => $tasks,
            'progress' => $progress,
            'taskAssignees' => $taskAssignees,
            'taskStatuses' => TaskStates::creatable(),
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
            'priorities' => TicketPriority::labels(),
            'categories' => Category::query()->orderBy('name')->get(),
            'assignees' => $user->canAssignTickets() ? $this->assignable() : collect(),
            'defaults' => [
                'status' => TicketStatus::Open->value,
                'priority' => TicketPriority::Medium->value,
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
            ->with('status', __('tickets.flash.created', ['number' => $ticket->number]));
    }

    private function availableMoves(Ticket $ticket): array
    {
        $labels = TicketTransitions::labels();
        $moves = [];

        foreach (TicketTransitions::from((string) $ticket->status) as $to => $move) {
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

    private function known(mixed $value, array $allowed): string
    {
        if (! is_string($value) || ! in_array($value, $allowed, true)) {
            return '';
        }

        return $value;
    }

    private function assignable(): Collection
    {
        return User::query()->assignable()->orderBy('name')->get();
    }
}
