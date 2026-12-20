@use('App\Enums\TicketStatus')
@use('App\Enums\TicketPriority')

<x-layouts.app :title="__('tickets.index.title')" :breadcrumbs="[['label' => __('tickets.index.title')]]">
    <section class="panel">
        <form method="GET" action="{{ route('tickets.index') }}" class="filters">
            <div class="filter">
                <label for="search">{{ __('tickets.index.search') }}</label>
                <input id="search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('tickets.index.search_placeholder') }}">
            </div>

            <div class="filter">
                <label for="status">{{ __('tickets.index.status') }}</label>
                <select id="status" name="status">
                    <option value="">{{ __('app.all') }}</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter">
                <label for="priority">{{ __('tickets.index.priority') }}</label>
                <select id="priority" name="priority">
                    <option value="">{{ __('app.all') }}</option>
                    @foreach ($priorities as $value => $label)
                        <option value="{{ $value }}" @selected($filters['priority'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            @if (count($assignees) > 0)
                <div class="filter">
                    <label for="assignee">{{ __('tickets.index.assignee') }}</label>
                    <select id="assignee" name="assignee">
                        <option value="">{{ __('app.all') }}</option>
                        @foreach ($assignees as $assignee)
                            <option value="{{ $assignee->id }}" @selected($filters['assignee'] === (string) $assignee->id)>{{ $assignee->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="filter-actions">
                <button type="submit">{{ __('tickets.index.filter') }}</button>
                <a href="{{ route('tickets.index') }}" class="link">{{ __('tickets.index.reset') }}</a>
            </div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>{{ __('tickets.index.heading') }}</h2>
            <div class="panel-actions">
                <span class="muted">{{ trans_choice('tickets.index.count', $tickets->total()) }}</span>
                <a class="button" href="{{ route('tickets.create') }}">{{ __('tickets.index.create') }}</a>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('tickets.index.number') }}</th>
                        <th scope="col">{{ __('tickets.index.title_column') }}</th>
                        <th scope="col">{{ __('tickets.index.status') }}</th>
                        <th scope="col">{{ __('tickets.index.priority') }}</th>
                        <th scope="col">{{ __('tickets.index.assignee') }}</th>
                        <th scope="col">{{ __('tickets.index.due') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tickets as $ticket)
                        <tr>
                            <td class="ltr"><a href="{{ route('tickets.show', $ticket) }}" class="ticket-link">#{{ $ticket->number }}</a></td>
                            <td>{{ $ticket->title }}</td>
                            <td><span class="badge {{ $ticket->status }}">{{ TicketStatus::labelFor($ticket->status) }}</span></td>
                            <td><span class="badge {{ $ticket->priority }}">{{ TicketPriority::labelFor($ticket->priority) }}</span></td>
                            <td>{{ $ticket->assignee?->name ?? __('app.no_assignee') }}</td>
                            <td class="ltr">{{ $ticket->due_date?->format('Y-m-d') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-empty-state :title="__('tickets.index.empty_title')" :description="__('tickets.index.empty_description')" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tickets->hasPages())
            <nav class="pager" aria-label="{{ __('app.pager.label') }}">
                @if ($tickets->onFirstPage())
                    <span class="pager-item disabled">{{ __('app.pager.previous') }}</span>
                @else
                    <a class="pager-item" href="{{ $tickets->previousPageUrl() }}" rel="prev">{{ __('app.pager.previous') }}</a>
                @endif

                <span class="pager-info">{{ __('app.pager.page', ['current' => $tickets->currentPage(), 'last' => $tickets->lastPage()]) }}</span>

                @if ($tickets->hasMorePages())
                    <a class="pager-item" href="{{ $tickets->nextPageUrl() }}" rel="next">{{ __('app.pager.next') }}</a>
                @else
                    <span class="pager-item disabled">{{ __('app.pager.next') }}</span>
                @endif
            </nav>
        @endif
    </section>
</x-layouts.app>
