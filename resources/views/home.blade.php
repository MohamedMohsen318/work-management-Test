<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>الرئيسية</title>
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
    <main class="card">
        <h1>أهلًا {{ auth()->user()->name }}</h1>
        <p class="subtitle">تم تسجيل الدخول بنجاح. لوحة التحكم تأتي في مرحلة لاحقة.</p>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">تسجيل الخروج</button>
        </form>
    </main>
</body>
</html>
