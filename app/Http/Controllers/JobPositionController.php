<?php

namespace App\Http\Controllers;

use App\Models\JobPosition;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobPositionController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '';
        $positions = JobPosition::query()->withCount('employees')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('kode', 'like', '%'.$search.'%')->orWhere('nama', 'like', '%'.$search.'%');
            }))->orderBy('nama')->paginate(15)->withQueryString();

        return view('human-capital.positions.index', compact('positions', 'search'));
    }

    public function create(): View
    {
        return view('human-capital.positions.form', ['position' => new JobPosition]);
    }

    public function store(Request $request): RedirectResponse
    {
        JobPosition::create($this->validatePosition($request));

        return redirect()->route('human-capital.positions.index')->with('success', 'Jabatan berhasil ditambahkan.');
    }

    public function edit(JobPosition $position): View
    {
        return view('human-capital.positions.form', compact('position'));
    }

    public function update(Request $request, JobPosition $position): RedirectResponse
    {
        $position->update($this->validatePosition($request, $position));

        return redirect()->route('human-capital.positions.index')->with('success', 'Jabatan berhasil diubah.');
    }

    public function destroy(JobPosition $position): RedirectResponse
    {
        if ($position->employees()->exists()) {
            return back()->with('error', 'Jabatan masih dipakai pegawai. Ubah status menjadi tidak aktif jika tidak digunakan lagi.');
        }

        try {
            $position->delete();
        } catch (QueryException $exception) {
            report($exception);

            return back()->with('error', 'Jabatan tidak bisa dihapus karena masih dipakai data lain.');
        }

        return redirect()->route('human-capital.positions.index')->with('success', 'Jabatan berhasil dihapus.');
    }

    private function validatePosition(Request $request, ?JobPosition $position = null): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:100', Rule::unique('jabatan', 'kode')->ignore($position?->id)],
            'nama' => ['required', 'string', 'max:255'],
            'kategori' => ['required', Rule::in(array_keys(JobPosition::EMPLOYMENT_CATEGORIES))],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'tanggung_jawab' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
    }
}
