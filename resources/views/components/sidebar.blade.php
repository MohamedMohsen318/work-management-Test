<aside class="sidebar">
    <div class="brand">
        <span class="brand-name">نظام إدارة العمل</span>
        <span class="brand-sub">لوحة الفريق</span>
    </div>

    <nav class="nav" aria-label="القائمة الرئيسية">
        <a href="{{ route('home') }}" @class(['nav-item', 'active' => request()->routeIs('home')])@if (request()->routeIs('home')) aria-current="page"@endif>
            لوحة التحكم
        </a>

        <a href="{{ route('tickets.index') }}" @class(['nav-item', 'active' => request()->routeIs('tickets.*')])@if (request()->routeIs('tickets.*')) aria-current="page"@endif>
            التذاكر
        </a>

        @can('viewAny', App\Models\User::class)
            <a href="{{ route('admin.users.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.users.*')])@if (request()->routeIs('admin.users.*')) aria-current="page"@endif>
                المستخدمون
            </a>
        @endcan
    </nav>

    <form method="POST" action="{{ route('logout') }}" class="sidebar-footer">
        @csrf
        <button type="submit" class="ghost">تسجيل الخروج</button>
    </form>
</aside>
