<aside class="sidebar">
    <div class="brand">
        <span class="brand-name">نظام إدارة العمل</span>
        <span class="brand-sub">لوحة الفريق</span>
    </div>

    <nav class="nav" aria-label="القائمة الرئيسية">
        <a href="{{ route('home') }}" class="nav-item {{ request()->routeIs('home') ? 'active' : '' }}">
            لوحة التحكم
        </a>

        <a href="{{ route('tickets.index') }}" class="nav-item {{ request()->routeIs('tickets.*') ? 'active' : '' }}">
            التذاكر
        </a>

        @can('viewAny', App\Models\User::class)
            <a href="{{ route('admin.users.index') }}" class="nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                المستخدمون
            </a>
        @endcan
    </nav>

    <form method="POST" action="{{ route('logout') }}" class="sidebar-footer">
        @csrf
        <button type="submit" class="ghost">تسجيل الخروج</button>
    </form>
</aside>
