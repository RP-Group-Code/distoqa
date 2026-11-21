<?php

namespace App\Http\Controllers;

use App\Support\BranchData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(Request $request): View
    {
        return $this->page($request);
    }

    public function create(Request $request): View
    {
        abort_if(BranchData::id() !== null, 403);
        return $this->page($request, showForm: true);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_if(BranchData::id() !== null, 403);
        $attributes = $this->validateBranch($request);
        DB::table('cabang')->insert($attributes + ['created_at' => now(), 'updated_at' => now()]);

        return redirect()->route('human-capital.branches.index')->with('success', 'Cabang berhasil ditambahkan.');
    }

    public function edit(Request $request, string $branch): View
    {
        return $this->page($request, $this->findBranch($branch), true);
    }

    public function update(Request $request, string $branch): RedirectResponse
    {
        $record = $this->findBranch($branch);
        $attributes = $this->validateBranch($request, (int) $record->id);
        DB::table('cabang')->where('id', $record->id)->whereNull('deleted_at')
            ->update($attributes + ['updated_at' => now()]);

        return redirect()->route('human-capital.branches.index')->with('success', 'Cabang berhasil diubah.');
    }

    private function page(Request $request, ?object $branch = null, bool $showForm = false): View
    {
        $search = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '';
        $branches = BranchData::table('cabang')->whereNull('deleted_at')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('kode', 'like', '%'.$search.'%')->orWhere('nama', 'like', '%'.$search.'%')
                    ->orWhere('Kota', 'like', '%'.$search.'%')->orWhere('Provinsi', 'like', '%'.$search.'%');
            }))->select($this->columns())->orderBy('nama')->paginate(15)->withQueryString();

        return view('human-capital.branches.index', compact('branches', 'branch', 'showForm', 'search'));
    }

    private function findBranch(string $id): object
    {
        abort_unless(ctype_digit($id), 404);
        $branch = BranchData::table('cabang')->where('id', $id)->whereNull('deleted_at')->select($this->columns())->first();
        abort_unless($branch, 404);

        return $branch;
    }

    private function columns(): array
    {
        return ['id', 'kode', 'nama', 'Alamat Lokasi as alamat_lokasi', 'Provinsi as provinsi', 'Kode_Pos as kode_pos', 'Kota as kota'];
    }

    private function validateBranch(Request $request, ?int $id = null): array
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:100', Rule::unique('cabang', 'kode')->ignore($id)],
            'nama' => ['required', 'string', 'max:255'],
            'alamat_lokasi' => ['required', 'string', 'max:112'],
            'provinsi' => ['required', 'string', 'max:112'],
            'kota' => ['required', 'string', 'max:112'],
            'kode_pos' => ['required', 'string', 'max:112'],
        ]);

        // Keep the existing column names and limits in the cabang table.
        return [
            'kode' => $validated['kode'],
            'nama' => $validated['nama'],
            'Alamat Lokasi' => $validated['alamat_lokasi'],
            'Provinsi' => $validated['provinsi'],
            'Kota' => $validated['kota'],
            'Kode_Pos' => $validated['kode_pos'],
        ];
    }
}
