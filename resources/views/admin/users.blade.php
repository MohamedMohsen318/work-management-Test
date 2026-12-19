<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>المستخدمون</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="topbar">
        <span class="brand">نظام إدارة العمل</span>
        <nav class="menu">
            <a href="{{ route('home') }}">الرئيسية</a>
            @can('viewAny', App\Models\User::class)
                <a href="{{ route('admin.users.index') }}" class="active">المستخدمون</a>
            @endcan
        </nav>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="ghost">تسجيل الخروج</button>
        </form>
    </header>

    <main class="page">
        <h1>المستخدمون</h1>
        <p class="subtitle">كل حساب في النظام وصلاحيته.</p>

        <table class="table">
            <thead>
                <tr>
                    <th>الاسم</th>
                    <th>البريد الإلكتروني</th>
                    <th>الصلاحية</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td class="ltr">{{ $user->email }}</td>
                        <td>
                            @forelse ($user->roles as $role)
                                <span class="badge">{{ $role->label }}</span>
                            @empty
                                <span class="badge muted">بدون صلاحية</span>
                            @endforelse
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </main>
</body>
</html>
