@use('App\Support\Locales')

<form method="POST" action="{{ route('locale.update') }}" class="language-switch" aria-label="{{ __('app.language.label') }}">
    @csrf

    @foreach (Locales::SUPPORTED as $locale)
        <button type="submit" name="locale" value="{{ $locale }}" @class(['language-option', 'active' => app()->getLocale() === $locale]) lang="{{ $locale }}" @if (app()->getLocale() === $locale) aria-current="true" @endif>{{ __('app.language.'.$locale) }}</button>
    @endforeach
</form>
