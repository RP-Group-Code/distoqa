@php
    $user = auth()->user();
    $employee = $user->employee;
    $position = $employee?->jobPosition;
    $branch = $user->officeBranch;
    $name = $employee?->nama ?: $user->name;
    $initials = str($name)->squish()->explode(' ')->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->implode('');
    $sections = [
        'Data pribadi' => [
            'Nama lengkap' => $name,
            'Nama akun' => $user->name,
            'Tempat lahir' => $employee?->tempat_lahir,
            'Tanggal lahir' => $employee?->tanggal_lahir?->format('d/m/Y'),
            'Jenis kelamin' => ['male' => 'Laki-laki', 'female' => 'Perempuan'][$employee?->jenis_kelamin] ?? null,
            'Nomor telepon' => $employee?->kontak,
            'Email' => $employee?->email ?: $user->email,
            'Alamat' => $employee?->alamat,
        ],
        'Kepegawaian' => [
            'NIP' => $employee?->nip,
            'Jabatan' => $position?->nama,
            'Kategori jabatan' => $position?->employmentRule()['label'] ?? null,
            'Grade' => $employee?->grade,
            'Cabang' => $branch ? $branch->nama.' ('.$branch->kode.')' : $employee?->branch,
            'Tanggal bergabung' => $employee?->tanggal_masuk?->format('d/m/Y'),
            'Status pegawai' => ['active' => 'Aktif', 'inactive' => 'Tidak aktif'][$employee?->status] ?? $employee?->status,
        ],
    ];
@endphp
<x-app-layout title="Profil Saya">
    <style>
        .staff-profile { max-width: 64rem; margin: auto; padding: clamp(1rem, 3vw, 2rem); overflow-wrap: anywhere; }
        .mobile-app .staff-profile { padding: 0; }
        .staff-heading, .staff-identity { display: flex; align-items: center; gap: 1rem; }
        .staff-heading { justify-content: space-between; margin-bottom: 1rem; }
        .staff-heading h1 { font-size: 1.4rem; font-weight: 700; }
        .staff-heading a, .staff-heading button { font-size: .9rem; font-weight: 600; text-decoration: underline; text-underline-offset: .25rem; }
        .staff-identity { background: #173d4a; color: white; padding: 1.5rem; border-radius: 1rem; }
        .staff-identity h2 { font-weight: 700; font-size: 1.35rem; }
        .staff-identity p { color: #c9e5eb; font-size: .9rem; margin-top: .2rem; }
        .staff-identity .profile-avatar { flex: none; width: clamp(4rem, 10vw, 6rem); height: auto; aspect-ratio: 1; background: #dbf4ee; color: #164e48; font-size: 1.5rem; }
        .staff-sections { display: grid; grid-template-columns: repeat(auto-fit,minmax(min(100%, 22rem),1fr)); gap: 1rem; margin-top: 1rem; }
        .staff-sections section { padding: 1.25rem; border-radius: 1rem; }
        .staff-sections h2 { font-size: 1.1rem; font-weight: 700; margin-bottom: .6rem; }
        .staff-sections dl div { display: grid; grid-template-columns: 40% 1fr; gap: .75rem; padding: .65rem 0; font-size: .9rem; }
        .staff-sections dd { font-weight: 600; }
    </style>
    <div class="staff-profile">
        <div class="staff-heading">
            <h1>Profil Saya</h1>
            @if ($user->usesMobileWorkspace())
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Keluar</button>
                </form>
            @else
                <a href="{{ route('profile.show') }}">Pengaturan akun</a>
            @endif
        </div>
        <section class="staff-identity">
            <div class="profile-avatar" aria-hidden="true">
                {{ mb_strtoupper($initials) }}
                @if ($user->profile_photo_path)
                    <img src="{{ $user->profile_photo_url }}" alt="" onerror="this.hidden = true">
                @endif
            </div>
            <div>
                <h2>{{ $name }}</h2>
                <p>{{ collect([$position?->nama, $branch?->nama ?: $employee?->branch])->filter()->join(' · ') }}</p>
                <p>{{ $user->username }} · {{ $user->appRole?->name }}</p>
            </div>
        </section>
        @unless ($employee)
            <p class="mt-4 text-sm">Akun ini belum terhubung dengan data pegawai. Hubungi Human Capital untuk melengkapinya.</p>
        @endunless
        <div class="staff-sections">
            @foreach ($sections as $heading => $fields)
                <section class="border border-gray-200 bg-white">
                    <h2>{{ $heading }}</h2>
                    <dl class="divide-y divide-gray-100">
                        @foreach ($fields as $label => $value)
                            <div>
                                <dt class="text-gray-500">{{ $label }}</dt>
                                <dd>{{ filled($value) ? $value : '—' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endforeach
        </div>
    </div>
</x-app-layout>
