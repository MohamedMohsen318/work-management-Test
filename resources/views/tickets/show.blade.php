<x-layouts.app :title="'تذكرة #'.$ticket->number" :breadcrumbs="[['label' => 'التذاكر', 'url' => route('tickets.index')], ['label' => 'تذكرة #'.$ticket->number]]">
    <section class="panel">
        <div class="detail-head">
            <div>
                <h2>#{{ $ticket->number }} {{ $ticket->title }}</h2>
                <p class="muted">أنشأها {{ $ticket->creator?->name ?? 'غير معروف' }}</p>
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
                <dd>{{ $ticket->category?->name ?? 'بدون تصنيف' }}</dd>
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

        <x-empty-state :title="$tabs[$current]['title']" :description="$tabs[$current]['description']" />
    </section>
</x-layouts.app>
