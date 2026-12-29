@auth
    @if (session('otp_verified') === true && auth()->user()->hasEnabledTwoFactorAuthentication())
        <div id="user-device-sharing" hidden class="relative z-50 shrink-0 text-sm">
            <button type="button" data-open-location class="rounded-lg bg-white px-4 py-2 font-medium text-indigo-700 shadow-lg ring-1 ring-gray-200">Lokasi</button>
            <section data-location-popup hidden role="dialog" aria-labelledby="location-title" class="absolute left-1/2 top-full mt-2 w-80 max-w-[calc(100vw-2rem)] -translate-x-1/2 rounded-xl bg-white p-5 shadow-xl ring-1 ring-gray-200">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="location-title" class="font-semibold text-gray-900">Izin lokasi</h2>
                    <button type="button" data-close-location aria-label="Tutup" class="text-xl text-gray-500">&times;</button>
                </div>
                <p class="mt-2 text-gray-600">Lokasi digunakan untuk log aktivitas kerja dan diperlukan untuk mengakses transaksi finance. Informasi baterai dikirim jika didukung browser.</p>
                <p data-location-state role="status" class="mt-3 text-gray-700">Lokasi perangkat belum dibagikan.</p>
                <button type="button" data-share-location class="mt-3 rounded-lg bg-indigo-600 px-4 py-2 font-medium text-white">Bagikan lokasi</button>
                <button type="button" data-stop-location class="mt-3 font-medium text-gray-600 underline" hidden>Hentikan berbagi</button>
            </section>
        </div>
        @push('scripts')
            <script type="module">
                const root = document.getElementById('user-device-sharing');
                if (root) {
                    const endpoint = @js(route('user-activity.heartbeat', [], false));
                    const preference = @js('distoqa.location-sharing.'.auth()->id());
                    const required = @js((bool) session('location_required'));
                    const popup = root.querySelector('[data-location-popup]');
                    const share = root.querySelector('[data-share-location]');
                    const stop = root.querySelector('[data-stop-location]');
                    const state = root.querySelector('[data-location-state]');
                    let sharing = false, consentVersion = 0, battery = null, stopped = false;
                    const remember = (enabled) => { try { localStorage.setItem(preference, enabled ? 'yes' : 'no'); } catch {} };
                    const render = (message) => { state.textContent = message; share.hidden = sharing; stop.hidden = !sharing; root.hidden = sharing; };
                    const send = async (payload = {}) => {
                        if (stopped) return false;
                        if (battery && Number.isFinite(battery.level)) payload.battery = Math.round(battery.level * 100);
                        try {
                            const response = await fetch(endpoint, {
                                method: 'POST', credentials: 'same-origin',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                                body: JSON.stringify(payload),
                            });
                            if (response.redirected || [401, 403, 419].includes(response.status)) stopped = true;
                            return response.ok;
                        } catch { return false; }
                    };
                    const revoke = (message) => {
                        consentVersion++;
                        sharing = false;
                        remember(false);
                        render(message);
                        send({ location_sharing: false });
                    };
                    const collectPosition = () => {
                        if (!window.isSecureContext || !navigator.geolocation) {
                            revoke('Lokasi tidak tersedia pada koneksi atau browser ini.');
                            return;
                        }
                        const version = ++consentVersion;
                        navigator.geolocation.getCurrentPosition(async (position) => {
                            if (version !== consentVersion) return;
                            const accepted = await send({ latitude: position.coords.latitude, longitude: position.coords.longitude, location_sharing: true });
                            if (version !== consentVersion) { send({ location_sharing: false }); return; }
                            if (!accepted) { revoke('Lokasi gagal dikirim. Silakan coba lagi.'); popup.hidden = false; return; }
                            sharing = true;
                            remember(true);
                            render('Lokasi perangkat dibagikan untuk log aktivitas.');
                            popup.hidden = true;
                        }, () => {
                            if (version !== consentVersion) return;
                            revoke('Lokasi belum tersedia atau izin lokasi ditolak.');
                            popup.hidden = false;
                        }, { enableHighAccuracy: false, maximumAge: 60000, timeout: 10000 });
                    };
                    root.querySelector('[data-open-location]').addEventListener('click', () => { popup.hidden = false; });
                    root.querySelector('[data-close-location]').addEventListener('click', () => { popup.hidden = true; });
                    share.addEventListener('click', collectPosition);
                    stop.addEventListener('click', () => revoke('Berbagi lokasi dihentikan. Catatan lokasi sebelumnya tetap tersimpan.'));
                    window.addEventListener('storage', (event) => {
                        if (event.key === preference && event.newValue !== 'yes') revoke('Berbagi lokasi dihentikan.');
                    });
                    if (typeof navigator.getBattery === 'function') {
                        try { navigator.getBattery().then((value) => { battery = value; }).catch(() => {}); } catch {}
                    }
                    let optedIn = false;
                    try { optedIn = localStorage.getItem(preference) === 'yes'; } catch {}
                    root.hidden = optedIn && !required;
                    popup.hidden = optedIn && !required;
                    if (navigator.permissions?.query) {
                        navigator.permissions.query({ name: 'geolocation' }).then((permission) => {
                            permission.addEventListener('change', () => {
                                if (permission.state !== 'granted') { revoke('Izin lokasi telah dicabut.'); popup.hidden = false; }
                            });
                            if (optedIn && permission.state === 'granted') collectPosition();
                            else if (optedIn) { popup.hidden = false; revoke('Silakan izinkan lokasi kembali.'); }
                        }).catch(() => { root.hidden = false; popup.hidden = false; });
                    } else if (optedIn) { root.hidden = false; popup.hidden = false; }
                    if (required) popup.hidden = false;
                    send();
                    setInterval(() => {
                        if (document.visibilityState !== 'visible' || stopped) return;
                        if (sharing) collectPosition(); else send();
                    }, 60000);
                    document.addEventListener('visibilitychange', () => {
                        if (!document.hidden && sharing) collectPosition();
                    });
                }
            </script>
        @endpush
    @endif
@endauth
