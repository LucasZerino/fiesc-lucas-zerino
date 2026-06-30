<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Implementação mínima de JWT (HS256), sem dependências externas.
 * Usada para autenticação stateless entre o frontend (origem separada) e a API.
 */
final class Jwt
{
    private static function secret(): string
    {
        $config = require BASE_PATH . '/config/config.php';
        return (string) $config['app']['jwt_secret'];
    }

    public static function encode(array $payload, int $ttlSeconds = 3600): string
    {
        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        $now = time();
        $payload = array_merge($payload, ['iat' => $now, 'exp' => $now + $ttlSeconds]);

        $segments = [
            self::base64UrlEncode(json_encode($header, JSON_UNESCAPED_UNICODE)),
            self::base64UrlEncode(json_encode($payload, JSON_UNESCAPED_UNICODE)),
        ];
        $signingInput = implode('.', $segments);
        $signature = hash_hmac('sha256', $signingInput, self::secret(), true);
        $segments[] = self::base64UrlEncode($signature);

        return implode('.', $segments);
    }

    /**
     * Decodifica e valida o token. Retorna o payload ou null se inválido/expirado.
     */
    public static function decode(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        [$h, $p, $s] = $parts;

        $expected = self::base64UrlEncode(
            hash_hmac('sha256', "$h.$p", self::secret(), true)
        );
        if (!hash_equals($expected, $s)) {
            return null;
        }

        $payload = json_decode(self::base64UrlDecode($p), true);
        if (!is_array($payload)) {
            return null;
        }
        if (isset($payload['exp']) && time() >= (int) $payload['exp']) {
            return null;
        }

        return $payload;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/')) ?: '';
    }
}
