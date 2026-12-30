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
                    let lastLocationCheck = 0, sending = false, stopped = false, pendingLocationState = null;
                    const requiresLocation = document.body.hasAttribute('data-location-required-app');
                    const remember = (enabled) => { try { localStorage.setItem(preference, enabled ? 'yes' : 'no'); } catch {} };
                    const notifyLocation = (enabled) => {
                        window.dispatchEvent(new CustomEvent('distoqa:location-sharing', { detail: { enabled } }));
                    };
                    const render = (message) => {
                        state.textContent = message;
                        share.hidden = sharing;
                        stop.hidden = !sharing;
                    };
                    const revokeSharing = (message) => {
                        consentVersion++;
                        sharing = false;
                        latestPosition = null;
                        remember(false);
                        render(message);
                        notifyLocation(false);
                        ping(false);
                    };
                    const collectPosition = () => {
                        if (!window.isSecureContext || !navigator.geolocation) {
                            sharing = false;
                            latestPosition = null;
                            remember(false);
                            render('Lokasi tidak tersedia pada koneksi atau browser ini.');
                            notifyLocation(false);
                            if (requiresLocation && document.body.dataset.locationShared === 'true') ping(false);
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
                            ping(true);
                        }, () => {
                            if (version !== consentVersion) return;
                            sharing = false;
                            latestPosition = null;
                            remember(false);
                            render('Lokasi belum tersedia atau izin lokasi ditolak.');
                            notifyLocation(false);
                            ping(false);
                        }, { enableHighAccuracy: false, maximumAge: 120000, timeout: 10000 });
                    };
                    const ping = async (locationState = null) => {
                        if (stopped || document.visibilityState !== 'visible') return;
                        if (sending) {
                            if (locationState !== null) pendingLocationState = locationState;
                            return;
                        }
                        sending = true;
                        const position = sharing ? latestPosition : null;
                        const payload = position ? { ...position } : {};
                        if (locationState === true && position) {
                            payload.location_sharing = true;
                        } else if (locationState === false) {
                            payload.location_sharing = false;
                        }
                        if (battery && Number.isFinite(battery.level)) payload.battery = Math.round(battery.level * 100);
                        let ok = false;
                        try {
                            const response = await fetch(endpoint, {
                                method: 'POST', credentials: 'same-origin',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                                body: JSON.stringify(payload),
                            });
                            ok = response.ok;
                            if (response.ok && latestPosition === position) latestPosition = null;
                            if (response.redirected || [401, 403, 419].includes(response.status)) stopped = true;
                        } catch {} finally { sending = false; }

                        if (ok && payload.location_sharing === true && sharing) {
                            notifyLocation(true);
                        } else if (locationState === true && !ok && !stopped) {
                            render('Gagal menyimpan status lokasi. Coba bagikan lokasi kembali.');
                            notifyLocation(false);
                        }

                        if (pendingLocationState !== null && !stopped) {
                            const nextState = pendingLocationState;
                            pendingLocationState = null;
                            ping(nextState);
                        }
                    };
                    share.addEventListener('click', () => { consentVersion++; collectPosition(); });
                    stop.addEventListener('click', () => {
                        revokeSharing('Berbagi lokasi dihentikan. Catatan lokasi sebelumnya tetap tersimpan.');
                    });
                    window.addEventListener('storage', (event) => {
                        if (event.key === preference && event.newValue !== 'yes') {
                            revokeSharing('Berbagi lokasi dihentikan.');
                        }
                    });
                    if (typeof navigator.getBattery === 'function') {
                        try { navigator.getBattery().then((value) => { battery = value; ping(); }).catch(() => {}); } catch {}
                    }
                    let optedIn = false;
                    try { optedIn = localStorage.getItem(preference) === 'yes'; } catch {}
                    if (navigator.permissions?.query) {
                        navigator.permissions.query({ name: 'geolocation' }).then((permission) => {
                            if (permission.state === 'granted' && optedIn) {
                                collectPosition();
                            } else if (requiresLocation && (document.body.dataset.locationShared === 'true' || optedIn)) {
                                remember(false);
                                notifyLocation(false);
                                if (document.body.dataset.locationShared === 'true') ping(false);
                                if (permission.state === 'denied') {
                                    render('Izin lokasi ditolak. Aktifkan izin lokasi browser lalu klik Bagikan lokasi.');
                                }
                            }
                            permission.addEventListener?.('change', () => {
                                if (permission.state !== 'granted' && (sharing || (requiresLocation && document.body.dataset.locationShared === 'true'))) {
                                    revokeSharing('Izin lokasi dicabut. Bagikan lokasi kembali untuk mengakses menu.');
                                }
                            });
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
