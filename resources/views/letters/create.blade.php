@php
    $isMobile = str_starts_with($prefix, 'mobile.');
    $types = \App\Models\EmployeeLetter::TYPES;
@endphp
<x-app-layout title="Buat Surat">
    @push('styles')
        <style>
            .sig-pad-wrap {
                border: 1.5px dashed #94a3b8;
                border-radius: 0.75rem;
                background: #ffffff;
                overflow: hidden;
                position: relative;
            }
            .sig-pad-canvas {
                display: block;
                width: 100%;
                height: 220px;
                touch-action: none;
                user-select: none;
                -webkit-user-select: none;
                cursor: crosshair;
                background: #ffffff;
            }
            @media (max-width: 740px) {
                .sig-pad-canvas {
                    height: 240px;
                }
            }
            .sig-pad-hint {
                position: absolute;
                inset: 0;
                display: flex;
                align-items: center;
                justify-content: center;
                pointer-events: none;
                color: #94a3b8;
                font-size: 0.875rem;
            }
        </style>
    @endpush

    <div class="{{ $isMobile ? 'mobile-form-page' : 'py-8' }}">
        <div class="{{ $isMobile ? '' : 'mx-auto max-w-3xl px-4 sm:px-6 lg:px-8' }}">
            <div class="{{ $isMobile ? 'mobile-card' : 'rounded-xl border border-gray-100 bg-white p-6 shadow-sm' }}">
                <div class="mb-5 flex items-center justify-between gap-3">
                    <div>
                        <h1 class="{{ $isMobile ? 'mobile-title' : 'text-xl font-semibold text-gray-900' }}">Buat Surat</h1>
                        <p class="{{ $isMobile ? 'mobile-muted' : 'text-sm text-gray-500' }}">Isi detail surat dan bubuhkan tanda tangan Anda pada kotak di bawah.</p>
                    </div>
                    <a href="{{ route($prefix.'index') }}" class="{{ $isMobile ? 'mobile-button' : 'text-sm font-medium text-indigo-600 hover:text-indigo-800' }}">Kembali</a>
                </div>

                @if ($errors->any())
                    <div class="{{ $isMobile ? 'mobile-notice mobile-notice-error' : 'mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700' }}" role="alert">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="letter-form" method="POST" action="{{ route($prefix.'store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-700 mb-1">Jenis Surat</label>
                        <select id="type" name="type" required class="w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach ($types as $key => $label)
                                <option value="{{ $key }}" @selected(old('type', 'cuti') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div id="leave-dates" class="grid grid-cols-1 gap-4 sm:grid-cols-2" style="display: none;">
                        <div>
                            <label for="leave_start" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Mulai</label>
                            <input id="leave_start" name="leave_start" type="date" value="{{ old('leave_start') }}" class="w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label for="leave_end" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Selesai</label>
                            <input id="leave_end" name="leave_end" type="date" value="{{ old('leave_end') }}" class="w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div>
                        <label for="recipient" class="block text-sm font-medium text-gray-700 mb-1">Kepada Yth.</label>
                        <input id="recipient" name="recipient" type="text" required maxlength="255" value="{{ old('recipient') }}" placeholder="Contoh: Head of Human Capital" class="w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label for="subject" class="block text-sm font-medium text-gray-700 mb-1">Perihal</label>
                        <input id="subject" name="subject" type="text" required maxlength="255" value="{{ old('subject') }}" placeholder="Contoh: Permohonan Izin / Cuti" class="w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label for="attachment" class="block text-sm font-medium text-gray-700 mb-1">Lampiran <span class="text-gray-400 font-normal">(opsional)</span></label>
                        <input id="attachment" name="attachment" type="text" maxlength="255" value="{{ old('attachment') }}" placeholder="Contoh: 1 (Satu) Set" class="w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label for="body" class="block text-sm font-medium text-gray-700 mb-1">Isi Surat</label>
                        <textarea id="body" name="body" required rows="6" maxlength="10000" placeholder="Tuliskan isi surat secara lengkap..." class="w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('body') }}</textarea>
                    </div>

                    <div>
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <label for="signature-canvas" class="block text-sm font-medium text-gray-700">Tanda Tangan Pemohon</label>
                            <button type="button" id="sig-clear" class="text-sm font-medium text-red-600 hover:text-red-800">Hapus Tanda Tangan</button>
                        </div>
                        <div class="sig-pad-wrap">
                            <canvas id="signature-canvas" class="sig-pad-canvas" aria-label="Area tanda tangan"></canvas>
                            <span id="sig-hint" class="sig-pad-hint">Goreskan tanda tangan dengan jari atau mouse di sini</span>
                        </div>
                        <input type="hidden" name="signature" id="signature-input" value="">
                        <p id="sig-error" class="mt-1 text-sm text-red-600" style="display: none;"></p>
                        <p class="mt-1 text-xs text-gray-500">Surat yang belum disetujui HC tetap dapat diunduh tanpa tanda QR persetujuan HC.</p>
                    </div>

                    <div class="pt-2 flex flex-wrap items-center gap-3">
                        <button type="submit" class="{{ $isMobile ? 'mobile-button mobile-primary w-full' : 'rounded-md bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-indigo-700' }}">
                            Simpan & Ajukan ke HC
                        </button>
                        <a href="{{ route($prefix.'index') }}" class="{{ $isMobile ? 'mobile-button w-full' : 'rounded-md border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50' }}">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            (function () {
                const typeSelect = document.getElementById('type');
                const leaveDates = document.getElementById('leave-dates');
                const leaveStart = document.getElementById('leave_start');
                const leaveEnd = document.getElementById('leave_end');

                function toggleLeaveDates() {
                    const isCuti = typeSelect.value === 'cuti';
                    leaveDates.style.display = isCuti ? 'grid' : 'none';
                    leaveStart.required = isCuti;
                    leaveEnd.required = isCuti;
                }
                typeSelect.addEventListener('change', toggleLeaveDates);
                toggleLeaveDates();

                const canvas = document.getElementById('signature-canvas');
                const ctx = canvas.getContext('2d');
                const hint = document.getElementById('sig-hint');
                const clearBtn = document.getElementById('sig-clear');
                const sigInput = document.getElementById('signature-input');
                const sigError = document.getElementById('sig-error');
                const form = document.getElementById('letter-form');

                let drawing = false;
                let hasInk = false;
                let lastPoint = null;

                function resizeCanvas() {
                    const rect = canvas.getBoundingClientRect();
                    if (rect.width === 0 || rect.height === 0) return;

                    let snapshot = null;
                    if (hasInk && canvas.width > 0 && canvas.height > 0) {
                        snapshot = document.createElement('canvas');
                        snapshot.width = canvas.width;
                        snapshot.height = canvas.height;
                        snapshot.getContext('2d').drawImage(canvas, 0, 0);
                    }

                    const dpr = Math.min(window.devicePixelRatio || 1, 2);
                    canvas.width = Math.min(Math.round(rect.width * dpr), 1400);
                    canvas.height = Math.min(Math.round(rect.height * dpr), 600);

                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, canvas.width, canvas.height);

                    if (snapshot) {
                        ctx.drawImage(snapshot, 0, 0, canvas.width, canvas.height);
                    }

                    ctx.strokeStyle = '#0f172a';
                    ctx.lineWidth = Math.max(2.5, (canvas.width / rect.width) * 2.2);
                    ctx.lineCap = 'round';
                    ctx.lineJoin = 'round';
                }

                function getPoint(e) {
                    const rect = canvas.getBoundingClientRect();
                    return {
                        x: (e.clientX - rect.left) * (canvas.width / rect.width),
                        y: (e.clientY - rect.top) * (canvas.height / rect.height),
                    };
                }

                function startDraw(e) {
                    if (e.button !== undefined && e.button !== 0 && e.pointerType === 'mouse') return;
                    e.preventDefault();
                    drawing = true;
                    lastPoint = getPoint(e);
                    if (canvas.setPointerCapture) {
                        try { canvas.setPointerCapture(e.pointerId); } catch (_) {}
                    }
                    ctx.beginPath();
                    ctx.arc(lastPoint.x, lastPoint.y, ctx.lineWidth / 2, 0, Math.PI * 2);
                    ctx.fillStyle = '#0f172a';
                    ctx.fill();
                    hasInk = true;
                    hint.style.display = 'none';
                    sigError.style.display = 'none';
                }

                function moveDraw(e) {
                    if (!drawing) return;
                    e.preventDefault();
                    const pt = getPoint(e);
                    ctx.beginPath();
                    ctx.moveTo(lastPoint.x, lastPoint.y);
                    ctx.lineTo(pt.x, pt.y);
                    ctx.stroke();
                    lastPoint = pt;
                    hasInk = true;
                }

                function endDraw(e) {
                    if (!drawing) return;
                    drawing = false;
                    lastPoint = null;
                    if (canvas.releasePointerCapture) {
                        try { canvas.releasePointerCapture(e.pointerId); } catch (_) {}
                    }
                }

                canvas.addEventListener('pointerdown', startDraw);
                canvas.addEventListener('pointermove', moveDraw);
                canvas.addEventListener('pointerup', endDraw);
                canvas.addEventListener('pointercancel', endDraw);

                clearBtn.addEventListener('click', function () {
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, canvas.width, canvas.height);
                    hasInk = false;
                    sigInput.value = '';
                    hint.style.display = 'flex';
                    sigError.style.display = 'none';
                });

                window.addEventListener('resize', resizeCanvas);
                resizeCanvas();

                form.addEventListener('submit', function (e) {
                    if (!hasInk) {
                        e.preventDefault();
                        sigError.textContent = 'Silakan gambar tanda tangan terlebih dahulu.';
                        sigError.style.display = 'block';
                        canvas.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        return;
                    }
                    sigInput.value = canvas.toDataURL('image/png');
                });
            })();
        </script>
    @endpush
</x-app-layout>
