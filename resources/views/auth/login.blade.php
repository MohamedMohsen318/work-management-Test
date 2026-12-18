<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تسجيل الدخول</title>
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
    <main class="card">
        <h1>تسجيل الدخول</h1>
        <p class="subtitle">أدخل بريدك الإلكتروني وكلمة المرور للمتابعة.</p>

        @if ($errors->any())
            <div class="alert" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <label for="email">البريد الإلكتروني</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">

            <label for="password">كلمة المرور</label>
            <input id="password" type="password" name="password" required autocomplete="current-password">

            <label class="remember" for="remember">
                <input id="remember" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span>تذكرني على هذا الجهاز</span>
            </label>

            <button type="submit">دخول</button>
        </form>
    </main>
</body>
</html>
