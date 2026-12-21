<?php
// File: application/controllers/HalamanLogin.php (SSO Server)
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * @property CI_Config $config
 * @property CI_Input $input
 * @property ModelLogin $login
 * @property ModelPegawai $pegawai
 * @property ModelUtama $utama
 * @property ModelPlh $plh
 * @property ModelNotifikasi $notif
 * @property ModelPlh $plh
 * @property ModelSsoToken $sso_token
 * @property CI_Encryption $encryption
 * @property CI_Session $session
 * @property CI_Form_validation $form_validation
 */

class HalamanLogin extends CI_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->jwt_key = $this->config->item('jwt_key');
        $this->jwt_issuer = $this->config->item('jwt_issuer');
        $this->jwt_aud = $this->_sso_audience();
        $this->load->model('ModelLogin', 'login');
        $this->load->model('ModelNotifikasi', 'notif');
        $this->load->model('pengaturan/ModelPlh', 'plh');
        $this->load->model('ModelUtama', 'utama');
        $this->load->model('ModelJabatan', 'jabatan');
        $this->load->model('pengaturan/ModelPegawai', 'pegawai');
        $this->load->model('pengaturan/ModelUser', 'user');
        $this->load->model('ModelSsoToken', 'sso_token');
    }

    /**
     * Audience = semua app client yang boleh memakai token SSO.
     * Diturunkan dari whitelist CORS + sso_server agar konsisten dengan
     * endpoint introspection.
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
        // SSO server sendiri juga boleh memakai tokennya (mis. dashboard SSO).
        $ssoHost = parse_url((string) $this->config->item('sso_server'), PHP_URL_HOST);
        if ($ssoHost) {
            $aud[] = $ssoHost;
        }
        // Client aktif lain (IzinCuti, Rapat) juga boleh memakai token SSO.
        foreach (['api_izincuti', 'api_rapat'] as $cfg) {
            $h = parse_url((string) $this->config->item($cfg), PHP_URL_HOST);
            if ($h) {
                $aud[] = $h;
            }
        }
        return array_values(array_unique($aud));
    }

    /**
     * Terbitkan pasangan access + refresh token, simpan jti keduanya ke
     * token store (untuk revocation/refresh), dan set cookie sso_token
     * (access) + sso_refresh_token (refresh) di domain subdomain.
     *
     * Access token  pendek (15 mnt), refresh token panjang (8 jam, rotasi).
     *
     * @return array token pair (hasil build_sso_token_pair)
     */
    private function _issue_sso_tokens($user_data)
    {
        $pair = build_sso_token_pair($user_data, [
            'secret' => $this->jwt_key,
            'issuer' => $this->jwt_issuer,
            'aud' => $this->jwt_aud,
            'access_expire' => (int) $this->config->item('jwt_access_expire'),
            'refresh_expire' => (int) $this->config->item('jwt_refresh_expire'),
        ]);

        $cookie_domain = $this->config->item('cookie_domain');
        $device = $this->input->user_agent();

        // Simpan access token (untuk revocation saat introspection)
        $this->sso_token->store([
            'jti' => $pair['access']['jti'],
            'userid' => $user_data['userid'],
            'token_type' => 'access',
            'family_id' => $pair['refresh']['family_id'],
            'status_plh' => $user_data['status_plh'] ?? '0',
            'status_plt' => $user_data['status_plt'] ?? '0',
            'device' => $device,
            'expires_at' => $pair['access']['expires_at'],
        ]);

        // Simpan refresh token (untuk rotasi + reuse-detection)
        $this->sso_token->store([
            'jti' => $pair['refresh']['jti'],
            'userid' => $user_data['userid'],
            'token_type' => 'refresh',
            'family_id' => $pair['refresh']['family_id'],
            'status_plh' => $user_data['status_plh'] ?? '0',
            'status_plt' => $user_data['status_plt'] ?? '0',
            'device' => $device,
            'expires_at' => $pair['refresh']['expires_at'],
        ]);

        $accessExp = (int) $this->config->item('jwt_access_expire');
        $refreshExp = (int) $this->config->item('jwt_refresh_expire');

        setcookie('sso_token', $pair['access']['token'], [
            'expires' => time() + $accessExp,
            'path' => '/',
            'domain' => $cookie_domain,
            'secure' => $this->config->item('cookie_secure'),
            'httponly' => $this->config->item('cookie_httponly'),
            'samesite' => $this->config->item('cookie_samesite'),
        ]);

        setcookie('sso_refresh_token', $pair['refresh']['token'], [
            'expires' => time() + $refreshExp,
            'path' => '/',
            'domain' => $cookie_domain,
            'secure' => $this->config->item('cookie_secure'),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);

        return $pair;
    }

    /**
     * Hapus cookie token (access + refresh) — dipanggil saat logout.
     */
    private function _clear_sso_cookies()
    {
        $cookie_domain = $this->config->item('cookie_domain');

        // 1. Hapus sso_token
        setcookie('sso_token', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'domain' => $cookie_domain,
            'secure' => $this->config->item('cookie_secure'),
            'httponly' => $this->config->item('cookie_httponly'),
            'samesite' => 'Lax' // tambahin ini biar gak diblok browser baru
        ]);

        // 2. Hapus refresh_token
        setcookie('sso_refresh_token', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'domain' => $cookie_domain,
            'secure' => $this->config->item('cookie_secure'),
            'httponly' => $this->config->item('cookie_httponly'),
            'samesite' => 'Lax'
        ]);

        // 3. Hapus redirect_to - ini pakai helper CI, parameternya beda
        delete_cookie('redirect_to', $cookie_domain, '/', '');
    }

    /**
     * Cegah open-redirect: hanya izinkan target di dalam domain SSO
     * (subdomain cookie_domain). Return target yang aman, atau null bila
     * tidak valid sehingga caller redirect ke base_url() sebagai fallback.
     *
     * @param string|null $rawRedirect Nilai mentah dari cookie/GET
     * @return string|null URL aman atau null
     */
    private function _safe_redirect_target($rawRedirect)
    {
        if (empty($rawRedirect)) {
            return null;
        }

        $decoded = is_string($rawRedirect) ? urldecode($rawRedirect) : (string) $rawRedirect;

        // Format relatif (mis. '/login', 'dashboard') → aman.
        if (strpos($decoded, '://') === false && strpos($decoded, '\\') === false) {
            // Jangan izinkan protokol-relative `//evil.com`
            if (strpos($decoded, '//') === 0) {
                return null;
            }
            return $decoded;
        }

        // Format absolut: host wajib berada di dalam domain cookie / sso_server.
        $host = (string) parse_url($decoded, PHP_URL_HOST);
        if ($host === '') {
            return null;
        }

        $cookieDomain = (string) $this->config->item('cookie_domain');
        $cookieDomain = ltrim($cookieDomain, '.');
        $allowedHosts = [$cookieDomain];

        // Tambahkan host sso_server bila ada.
        $ssoHost = parse_url((string) $this->config->item('sso_server'), PHP_URL_HOST);
        if ($ssoHost) {
            $allowedHosts[] = $ssoHost;
        }

        foreach ($allowedHosts as $allowed) {
            if ($allowed === '' || $host === $allowed || substr($host, -(strlen($allowed) + 1)) === '.' . $allowed) {
                return $decoded;
            }
        }

        return null;
    }

    public function index()
    {
        $data['nama_satker'] = $this->login->get_konfigurasi('4')->row()->value;
        $data['logo_satker'] = 'assets/dokumen/' . $this->login->get_konfigurasi('22')->row()->value;
        $data['nama_app'] = $this->login->get_konfigurasi('1')->row()->value;
        $data['title_app'] = $this->login->get_konfigurasi('2')->row()->value;
        $this->load->view('form_login', $data);
    }

    public function proses_login()
    {
        $this->form_validation->set_rules('username', 'Username Pengguna', 'trim|required|max_length[18]');
        $this->form_validation->set_rules('password', 'Password', 'trim|required');
        $this->form_validation->set_message(['required' => '%s Tidak Boleh Kosong', 'max_length' => '%s Tidak Boleh Melebihi 18 Karakter']);

        if ($this->form_validation->run() == FALSE) {
            $data['nama_satker'] = $this->login->get_konfigurasi('4')->row()->value;
            $data['logo_satker'] = 'assets/dokumen/' . $this->login->get_konfigurasi('22')->row()->value;
            $data['nama_app'] = $this->login->get_konfigurasi('1')->row()->value;
            $data['title_app'] = $this->login->get_konfigurasi('2')->row()->value;
            $data['validation_errors'] = validation_errors();
            $this->load->view('form_login', $data);
            return;
        }

        $username = $this->input->post('username');
        $password = $this->input->post('password');

        // Ambil jumlah percobaan login dari sesi
        $login_attempts = $this->session->userdata('login_attempts') ? $this->session->userdata('login_attempts') : 0;

        if ($login_attempts >= 3) {
            $captcha_response = trim($this->input->post('g-recaptcha-response'));
            if ($captcha_response == '') {
                $this->session->set_flashdata('message', '1');
                redirect('login');
                return;
            }

            $keySecret = $this->config->item('captcha');
            $check = array('secret' => $keySecret, 'response' => $captcha_response);
            $startProcess = curl_init();

            curl_setopt($startProcess, CURLOPT_URL, "https://www.google.com/recaptcha/api/siteverify");
            curl_setopt($startProcess, CURLOPT_POST, true);
            curl_setopt($startProcess, CURLOPT_POSTFIELDS, http_build_query($check));
            curl_setopt($startProcess, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($startProcess, CURLOPT_RETURNTRANSFER, true);

            $receiveData = curl_exec($startProcess);

            if ($receiveData === false) {
                // Handle cURL error
                $this->session->set_flashdata('login_error', 'Gagal Login, Captcha belum di pilih');
                redirect('login');
                return;
            }

            $finalResponse = json_decode($receiveData, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                // Handle JSON decode error
                $this->session->set_flashdata('login_error', 'Gagal Login, Captcha belum di pilih');
                redirect('login');
                return;
            }

            if (!$finalResponse['success']) {
                $this->session->set_flashdata('login_error', 'Gagal Login, Captcha belum di pilih');
                redirect('login');
                return;
            }
        }

        $queryUser = $this->user->get_data_user_login($username);

        if ($queryUser->num_rows() == 1) {
            $code = $queryUser->row()->code_activation;
            $stored_hash = $queryUser->row()->password;
            $userid = $queryUser->row()->userid;

            // Gunakan verify_password yang support MD5 (legacy) dan modern hash
            if ($this->hash_helper->verify_password($password, $code, $stored_hash)) {
                // Auto-rehash: Jika password menggunakan hash lama (MD5), upgrade ke modern hash
                if ($this->hash_helper->needs_rehash($stored_hash)) {
                    $new_hash = $this->hash_helper->hash_password($password);
                    // Update password hash di database
                    $this->login->update_password_hash($userid, $new_hash);
                }

                $this->session->sess_regenerate();

                $queryNamaSatker = $this->login->get_konfigurasi('4');
                $queryKotaSatker = $this->login->get_konfigurasi('27');
                $queryLogoSatker = $this->login->get_konfigurasi('22');
                $queryNamaApp = $this->login->get_konfigurasi('1');
                $queryKopSatker = $this->login->get_konfigurasi('15');
                $queryKodeSatker = $this->login->get_konfigurasi('23');

                $this->session->set_userdata([
                    'logged_in' => TRUE,
                    'logo_satker' => site_url('assets/dokumen/' . $queryLogoSatker->row()->value),
                    'kop_satker' => site_url('assets/dokumen/' . $queryKopSatker->row()->value),
                    'nama_satker' => $queryNamaSatker->row()->value,
                    'kota_satker' => $queryKotaSatker->row()->value,
                    'kode_satker' => $queryKodeSatker->row()->value,
                    'nama_app' => $queryNamaApp->row()->value,
                    'title' => $queryNamaApp->row()->value . ' ' . $queryNamaSatker->row()->value,
                    'sso_db' => $this->config->item('sso_db'),
                    'sso_server' => $this->config->item('sso_server')
                ]);

                # Cek apakah user merupakan plh/plt
                $cekPlh = $this->plh->get_data_plh($queryUser->row()->pegawai_id);

                if ($cekPlh->num_rows() > 0) {
                    $this->session->set_userdata([
                        'userid' => $queryUser->row()->userid,
                        'fullname' => $queryUser->row()->fullname,
                        'id_plh' => $cekPlh->row()->plh_id_jabatan,
                        'plh_jabatan' => $cekPlh->row()->nama_jabatan
                    ]);

                    redirect('pilih_role');
                } else {
                    # Periksa apakah ada pegawai lain yang ditunjuk sebagai plh/plt dari jabatan anda
                    #die(var_dump($queryUser->row()->jab_id));
                    $cekPegawaiPlh = $this->plh->cek_plh_jabatan_pegawai($queryUser->row()->jab_id);
                    if ($cekPegawaiPlh->num_rows() > 0 && $cekPegawaiPlh->row()->pegawai_id) {
                        $this->session->set_flashdata('pegawai_plh', '1');
                    }

                    $cookie_domain = $this->config->item('cookie_domain');

                    $this->_issue_sso_tokens([
                        'userid' => $queryUser->row()->userid,
                        'status_plh' => '0',
                        'status_plt' => '0',
                    ]);

                    $redirect = $this->_safe_redirect_target($_COOKIE['redirect_to'] ?? null);
                    // Hapus cookie redirect_to yang sudah dipakai.
                    setcookie('redirect_to', '', time() - 300, '/', $cookie_domain);

                    $data_login = array(
                        'userid' => $queryUser->row()->userid,
                        'host_address' => $this->input->ip_address(),
                        'user_agent' => $this->input->user_agent()
                    );

                    $this->login->log_online($data_login);
                    $this->login->last_online($queryUser->row()->userid, array('last_login' => date('Y-m-d H:i:s')));

                    $this->session->set_userdata([
                        'userid' => $queryUser->row()->userid,
                        'pegawai_id' => $queryUser->row()->pegawai_id,
                        'fullname' => $queryUser->row()->fullname,
                        'username' => $queryUser->row()->username,
                        'jab_id' => $queryUser->row()->jab_id,
                        'jabatan' => $queryUser->row()->jabatan,
                        'foto' => site_url($queryUser->row()->foto),
                        'role' => $queryUser->row()->role
                    ]);

                    if ($queryUser->row()->userid == '1') {
                        $this->session->set_userdata('super', TRUE);
                    }

                    // Jika tidak ada redirect, arahkan ke dashboard sso
                    if ($redirect) {
                        redirect($redirect);
                    } else {
                        redirect('/');
                    }
                }
            } else {
                $login_attempts++;
                if ($login_attempts >= 3) {
                    $this->session->set_flashdata('login_error', 'Gagal Login 3 kali, Silakan klik captcha sebelum login');
                } else {
                    $this->session->set_flashdata('login_error', 'Username atau Password Salah.');
                }
                $this->session->set_userdata('login_attempts', $login_attempts);
                redirect('login');
            }
        } else {
            $this->session->set_flashdata('login_error', 'Username tidak ditemukan.');
            redirect('login');
        }
    }

    public function pilih_role()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('keluar');
        }

        $data['jabatan'] = $this->session->userdata('plh_jabatan');
        $data['fullname'] = $this->session->userdata('fullname');

        $this->load->view('halamanutama/pilihrole', $data);
    }

    public function logout()
    {
        $this->load->model('ModelSsoToken', 'sso_token');

        // Cabut SEMUA token (access + refresh) milik user yang sedang login,
        // sehingga token di cookie app lain juga langsung hangus (revocation
        // terpusat). Ini inti dari Tier 2: logout tidak lagi "menunggu exp".
        $userid = $this->session->userdata('userid');
        if ($userid) {
            $this->sso_token->revoke_all_for_user($userid, 'logout');
        }

        $this->session->sess_destroy();
        $this->_clear_sso_cookies();

        $safe = $this->_safe_redirect_target($this->input->get('redirect_to'));
        redirect($safe ?: base_url('login'));
    }

    public function role_plh()
    {
        $jabatan_id = $this->encryption->decrypt(base64_decode($this->input->post('userid')));
        $pegawai_id_plh = $this->plh->cek_plh_jabatan_pegawai($jabatan_id)->row()->pegawai_id;

        $queryUser = $this->user->get_user_data_by_pegawai_id($pegawai_id_plh);
        $foto = $queryUser->row()->foto;

        $queryPlh = $this->user->get_data_user_by_jabatan_id($jabatan_id);
        if ($queryPlh->num_rows() > 0) {
            // Plh = Pejabat ada tapi berhalangan hadir
            $userid = $queryPlh->row()->userid;
            $jabatan = "Plh " . $queryPlh->row()->jabatan;
            $role = $queryPlh->row()->role;
            $pegawai_id = $queryPlh->row()->pegawai_id;
            $fullname = $queryUser->row()->nama_pegawai;
            $username = $queryPlh->row()->username;
            $plh = '1';
            $plt = '0';
            $this->session->set_userdata('status_plh', '1');
        } else {
            //Plt = Jabatan kosong (tidak ada pegawai yang menjabat)
            $cekJabatan = $this->jabatan->get_seleksi_jabatan($jabatan_id);
            $jabatan = "Plt " . $cekJabatan->row()->nama_jabatan;
            $role = $cekJabatan->row()->role;
            $userid = '-99';
            $fullname = $queryUser->row()->nama_pegawai;
            $pegawai_id = $queryUser->row()->pegawai_id;
            $username = $this->user->get_user_data_by_pegawai_id($queryUser->row()->pegawai_id)->row()->username;
            $plh = '0';
            $plt = '1';
            $this->session->set_userdata('status_plt', '1');
        }

        $cookie_domain = $this->config->item('cookie_domain');

        $this->_issue_sso_tokens(['userid' => $userid, 'status_plh' => $plh, 'status_plt' => $plt]);

        $redirect = $this->_safe_redirect_target($_COOKIE['redirect_to'] ?? null);
        setcookie('redirect_to', '', time() - 300, '/', $cookie_domain);

        $data_login = array(
            'userid' => $userid,
            'host_address' => $this->input->ip_address(),
            'user_agent' => $this->input->user_agent()
        );
        $this->login->log_online($data_login);
        $this->login->last_online($userid, array('last_login' => date('Y-m-d H:i:s')));

        $this->session->set_userdata([
            'userid' => $userid,
            'fullname' => $fullname,
            'pegawai_id' => $pegawai_id,
            'username' => $username,
            'jab_id' => $jabatan_id,
            'jabatan' => $jabatan,
            'foto' => site_url($foto),
            'role' => $role
        ]);

        // Jika tidak ada redirect, arahkan ke dashboard sso
        if ($redirect) {
            redirect($redirect);
        } else {
            redirect('/');
        }
    }

    public function role_user()
    {
        $id = $this->encryption->decrypt(base64_decode($this->input->post('userid')));

        $queryUser = $this->user->get_user_data($id);

        $cookie_domain = $this->config->item('cookie_domain');

        $this->_issue_sso_tokens([
            'userid' => $queryUser->row()->userid,
            'status_plh' => '0',
            'status_plt' => '0',
        ]);

        $redirect = $this->_safe_redirect_target($_COOKIE['redirect_to'] ?? null);
        setcookie('redirect_to', '', time() - 300, '/', $cookie_domain);

        $data_login = array(
            'userid' => $queryUser->row()->userid,
            'host_address' => $this->input->ip_address(),
            'user_agent' => $this->input->user_agent()
        );
        $this->login->log_online($data_login);
        $this->login->last_online($queryUser->row()->userid, array('last_login' => date('Y-m-d H:i:s')));

        $this->session->set_userdata([
            'userid' => $queryUser->row()->userid,
            'fullname' => $queryUser->row()->fullname,
            'pegawai_id' => $queryUser->row()->pegawai_id,
            'username' => $queryUser->row()->username,
            'jab_id' => $queryUser->row()->jab_id,
            'jabatan' => $queryUser->row()->jabatan,
            'foto' => site_url($queryUser->row()->foto),
            'role' => $queryUser->row()->role
        ]);

        // Jika tidak ada redirect, arahkan ke dashboard sso
        if ($redirect) {
            redirect($redirect);
        } else {
            redirect('/');
        }
    }
}