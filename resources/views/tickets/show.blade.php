<x-layouts.app :title="'تذكرة #'.$ticket->number" :breadcrumbs="[['label' => 'التذاكر', 'url' => route('tickets.index')], ['label' => 'تذكرة #'.$ticket->number]]">
    <section class="panel">
        <div class="detail-head">
            <div>
                <h2>#{{ $ticket->number }} {{ $ticket->translated('title') }}</h2>
                <p class="muted">أنشأها {{ $ticket->creator?->name ?? 'غير معروف' }}</p>

                @if ($ticket->description)
                    <p class="muted">{{ $ticket->translated('description') }}</p>
                @endif
            </div>

            <a href="{{ route('tickets.index') }}" class="link">رجوع إلى القائمة</a>
        </div>

        <dl class="meta">
            <div class="meta-item">
                <dt>الحالة</dt>
                <dd><span class="badge {{ $ticket->status }}">{{ $ticket->statusLabel() }}</span></dd>
            </div>

            <div class="meta-item">
                <dt>الأولوية</dt>
                <dd><span class="badge {{ $ticket->priority }}">{{ $ticket->priorityLabel() }}</span></dd>
            </div>

            <div class="meta-item">
                <dt>المسؤول</dt>
                <dd>{{ $ticket->assignee?->name ?? 'بدون مسؤول' }}</dd>
            </div>

            <div class="meta-item">
                <dt>التصنيف</dt>
                <dd>{{ $ticket->category?->translated('name') ?? 'بدون تصنيف' }}</dd>
            </div>

            <div class="meta-item">
                <dt>الاستحقاق</dt>
                <dd class="ltr">{{ $ticket->due_date?->format('Y-m-d') ?? '-' }}</dd>
            </div>

            <div class="meta-item">
                <dt>تاريخ الإنشاء</dt>
                <dd class="ltr">{{ $ticket->created_at?->format('Y-m-d') ?? '-' }}</dd>
            </div>
        </dl>
    </section>

    <section class="panel">
        <nav class="tabs" aria-label="أقسام التذكرة">
            @foreach ($tabs as $key => $content)
                <a @class(['tab', 'active' => $current === $key])@if ($current === $key) aria-current="page"@endif href="{{ route('tickets.show', ['ticket' => $ticket, 'tab' => $key]) }}">{{ $content['label'] }}</a>
            @endforeach
        </nav>

        @if ($current === 'attachments')
            @if ($ticket->media->isEmpty())
                <x-empty-state :title="$tabs['attachments']['title']" :description="$tabs['attachments']['description']" />
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">الملف</th>
                                <th scope="col">أُضيف</th>
                                <th scope="col">إجراء</th>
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
                                            <button type="submit" class="link">حذف</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <form method="POST" action="{{ route('tickets.attachments.store', $ticket) }}" enctype="multipart/form-data" class="form" data-once data-saving-label="جارٍ الرفع…">
                @csrf

                <div class="field field-wide">
                    <label for="file">ملف جديد</label>
                    <input id="file" type="file" name="file" required>
                    @error('file')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-actions">
                    <button type="submit">رفع الملف</button>
                </div>
            </form>
        @else
            <x-empty-state :title="$tabs[$current]['title']" :description="$tabs[$current]['description']" />
        @endif
    </section>
</x-layouts.app>
