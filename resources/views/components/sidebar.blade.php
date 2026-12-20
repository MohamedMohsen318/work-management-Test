<aside class="sidebar">
    <div class="brand">
        <span class="brand-name">{{ __('app.name') }}</span>
        <span class="brand-sub">{{ __('app.tagline') }}</span>
    </div>

    <nav class="nav" aria-label="{{ __('app.menu.label') }}">
        <a href="{{ route('home') }}" @class(['nav-item', 'active' => request()->routeIs('home')])@if (request()->routeIs('home')) aria-current="page"@endif>
            {{ __('app.menu.dashboard') }}
        </a>

        <a href="{{ route('tickets.index') }}" @class(['nav-item', 'active' => request()->routeIs('tickets.*')])@if (request()->routeIs('tickets.*')) aria-current="page"@endif>
            {{ __('app.menu.tickets') }}
        </a>

        @can('viewAny', App\Models\User::class)
            <a href="{{ route('admin.users.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.users.*')])@if (request()->routeIs('admin.users.*')) aria-current="page"@endif>
                {{ __('app.menu.users') }}
            </a>
        @endcan
    </nav>

    <form method="POST" action="{{ route('logout') }}" class="sidebar-footer">
        @csrf
        <button type="submit" class="ghost">{{ __('app.menu.logout') }}</button>
    </form>
</aside>
