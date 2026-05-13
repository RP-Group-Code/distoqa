<x-guest-layout>
    <div class="min-h-screen bg-gray-100">
        <div class="mx-auto flex min-h-screen w-full max-w-2xl items-center justify-center px-4 py-10 sm:px-6 lg:px-8">
            <div class="w-full rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
                <h1 class="text-2xl font-semibold text-gray-900">Two Factor Setup</h1>
                <p class="mt-2 text-sm text-gray-600">
                    Konfirmasi ulang password, lalu scan QR dan masukkan OTP untuk mengaktifkan Two Factor.
                </p>

                @if (session('status'))
                    <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                        {{ session('status') }}
                    </div>
                @endif

                <x-validation-errors class="mt-4" />

                @if (! $readyToScan || ! filled(Auth::user()->two_factor_secret))
                    <form method="POST" action="{{ route('twofactor.setup.start') }}" class="mt-6 space-y-4">
                        @csrf

                        <div>
                            <x-label for="password" value="{{ __('Confirm Password') }}" />
                            <x-input id="password" class="mt-1 block w-full" type="password" name="password" required autofocus autocomplete="current-password" />
                        </div>

                        <div class="flex items-center justify-end">
                            <x-button>
                                {{ __('Confirm Password') }}
                            </x-button>
                        </div>
                    </form>
                @else
                    <div class="mt-6">
                        <p class="text-sm font-medium text-gray-800">Scan QR code berikut:</p>
                        <div class="mt-4 flex justify-center rounded-xl border border-gray-200 bg-white p-5">
                            {!! Auth::user()->twoFactorQrCodeSvg() !!}
                        </div>

                        <p class="mt-4 text-center text-sm text-gray-600">
                            Setup Key: <span class="font-semibold text-gray-800">{{ decrypt(Auth::user()->two_factor_secret) }}</span>
                        </p>

                        <form method="POST" action="{{ route('twofactor.setup.confirm') }}" class="mt-6 space-y-4">
                            @csrf

                            <div>
                                <x-label for="code" value="{{ __('OTP Code') }}" />
                                <x-input id="code" class="mt-1 block w-full" type="text" name="code" :value="old('code')" required inputmode="numeric" autofocus autocomplete="one-time-code" />
                            </div>

                            <div class="flex items-center justify-end gap-3">
                                <a
                                    href="{{ route('twofactor.setup') }}"
                                    class="inline-flex items-center rounded-md border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50"
                                >
                                    Scan Ulang
                                </a>

                                <x-button>
                                    {{ __('Submit OTP') }}
                                </x-button>
                            </div>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-guest-layout>
