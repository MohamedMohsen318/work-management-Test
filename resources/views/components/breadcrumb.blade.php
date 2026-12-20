@props(['items' => []])

@if (count($items) > 0)
    <nav class="breadcrumb" aria-label="{{ __('app.breadcrumb.label') }}">
        <a href="{{ route('home') }}">{{ __('app.menu.dashboard') }}</a>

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
