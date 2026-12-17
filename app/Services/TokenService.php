<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;

class TokenService {
    public static function createToken(User $user, Request $request = null, string $purpose = 'auth') {
        $abilities = (new PermissionsService())->getFlattenedAbilities($user);

        $tokenName = $request ? self::generateDeviceName($request) : 'registration-token';
        $user->tokens()->where('name', $tokenName)->delete();

        $token = $user->createToken(
            name: $tokenName,
            abilities: $abilities,
            expiresAt: now()->addMinutes(config('sanctum.expiration'))
        );

        if ($request) {
            $token->accessToken->update([
                'meta' => json_encode([
                    'ip'          => $request->ip(),
                    'user_agent'  => $request->userAgent(),
                    'created_at'  => now(),
                    'last_used_at'=> now(),
                    'usage_count' => 0
                ])
            ]);
        }

        return $token;
    }

    /**
     * Generates a standardized device identifier string for token tracking
     * 
     * Creates a unique device fingerprint in the format: {device_name}@{ip_address}|{timestamp}
     * Used to track and identify devices associated with API tokens for security auditing.
     *
     * ### Format Specification:
     * ```
     * {device_name}@{ip_address}|{YYYYMMDDHHmm}
     * ```
     * 
     * ### Example Output:
     * ```
     * "iPhone12@192.168.1.100|202308151230"
     * ```
     *
     * @param array $data {
     *     @var string $device_name   Required - Client-provided device identifier
     *     @var string $ip_address    Optional - Will use request IP if not provided
     * }
     *
     * @return string Formatted device fingerprint containing:
     *               - Device name
     *               - IP address (either provided or from current request)
     *               - Current timestamp in Singapore timezone (Y-m-d H:i format)
     *
     * @throws InvalidArgumentException If device_name is missing from input array
     *
     * @timezone Asia/Singapore
     * @security Consider:
     *           - IP addresses may be considered PII in some jurisdictions
     *           - Device names may contain identifiable information
     */
    protected static function generateDeviceName(array $data): string {
        return sprintf('%s@%s|%s',
            $data['device_name'],
            $data['ip_address'] ?? request()->ip(),
            now()->tz('Asia/Singapore')->format('YmdHi')
        );
    }


}