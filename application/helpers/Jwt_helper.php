<?php
use \Firebase\JWT\JWT;
use \Firebase\JWT\Key;

/**
 * Helper penerbitan & verifikasi JWT SSO.
 *
 * Semua token SSO diterbitkan lewat build_sso_token() agar claim konsisten
 * (iss/sub/aud/nbf/jti) dan mudah diaudit.
 */

/**
 * Bangun payload + tanda JWT untuk SSO.
 *
 * Claim:
 *  - iss    : issuer (host SSO, sama dengan config jwt_issuer)
 *  - sub    : subject = userid (menggantikan claim ad-hoc `userid`)
 *  - aud    : audience = daftar app client yang boleh memakai token ini
 *  - jti    : identifier unik (untuk revocation / Tier 2)
 *  - nbf/iat/exp : masa berlaku
 *
 * @param array $user_data  [userid, status_plh, status_plt]
 * @param array $options    [secret, issuer, aud, expire, token_type, family_id]
 * @return string JWT token
 */
function build_sso_token($user_data, $options = [])
{
    $secret   = $options['secret'] ?? '';
    $issuer   = $options['issuer'] ?? '';
    $aud      = $options['aud'] ?? [];
    $expire   = (int) ($options['expire'] ?? 7200);
    $type     = $options['token_type'] ?? 'access';

    $now = time();
    $payload = [
        'iss'   => $issuer,
        'sub'   => (string) $user_data['userid'],
        'aud'   => $aud,
        'jti'   => bin2hex(random_bytes(16)),
        'iat'   => $now,
        'nbf'   => $now,
        'exp'   => $now + $expire,
        // Claim domain-specific (dibaca oleh client)
        'userid'      => $user_data['userid'],
        'status_plh'  => $user_data['status_plh'] ?? '0',
        'status_plt'  => $user_data['status_plt'] ?? '0',
        'typ'         => $type, // access | refresh
    ];

    return JWT::encode($payload, $secret, 'HS256');
}

/**
 * Bangun pasangan access + refresh token.
 *
 * Access token  : pendek (15 mnt), untuk introspection biasa.
 * Refresh token : panjang (8 jam), dipakai sekali → rotasi (family_id sama).
 *
 * Return:
 * [
 *   'access'  => ['token' => ..., 'jti' => ..., 'expires_at' => 'Y-m-d H:i:s'],
 *   'refresh' => ['token' => ..., 'jti' => ..., 'family_id' => ..., 'expires_at' => ...],
 * ]
 */
function build_sso_token_pair($user_data, $options = [])
{
    $secret      = $options['secret'] ?? '';
    $issuer      = $options['issuer'] ?? '';
    $aud         = $options['aud'] ?? [];
    $accessExp   = (int) ($options['access_expire'] ?? 900);
    $refreshExp  = (int) ($options['refresh_expire'] ?? 86400 * 8);

    $family_id = bin2hex(random_bytes(16));

    // Access token
    $accessPayload = _sso_payload($user_data, $options, $family_id, $accessExp, 'access');
    $refreshPayload = _sso_payload($user_data, $options, $family_id, $refreshExp, 'refresh');

    return [
        'access'  => [
            'token'      => JWT::encode($accessPayload, $secret, 'HS256'),
            'jti'        => $accessPayload['jti'],
            'expires_at' => date('Y-m-d H:i:s', time() + $accessExp),
        ],
        'refresh' => [
            'token'      => JWT::encode($refreshPayload, $secret, 'HS256'),
            'jti'        => $refreshPayload['jti'],
            'family_id'  => $family_id,
            'expires_at' => date('Y-m-d H:i:s', time() + $refreshExp),
        ],
    ];
}

/**
 * Bangun payload SSO (dipakai build_sso_token_pair).
 */
function _sso_payload($user_data, $options, $family_id, $expire, $type)
{
    $now = time();
    return [
        'iss'        => $options['issuer'] ?? '',
        'sub'        => (string) $user_data['userid'],
        'aud'        => $options['aud'] ?? [],
        'jti'        => bin2hex(random_bytes(16)),
        'iat'        => $now,
        'nbf'        => $now,
        'exp'        => $now + $expire,
        'userid'     => $user_data['userid'],
        'status_plh' => $user_data['status_plh'] ?? '0',
        'status_plt' => $user_data['status_plt'] ?? '0',
        'typ'        => $type,
        'fam'        => $family_id,
    ];
}

/**
 * Verifikasi JWT SSO (dipakai oleh endpoint introspection).
 *
 * Cek: signature, exp, nbf, dan `iss` harus cocok dengan issuer yang
 * diharapkan. Return payload (array) bila valid, false bila tidak.
 *
 * @param string $token
 * @param array  $options [secret, issuer, leeway]
 * @return array|false
 */
function verify_sso_token($token, $options = [])
{
    $secret   = $options['secret'] ?? '';
    $issuer   = $options['issuer'] ?? '';
    $leeway   = (int) ($options['leeway'] ?? 30);

    try {
        // firebase/php-jwt v7: leeway adalah static property, bukan class.
        $prevLeeway = JWT::$leeway;
        JWT::$leeway = $leeway;
        try {
            $decoded = JWT::decode($token, new Key($secret, 'HS256'));
        } finally {
            JWT::$leeway = $prevLeeway;
        }
    } catch (Exception $e) {
        return false;
    }

    // Verifikasi issuer
    if ($issuer !== '') {
        $got = $decoded->iss ?? '';
        if (!hash_equals((string) $issuer, (string) $got)) {
            return false;
        }
    }

    return (array) $decoded;
}

/**
 * Wrapper lama — pertahankan untuk kompatibilitas kode yang sudah ada.
 */
function generate_jwt($data, $secret_key, $expire_seconds = 3600)
{
    $issuedAt = time();
    $payload = array(
        "iat" => $issuedAt,
        "exp" => $issuedAt + $expire_seconds,
        "data" => $data
    );

    return JWT::encode($payload, $secret_key, 'HS256');
}

function verify_jwt($token, $secret_key)
{
    try {
        $decoded = JWT::decode($token, new \Firebase\JWT\Key($secret_key, 'HS256'));
        return (array) $decoded->data;
    } catch (Exception $e) {
        return false;
    }
}
