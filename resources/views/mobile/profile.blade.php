<x-app-layout title="Profil Saya">
    <h1 class="mobile-title">Profil Saya</h1>
    <div class="mobile-card mobile-profile mobile-list">
        <dl>
            @foreach ([
                'Nama' => $user->name,
                'Username' => $user->username,
                'Role' => $user->appRole?->name,
                'Cabang' => $user->officeBranch?->nama,
                'NIP' => $user->employee?->nip,
                'Jabatan' => $user->employee?->jobPosition?->nama,
            ] as $label => $value)
                @if (filled($value))
                    <div><dt class="mobile-muted">{{ $label }}</dt><dd>{{ $value }}</dd></div>
                @endif
            @endforeach
        </dl>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="mobile-button">Keluar</button>
        </form>
    </div>
</x-app-layout>
