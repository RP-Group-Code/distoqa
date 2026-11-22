<?php

namespace App\Http\Controllers;

use App\Models\GroupCustomer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GroupCustomerController extends Controller
{
    public function index(): View
    {
        $groupCustomers = GroupCustomer::query()->latest()->get();

        return view('group-customers.index', compact('groupCustomers'));
    }

    public function create(): View
    {
        return view('group-customers.create');
    }

    public function validateCreation(Request $request): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:100', Rule::unique('group_customer', 'kode')],
            'nama' => ['required', 'string', 'max:255'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCreation($request);

        GroupCustomer::create($validated);

        return redirect()->route('group-customers.index')->with('success', 'Group Customer berhasil ditambahkan.');
    }

    public function edit(GroupCustomer $groupCustomer): View
    {
        return view('group-customers.edit', compact('groupCustomer'));
    }

    public function update(Request $request, GroupCustomer $groupCustomer): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:100', Rule::unique('group_customer', 'kode')->ignore($groupCustomer->id)],
            'nama' => ['required', 'string', 'max:255'],
        ]);

        $groupCustomer->update($validated);

        return redirect()->route('group-customers.index')->with('success', 'Group Customer berhasil diubah.');
    }

    public function destroy(GroupCustomer $groupCustomer): RedirectResponse
    {
        try {
            $groupCustomer->delete();

            return redirect()->route('group-customers.index')->with('success', 'Group Customer berhasil dihapus.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('group-customers.index')->with('error', 'Group Customer tidak bisa dihapus karena masih dipakai data lain.');
        }
    }
}
