@props(['title' => '', 'breadcrumbs' => []])

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | نظام إدارة العمل</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <div class="shell">
        <x-sidebar />

        <div class="main">
            <header class="header">
                <div class="header-titles">
                    <h1>{{ $title }}</h1>
                    <x-breadcrumb :items="$breadcrumbs" />
                </div>

                <div class="who">
                    <span class="who-name">{{ auth()->user()->name }}</span>
                    <span class="who-role">{{ auth()->user()->roles->pluck('label')->join('، ') ?: 'بدون صلاحية' }}</span>
                </div>
            </header>

            <main class="content">
                @if (session('status'))
                    <div class="alert" role="status">{{ session('status') }}</div>
                @endif

                @if (session('error'))
                    <div class="alert alert-error" role="alert">{{ session('error') }}</div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
