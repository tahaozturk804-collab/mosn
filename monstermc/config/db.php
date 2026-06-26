<?php
require_once __DIR__ . '/config.php';

// ============================================================
//  Supabase HTTP Helper
//  Tüm veritabanı işlemleri bu sınıftan geçer
// ============================================================
class Supabase {

    private static function request(string $method, string $path, array $body = [], array $extraHeaders = []): array {
        $url = SUPABASE_URL . '/rest/v1/' . ltrim($path, '/');

        $headers = [
            'Content-Type: application/json',
            'apikey: '        . SUPABASE_SERVICE_KEY,
            'Authorization: Bearer ' . SUPABASE_SERVICE_KEY,
            'Prefer: return=representation',
        ];

        foreach ($extraHeaders as $h) {
            $headers[] = $h;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
        ]);

        if (!empty($body)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }

        $raw  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = json_decode($raw, true);
        return ['code' => $code, 'data' => $data, 'raw' => $raw];
    }

    // ── SELECT ────────────────────────────────────────────────
    public static function select(string $table, string $query = ''): array {
        $path = $table . ($query ? "?$query" : '');
        $r = self::request('GET', $path);
        return is_array($r['data']) ? $r['data'] : [];
    }

    public static function selectOne(string $table, string $query = ''): ?array {
        $rows = self::select($table, $query . '&limit=1');
        return $rows[0] ?? null;
    }

    // ── INSERT ────────────────────────────────────────────────
    public static function insert(string $table, array $data): ?array {
        $r = self::request('POST', $table, $data);
        if (is_array($r['data']) && !isset($r['data']['code'])) {
            return $r['data'][0] ?? $r['data'];
        }
        return null;
    }

    // ── UPDATE ────────────────────────────────────────────────
    public static function update(string $table, string $filter, array $data): bool {
        $r = self::request('PATCH', "$table?$filter", $data);
        return $r['code'] >= 200 && $r['code'] < 300;
    }

    // ── DELETE ────────────────────────────────────────────────
    public static function delete(string $table, string $filter): bool {
        $r = self::request('DELETE', "$table?$filter");
        return $r['code'] >= 200 && $r['code'] < 300;
    }

    // ── RPC (fonksiyon çağrısı) ───────────────────────────────
    public static function rpc(string $fn, array $params = []): mixed {
        $url = SUPABASE_URL . '/rest/v1/rpc/' . $fn;
        $headers = [
            'Content-Type: application/json',
            'apikey: '        . SUPABASE_SERVICE_KEY,
            'Authorization: Bearer ' . SUPABASE_SERVICE_KEY,
        ];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_POSTFIELDS     => json_encode($params),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
        return json_decode($raw, true);
    }
}

// ============================================================
//  JWT Yardımcı (imzalama / doğrulama)
// ============================================================
class JWT {
    public static function encode(array $payload): string {
        $header  = self::b64(['alg' => 'HS256', 'typ' => 'JWT']);
        $payload['exp'] = time() + SESSION_TTL;
        $pay     = self::b64($payload);
        $sig     = hash_hmac('sha256', "$header.$pay", JWT_SECRET, true);
        return "$header.$pay." . rtrim(strtr(base64_encode($sig), '+/', '-_'), '=');
    }

    public static function decode(string $token): ?array {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;
        [$header, $payload, $sig] = $parts;
        $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', "$header.$payload", JWT_SECRET, true)), '+/', '-_'), '=');
        if (!hash_equals($expected, $sig)) return null;
        $data = json_decode(self::b64d($payload), true);
        if (!$data || (isset($data['exp']) && $data['exp'] < time())) return null;
        return $data;
    }

    private static function b64(array $data): string {
        return rtrim(strtr(base64_encode(json_encode($data)), '+/', '-_'), '=');
    }
    private static function b64d(string $b64): string {
        return base64_decode(strtr($b64, '-_', '+/'));
    }
}

// ============================================================
//  API Yardımcı
// ============================================================
function json_ok(mixed $data = null): void {
    echo json_encode(['ok' => true, 'data' => $data]);
    exit;
}

function json_err(string $error, int $code = 400): void {
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $error]);
    exit;
}

function get_token(): ?string {
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (str_starts_with($h, 'Bearer ')) return substr($h, 7);
    return $_COOKIE['mc_token'] ?? null;
}

function auth_required(): array {
    $token = get_token();
    if (!$token) json_err('Giriş gerekli.', 401);
    $payload = JWT::decode($token);
    if (!$payload) json_err('Oturum süresi dolmuş.', 401);
    return $payload;           // ['username' => ..., 'role' => ...]
}

function is_kurucu(array $payload): bool {
    return strtolower($payload['role'] ?? '') === 'kurucu';
}

function require_kurucu(array $payload): void {
    if (!is_kurucu($payload)) json_err('Yetki yok.', 403);
}

function body(): array {
    static $b = null;
    if ($b === null) $b = json_decode(file_get_contents('php://input'), true) ?? [];
    return $b;
}
