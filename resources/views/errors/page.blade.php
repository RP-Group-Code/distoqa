@php
    [$title, $message] = match ($status) {
        400 => ['Permintaan tidak valid', 'Kembali ke menu sebelumnya dan periksa data yang Anda masukkan.'],
        401 => ['Silakan masuk kembali', 'Masuk ke akun DistoQA untuk melanjutkan.'],
        403 => ['Akses dibatasi', 'Akun Anda belum memiliki akses untuk tindakan ini.'],
        404, 410 => ['Halaman tidak ditemukan', 'Data mungkin telah dihapus atau alamat halaman sudah berubah.'],
        405 => ['Tindakan tidak tersedia', 'Buka kembali menu untuk melihat tindakan yang tersedia.'],
        419 => ['Sesi telah berakhir', 'Buka kembali formulir untuk memulai sesi baru.'],
        422 => ['Data perlu diperiksa', 'Periksa isian pada formulir, lalu coba kembali.'],
        429 => ['Terlalu banyak permintaan', 'Tunggu sebentar sebelum mencoba kembali.'],
        503 => ['Layanan sementara tidak tersedia', 'Silakan coba kembali dalam beberapa saat.'],
        default => $status >= 500
            ? ['Terjadi gangguan sistem', 'Coba muat data kembali. Jika masalah berlanjut, hubungi admin.']
            : ['Permintaan belum dapat diproses', 'Kembali ke menu sebelumnya dan periksa data terbaru.'],
    };
    if ($status === 403 && $exception->getMessage() && $exception->getMessage() !== 'This action is unauthorized.') {
        $message = $exception->getMessage();
    }

    $request = request();
    $routeName = $request->route()?->getName() ?? '';
    $index = \Illuminate\Support\Str::beforeLast($routeName, '.').'.index';
    $menu = route('dashboard');
    if ($request->routeIs('mobile.sales-orders.*', 'mobile.customers.*')) {
        $menu = route('mobile.listing', $request->routeIs('mobile.sales-orders.*') ? 'orders' : 'customers');
    } elseif ($routeName !== $index && \Illuminate\Support\Facades\Route::has($index)
        && ! \Illuminate\Support\Facades\Route::getRoutes()->getByName($index)->parameterNames()) {
        $menu = route($index);
    } else {
        $previous = $request->hasSession() ? $request->session()->previousUrl() : null;
        if ($previous && str_starts_with($previous, $request->root().'/') && strtok($previous, '?') !== $request->url()) {
            $menu = $previous;
        }
    }
    $refresh = $request->isMethod('GET') && ! in_array($status, [401, 403, 404, 405, 410])
        ? $request->fullUrl() : $menu;
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $status }} · {{ $title }} | DistoQA</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; min-height: 100svh; display: grid; place-items: center; padding: 1.25rem; background: #eff6f5; color: #153733; font: 1rem/1.5 system-ui, sans-serif; }
        main { width: min(100%, 29rem); padding: clamp(1.5rem, 6vw, 3rem); text-align: center; background: white; border: 1px solid #d6e7e2; border-radius: 1.25rem; }
        img { width: 6rem; height: 6rem; margin: auto; }
        .code { margin: .5rem 0; color: #42665e; font-weight: 650; }
        h1 { margin: 0; font-size: clamp(1.5rem, 5vw, 2rem); line-height: 1.2; }
        p { color: #405a55; overflow-wrap: anywhere; }
        nav { display: flex; flex-wrap: wrap; justify-content: center; gap: .5rem; margin-top: 1.5rem; }
        a { display: inline-flex; align-items: center; justify-content: center; padding: .65rem 1rem; border: 1px solid #bbd2cb; border-radius: .6rem; color: #175c50; font-weight: 650; text-decoration: none; }
        a:first-child { background: #17675d; color: white; border-color: #17675d; }
        a:focus-visible { outline: 3px solid #427fc2; outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <img src="{{ asset('images/logo-distoqa.png') }}" alt="Maskot DistoQA" width="96" height="96">
        <p class="code">DistoQA · {{ $status }}</p>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        <nav aria-label="Pilihan navigasi">
            <a href="{{ $menu }}">Kembali ke menu</a>
            <a href="{{ $refresh }}">Muat data terbaru</a>
        </nav>
    </main>
</body>
</html>
