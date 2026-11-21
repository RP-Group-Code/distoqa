<x-form-section submit="createTeam">
    <x-slot name="title">
        Detail Teams Group
    </x-slot>

    <x-slot name="description">
        Buat grup untuk kolaborasi dan kelola anggotanya dari halaman pengaturan grup.
    </x-slot>

    <x-slot name="form">
        <div class="col-span-6">
            <x-label value="Pemilik Grup" />

            <div class="flex items-center mt-2">
                <img class="size-12 rounded-full object-cover" src="{{ $this->user->profile_photo_url }}" alt="{{ $this->user->name }}">

                <div class="ms-4 leading-tight">
                    <div class="text-gray-900">{{ $this->user->name }}</div>
                    <div class="text-gray-700 text-sm">{{ $this->user->email }}</div>
                </div>
            </div>
        </div>

        <div class="col-span-6 sm:col-span-4">
            <x-label for="name" value="Nama Grup" />
            <x-input id="name" type="text" class="mt-1 block w-full" wire:model="state.name" autofocus />
            <x-input-error for="name" class="mt-2" />
        </div>
    </x-slot>

    <x-slot name="actions">
        <x-button>
            Buat Grup
        </x-button>
    </x-slot>
</x-form-section>
