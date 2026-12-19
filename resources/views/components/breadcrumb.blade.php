@props(['items' => []])

@if (count($items) > 0)
    <nav class="breadcrumb" aria-label="مسار الصفحة">
        <a href="{{ route('home') }}">لوحة التحكم</a>

        @foreach ($items as $item)
            <span class="breadcrumb-sep">/</span>

            @if (! empty($item['url']))
                <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
            @else
                <span class="breadcrumb-current">{{ $item['label'] }}</span>
            @endif
        @endforeach
    </nav>
@endif
