<?php

namespace App\Http\Controllers;

use App\Support\BranchData;
use App\Models\Salesman;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SalesmanController extends Controller
{
    public function index(): View
    {
        $salesmen = Salesman::query()
            ->with('user')
            ->latest()
            ->get();

        return view('salesmen.index', compact('salesmen'));
    }

    public function create(): View
    {
        return view('salesmen.create', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSalesman($request);
        $this->storeUploadedPhotos($request, $validated);

        Salesman::create($validated);

        return redirect()->route('salesmen.index')->with('success', 'Salesman berhasil ditambahkan.');
    }

    public function edit(Salesman $salesman): View
    {
        return view('salesmen.edit', array_merge(
            ['salesman' => $salesman],
            $this->formOptions($salesman)
        ));
    }

    public function update(Request $request, Salesman $salesman): RedirectResponse
    {
        $validated = $this->validateSalesman($request, $salesman);
        $this->storeUploadedPhotos($request, $validated, $salesman);

        $salesman->update($validated);

        return redirect()->route('salesmen.index')->with('success', 'Salesman berhasil diubah.');
    }

    public function destroy(Salesman $salesman): RedirectResponse
    {
        try {
            $salesman->delete();

            return redirect()->route('salesmen.index')->with('success', 'Salesman berhasil dihapus.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('salesmen.index')->with('error', 'Salesman tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    protected function validateSalesman(Request $request, ?Salesman $salesman = null): array
    {
        return $request->validate([
            'user_id' => ['nullable', 'exists:users,id'],
            'kode' => ['required', 'string', 'max:100', Rule::unique('salesman', 'kode')->ignore($salesman?->id)],
            'nama' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:32'],
            'npwp' => ['nullable', 'string', 'max:32'],
            'tempat_lahir' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir' => ['nullable', 'date'],
            'jenis_kelamin' => ['nullable', Rule::in(['male', 'female'])],
            'alamat' => ['nullable', 'string'],
            'kontak' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'foto_ktp' => ['nullable', 'image', 'max:2048'],
            'foto_profile' => ['nullable', 'image', 'max:4096'],
            'area' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
    }

    protected function formOptions(?Salesman $salesman = null): array
    {
        $users = BranchData::scope(User::query(), 'users')
            ->where(function ($query) use ($salesman): void {
                $query->whereDoesntHave('salesman');

                if ($salesman?->user_id) {
                    $query->orWhereKey($salesman->user_id);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'email']);

        return compact('users');
    }

    private function storeUploadedPhotos(Request $request, array &$validated, ?Salesman $salesman = null): void
    {
        foreach (['foto_ktp', 'foto_profile'] as $field) {
            if (! $request->hasFile($field)) {
                unset($validated[$field]);
                continue;
            }

            if ($salesman?->{$field}) {
                Storage::disk('public')->delete($salesman->{$field});
            }

            $validated[$field] = $request->file($field)->store('salesmen', 'public');
        }
    }
}
