<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserActivitySession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class UserActivityRecorder
{
    private const SESSION_ATTRIBUTE = 'user_activity_key';

    private const LOCATION_SHARING_ATTRIBUTE = 'mobile_location_shared';

    private ?bool $available = null;

    public function available(): bool
    {
        return $this->available ??= Schema::hasTable('user_activity_sessions') && Schema::hasTable('user_activity_logs');
    }

    public function login(User $user, Request $request): void
    {
        $this->setLocationSharing($request, false);
        $this->safely(function () use ($user, $request) {
            DB::transaction(function () use ($user, $request) {
                $old = $this->currentSession($user, $request);
                if ($old && ! $old->ended_at) {
                    $old->update(['ended_at' => $old->expires_at->isPast() ? $old->expires_at : now(), 'end_reason' => 'relogin']);
                }
                $session = $this->startSession($user, $request, true);
                $this->writeLog($user, $session, ['kind' => 'login', 'action' => 'Login']);
            }, 3);
        });
    }

    public function logout(User $user, Request $request): void
    {
        $this->setLocationSharing($request, false);
        $this->safely(function () use ($user, $request) {
            DB::transaction(function () use ($user, $request) {
                $session = $this->currentSession($user, $request);
                if (! $session || $session->ended_at) {
                    return;
                }
                $session->update([
                    'ended_at' => $session->expires_at->isPast() ? $session->expires_at : now(),
                    'logout_at' => now(), 'end_reason' => 'logout',
                ]);
                $this->writeLog($user, $session, ['kind' => 'logout', 'action' => 'Logout']);
            }, 3);
        });
    }

    public function touch(User $user, Request $request, array $device = []): void
    {
        $hasLocation = isset($device['latitude'], $device['longitude']);
        $stoppedSharing = array_key_exists('location_sharing', $device) && $device['location_sharing'] === false;

        if ($stoppedSharing && ! $hasLocation) {
            $this->setLocationSharing($request, false);
        }

        $activeSession = true;
        $this->safely(function () use ($user, $request, $device, $hasLocation, &$activeSession) {
            DB::transaction(function () use ($user, $request, $device, $hasLocation, &$activeSession) {
                $session = $this->currentSession($user, $request);
                if ($session?->ended_at) {
                    $activeSession = false;

                    return; // A request already in flight must not reopen a logged-out session.
                }
                if (! $session || $session->expires_at->isPast()) {
                    $session = $this->startSession($user, $request, false);
                }
                $data = ['last_seen_at' => now(), 'expires_at' => now()->addMinutes(max(1, (int) config('session.lifetime', 120)))];
                if ($hasLocation) {
                    $data += ['latitude' => $device['latitude'], 'longitude' => $device['longitude'], 'location_reported_at' => now()];
                }
                if (isset($device['battery'])) {
                    $data += ['battery' => $device['battery'], 'battery_reported_at' => now()];
                }
                $session->update($data);
            }, 3);
        });

        if ($hasLocation && $activeSession) {
            $this->setLocationSharing($request, true, $user);
        }
    }

    public function setLocationSharing(Request $request, bool $enabled, ?User $user = null): void
    {
        if (! $request->hasSession()) {
            return;
        }

        if ($enabled && $user) {
            $request->session()->put(self::LOCATION_SHARING_ATTRIBUTE, (int) $user->id);
        } else {
            $request->session()->forget(self::LOCATION_SHARING_ATTRIBUTE);
        }
    }

    public function hasActiveLocation(User $user, Request $request): bool
    {
        if (! $request->hasSession() || $request->session()->get(self::LOCATION_SHARING_ATTRIBUTE) !== (int) $user->id) {
            return false;
        }

        if (! $this->available()) {
            return true;
        }

        $key = $request->session()->get(self::SESSION_ATTRIBUTE);
        if (! is_string($key)) {
            return false;
        }

        return UserActivitySession::where('session_key', $key)
            ->where('user_id', $user->id)
            ->where('cabang_id', $user->cabang_id)
            ->whereNull('ended_at')
            ->where('expires_at', '>=', now())
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereNotNull('location_reported_at')
            ->exists();
    }

    public function transaction(User $user, Request $request, string $action, array $documents): void
    {
        $this->safely(function () use ($user, $request, $action, $documents) {
            DB::transaction(function () use ($user, $request, $action, $documents) {
                $session = $this->currentSession($user, $request);
                foreach ($documents as $document) {
                    $this->writeLog($user, $session, [
                        'kind' => 'transaction', 'action' => $action,
                        'document_type' => $document['table'], 'document_id' => $document['id'],
                        'document_no' => $document['doc_no'], 'status' => $document['status'],
                    ]);
                }
            }, 3);
        });
    }

    public function activity(User $user, Request $request, string $action, string $menu, ?string $routeKey = null): void
    {
        $this->safely(function () use ($user, $request, $action, $menu, $routeKey) {
            DB::transaction(function () use ($user, $request, $action, $menu, $routeKey) {
                $session = $this->currentSession($user, $request);
                $this->writeLog($user, $session, [
                    'kind' => 'activity',
                    'action' => mb_substr($action, 0, 100),
                    'document_type' => $routeKey ? mb_substr($routeKey, 0, 64) : null,
                    'document_no' => mb_substr($menu, 0, 255),
                    'status' => $request->method(),
                ]);
            }, 3);
        });
    }

    private function currentSession(User $user, Request $request): ?UserActivitySession
    {
        $key = $request->hasSession() ? $request->session()->get(self::SESSION_ATTRIBUTE) : null;

        return is_string($key) ? UserActivitySession::where('session_key', $key)->where('user_id', $user->id)
            ->where('cabang_id', $user->cabang_id)->lockForUpdate()->first() : null;
    }

    private function startSession(User $user, Request $request, bool $login): UserActivitySession
    {
        $key = $login ? hash('sha256', Str::random(64)) : hash_hmac('sha256',
            $request->session()->getId().'|'.$user->id.'|'.$request->session()->get(self::SESSION_ATTRIBUTE, ''), config('app.key'));
        $session = UserActivitySession::firstOrCreate(['session_key' => $key], [
            'user_id' => $user->id, 'cabang_id' => $user->cabang_id,
            'username' => $user->username, 'nama' => $user->name,
            'started_at' => now(), 'login_at' => $login ? now() : null,
            'last_seen_at' => now(), 'expires_at' => now()->addMinutes(max(1, (int) config('session.lifetime', 120))),
        ]);
        $request->session()->put(self::SESSION_ATTRIBUTE, $key);

        return $session;
    }

    private function writeLog(User $user, ?UserActivitySession $session, array $values): void
    {
        AuditLog::create($values + [
            'user_id' => $user->id, 'cabang_id' => $user->cabang_id,
            'user_activity_session_id' => $session?->id, 'username' => $user->username,
            'nama' => $user->name, 'occurred_at' => now(),
        ]);
    }

    private function safely(callable $callback): void
    {
        try {
            if ($this->available()) {
                $callback();
            }
        } catch (Throwable $exception) {
            report($exception); // Logging failure must not make an already committed transaction look unsuccessful.
        }
    }
}
