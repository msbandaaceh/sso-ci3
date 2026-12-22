<?php
use \Firebase\JWT\JWT;
use \Firebase\JWT\Key;
use \Firebase\JWT\SignatureInvalidException;
use \Firebase\JWT\ExpiredException;

/**
 * Endpoint introspection SSO.
 *
 * @property CI_Config $config
 * @property CI_Input $input
 */

class Api extends CI_Controller
{
    private $jwt_key;
    private $jwt_issuer;
    private $jwt_aud;

    public function __construct()
    {
        parent::__construct();
        $this->handle_cors();
        
        $this->jwt_key = $this->config->item('jwt_key');
        $this->jwt_issuer = $this->config->item('jwt_issuer');
        $this->jwt_aud = $this->_sso_audience();

        // CORS: whitelist origin (sama dengan ApiClient) — JANGAN pakai `*` + credentials.
        $allowed = $this->config->item('cors_allowed_origins');
        $allowed = is_array($allowed) ? $allowed : array();
        $origin = isset($_SERVER['HTTP_ORIGIN']) ? rtrim($_SERVER['HTTP_ORIGIN'], '/') : '';

        if (!empty($origin) && in_array($origin, $allowed, true)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
            header('Access-Control-Allow-Credentials: true');
            header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-Api-Key');
        } else {
            // Origin tidak dikenal: jangan izinkan akses kredensial sama sekali.
            header('Access-Control-Allow-Origin: null');
        }

        // Handle preflight
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            header('Access-Control-Max-Age: 86400');
            http_response_code(204);
            exit;
        }

        header('Content-Type: application/json');
    }

    /**
     * Verifikasi token SSO untuk aplikasi client.
     *
     * Token dibaca dari header `Authorization: Bearer <token>` (diprioritaskan),
     * dengan fallback ke query string `sso_token` untuk kompatibilitas transisi.
     * Endpoint ini WAJIB melewati validasi API key client — tidak open.
     */
    public function cek_token()
    {
        // 1) Wajib validasi API key client dulu (server-to-server).
        if (!$this->_validate_client_api_key()) {
            return;
        }

        // 2) Ambil token: header > query string (query string hanya untuk transisi).
        $token = $this->_extract_bearer_token();
        if ($token === null) {
            $token = $this->input->get('sso_token');
        }

        if (empty($token)) {
            $this->_respond(401, ['status' => 'error', 'message' => 'Token tidak diberikan.']);
            return;
        }

        // 3) Decode + verifikasi signature, exp, nbf.
        try {
            $decoded = JWT::decode($token, new Key($this->jwt_key, 'HS256'));
        } catch (SignatureInvalidException $e) {
            $this->_respond(401, ['status' => 'failed', 'message' => 'Signature token tidak valid.']);
            return;
        } catch (ExpiredException $e) {
            $this->_respond(401, ['status' => 'failed', 'message' => 'Token kedaluwarsa.']);
            return;
        } catch (Exception $e) {
            $this->_respond(401, ['status' => 'failed', 'message' => 'Token tidak valid: ' . $e->getMessage()]);
            return;
        }

        // 4) Verifikasi claim `iss` — token harus berasal dari SSO server ini.
        $issuer = $decoded->iss ?? null;
        $expectedIssuer = rtrim($this->jwt_issuer, '/');
        if ($issuer === null || $issuer !== $expectedIssuer) {
            $this->_respond(401, ['status' => 'failed', 'message' => 'Issuer token tidak dikenali.']);
            return;
        }

        // 5) Tier 2 — cek revocation (jti) di token store. Access token yang
        //    sudah dicabut (logout / block / reuse) langsung ditolak, tanpa
        //    menunggu exp.
        $this->load->model('ModelSsoToken', 'sso_token');
        $jti = $decoded->jti ?? null;
        if ($jti) {
            $row = $this->sso_token->get_revocation($jti);
            if ($row !== null && $row['revoked_at'] !== null) {
                $this->_respond(401, ['status' => 'revoked', 'message' => 'Token telah dicabut (' . $row['revoked_reason'] . ').']);
                return;
            }
        }

        // 6) Cek status user: block & aktif di DB (catches user yang baru
        //    di-block, atau userid yang dihapus — token signature valid tapi
        //    user sudah tidak boleh akses).
        $userid = $decoded->userid ?? ($decoded->sub ?? null);
        $user = $this->_user_active($userid);
        if ($user === false) {
            $this->_respond(403, ['status' => 'blocked', 'message' => 'Akun tidak aktif / diblokir.']);
            return;
        }

        $this->_respond(200, [
            'status' => 'success',
            'user' => [
                'userid' => $userid,
                'status_plh' => $decoded->status_plh ?? '0',
                'status_plt' => $decoded->status_plt ?? '0'
            ]
        ]);
    }

    /**
     * Cek apakah userid masih ada & tidak di-block di sys_users.
     *
     * @param mixed $userid
     * @return bool|array false bila tidak aktif / diblokir, array row bila aktif
     */
    private function _user_active($userid)
    {
        if ($userid === null || $userid === '') {
            return false;
        }
        $this->db->where('userid', $userid);
        $this->db->where('block', 0);
        $row = $this->db->get('sys_users')->row_array();
        return $row ?: false;
    }

    /**
     * Endpoint refresh token.
     *
     * Client mengirim refresh token (cookie sso_refresh_token) → SSO
     * memvalidasi, melakukan rotasi (cabut refresh lama, terbitkan refresh
     * baru + access baru), dan deteksi reuse (bila refresh lama sudah
     * pernah dicabut, seluruh family dicabut).
     *
     * Respon:
     *  200 + {access, refresh, jti}   : refresh sukses
     *  401 + {status:"revoked"}        : refresh dicabut / reuse → client logout
     *  401 + {status:"failed"}         : refresh token tidak valid
     */
    public function refresh_token()
    {
        if (!$this->_validate_client_api_key()) {
            return;
        }

        // Ambil refresh token: header Bearer > query/body.
        $token = $this->_extract_bearer_token();
        if ($token === null) {
            $token = $this->input->get('refresh_token');
            if ($token === null) {
                $raw = file_get_contents('php://input');
                $body = json_decode($raw, true);
                if (is_array($body)) {
                    $token = $body['refresh_token'] ?? null;
                }
            }
        }

        if (empty($token)) {
            $this->_respond(401, ['status' => 'failed', 'message' => 'Refresh token tidak diberikan.']);
            return;
        }

        $this->load->model('ModelSsoToken', 'sso_token');

        // Decode (tanpa wajib iss check ketat — tetap cek signature + exp).
        try {
            $decoded = JWT::decode($token, new Key($this->jwt_key, 'HS256'));
        } catch (Exception $e) {
            $this->_respond(401, ['status' => 'failed', 'message' => 'Refresh token tidak valid: ' . $e->getMessage()]);
            return;
        }

        // Harus memang refresh token.
        if (($decoded->typ ?? 'access') !== 'refresh') {
            $this->_respond(401, ['status' => 'failed', 'message' => 'Token bukan refresh token.']);
            return;
        }

        $jti = $decoded->jti ?? null;
        $family = $decoded->fam ?? ($decoded->family_id ?? null);

        // Deteksi reuse: refresh token yang sudah dicabut dipakai lagi →
        // seluruh family dicabut (kemungkinan token dicuri).
        if ($this->sso_token->reuse_detected($jti)) {
            $this->sso_token->revoke_family($family, 'reuse');
            $this->_respond(401, ['status' => 'revoked', 'message' => 'Refresh token reused, seluruh sesi dicabut.']);
            return;
        }

        // Refresh token wajib masih aktif (tidak dicabut).
        $refreshRow = $this->sso_token->get_refresh($jti);
        if ($refreshRow === null) {
            $this->_respond(401, ['status' => 'revoked', 'message' => 'Refresh token tidak aktif / tidak dikenal.']);
            return;
        }

        // User masih harus aktif & tidak di-block.
        $userid = $decoded->userid ?? $decoded->sub;
        if ($this->_user_active($userid) === false) {
            $this->_respond(403, ['status' => 'blocked', 'message' => 'Akun tidak aktif / diblokir.']);
            return;
        }

        // Cabut refresh lama (rotasi: dipakai sekali).
        $this->sso_token->revoke($jti, 'rotated');

        // Terbitkan pasangan token baru (family yang sama).
        $pair = $this->_issue_pair($userid, $decoded->status_plh ?? '0', $decoded->status_plt ?? '0', $family);

        $this->_respond(200, [
            'status' => 'success',
            'access' => $pair['access']['token'],
            'refresh' => $pair['refresh']['token'],
            'expires_in' => (int) $this->config->item('jwt_access_expire'),
        ]);
    }

    /**
     * Terbitkan pasangan access+refresh token untuk refresh, dengan family_id
     * yang sudah ada (dipertahankan agar rotasi stays dalam family yang sama).
     */
    private function _issue_pair($userid, $plh, $plt, $family_id)
    {
        $this->load->model('ModelSsoToken', 'sso_token');

        $accessExp = (int) $this->config->item('jwt_access_expire');
        $refreshExp = (int) $this->config->item('jwt_refresh_expire');

        $now = time();
        $family = $family_id ?: bin2hex(random_bytes(16));

        $accessPayload = [
            'iss' => $this->jwt_issuer,
            'sub' => (string) $userid,
            'aud' => $this->jwt_aud,
            'jti' => bin2hex(random_bytes(16)),
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $accessExp,
            'userid' => $userid,
            'status_plh' => $plh,
            'status_plt' => $plt,
            'typ' => 'access',
            'fam' => $family,
        ];
        $refreshPayload = [
            'iss' => $this->jwt_issuer,
            'sub' => (string) $userid,
            'aud' => $this->jwt_aud,
            'jti' => bin2hex(random_bytes(16)),
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $refreshExp,
            'userid' => $userid,
            'status_plh' => $plh,
            'status_plt' => $plt,
            'typ' => 'refresh',
            'fam' => $family,
        ];

        $accessToken = JWT::encode($accessPayload, $this->jwt_key, 'HS256');
        $refreshToken = JWT::encode($refreshPayload, $this->jwt_key, 'HS256');

        $this->sso_token->store([
            'jti' => $accessPayload['jti'],
            'userid' => $userid,
            'token_type' => 'access',
            'family_id' => $family,
            'status_plh' => $plh,
            'status_plt' => $plt,
            'device' => null,
            'expires_at' => date('Y-m-d H:i:s', $now + $accessExp),
        ]);
        $this->sso_token->store([
            'jti' => $refreshPayload['jti'],
            'userid' => $userid,
            'token_type' => 'refresh',
            'family_id' => $family,
            'status_plh' => $plh,
            'status_plt' => $plt,
            'device' => null,
            'expires_at' => date('Y-m-d H:i:s', $now + $refreshExp),
        ]);

        return [
            'access' => ['token' => $accessToken, 'jti' => $accessPayload['jti'], 'expires_at' => date('Y-m-d H:i:s', $now + $accessExp)],
            'refresh' => ['token' => $refreshToken, 'jti' => $refreshPayload['jti'], 'family_id' => $family, 'expires_at' => date('Y-m-d H:i:s', $now + $refreshExp)],
        ];
    }

    /**
     * Endpoint revoke/logout terpusat.
     *
     * Client memanggil saat user logout dari app-nya. SSO mencabut semua
     * token (access + refresh) milik userid — sehingga token di app lain
     * juga hangus, bukan menunggu exp. Bisa juga dipanggil oleh admin SSO
     * saat mem-block user (reason "block").
     */
    public function revoke()
    {
        if (!$this->_validate_client_api_key()) {
            return;
        }

        $this->load->model('ModelSsoToken', 'sso_token');

        // Ambil userid + reason: query > JSON body (client SSO sends in body).
        $userid = $this->input->get('userid');
        $reason = $this->input->get('reason', 'logout');

        if (empty($userid)) {
            $raw = @file_get_contents('php://input');
            $body = json_decode($raw, true);
            if (is_array($body)) {
                $userid = $body['userid'] ?? null;
                if (empty($reason) || $reason === 'logout') {
                    $reason = $body['reason'] ?? $reason;
                }
            }
        }

        if (empty($userid)) {
            $token = $this->_extract_bearer_token();
            if ($token) {
                try {
                    $decoded = JWT::decode($token, new Key($this->jwt_key, 'HS256'));
                    $userid = $decoded->userid ?? $decoded->sub;
                } catch (Exception $e) {
                    // decode gagal, lanjut tanpa userid
                }
            }
        }

        if (empty($userid)) {
            $this->_respond(400, ['status' => 'error', 'message' => 'userid tidak diberikan.']);
            return;
        }

        $this->sso_token->revoke_all_for_user($userid, $reason);

        $this->_respond(200, ['status' => 'success', 'message' => 'Semua token untuk userid ' . $userid . ' dicabut.']);
    }

    /**
     * Turunkan audience SSO dari whitelist CORS + sso_server + api client aktif.
     * Dipakai endpoint refresh agar token yang di-refresh memiliki aud sama
     * dengan token awal (konsisten dengan penerbitan di HalamanLogin).
     */
    private function _sso_audience()
    {
        $aud = [];
        $cors = $this->config->item('cors_allowed_origins');
        if (is_array($cors)) {
            foreach ($cors as $origin) {
                $host = parse_url($origin, PHP_URL_HOST);
                if ($host) {
                    $aud[] = $host;
                }
            }
        }
        $ssoHost = parse_url((string) $this->config->item('sso_server'), PHP_URL_HOST);
        if ($ssoHost) {
            $aud[] = $ssoHost;
        }
        foreach (['api_izincuti', 'api_rapat'] as $cfg) {
            $h = parse_url((string) $this->config->item($cfg), PHP_URL_HOST);
            if ($h) {
                $aud[] = $h;
            }
        }
        return array_values(array_unique($aud));
    }

    /**
     * Baca token dari header `Authorization: Bearer <token>`.
     * Return null bila tidak ada / format salah.
     */
    private function _extract_bearer_token()
    {
        $auth = '';
        // PHP: Authorization header biasanya tersedia lewat getallheaders().
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            foreach ($headers as $k => $v) {
                if (strcasecmp($k, 'Authorization') === 0) {
                    $auth = $v;
                    break;
                }
            }
        }
        // Fallback ke $_SERVER
        if ($auth === '') {
            $auth = $_SERVER['HTTP_AUTHORIZATION']
                ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
                ?? '';
        }

        if ($auth === '' || stripos($auth, 'bearer ') !== 0) {
            return null;
        }

        $token = trim(substr($auth, 7));
        return $token !== '' ? $token : null;
    }

    /**
     * Validasi API key client (query string / header / body JSON).
     * Mirip pola di ApiClient.
     */
    private function _validate_client_api_key()
    {
        $expected = (string) $this->config->item('api_key');
        $key = $this->input->get('api_key');

        if (empty($key) && function_exists('getallheaders')) {
            $headers = getallheaders();
            $key = $headers['X-Api-Key'] ?? $headers['x-api-key'] ?? null;
        }

        if (empty($key)) {
            $raw = file_get_contents('php://input');
            if (!empty($raw)) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $key = $decoded['api_key'] ?? null;
                }
            }
        }

        if (empty($key) || !hash_equals($expected, (string) $key)) {
            $this->_respond(401, ['status' => 'error', 'message' => 'API key tidak valid.']);
            return false;
        }

        return true;
    }

    private function _respond($code, $payload)
    {
        http_response_code($code);
        echo json_encode($payload);
    }

    public function get_ip()
    {
        $ip = $this->input->ip_address();

        $response = [
            'status' => true,
            'ip' => $ip
        ];

        return $this->output
            ->set_status_header(200)
            ->set_content_type('application/json')
            ->set_output(json_encode($response));
    }

    private function handle_cors()
    {
        $origin = $this->input->get_request_header('Origin');
        $allowed_origins = $this->config->item('cors_allowed_origins');

        if (!is_array($allowed_origins)) {
            $allowed_origins = array();
        }

        $is_allowed = (
            !empty($origin) &&
            in_array($origin, $allowed_origins, true)
        );

        if ($is_allowed) {
            $this->output->set_header(
                'Access-Control-Allow-Origin: ' . $origin
            );

            $this->output->set_header('Vary: Origin');
        }

        // Tangani preflight request
        if ($this->input->method(true) === 'OPTIONS') {

            if (!$is_allowed) {
                $this->output
                    ->set_status_header(403)
                    ->set_output('');

                $this->output->_display();
                exit;
            }

            $this->output
                ->set_header(
                    'Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS'
                )
                ->set_header(
                    'Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With'
                )
                ->set_status_header(204)
                ->set_output('');

            $this->output->_display();
            exit;
        }
    }

}
