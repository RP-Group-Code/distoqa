@auth
    @if (session('otp_verified') === true && auth()->user()->hasEnabledTwoFactorAuthentication())
        <section id="user-device-sharing" class="mx-auto flex max-w-7xl flex-wrap items-center gap-3 px-4 pt-4 text-xs text-gray-500 sm:px-6 lg:px-8" aria-label="Informasi perangkat untuk log aktivitas">
            <span data-location-state role="status">Lokasi perangkat belum dibagikan.</span>
            <button type="button" data-share-location class="font-medium text-indigo-600 underline">Bagikan lokasi</button>
            <button type="button" data-stop-location class="font-medium text-gray-500 underline" hidden>Hentikan berbagi</button>
            <span>Lokasi digunakan untuk log aktivitas kerja. Informasi baterai dikirim jika didukung browser.</span>
        </section>
        @push('scripts')
            <script type="module">
                const root = document.getElementById('user-device-sharing');
                if (root) {
                    const endpoint = @js(route('user-activity.heartbeat', [], false));
                    const preference = @js('distoqa.location-sharing.'.auth()->id());
                    const share = root.querySelector('[data-share-location]');
                    const stop = root.querySelector('[data-stop-location]');
                    const state = root.querySelector('[data-location-state]');
                    let sharing = false, consentVersion = 0, latestPosition = null, battery = null;
                    let lastLocationCheck = 0, sending = false, stopped = false;
                    const remember = (enabled) => { try { localStorage.setItem(preference, enabled ? 'yes' : 'no'); } catch {} };
                    const render = (message) => {
                        state.textContent = message;
                        share.hidden = sharing;
                        stop.hidden = !sharing;
                    };
                    const collectPosition = () => {
                        if (!window.isSecureContext || !navigator.geolocation) {
                            render('Lokasi tidak tersedia pada koneksi atau browser ini.');
                            return;
                        }
                        const version = consentVersion;
                        lastLocationCheck = Date.now();
                        navigator.geolocation.getCurrentPosition((position) => {
                            if (version !== consentVersion) return;
                            sharing = true;
                            remember(true);
                            latestPosition = { latitude: position.coords.latitude, longitude: position.coords.longitude };
                            render('Lokasi perangkat dibagikan untuk log aktivitas.');
                            ping();
                        }, () => {
                            if (version !== consentVersion) return;
                            sharing = false;
                            latestPosition = null;
                            remember(false);
                            render('Lokasi belum tersedia atau izin lokasi ditolak.');
                        }, { enableHighAccuracy: false, maximumAge: 120000, timeout: 10000 });
                    };
                    const ping = async () => {
                        if (stopped || sending || document.visibilityState !== 'visible') return;
                        sending = true;
                        const position = sharing ? latestPosition : null;
                        const payload = position ? { ...position } : {};
                        if (battery && Number.isFinite(battery.level)) payload.battery = Math.round(battery.level * 100);
                        try {
                            const response = await fetch(endpoint, {
                                method: 'POST', credentials: 'same-origin',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                                body: JSON.stringify(payload),
                            });
                            if (response.ok && latestPosition === position) latestPosition = null;
                            if (response.redirected || [401, 403, 419].includes(response.status)) stopped = true;
                        } catch {} finally { sending = false; }
                    };
                    share.addEventListener('click', () => { consentVersion++; collectPosition(); });
                    stop.addEventListener('click', () => {
                        consentVersion++;
                        sharing = false;
                        latestPosition = null;
                        remember(false);
                        render('Berbagi lokasi dihentikan. Catatan lokasi sebelumnya tetap tersimpan.');
                    });
                    window.addEventListener('storage', (event) => {
                        if (event.key === preference && event.newValue !== 'yes') {
                            consentVersion++;
                            sharing = false;
                            latestPosition = null;
                            render('Berbagi lokasi dihentikan.');
                        }
                    });
                    if (typeof navigator.getBattery === 'function') {
                        try { navigator.getBattery().then((value) => { battery = value; ping(); }).catch(() => {}); } catch {}
                    }
                    let optedIn = false;
                    try { optedIn = localStorage.getItem(preference) === 'yes'; } catch {}
                    if (optedIn && navigator.permissions?.query) {
                        navigator.permissions.query({ name: 'geolocation' }).then((permission) => {
                            if (permission.state === 'granted') collectPosition();
                        }).catch(() => {});
                    }
                    ping();
                    setInterval(() => {
                        if (document.visibilityState !== 'visible' || stopped) return;
                        if (sharing && Date.now() - lastLocationCheck >= 300000) collectPosition();
                        ping();
                    }, 60000);
                    document.addEventListener('visibilitychange', () => { if (!document.hidden) ping(); });
                }
            </script>
        @endpush
    @endif
@endauth
