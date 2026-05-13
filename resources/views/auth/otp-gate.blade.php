<x-guest-layout>
    <div class="min-h-screen bg-gray-100">
        <div class="mx-auto flex min-h-screen w-full max-w-xl items-center justify-center px-4 py-10 sm:px-6 lg:px-8">
            <div class="w-full rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h1 class="text-xl font-semibold text-gray-900">Verifikasi OTP</h1>
                <p class="mt-2 text-sm text-gray-600">
                    Masukkan kode OTP dari aplikasi authenticator kamu untuk melanjutkan.
                </p>

                @if (session('status'))
                    <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                        {{ session('status') }}
                    </div>
                @endif

                <x-validation-errors class="mt-4" />

                <form method="POST" action="{{ route('otp.gate.verify') }}" class="mt-4" x-data="{ useRecovery: false }">
                    @csrf

                    <div x-show="!useRecovery">
                        <x-label for="code" value="{{ __('OTP Code') }}" />
                        <x-input id="code" class="mt-1 block w-full" type="text" name="code" :value="old('code')" inputmode="numeric" autofocus autocomplete="one-time-code" />
                    </div>

                    <div x-cloak x-show="useRecovery">
                        <x-label for="recovery_code" value="{{ __('Recovery Code') }}" />
                        <x-input id="recovery_code" class="mt-1 block w-full" type="text" name="recovery_code" :value="old('recovery_code')" autocomplete="one-time-code" />
                        <p class="mt-2 text-xs text-gray-500">
                            Gunakan recovery code jika tidak bisa akses aplikasi authenticator.
                        </p>
                    </div>

                    <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-end">
                        <button
                            type="button"
                            class="inline-flex items-center justify-center rounded-md border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50"
                            @click="useRecovery = !useRecovery"
                        >
                            <span x-show="!useRecovery">Gunakan Recovery Code</span>
                            <span x-cloak x-show="useRecovery">Gunakan OTP Code</span>
                        </button>

                        <a
                            href="{{ route('twofactor.setup') }}"
                            class="inline-flex items-center justify-center rounded-md border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 transition hover:bg-indigo-100"
                        >
                            Scan Two Factory
                        </a>

                        <x-button>
                            {{ __('Submit OTP') }}
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-guest-layout>
