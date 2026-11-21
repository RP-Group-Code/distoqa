@if (session('success'))
    <div role="status" class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-700">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div role="alert" class="mb-4 rounded-md border border-rose-200 bg-rose-50 px-4 py-2 text-sm text-rose-700">{{ session('error') }}</div>
@endif
<x-validation-errors class="mb-4" />
