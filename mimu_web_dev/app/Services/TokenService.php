<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class TokenService
{
    private const ACCESS_MINUTES = 15;
    private const REFRESH_DAYS = 30;

    public function createSession(
        User $user,
        Request $request,
        ?string $familyId = null,
        $expiresAt = null
    ): array {

        $sessionId = (string) Str::uuid();
        $familyId = $familyId ?? (string) Str::uuid();

        $refreshToken = bin2hex(random_bytes(32));

        $now = now();

        $refreshExpiresAt = $expiresAt
            ?? $now->copy()->addDays(self::REFRESH_DAYS);

        DB::table('refresh_sessions')->insert([
            'id' => $sessionId,
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $refreshToken),
            'family_id' => $familyId,
            'client_type' => 'ANDROID',
            'created_at' => $now,
            'expires_at' => $refreshExpiresAt,
            'last_used_at' => null,
            'revoked_at' => null,
            'replaced_session_id' => null,
            'user_agent' => $request->userAgent(),
            'ip_address' => $request->ip(),
        ]);

        return [
            'token_type' => 'Bearer',
            'access_token' => $this->createAccessToken(
                $user,
                $sessionId
            ),
            'expires_in' => self::ACCESS_MINUTES * 60,
            'refresh_token' => $refreshToken,
            'refresh_expires_at' =>
                $refreshExpiresAt->toIso8601String(),
        ];
    }

    public function createAccessToken(
        User $user,
        string $sessionId
    ): string {

        return Crypt::encryptString(
            json_encode([
                'type' => 'mimu_access',
                'user_id' => $user->id,
                'session_id' => $sessionId,
                'issued_at' => now()->timestamp,
                'expires_at' => now()
                    ->addMinutes(self::ACCESS_MINUTES)
                    ->timestamp,
            ], JSON_THROW_ON_ERROR)
        );
    }

    public function revokeSession(string $sessionId): void
    {
        DB::table('refresh_sessions')
            ->where('id', $sessionId)
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => now(),
            ]);
    }

    public function revokeAllSessions(string $userId): void
    {
        DB::table('refresh_sessions')
            ->where('user_id', $userId)
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => now(),
            ]);
    }

    public function revokeFamily(string $familyId): void
    {
        DB::table('refresh_sessions')
            ->where('family_id', $familyId)
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => now(),
            ]);
    }
}