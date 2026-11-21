<?php

namespace App\Http\Controllers;

use App\Support\BranchData;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\JobPosition;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganizationChartController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'cabang_id' => ['nullable', 'integer', Rule::exists('cabang', 'id')->whereNull('deleted_at')],
        ]);
        $branches = BranchData::scope(Branch::query(), 'cabang')->orderByRaw('CASE WHEN kode = ? THEN 0 ELSE 1 END', ['0001'])->orderBy('nama')
            ->get(['id', 'kode', 'nama', 'Kota as kota', 'Provinsi as provinsi']);
        $selectedBranch = $branches->firstWhere('id', $validated['cabang_id'] ?? null);
        $levels = collect();
        $employeeCount = 0;

        if ($selectedBranch) {
            $employees = Employee::where('cabang_id', $selectedBranch->id)->where('status', 'active')
                ->with('jobPosition:id,kode,nama,kategori')
                ->get(['id', 'nip', 'nama', 'jabatan_id', 'grade'])
                ->sort(fn ($left, $right) => ((int) $right->grade <=> (int) $left->grade) ?: strcasecmp($left->nama, $right->nama));
            $employeeCount = $employees->count();
            $colors = ['#6366f1', '#2563eb', '#0891b2', '#d97706', '#059669', '#64748b'];
            foreach (JobPosition::EMPLOYMENT_CATEGORIES as $category => $rule) {
                $members = $employees->filter(fn ($employee) => $employee->jobPosition?->kategori === $category);
                $accent = $colors[array_search($category, array_keys(JobPosition::EMPLOYMENT_CATEGORIES), true)];
                if ($members->isNotEmpty()) {
                    $levels->push($this->level($members, $rule['label'], $rule['grade_min'].'–'.$rule['grade_max'], $accent));
                }
            }

            $uncategorized = $employees->filter(fn ($employee) => ! array_key_exists($employee->jobPosition?->kategori ?? '', JobPosition::EMPLOYMENT_CATEGORIES));
            if ($uncategorized->isNotEmpty()) {
                $levels->push($this->level($uncategorized, 'Belum Dikategorikan', null, '#64748b'));
            }
        }

        return view('human-capital.organization-chart', compact('branches', 'selectedBranch', 'levels', 'employeeCount'));
    }

    private function level(Collection $members, string $label, ?string $gradeRange, string $accent): array
    {
        $positions = $members->groupBy('jabatan_id')->map(fn ($employees) => [
            'name' => $employees->first()->jobPosition?->nama ?? 'Jabatan belum tersedia',
            'employees' => $employees->values(),
        ])->sortBy('name')->values();

        return ['label' => $label, 'gradeRange' => $gradeRange, 'accent' => $accent, 'count' => $members->count(), 'positions' => $positions];
    }
}
