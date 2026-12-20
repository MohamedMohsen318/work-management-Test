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

<x-layouts.app title="لوحة التحكم" :breadcrumbs="[['label' => 'نظرة عامة']]">
    @can('viewAny', App\Models\User::class)
        <section class="stats">
            <x-stat-card label="المستخدمون" :value="$counts['users']" hint="كل الحسابات في النظام" />
            <x-stat-card label="الأدوار" :value="$counts['roles']" hint="الصلاحيات المعرّفة" />
            <x-stat-card label="مديرو النظام" :value="$counts['admins']" hint="حسابات كاملة الصلاحية" />
        </section>
    @endcan

    @cannot('viewAny', App\Models\User::class)
        @if ($ticketTotal === 0)
            <section class="panel">
                <h2>أهلًا {{ auth()->user()->name }}</h2>
                <p class="muted">مساحة عملك ستظهر هنا أول ما تبدأ التذاكر والمهام.</p>
            </section>
        @endif
    @endcannot

    <section class="panel">
        <div class="panel-head">
            <h2>التذاكر</h2>
            <div class="panel-actions">
                <a href="{{ route('tickets.index') }}" class="link">كل التذاكر</a>
            </div>
        </div>

        @if ($ticketTotal === 0)
            <x-empty-state
                title="لا توجد تذاكر بعد"
                description="أول ما تُضاف تذاكر، ستجد هنا آخر ما تحرّك عليها. النظام ما زال في بدايته."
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
                            <th>الرقم</th>
                            <th>العنوان</th>
                            <th>الحالة</th>
                            <th>المسؤول</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($latestTickets as $ticket)
                            <tr>
                                <td class="ltr"><a href="{{ route('tickets.show', $ticket) }}" class="ticket-link">#{{ $ticket->number }}</a></td>
                                <td>{{ $ticket->title }}</td>
                                <td><span class="badge {{ $ticket->status }}">{{ TicketStatus::labelFor($ticket->status) }}</span></td>
                                <td>{{ $ticket->assignee?->name ?? 'بدون مسؤول' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.app>
