<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\UserActivitySession;
use App\Support\BranchData;
use App\Support\UserActivityRecorder;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request, UserActivityRecorder $recorder): View
    {
        abort_unless($request->user()->isAdmin() && BranchData::id() !== null, 403);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'user' => ['nullable', 'integer', 'min:1']]);
        $search = trim($filters['q'] ?? '');
        $ready = $recorder->available();
        $users = $history = $sessions = $selectedUser = null;
        $lastTransactions = collect();
        $lastActivities = collect();
        if ($ready) {
            $now = now()->toDateTimeString();
            $end = '(CASE WHEN ended_at IS NOT NULL THEN ended_at WHEN expires_at < ? THEN expires_at ELSE ? END)';
            $duration = DB::getDriverName() === 'sqlite'
                ? "MAX(0, CAST(strftime('%s', $end) AS INTEGER) - CAST(strftime('%s', started_at) AS INTEGER))"
                : "GREATEST(0, TIMESTAMPDIFF(SECOND, started_at, $end))";
            $totals = DB::table('user_activity_sessions')->where('cabang_id', BranchData::id())->select('user_id')
                ->selectRaw('SUM('.$duration.') as runtime_seconds, MAX(login_at) as last_logon, MAX(logout_at) as last_logout, MAX(last_seen_at) as last_seen', [$now, $now])
                ->selectRaw('MAX(CASE WHEN ended_at IS NULL AND expires_at >= ? THEN 1 ELSE 0 END) as online', [$now])
                ->groupBy('user_id');
            $latestTransaction = AuditLog::whereColumn('user_id', 'users.id')->where('cabang_id', BranchData::id())
                ->where('kind', 'transaction')->latest('id')->limit(1)->select('id');
            $latestActivity = AuditLog::whereColumn('user_id', 'users.id')->where('cabang_id', BranchData::id())
                ->where('kind', 'activity')->latest('id')->limit(1)->select('id');
            $users = BranchData::table('users')->leftJoinSub($totals, 'activity', fn ($join) => $join->on('activity.user_id', '=', 'users.id'))
                ->select('users.id', 'users.username', 'users.name', 'activity.runtime_seconds', 'activity.last_logon', 'activity.last_logout', 'activity.last_seen', 'activity.online')
                ->selectSub($latestTransaction, 'last_transaction_id')
                ->selectSub($latestActivity, 'last_activity_id')
                ->addSelect([
                    'last_latitude' => $this->deviceValue('latitude', 'location_reported_at'),
                    'last_longitude' => $this->deviceValue('longitude', 'location_reported_at'),
                    'location_reported_at' => $this->deviceValue('location_reported_at', 'location_reported_at'),
                    'last_battery' => $this->deviceValue('battery', 'battery_reported_at'),
                    'battery_reported_at' => $this->deviceValue('battery_reported_at', 'battery_reported_at'),
                ])
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query->where('users.username', 'like', '%'.$search.'%')->orWhere('users.name', 'like', '%'.$search.'%')))
                ->orderBy('users.name')->orderBy('users.id')->paginate(15)->withQueryString();
            $lastTransactions = AuditLog::where('cabang_id', BranchData::id())->whereIn('id', $users->pluck('last_transaction_id')->filter())->get()->keyBy('id');
            $lastActivities = AuditLog::where('cabang_id', BranchData::id())->whereIn('id', $users->pluck('last_activity_id')->filter())->get()->keyBy('id');
            if (isset($filters['user'])) {
                $selectedUser = BranchData::table('users')->where('id', $filters['user'])->first(['id', 'username', 'name']);
                abort_unless($selectedUser, 404);
                $history = AuditLog::where('cabang_id', BranchData::id())->where('user_id', $selectedUser->id)
                    ->latest('id')->paginate(20, ['*'], 'history_page')->withQueryString();
                $sessions = UserActivitySession::where('cabang_id', BranchData::id())->where('user_id', $selectedUser->id)
                    ->latest('started_at')->latest('id')->paginate(10, ['*'], 'sessions_page')->withQueryString();
            }
        }

        return view('user-logs.index', compact('ready', 'users', 'lastTransactions', 'lastActivities', 'search', 'selectedUser', 'history', 'sessions'));
    }

    public function heartbeat(Request $request, UserActivityRecorder $recorder): Response
    {
        $device = $request->validate([
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'battery' => ['nullable', 'integer', 'between:0,100'],
            'location_sharing' => ['sometimes', 'boolean'],
            'user_id' => ['prohibited'], 'session_key' => ['prohibited'], 'runtime_seconds' => ['prohibited'],
            'action' => ['prohibited'], 'login_at' => ['prohibited'], 'logout_at' => ['prohibited'],
        ]);
        $recorder->touch($request->user(), $request, $device);

        if (($device['location_sharing'] ?? null) === false) {
            $request->session()->forget('transaction_location');
        } elseif (isset($device['latitude'], $device['longitude']) && ($device['location_sharing'] ?? null) === true) {
            $request->session()->put('transaction_location', [
                'user_id' => $request->user()->id,
                'reported_at' => now()->timestamp,
            ]);
        }

        return response()->noContent();
    }

    private function deviceValue(string $column, string $timestamp): Builder
    {
        return DB::table('user_activity_sessions')->whereColumn('user_id', 'users.id')->where('cabang_id', BranchData::id())
            ->whereNotNull($timestamp)->latest($timestamp)->latest('id')->limit(1)->select($column);
    }
}
