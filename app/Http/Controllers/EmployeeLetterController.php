<?php

namespace App\Http\Controllers;

use App\Models\EmployeeLetter;
use App\Support\BranchData;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmployeeLetterController extends Controller
{
    private function admin(Request $request): bool
    {
        return $request->routeIs('human-capital.letters.*');
    }

    private function prefix(Request $request): string
    {
        return $this->admin($request) ? 'human-capital.letters.' : 'mobile.letters.';
    }

    private function visible(Request $request)
    {
        return EmployeeLetter::query()
            ->when(! $this->admin($request), fn ($query) => $query->where('user_id', $request->user()->id))
            ->when($this->admin($request) && BranchData::id() !== null, fn ($query) => $query->where('cabang_id', BranchData::id()));
    }

    public function index(Request $request)
    {
        $available = Schema::hasTable('employee_letters');
        $letters = $available ? $this->visible($request)->select(['id', 'number', 'creator_name', 'type', 'subject', 'status', 'created_at'])->latest('id')->paginate(15) : null;

        return view('letters.index', ['letters' => $letters, 'available' => $available, 'prefix' => $this->prefix($request), 'admin' => $this->admin($request)]);
    }

    public function create(Request $request)
    {
        abort_unless(Schema::hasTable('employee_letters'), 503, 'Fitur surat belum tersedia.');
        return view('letters.create', ['prefix' => $this->prefix($request)]);
    }

    public function store(Request $request)
    {
        abort_unless(Schema::hasTable('employee_letters'), 503, 'Fitur surat belum tersedia.');
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(EmployeeLetter::TYPES))],
            'recipient' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'attachment' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'leave_start' => ['nullable', 'required_if:type,cuti', 'date_format:Y-m-d'],
            'leave_end' => ['nullable', 'required_if:type,cuti', 'date_format:Y-m-d', 'after_or_equal:leave_start'],
            'signature' => ['required', 'string', 'max:350000'],
        ]);
        $signature = $this->validateSignature($data['signature']);
        $company = trim((string) config('letters.company_name'));
        if ($company === '') {
            throw ValidationException::withMessages(['company' => 'Nama perusahaan belum diatur. Hubungi administrator.']);
        }
        $cabangId = $request->user()->cabang_id;
        if (! $cabangId) {
            throw ValidationException::withMessages(['cabang_id' => 'Cabang pengguna belum diatur. Hubungi administrator.']);
        }
        $token = (string) Str::uuid();
        $letter = EmployeeLetter::create([
            'verification_token' => $token, 'number' => 'SUR-'.now()->format('Ymd').'-'.strtoupper(substr(str_replace('-', '', $token), 0, 12)),
            'user_id' => $request->user()->id, 'cabang_id' => $cabangId,
            'creator_name' => $request->user()->name, 'company_name' => $company,
            'type' => $data['type'], 'recipient' => $data['recipient'], 'subject' => $data['subject'],
            'attachment' => $data['attachment'] ?? null, 'body' => $data['body'],
            'leave_start' => $data['type'] === 'cuti' ? ($data['leave_start'] ?? null) : null,
            'leave_end' => $data['type'] === 'cuti' ? ($data['leave_end'] ?? null) : null,
            'signature_png' => $signature, 'status' => 'pending',
        ]);

        return redirect()->route($this->prefix($request).'show', $letter->id)->with('success', 'Surat dibuat dan menunggu persetujuan HC.');
    }

    public function show(Request $request, int $id)
    {
        $letter = $this->visible($request)->findOrFail($id);
        return response()->view('letters.show', ['letter' => $letter, 'prefix' => $this->prefix($request), 'admin' => $this->admin($request), 'qr' => $this->qr($letter)])->header('Cache-Control', 'private, no-store');
    }

    public function print(Request $request, int $id)
    {
        $letter = $this->visible($request)->findOrFail($id);
        return response()->view('letters.document', ['letter' => $letter, 'qr' => $this->qr($letter), 'print' => true])->header('Cache-Control', 'private, no-store');
    }

    public function download(Request $request, int $id)
    {
        $letter = $this->visible($request)->findOrFail($id);
        return Pdf::loadView('letters.document', ['letter' => $letter, 'qr' => $this->qr($letter), 'print' => false])
            ->setPaper('a4')->download($letter->number.'.pdf')->header('Cache-Control', 'private, no-store');
    }

    public function approve(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $letter = $this->visible($request)->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($letter->status === 'pending', 409, 'Surat sudah diproses.');
            $letter->update(['status' => 'approved', 'approved_by' => $request->user()->id, 'approver_name' => $request->user()->name, 'approved_at' => now()]);
        });

        return back()->with('success', 'Surat telah disetujui.');
    }

    public function verify(string $token)
    {
        abort_unless(Schema::hasTable('employee_letters'), 404);
        $letter = EmployeeLetter::where('verification_token', $token)->where('status', 'approved')->firstOrFail(['number', 'company_name', 'approver_name', 'approved_at']);
        return response()->view('letters.verify', compact('letter'))->header('Cache-Control', 'private, no-store');
    }

    private function qr(EmployeeLetter $letter): ?string
    {
        if ($letter->status !== 'approved') return null;
        $url = URL::signedRoute('letters.verify', ['token' => $letter->verification_token]);
        $matrix = Encoder::encode($url, ErrorCorrectionLevel::M())->getMatrix();
        $size = $matrix->getWidth();
        $margin = 4;
        $total = $size + 2 * $margin;
        $rects = '';
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($matrix->get($x, $y) === 1) {
                    $rects .= '<rect x="'.($x + $margin).'" y="'.($y + $margin).'" width="1" height="1"/>';
                }
            }
        }
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$total.' '.$total.'" shape-rendering="crispEdges">'
            .'<rect width="'.$total.'" height="'.$total.'" fill="#ffffff"/>'
            .'<g fill="#000000">'.$rects.'</g></svg>';
        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    private function validateSignature(string $data): string
    {
        if (! str_starts_with($data, 'data:image/png;base64,')) throw ValidationException::withMessages(['signature' => 'Tanda tangan harus berupa gambar PNG.']);
        $bytes = base64_decode(substr($data, 22), true);
        $signature = "\x89PNG\r\n\x1a\n";
        if ($bytes === false || strlen($bytes) > 262144 || ! str_starts_with($bytes, $signature)) {
            throw ValidationException::withMessages(['signature' => 'Gambar tanda tangan tidak valid.']);
        }
        $info = @getimagesizefromstring($bytes);
        if (! $info || $info[2] !== IMAGETYPE_PNG || $info[0] < 10 || $info[1] < 10 || $info[0] > 1600 || $info[1] > 800) {
            throw ValidationException::withMessages(['signature' => 'Gambar tanda tangan tidak valid.']);
        }
        if (function_exists('imagecreatefromstring')) {
            $image = @imagecreatefromstring($bytes);
            if (! $image) {
                throw ValidationException::withMessages(['signature' => 'Gambar tanda tangan tidak valid.']);
            }
            $ink = 0;
            for ($y = 0; $y < $info[1] && $ink < 8; $y++) for ($x = 0; $x < $info[0] && $ink < 8; $x++) {
                $color = imagecolorsforindex($image, imagecolorat($image, $x, $y));
                if ($color['alpha'] < 110 && $color['red'] + $color['green'] + $color['blue'] < 450) $ink++;
            }
            imagedestroy($image);
            if ($ink < 8) {
                throw ValidationException::withMessages(['signature' => 'Silakan gambar tanda tangan terlebih dahulu.']);
            }
        }
        return base64_encode($bytes);
    }
}
