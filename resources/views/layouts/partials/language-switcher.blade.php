{{-- Language switcher: each language is a small POST form (it changes the saved language). --}}
<li class="nav-item dropdown">
    <button class="nav-link dropdown-toggle border-0 bg-transparent" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="bi bi-translate me-1" aria-hidden="true"></i>
        <span class="d-none d-md-inline">{{ __('app.language') }}</span>
        <span class="visually-hidden d-md-none">{{ __('app.language') }}</span>
    </button>
    <ul class="dropdown-menu dropdown-menu-end">
        @foreach (config('bloodbank.locales') as $code => $name)
            <li>
                <form method="POST" action="{{ route('locale.switch') }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $code }}">
                    <button type="submit" @class(['dropdown-item', 'active' => app()->getLocale() === $code])
                            lang="{{ $code }}" @if (app()->getLocale() === $code) aria-current="true" @endif>
                        @if (app()->getLocale() === $code)
                            <i class="bi bi-check2 me-1" aria-hidden="true"></i>
                        @endif
                        {{ $name }}
                    </button>
                </form>
            </li>
        @endforeach
    </ul>
</li>
