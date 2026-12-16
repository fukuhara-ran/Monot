<?php

namespace App\Support;

use Firebase\JWT\JWT;

class WsTokenIssuer
{
    /**
     * Issue a short-lived JWT scoped to a user, workspace, and page.
     *
     * Claims mirror the Hocuspocus contract: sub (user uuid), wid (workspace
     * uuid), pid (page uuid), and jti for replay rejection.
     *
     * @return array{token: string, expires_in: int}
     */
    public static function issue(string $sub, string $wid, string $pid): array
    {
        $expiresIn = (int) config('services.ws.token_ttl', 120);
        $issuedAt = time();

        $token = JWT::encode([
            'sub' => $sub,
            'wid' => $wid,
            'pid' => $pid,
            'jti' => bin2hex(random_bytes(16)),
            'iss' => 'monot',
            'iat' => $issuedAt,
            'exp' => $issuedAt + $expiresIn,
        ], (string) config('services.ws.token_secret'), 'HS256');

        return ['token' => $token, 'expires_in' => $expiresIn];
    }
}
