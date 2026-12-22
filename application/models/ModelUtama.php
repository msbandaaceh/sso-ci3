<?php

defined('BASEPATH') or exit('No direct script access allowed');
class ModelUtama extends CI_Model
{
    private function add_audittrail($action, $title, $table, $descrip)
    {
        $username = $this->session->userdata('username');
        if ($username == '') {
            $username = 'admin';
        }

        try {
            $data = array(
                'datetime' => date("Y-m-d H:i:s"),
                'ipaddress' => $this->input->ip_address(),
                'username' => $username,
                'tablename' => $table,
                'action' => $action,
                'title' => $title,
                'description' => $descrip
            );
            $this->db->insert('sys_audittrail', $data);
        } catch (Exception $e) {
            return $e;
        }
    }

    public function get_seleksi_user($tabel, $kolom_seleksi, $seleksi)
    {
        try {
            $this->db->where('block = 0');
            $this->db->where($kolom_seleksi, $seleksi);
            return $this->db->get($tabel);
        } catch (Exception $e) {
            return $e;
        }
    }

    public function get_seleksi($tabel, $kolom_seleksi, $seleksi)
    {
        try {
            $this->db->where($kolom_seleksi, $seleksi);
            return $this->db->get($tabel);
        } catch (Exception $e) {
            return $e;
        }
    }

    public function get_seleksi2($tabel, $kolom_seleksi, $seleksi, $kolom_seleksi2, $seleksi2)
    {
        try {
            $this->db->where($kolom_seleksi2, $seleksi2);
            $this->db->where($kolom_seleksi, $seleksi);
            return $this->db->get($tabel);
        } catch (Exception $e) {
            return $e;
        }
    }

    public function get_data($tabel)
    {
        try {
            return $this->db->get($tabel);
        } catch (Exception $e) {
            return $e;
        }
    }

    public function get_data_client()
    {
        try {
            $this->db->where('status', '1');
            return $this->db->get('ref_client_app');
        } catch (Exception $e) {
            return $e;
        }
    }

    public function get_konfigurasi($id)
    {
        try {
            $this->db->where('id', $id);
            return $this->db->get('sys_config');
        } catch (Exception $e) {
            return $e;
        }
    }

    public function simpan_data($tabel, $data)
    {
        try {
            $this->db->insert($tabel, $data);
            $title = "Simpan Data <br />Update tabel <b>" . $tabel . "</b>[]";
            $descrip = null;
            $this->add_audittrail("INSERT", $title, $tabel, $descrip);
            return 1;
        } catch (Exception $e) {
            return $e;
        }
    }

    public function pembaharuan_data($tabel, $data, $kolom_seleksi, $seleksi)
    {
        try {
            $this->db->where($kolom_seleksi, $seleksi);
            $this->db->update($tabel, $data);
            $title = "Pembaharuan Data <br />Update tabel <b>" . $tabel . "</b>[Pada kolom<b>" . $kolom_seleksi . "</b>]";
            $descrip = null;
            $this->add_audittrail("UPDATE", $title, $tabel, $descrip);
            return 1;
        } catch (Exception $e) {
            return $e;
        }
    }

    public function get_lokasi_kantor($id)
    {

        try {
            $this->db->where('id', $id);
            return $this->db->get('lokasi_kantor');
        } catch (Exception $e) {
            return $e;
        }
    }

    public function get_data_client_app_by($kolom, $nilai)
    {
        try {
            $this->db->where($kolom, $nilai);
            return $this->db->get('ref_client_app');
        } catch (Exception $e) {
            return $e;
        }
    }

    public function simpan_data_client($data)
    {
        $tabel = 'ref_client_app';
        try {
            $this->db->insert($tabel, $data);
            $title = "Simpan Data Aplikasi Client <br />Update tabel <b>" . $tabel . "</b>[]";
            $descrip = null;
            $this->add_audittrail("INSERT", $title, $tabel, $descrip);
            return 1;
        } catch (Exception $e) {
            return $e;
        }
    }

    public function update_data_client($data, $seleksi)
    {
        $tabel = 'ref_client_app';
        try {
            $this->db->where('id', $seleksi);
            $this->db->update($tabel, $data);
            $title = "Pembaharuan Data <br />Update tabel <b>" . $tabel . "</b>[Pada kolom<b>" . $seleksi . "</b>]";
            $descrip = null;
            $this->add_audittrail("UPDATE", $title, $tabel, $descrip);
            return 1;
        } catch (Exception $e) {
            return $e;
        }
    }

    public function get_data_petugas_mpp_by($kolom, $nilai)
    {
        try {
            $this->db->where($kolom, $nilai);
            return $this->db->get('ref_mpp');
        } catch (Exception $e) {
            return $e;
        }
    }

    public function simpan_data_mpp($data)
    {
        $tabel = 'ref_mpp';
        try {
            $this->db->insert($tabel, $data);
            $title = "Simpan Data MPP <br />Update tabel <b>" . $tabel . "</b>[]";
            $descrip = null;
            $this->add_audittrail("INSERT", $title, $tabel, $descrip);
            return 1;
        } catch (Exception $e) {
            return $e;
        }
    }

    public function update_data_mpp($data, $seleksi)
    {
        $tabel = 'ref_mpp';
        try {
            $this->db->where('id', $seleksi);
            $this->db->update($tabel, $data);
            $title = "Pembaharuan Data <br />Update tabel <b>" . $tabel . "</b>[Pada kolom<b>" . $seleksi . "</b>]";
            $descrip = null;
            $this->add_audittrail("UPDATE", $title, $tabel, $descrip);
            return 1;
        } catch (Exception $e) {
            return $e;
        }
    }

    public function update_lokasi_kantor($data, $id)
    {
        try {
            $this->db->where('id', $id);
            $this->db->update('lokasi_kantor', $data);
            $title = "Update Lokasi Kantor [ID=<b>" . $id . "</b>]<br />Update tabel <b>lokasi_kantor</b>]";
            $descrip = null;
            $this->add_audittrail("UPDATE", $title, 'lokasi_kantor', $descrip);
            return 1;
        } catch (Exception $e) {
            return $e;
        }
    }

    public function update_konfigurasi($data, $id)
    {
        $tabel = 'sys_config';
        try {
            $this->db->where('id', $id);
            $this->db->update($tabel, $data);
            $title = "Pembaharuan Data Konfigurasi <br />Update tabel <b>" . $tabel . "</b>[Pada id<b>" . $id . "</b>]";
            $descrip = null;
            $this->add_audittrail("UPDATE", $title, $tabel, $descrip);
            return 1;
        } catch (Exception $e) {
            return $e;
        }
    }

    public function proses_data_kalender($start, $end)
    {
        $data_cuti = $this->get_cuti_kalender($start, $end);
        $data_izin_keluar = $this->get_izin_keluar_kalender($start, $end);
        $params = [
            'api_key' => $this->config->item('api_key'),
            'tgl_awal' => $start,
            'tgl_akhir' => $end
        ];
        $data_libur = $this->apihelper->get($this->config->item('api_izincuti') . '/get_hari_libur_kalender', $params)['response']['data'] ?? [];
        $liburDates = [];
        foreach ($data_libur as $libur) {
            $liburDates[$libur['tgl']] = true;
        }

        $events = [];
        // Event Hari Libur (background merah)
        foreach ($data_libur as $libur) {
            $events[] = [
                'id' => 'libur_' . $libur['tgl'],
                'start' => $libur['tgl'],
                'end' => date('Y-m-d', strtotime($libur['tgl'] . ' +1 day')),
                'display' => 'background',
                'color' => '#ffcccc',
                'extendedProps' => [
                    'tipe' => 'hari_libur',
                    'keterangan' => $libur['ket'] ?? 'Hari Libur'
                ]
            ];
        }

        // Event Cuti
        foreach ($data_cuti as $cuti) {
            $jenis_cuti = '';
            $color = '';
            switch ($cuti['jenis_cuti']) {
                case '1':
                    $jenis_cuti = 'Cuti Tahunan';
                    $color = '#28a745';

                    break;
                case '2':
                    $jenis_cuti = 'Cuti Sakit';
                    $color = '#dc3545';

                    break;
                case '3':
                    $jenis_cuti = 'Cuti Melahirkan';
                    $color = '#ffc107';

                    break;
                case '4':
                    $jenis_cuti = 'Cuti Besar';
                    $color = '#17a2b8';

                    break;
                case '5':
                    $jenis_cuti = 'Cuti Alasan Penting';
                    $color = '#6f42c1';

                    break;
                case '6':
                    $jenis_cuti = 'Cuti di Luar Tanggungan Negara';
                    $color = '#6c757d';

                    break;
                default:
                    $jenis_cuti = 'Cuti Lainnya';
                    $color = '#343a40';

                    break;
            }

            // Untuk Cuti Tahunan (1) dan Cuti Sakit (2), pecah per hari dan skip hari libur
            if (($cuti['jenis_cuti'] == '1' || $cuti['jenis_cuti'] == '2') && $cuti['status_cuti'] == '1') {
                $current = strtotime($cuti['tgl_awal']);
                $lastDay = strtotime($cuti['tgl_akhir']);
                $inSegment = false;
                $segmentStart = null;
                $eventsCutiIni = [];
                // tampung dulu

                while ($current <= $lastDay) {
                    $dateStr = date('Y-m-d', $current);
                    $dayOfWeek = date('N', $current);
                    $isWeekend = ($dayOfWeek == 6 || $dayOfWeek == 7);
                    $isLibur = isset($liburDates[$dateStr]) || $isWeekend;
                    if (!$isLibur) {
                        if (!$inSegment) {
                            $inSegment = true;
                            $segmentStart = $dateStr;
                        }
                    } else {
                        if ($inSegment) {
                            $eventsCutiIni[] = [
                                'id' => 'cuti_' . $cuti['id'] . '_' . md5($segmentStart . '-' . $dateStr),
                                'start' => $segmentStart,
                                'end' => $dateStr,
                                'display' => 'block',
                                'title' => $cuti['nama_pegawai'] . ' - ' . $jenis_cuti,
                                'color' => $color,
                                'extendedProps' => [
                                    'tipe' => 'cuti',
                                    'nama' => $cuti['nama_pegawai'],
                                    'jenis' => $jenis_cuti,
                                    'nomor_cuti' => $cuti['nomor_cuti'],
                                    'alasan' => $cuti['alasan']
                                ]
                            ];
                            $inSegment = false;
                            $segmentStart = null;
                        }
                    }
                    $current = strtotime('+1 day', $current);
                }
                if ($inSegment) {
                    $eventsCutiIni[] = [
                        'id' => 'cuti_' . $cuti['id'] . '_' . md5($segmentStart . '-end'),
                        'start' => $segmentStart,
                        'end' => date('Y-m-d', strtotime($cuti['tgl_akhir'] . ' +1 day')),
                        'display' => 'block',
                        'title' => $cuti['nama_pegawai'] . ' - ' . $jenis_cuti,
                        'color' => $color,
                        'extendedProps' => [
                            'tipe' => 'cuti',
                            'nama' => $cuti['nama_pegawai'],
                            'jenis' => $jenis_cuti,
                            'nomor_cuti' => $cuti['nomor_cuti'],
                            'alasan' => $cuti['alasan']
                        ]
                    ];
                }

                // JIKA SETELAH DIPOTONG HABIS GAK ADA SISA, TAMPILKAN ORIGINAL BIAR GAK HILANG
                if (!empty($eventsCutiIni)) {
                    $events = array_merge($events, $eventsCutiIni);
                } else {
                    // fallback: tampilkan apa adanya biar user tau ada cuti
                    $events[] = [
                        'id' => 'cuti_' . $cuti['id'],
                        'title' => $cuti['nama_pegawai'] . ' - ' . $jenis_cuti,
                        'start' => $cuti['tgl_awal'],
                        'end' => date('Y-m-d', strtotime($cuti['tgl_akhir'] . ' +1 day')),
                        'color' => $color,
                        'extendedProps' => [
                            'tipe' => 'cuti',
                            'nama' => $cuti['nama_pegawai'],
                            'jenis' => $jenis_cuti,
                            'nomor_cuti' => $cuti['nomor_cuti'],
                            'alasan' => $cuti['alasan']
                        ]
                    ];
                }
            } else {
                $events[] = [
                    'id' => 'cuti_' . $cuti['id'],
                    'title' => $cuti['nama_pegawai'] . ' - ' . $jenis_cuti,
                    'start' => $cuti['tgl_awal'],
                    'end' => date('Y-m-d', strtotime($cuti['tgl_akhir'] . ' +1 day')),
                    'color' => $color,
                    'extendedProps' => [
                        'tipe' => 'cuti',
                        'nama' => $cuti['nama_pegawai'],
                        'jenis' => $jenis_cuti,
                        'nomor_cuti' => $cuti['nomor_cuti'],
                        'alasan' => $cuti['alasan']
                    ]
                ];
            }
        }

        // Event Izin Keluar
        foreach ($data_izin_keluar as $izin) {
            $start_datetime = $izin['tgl_izin'] . 'T' . $izin['jam_mulai'];
            $end_datetime = $izin['tgl_izin'] . 'T' . $izin['jam_akhir'];
            // Jika jam_akhir lebih kecil dari jam_mulai, berarti sampai hari berikutnya
            if (strtotime($izin['jam_akhir']) < strtotime($izin['jam_mulai'])) {
                $end_date = date('Y-m-d', strtotime($izin['tgl_izin'] . ' +1 day'));
                $end_datetime = $end_date . 'T' . $izin['jam_akhir'];
            }

            $events[] = [
                'id' => 'izin_' . $izin['id'],
                'title' => $izin['nama_pegawai'] . ' - Izin Keluar',
                'start' => $start_datetime,
                'end' => $end_datetime,
                'color' => '#fd7e14', // orange
                'display' => 'block',
                'extendedProps' => [
                    'tipe' => 'izin_keluar',
                    'nama' => $izin['nama_pegawai'],
                    'jenis' => 'Izin Keluar',
                    'alasan' => $izin['alasan'],
                    'jam_mulai' => $izin['jam_mulai'],
                    'jam_akhir' => $izin['jam_akhir']
                ]
            ];
        }

        return $events;
    }

    public function get_cuti_kalender($tgl_awal, $tgl_akhir)
    {
        try {
            // Ambil data cuti dari API seudati
            $params = [
                'api_key' => $this->config->item('api_key'),
                'tgl_awal' => $tgl_awal,
                'tgl_akhir' => $tgl_akhir
            ];
            $result = $this->apihelper->get($this->config->item('api_izincuti') . '/get_cuti_kalender', $params);
            $data_cuti = [];
            if ($result['status_code'] === 200 && isset($result['response']['status']) && $result['response']['status'] === 'success') {
                $data_cuti = $result['response']['data'];
            }

            // Ambil data pegawai dari v_pegawai lokal
            $this->db->select('id, nama_gelar');
            $this->db->from('v_pegawai');
            $pegawai_result = $this->db->get()->result_array();
            // Build pegawai map
            $pegawai_map = [];
            foreach ($pegawai_result as $pegawai) {
                $pegawai_map[$pegawai['id']] = $pegawai['nama_gelar'];
            }

            // Gabungkan data cuti dengan nama pegawai
            foreach ($data_cuti as &$cuti) {
                $cuti['nama_pegawai'] = $pegawai_map[$cuti['pegawai_id']] ?? '';
            }

            return $data_cuti;
        } catch (Exception $e) {
            return [];
        }
    }

    public function get_izin_keluar_kalender($tgl_awal, $tgl_akhir)
    {
        try {
            // Ambil data izin keluar dari API seudati
            $params = [
                'api_key' => $this->config->item('api_key'),
                'tgl_awal' => $tgl_awal,
                'tgl_akhir' => $tgl_akhir
            ];
            $result = $this->apihelper->get($this->config->item('api_izincuti') . '/get_izin_keluar_kalender', $params);
            $data_izin = [];
            if ($result['status_code'] === 200 && isset($result['response']['status']) && $result['response']['status'] === 'success') {
                $data_izin = $result['response']['data'];
            }

            // Ambil data user dari v_users lokal
            $this->db->select('userid, fullname');
            $this->db->from('v_users');
            $user_result = $this->db->get()->result_array();
            // Build user map
            $user_map = [];
            foreach ($user_result as $user) {
                $user_map[$user['userid']] = $user['fullname'];
            }

            // Gabungkan data izin dengan nama user
            foreach ($data_izin as &$izin) {
                $izin['nama_pegawai'] = $user_map[$izin['id_user']] ?? '';
            }

            return $data_izin;
        } catch (Exception $e) {
            return [];
        }
    }
}
