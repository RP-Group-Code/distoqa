<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\GroupCustomer;
use App\Models\Salesman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(): View
    {
        $customers = Customer::query()
            ->with(['groupCustomer', 'salesman'])
            ->latest()
            ->get();

        return view('customers.index', compact('customers'));
    }

    public function create(): View
    {
        return view('customers.create', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCustomer($request);
        $validated['status'] = 'inactive';
        $mobile = $request->routeIs('mobile.*');
        if ($mobile) {
            $validated['salesman_id'] = $request->user()->salesman?->id;
        }
        $this->storeUploadedPhotos($request, $validated);

        Customer::create($validated);

        return redirect()->to($mobile ? route('mobile.listing', 'customers') : route('customers.index'))
            ->with('success', 'Customer berhasil ditambahkan.');
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', array_merge(
            ['customer' => $customer],
            $this->formOptions()
        ));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $this->validateCustomer($request, $customer);
        $this->storeUploadedPhotos($request, $validated, $customer);

        $customer->update($validated);

        return redirect()->route('customers.index')->with('success', 'Customer berhasil diubah.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        try {
            $customer->delete();

            return redirect()->route('customers.index')->with('success', 'Customer berhasil dihapus.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('customers.index')->with('error', 'Customer tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    protected function validateCustomer(Request $request, ?Customer $customer = null): array
    {
        return $request->validate([
            'group_customer_id' => ['required', 'exists:group_customer,id'],
            'salesman_id' => $request->routeIs('mobile.*') ? ['exclude'] : ['nullable', 'exists:salesman,id'],
            'kode' => ['required', 'string', 'max:100', Rule::unique('customer', 'kode')->ignore($customer?->id)],
            'nama' => ['required', 'string', 'max:255'],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'alamat' => ['nullable', 'string'],
            'nik' => ['nullable', 'string', 'max:32'],
            'npwp' => ['nullable', 'string', 'max:32'],
            'kontak' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'foto_ktp' => ['nullable', 'image', 'max:2048'],
            'foto_tempat' => ['nullable', 'image', 'max:4096'],
            'status' => $request->routeIs('mobile.*') ? ['exclude'] : ['required', Rule::in(['active', 'inactive'])],
        ]);
    }

    protected function formOptions(): array
    {
        return [
            'groupCustomers' => GroupCustomer::query()
                ->orderBy('nama')
                ->get(['id', 'kode', 'nama']),
            'salesmen' => Salesman::query()
                ->where('status', 'active')
                ->orderBy('nama')
                ->get(['id', 'kode', 'nama']),
        ];
    }

    private function storeUploadedPhotos(Request $request, array &$validated, ?Customer $customer = null): void
    {
        foreach (['foto_ktp', 'foto_tempat'] as $field) {
            if (! $request->hasFile($field)) {
                unset($validated[$field]);
                continue;
            }

            if ($customer?->{$field}) {
                Storage::disk('public')->delete($customer->{$field});
            }

            $validated[$field] = $request->file($field)->store('customers', 'public');
        }
    }

    public function toggleStatus(Customer $customer): RedirectResponse
    {
        $customer->update([
            'status' => $customer->status === 'active' ? 'inactive' : 'active',
        ]);

        return redirect()->route('customers.index')->with('success', 'Status customer berhasil diubah.');
    }
}
