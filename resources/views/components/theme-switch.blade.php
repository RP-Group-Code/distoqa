@php
    $user = auth()->user();
    $initials = str($user->name ?: $user->username)->squish()->explode(' ')
        ->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->implode('');
@endphp
<div class="header-tools">
    <button type="button" data-toggle-theme class="theme-switch">
        <span class="to-dark" title="Gunakan tema gelap">
            <span class="sr-only">Gunakan tema gelap</span>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linejoin="round" d="M21 13a9 9 0 0 1-10-10 9 9 0 1 0 10 10Z"/>
            </svg>
        </span>
        <span class="to-light" title="Gunakan tema terang">
            <span class="sr-only">Gunakan tema terang</span>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                <circle cx="12" cy="12" r="4"/>
                <path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/>
            </svg>
        </span>
    </button>
    <a class="profile-avatar" href="{{ route($user->usesMobileWorkspace() ? 'mobile.profile' : 'profile.detail') }}"
        title="{{ $user->name }}" aria-label="Buka profil {{ $user->name }}">
        {{ mb_strtoupper($initials) }}
        @if ($user->profile_photo_path)
            <img src="{{ $user->profile_photo_url }}" alt="" onerror="this.hidden = true">
        @endif
    </a>
</div>
