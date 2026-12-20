@use('App\Support\Locales')

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ Locales::direction(app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('auth.login.title') }}</title>
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
    <main class="card">
        <div class="card-top">
            <x-language-switch />
        </div>

        <h1>{{ __('auth.login.title') }}</h1>
        <p class="subtitle">{{ __('auth.login.subtitle') }}</p>

        @if ($errors->any())
            <div class="alert" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <label for="email">{{ __('auth.login.email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">

            <label for="password">{{ __('auth.login.password') }}</label>
            <input id="password" type="password" name="password" required autocomplete="current-password">

            <label class="remember" for="remember">
                <input id="remember" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span>{{ __('auth.login.remember') }}</span>
            </label>

            <button type="submit">{{ __('auth.login.submit') }}</button>
        </form>
    </main>
</body>
</html>
