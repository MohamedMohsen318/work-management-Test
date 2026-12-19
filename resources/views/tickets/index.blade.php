@use('App\Enums\TicketStatus')
@use('App\Enums\TicketPriority')

<x-layouts.app title="التذاكر" :breadcrumbs="[['label' => 'التذاكر']]">
    <section class="panel">
        <form method="GET" action="{{ route('tickets.index') }}" class="filters">
            <div class="filter">
                <label for="search">بحث</label>
                <input id="search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="رقم التذكرة أو العنوان">
            </div>

            <div class="filter">
                <label for="status">الحالة</label>
                <select id="status" name="status">
                    <option value="">الكل</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter">
                <label for="priority">الأولوية</label>
                <select id="priority" name="priority">
                    <option value="">الكل</option>
                    @foreach ($priorities as $value => $label)
                        <option value="{{ $value }}" @selected($filters['priority'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            @if (count($assignees) > 0)
                <div class="filter">
                    <label for="assignee">المسؤول</label>
                    <select id="assignee" name="assignee">
                        <option value="">الكل</option>
                        @foreach ($assignees as $assignee)
                            <option value="{{ $assignee->id }}" @selected($filters['assignee'] === (string) $assignee->id)>{{ $assignee->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="filter-actions">
                <button type="submit">تصفية</button>
                <a href="{{ route('tickets.index') }}" class="link">إعادة الضبط</a>
            </div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>كل التذاكر</h2>
            <div class="panel-actions">
                <span class="muted">{{ $tickets->total() }} تذكرة</span>
                <a class="button" href="{{ route('tickets.create') }}">تذكرة جديدة</a>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">الرقم</th>
                        <th scope="col">العنوان</th>
                        <th scope="col">الحالة</th>
                        <th scope="col">الأولوية</th>
                        <th scope="col">المسؤول</th>
                        <th scope="col">الاستحقاق</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tickets as $ticket)
                        <tr>
                            <td class="ltr"><a href="{{ route('tickets.show', $ticket) }}" class="ticket-link">#{{ $ticket->number }}</a></td>
                            <td>{{ $ticket->title }}</td>
                            <td><span class="badge {{ $ticket->status }}">{{ TicketStatus::labelFor($ticket->status) }}</span></td>
                            <td><span class="badge {{ $ticket->priority }}">{{ TicketPriority::labelFor($ticket->priority) }}</span></td>
                            <td>{{ $ticket->assignee?->name ?? 'بدون مسؤول' }}</td>
                            <td class="ltr">{{ $ticket->due_date?->format('Y-m-d') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-empty-state title="لا توجد تذاكر مطابقة" description="جرّب تغيير التصفية أو إعادة الضبط." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tickets->hasPages())
            <nav class="pager" aria-label="ترقيم الصفحات">
                @if ($tickets->onFirstPage())
                    <span class="pager-item disabled">السابق</span>
                @else
                    <a class="pager-item" href="{{ $tickets->previousPageUrl() }}" rel="prev">السابق</a>
                @endif

                <span class="pager-info">صفحة {{ $tickets->currentPage() }} من {{ $tickets->lastPage() }}</span>

                @if ($tickets->hasMorePages())
                    <a class="pager-item" href="{{ $tickets->nextPageUrl() }}" rel="next">التالي</a>
                @else
                    <span class="pager-item disabled">التالي</span>
                @endif
            </nav>
        @endif
    </section>
</x-layouts.app>
