@use('App\Enums\TaskStatus')
@use('App\Enums\TicketStatus')
@use('App\Enums\TicketPriority')
@use('App\Support\TaskStates')

<x-layouts.app :title="__('tickets.show.title', ['number' => $ticket->number])" :breadcrumbs="[['label' => __('tickets.index.title'), 'url' => route('tickets.index')], ['label' => __('tickets.show.title', ['number' => $ticket->number])]]">
    <section class="panel">
        <div class="detail-head">
            <div>
                <h2>#{{ $ticket->number }} {{ $ticket->translated('title') }}</h2>
                <p class="muted">{{ __('tickets.show.created_by', ['name' => $ticket->creator?->name ?? __('app.unknown_user')]) }}</p>

                @if ($ticket->description)
                    <p class="muted">{{ $ticket->translated('description') }}</p>
                @endif
            </div>

            <a href="{{ route('tickets.index') }}" class="link">{{ __('tickets.show.back') }}</a>
        </div>

        <dl class="meta">
            <div class="meta-item">
                <dt>{{ __('tickets.show.status') }}</dt>
                <dd><span class="badge {{ $ticket->status }}">{{ TicketStatus::labelFor($ticket->status) }}</span></dd>
            </div>

            <div class="meta-item">
                <dt>{{ __('tickets.show.priority') }}</dt>
                <dd><span class="badge {{ $ticket->priority }}">{{ TicketPriority::labelFor($ticket->priority) }}</span></dd>
            </div>

            <div class="meta-item">
                <dt>{{ __('tickets.show.assignee') }}</dt>
                <dd>{{ $ticket->assignee?->name ?? __('app.no_assignee') }}</dd>
            </div>

            <div class="meta-item">
                <dt>{{ __('tickets.show.category') }}</dt>
                <dd>{{ $ticket->category?->translated('name') ?? __('app.no_category') }}</dd>
            </div>

            <div class="meta-item">
                <dt>{{ __('tickets.show.due') }}</dt>
                <dd class="ltr">{{ $ticket->due_date?->format('Y-m-d') ?? '-' }}</dd>
            </div>

            <div class="meta-item">
                <dt>{{ __('tickets.show.created_at') }}</dt>
                <dd class="ltr">{{ $ticket->created_at?->format('Y-m-d') ?? '-' }}</dd>
            </div>
        </dl>

        @error('status')
            <p class="field-error">{{ $message }}</p>
        @enderror

        @if ($moves !== [])
            <div class="status-actions">
                @foreach ($moves as $move)
                    <form method="POST" action="{{ route('tickets.status.update', $ticket) }}" class="status-move" data-once data-saving-label="{{ __('tickets.tasks.saving') }}">
                        @csrf
                        <input type="hidden" name="status" value="{{ $move['to'] }}">
                        <input type="hidden" name="expected_status" value="{{ $ticket->status }}">

                        @if ($move['reason'])
                            <div class="field">
                                <label for="reason-{{ $move['to'] }}">{{ __('tickets.show.reason') }}</label>
                                <textarea id="reason-{{ $move['to'] }}" name="reason" rows="2" required minlength="10" maxlength="500">{{ old('reason') }}</textarea>
                                @error('reason')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </div>
                        @endif

                        <button type="submit">{{ $move['label'] }}</button>
                    </form>
                @endforeach
            </div>
        @endif
    </section>

    <section class="panel">
        <nav class="tabs" aria-label="{{ __('tickets.show.sections') }}">
            @foreach ($tabs as $key => $content)
                <a @class(['tab', 'active' => $current === $key])@if ($current === $key) aria-current="page"@endif href="{{ route('tickets.show', ['ticket' => $ticket, 'tab' => $key]) }}">{{ $content['label'] }}</a>
            @endforeach
        </nav>

        @if ($current === 'activity')
            @if ($activities->isEmpty())
                <x-empty-state :title="$tabs['activity']['title']" :description="$tabs['activity']['description']" />
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('tickets.activity.event') }}</th>
                                <th scope="col">{{ __('tickets.activity.change') }}</th>
                                <th scope="col">{{ __('tickets.activity.by') }}</th>
                                <th scope="col">{{ __('tickets.activity.date') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($activities as $activity)
                                <tr>
                                    <td>{{ $activity->eventLabel() }}</td>
                                    <td>
                                        @if ($activity->oldValueLabel() !== null || $activity->newValueLabel() !== null)
                                            {{ __('tickets.activity.from_to', ['from' => $activity->oldValueLabel() ?? '-', 'to' => $activity->newValueLabel() ?? '-']) }}
                                        @else
                                            -
                                        @endif

                                        @if ($activity->note)
                                            <p class="muted">{{ $activity->note }}</p>
                                        @endif
                                    </td>
                                    <td>{{ $activity->actor_name }}</td>
                                    <td class="ltr">{{ $activity->created_at?->format('Y-m-d H:i') ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($activities->hasPages())
                    <nav class="pager" aria-label="{{ __('app.pager.label') }}">
                        @if ($activities->onFirstPage())
                            <span class="pager-item disabled">{{ __('app.pager.previous') }}</span>
                        @else
                            <a class="pager-item" href="{{ $activities->previousPageUrl() }}" rel="prev">{{ __('app.pager.previous') }}</a>
                        @endif

                        <span class="pager-info">{{ __('app.pager.page', ['current' => $activities->currentPage(), 'last' => $activities->lastPage()]) }}</span>

                        @if ($activities->hasMorePages())
                            <a class="pager-item" href="{{ $activities->nextPageUrl() }}" rel="next">{{ __('app.pager.next') }}</a>
                        @else
                            <span class="pager-item disabled">{{ __('app.pager.next') }}</span>
                        @endif
                    </nav>
                @endif
            @endif
        @elseif ($current === 'tasks')
            @if ($tasks->isEmpty())
                <x-empty-state :title="$tabs['tasks']['title']" :description="$tabs['tasks']['description']" />
            @else
                <div class="task-progress">
                    <div class="task-progress-head">
                        <span>{{ __('tickets.tasks.progress') }}</span>
                        <span class="ltr">{{ $progress['percent'] }}%</span>
                    </div>

                    <progress max="100" value="{{ $progress['percent'] }}">{{ $progress['percent'] }}%</progress>

                    <p class="muted">
                        {{ __('tickets.tasks.progress_text', ['done' => $progress['done'], 'total' => $progress['total']]) }}
                        @if ($tasks->where('status', TaskStatus::Draft->value)->count() > 0)
                            {{ __('tickets.tasks.drafts_note') }}
                        @endif
                    </p>
                </div>

                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('tickets.tasks.task') }}</th>
                                <th scope="col">{{ __('tickets.tasks.assignee') }}</th>
                                <th scope="col">{{ __('tickets.tasks.due') }}</th>
                                <th scope="col">{{ __('tickets.tasks.status') }}</th>
                                <th scope="col">{{ __('tickets.tasks.action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tasks as $task)
                                <tr>
                                    <td>{{ $task->title }}</td>
                                    <td>{{ $task->assignee?->name ?? __('app.no_assignee') }}</td>
                                    <td>
                                        <span class="ltr">{{ $task->due_date?->format('Y-m-d') ?? '-' }}</span>
                                        @if ($task->isOverdue())
                                            <span class="badge overdue">{{ __('tickets.tasks.late') }}</span>
                                        @endif
                                    </td>
                                    <td><span class="badge {{ $task->status }}">{{ TaskStatus::labelFor($task->status) }}</span></td>
                                    <td class="task-actions">
                                        @foreach (TaskStates::from($task->status) as $to => $label)
                                            <form method="POST" action="{{ route('tickets.tasks.status.update', ['ticket' => $ticket, 'task' => $task]) }}">
                                                @csrf
                                                <input type="hidden" name="status" value="{{ $to }}">
                                                <button type="submit" class="link">{{ $label }}</button>
                                            </form>
                                        @endforeach
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <form method="POST" action="{{ route('tickets.tasks.store', $ticket) }}" class="form" data-once data-saving-label="{{ __('tickets.tasks.saving') }}">
                @csrf

                <div class="field field-wide">
                    <label for="task-title">{{ __('tickets.tasks.new_task') }}</label>
                    <input id="task-title" type="text" name="title" value="{{ old('title') }}" maxlength="255" required>
                    @error('title')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="task-status">{{ __('tickets.tasks.status') }}</label>
                    <select id="task-status" name="status">
                        @foreach ($taskStatuses as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', TaskStatus::Open->value) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                @if ($taskAssignees->isNotEmpty())
                    <div class="field">
                        <label for="task-assignee">{{ __('tickets.tasks.assignee') }}</label>
                        <select id="task-assignee" name="assignee_id">
                            <option value="">{{ __('app.no_assignee') }}</option>
                            @foreach ($taskAssignees as $assignee)
                                <option value="{{ $assignee->id }}" @selected((string) old('assignee_id') === (string) $assignee->id)>{{ $assignee->name }}</option>
                            @endforeach
                        </select>
                        @error('assignee_id')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>
                @endif

                <div class="field">
                    <label for="task-due-date">{{ __('tickets.tasks.due') }}</label>
                    <input id="task-due-date" type="date" name="due_date" value="{{ old('due_date') }}">
                    @error('due_date')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-actions">
                    <button type="submit">{{ __('tickets.tasks.add') }}</button>
                </div>
            </form>
        @elseif ($current === 'attachments')
            @if ($ticket->media->isEmpty())
                <x-empty-state :title="$tabs['attachments']['title']" :description="$tabs['attachments']['description']" />
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('tickets.attachments.file') }}</th>
                                <th scope="col">{{ __('tickets.attachments.added') }}</th>
                                <th scope="col">{{ __('tickets.attachments.action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($ticket->media->sortByDesc('id') as $media)
                                <tr>
                                    <td><a class="link" href="{{ route('tickets.attachments.download', ['ticket' => $ticket, 'media' => $media]) }}" rel="noopener">{{ $media->name }}</a></td>
                                    <td class="ltr">{{ $media->created_at?->format('Y-m-d') ?? '-' }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('tickets.attachments.destroy', ['ticket' => $ticket, 'media' => $media]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="link">{{ __('tickets.attachments.delete') }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <form method="POST" action="{{ route('tickets.attachments.store', $ticket) }}" enctype="multipart/form-data" class="form" data-once data-saving-label="{{ __('tickets.attachments.uploading') }}">
                @csrf

                <div class="field field-wide">
                    <label for="file">{{ __('tickets.attachments.new_file') }}</label>
                    <input id="file" type="file" name="file" required>
                    @error('file')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-actions">
                    <button type="submit">{{ __('tickets.attachments.upload') }}</button>
                </div>
            </form>
        @elseif ($current === 'comments')
            @if ($comments->isEmpty())
                <x-empty-state :title="$tabs['comments']['title']" :description="$tabs['comments']['description']" />
            @else
                <ol class="comments">
                    @foreach ($comments as $comment)
                        <li class="comment">
                            <div class="comment-head">
                                <span class="comment-author">{{ $comment->author_name }}</span>
                                <span class="muted ltr">{{ $comment->created_at?->format('Y-m-d H:i') ?? '-' }}</span>
                            </div>
                            <p class="comment-body">{{ $comment->body }}</p>
                        </li>
                    @endforeach
                </ol>

                @if ($comments->hasPages())
                    <nav class="pager" aria-label="{{ __('app.pager.label') }}">
                        @if ($comments->onFirstPage())
                            <span class="pager-item disabled">{{ __('app.pager.previous') }}</span>
                        @else
                            <a class="pager-item" href="{{ $comments->previousPageUrl() }}" rel="prev">{{ __('app.pager.previous') }}</a>
                        @endif

                        <span class="pager-info">{{ __('app.pager.page', ['current' => $comments->currentPage(), 'last' => $comments->lastPage()]) }}</span>

                        @if ($comments->hasMorePages())
                            <a class="pager-item" href="{{ $comments->nextPageUrl() }}" rel="next">{{ __('app.pager.next') }}</a>
                        @else
                            <span class="pager-item disabled">{{ __('app.pager.next') }}</span>
                        @endif
                    </nav>
                @endif
            @endif

            <form method="POST" action="{{ route('tickets.comments.store', $ticket) }}" class="form" data-once data-saving-label="{{ __('tickets.comments.sending') }}">
                @csrf

                <div class="field field-wide">
                    <label for="comment-body">{{ __('tickets.comments.new_comment') }}</label>
                    <textarea id="comment-body" name="body" rows="3" required maxlength="2000">{{ old('body') }}</textarea>
                    @error('body')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-actions">
                    <button type="submit">{{ __('tickets.comments.add') }}</button>
                </div>
            </form>
        @else
            <x-empty-state :title="$tabs[$current]['title']" :description="$tabs[$current]['description']" />
        @endif
    </section>
</x-layouts.app>
