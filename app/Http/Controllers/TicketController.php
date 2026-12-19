<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateTicketRequest;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $filters = [
            'status' => $this->known($request->query('status'), array_keys(Ticket::statuses())),
            'priority' => $this->known($request->query('priority'), array_keys(Ticket::priorities())),
            'assignee' => $this->known($request->query('assignee'), $this->assigneeIds()),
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

        $tickets = $query->orderBy('number')->paginate(15)->withQueryString();

        return view('tickets.index', [
            'tickets' => $tickets,
            'filters' => $filters,
            'statuses' => Ticket::statuses(),
            'priorities' => Ticket::priorities(),
            'assignees' => $user->canSeeAllTickets() ? $this->assignees() : [],
        ]);
    }

    public function show(Request $request, Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);

        $ticket->load(['assignee', 'creator', 'category']);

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
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return view('tickets.create', [
            'statuses' => Ticket::statuses(),
            'priorities' => Ticket::priorities(),
            'categories' => Category::query()->orderBy('name')->get(),
            'assignees' => $user->canSeeAllTickets() ? $this->assignees() : [],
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
     * @return array<int, string>
     */
    private function assigneeIds(): array
    {
        return User::query()
            ->whereHas('roles')
            ->orderBy('name')
            ->pluck('id')
            ->map(fn (int $id) => (string) $id)
            ->all();
    }

    /**
     * @return array<int, User>
     */
    private function assignees(): array
    {
        return User::query()
            ->whereHas('roles')
            ->orderBy('name')
            ->get()
            ->all();
    }
}
