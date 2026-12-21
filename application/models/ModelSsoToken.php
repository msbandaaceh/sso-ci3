<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * ModelSsoToken — penyimpanan token SSO untuk revocation & refresh.
 *
 * Menyimpan `jti` setiap access/refresh token yang diterbitkan, status
 * pencabutan (revocation), dan family refresh token untuk rotasi + deteksi
 * reuse. Dipakai oleh endpoint introspection (Api::cek_token) untuk menolak
 * token yang sudah dicabut / user di-block.
 */
class ModelSsoToken extends CI_Model
{
    /**
     * Simpan token baru (access atau refresh).
     *
     * @param array $data [jti, userid, token_type, family_id, status_plh, status_plt, device, expires_at]
     * @return bool
     */
    public function store($data)
    {
        try {
            $row = [
                'jti'            => $data['jti'],
                'userid'         => $data['userid'],
                'token_type'     => $data['token_type'],
                'family_id'      => $data['family_id'] ?? null,
                'status_plh'     => (int) ($data['status_plh'] ?? 0),
                'status_plt'     => (int) ($data['status_plt'] ?? 0),
                'device'         => $data['device'] ?? null,
                'issued_at'      => date('Y-m-d H:i:s'),
                'expires_at'     => $data['expires_at'],
            ];
            return (bool) $this->db->insert('sys_sso_tokens', $row);
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Ambil status pencabutan sebuah jti.
     *
     * @return array|null ['revoked_at' => ..., 'revoked_reason' => ...] atau null bila tak dikenal
     */
    public function get_revocation($jti)
    {
        try {
            $this->db->where('jti', $jti);
            $row = $this->db->get('sys_sso_tokens')->row_array();
            if (!$row) {
                return null;
            }
            return $row;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Token masih aktif bila ada di DB dan revoked_at masih NULL.
     */
    public function is_active($jti)
    {
        $row = $this->get_revocation($jti);
        return ($row !== null && $row['revoked_at'] === null);
    }

    /**
     * Cabut token berdasarkan jti (dengan alasan).
     * Idempotent: jika sudah dicabut, tetap update reason.
     */
    public function revoke($jti, $reason = 'logout')
    {
        try {
            $this->db->where('jti', $jti);
            $this->db->where('revoked_at IS NULL');
            $this->db->set([
                'revoked_at'     => date('Y-m-d H:i:s'),
                'revoked_reason' => $reason,
            ]);
            $this->db->update('sys_sso_tokens');
            return $this->db->affected_rows() >= 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Cabut semua token milik user (access + refresh). Dipakai saat:
     *  - logout terpusat
     *  - user di-block
     */
    public function revoke_all_for_user($userid, $reason = 'logout')
    {
        try {
            $this->db->where('userid', $userid);
            $this->db->where('revoked_at IS NULL');
            $this->db->set([
                'revoked_at'     => date('Y-m-d H:i:s'),
                'revoked_reason' => $reason,
            ]);
            $this->db->update('sys_sso_tokens');
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Cari refresh token aktif untuk rotasi.
     * Return baris atau null.
     */
    public function get_refresh($jti)
    {
        try {
            $this->db->where('jti', $jti);
            $this->db->where('token_type', 'refresh');
            $this->db->where('revoked_at IS NULL');
            $row = $this->db->get('sys_sso_tokens')->row_array();
            return $row ?: null;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Deteksi reuse refresh token: bila refresh token yang dipakai sudah
     * pernah dicabut, seluruh family dicabut (compromised).
     */
    public function reuse_detected($jti)
    {
        $row = $this->get_revocation($jti);
        return ($row !== null && $row['token_type'] === 'refresh' && $row['revoked_at'] !== null);
    }

    /**
     * Cabut seluruh family refresh token (semua anggotanya).
     */
    public function revoke_family($family_id, $reason = 'reuse')
    {
        try {
            $this->db->where('family_id', $family_id);
            $this->db->where('revoked_at IS NULL');
            $this->db->set([
                'revoked_at'     => date('Y-m-d H:i:s'),
                'revoked_reason' => $reason,
            ]);
            $this->db->update('sys_sso_tokens');
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Hapus token yang sudah kedaluwarsa lama (housekeeping).
     * Opsional dipanggil berkala.
     */
    public function purge_expired($max_age_days = 7)
    {
        try {
            $this->db->where('expires_at <', date('Y-m-d H:i:s', time() - $max_age_days * 86400));
            $this->db->delete('sys_sso_tokens');
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}
