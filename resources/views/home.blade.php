<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>الرئيسية</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="topbar">
        <span class="brand">نظام إدارة العمل</span>
        <nav class="menu">
            <a href="{{ route('home') }}" class="active">الرئيسية</a>
            @can('viewAny', App\Models\User::class)
                <a href="{{ route('admin.users.index') }}">المستخدمون</a>
            @endcan
        </nav>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="ghost">تسجيل الخروج</button>
        </form>
    </header>

    <main class="page">
        <h1>أهلًا {{ auth()->user()->name }}</h1>
        <p class="subtitle">صلاحيتك: {{ auth()->user()->roles->pluck('label')->join('، ') ?: 'بدون صلاحية' }}</p>
        <p class="note">لوحة التحكم والقائمة الجانبية تأتي في مرحلة لاحقة.</p>
    </main>
</body>
</html>
