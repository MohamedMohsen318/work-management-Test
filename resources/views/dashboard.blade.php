@use('App\Enums\TicketStatus')
@use('App\Models\Role')
@use('App\Models\Ticket')
@use('App\Models\User')
@use('Illuminate\Support\Facades\DB')

@php
    $user = auth()->user();

    $byStatus = Ticket::query()
        ->visibleTo($user)
        ->select('status', DB::raw('count(*) as total'))
        ->groupBy('status')
        ->pluck('total', 'status');

    $statusCounts = [];

    foreach (TicketStatus::labels() as $status => $label) {
        $statusCounts[$status] = [
            'label' => $label,
            'count' => (int) ($byStatus[$status] ?? 0),
        ];
    }

    $ticketTotal = array_sum(array_column($statusCounts, 'count'));

    $counts = $user->can('viewAny', User::class) ? [
        'users' => User::query()->count(),
        'roles' => Role::query()->count(),
        'admins' => User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', Role::ADMIN))
            ->count(),
    ] : null;

    $latestTickets = $ticketTotal === 0 ? collect() : Ticket::query()
        ->visibleTo($user)
        ->with('assignee')
        ->orderByDesc('number')
        ->limit(5)
        ->get();
@endphp

<x-layouts.app :title="__('dashboard.title')" :breadcrumbs="[['label' => __('dashboard.overview')]]">
    @can('viewAny', App\Models\User::class)
        <section class="stats">
            <x-stat-card :label="__('dashboard.users')" :value="$counts['users']" :hint="__('dashboard.users_hint')" />
            <x-stat-card :label="__('dashboard.roles')" :value="$counts['roles']" :hint="__('dashboard.roles_hint')" />
            <x-stat-card :label="__('dashboard.admins')" :value="$counts['admins']" :hint="__('dashboard.admins_hint')" />
        </section>
    @endcan

    @cannot('viewAny', App\Models\User::class)
        @if ($ticketTotal === 0)
            <section class="panel">
                <h2>{{ __('dashboard.welcome', ['name' => auth()->user()->name]) }}</h2>
                <p class="muted">{{ __('dashboard.workspace') }}</p>
            </section>
        @endif
    @endcannot

    <section class="panel">
        <div class="panel-head">
            <h2>{{ __('dashboard.tickets') }}</h2>
            <div class="panel-actions">
                <a href="{{ route('tickets.index') }}" class="link">{{ __('dashboard.all_tickets') }}</a>
            </div>
        </div>

        @if ($ticketTotal === 0)
            <x-empty-state
                :title="__('dashboard.empty_title')"
                :description="__('dashboard.empty_description')"
            />
        @else
            <section class="stats">
                @foreach ($statusCounts as $row)
                    <x-stat-card :label="$row['label']" :value="$row['count']" />
                @endforeach
            </section>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('dashboard.number') }}</th>
                            <th>{{ __('dashboard.title_column') }}</th>
                            <th>{{ __('dashboard.status') }}</th>
                            <th>{{ __('dashboard.assignee') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($latestTickets as $ticket)
                            <tr>
                                <td class="ltr"><a href="{{ route('tickets.show', $ticket) }}" class="ticket-link">#{{ $ticket->number }}</a></td>
                                <td>{{ $ticket->title }}</td>
                                <td><span class="badge {{ $ticket->status }}">{{ TicketStatus::labelFor($ticket->status) }}</span></td>
                                <td>{{ $ticket->assignee?->name ?? __('app.no_assignee') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.app>
