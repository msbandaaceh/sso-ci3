<?php

/**
 * @property CI_Config $config
 * @property CI_Input $input
 * @property ModelUtama $utama
 * @property ModelPlh $plh
 * @property ModelUser $user
 * @property ModelPegawai $pegawai
 * @property ModelJabatan $jabatan
 * @property ModelPangkat $pangkat
 * @property ModelPegawai $pegawai
 * @property ModelNotifikasi $notif
 * @property CI_Upload $upload
 * @property CI_Encryption $encryption
 * @property CI_URI $uri
 * @property CI_Session $session
 * @property CI_Form_validation $form_validation
 */

class HalamanPengaturan extends CI_Controller
{
    function __construct()
    {
        parent::__construct();

        $this->load->model('pengaturan/ModelPlh', 'plh');
        $this->load->model('pengaturan/ModelPegawai', 'pegawai');
        $this->load->model('pengaturan/ModelUser', 'user');
        $this->load->model('ModelJabatan', 'jabatan');
        $this->load->model('ModelPangkat', 'pangkat');
        $this->load->model('ModelUtama', 'utama');
        $this->load->model('ModelNotifikasi', 'notif');
        $token = $this->input->cookie('sso_token');
        if (!$token) {
            $this->session->sess_destroy();
        }
        if (!$this->session->userdata('logged_in')) {
            redirect('keluar');
        }
    }

    #                                #   
    #   PENGATURAN PLH/PLT PEGAWAI   #
    #                                #

    public function get_plh_data()
    {
        $data['plh_data'] = $this->plh->plh_data();
        $data["page"] = 'plh';
        $data['userid'] = $this->session->userdata('userid');
        $data['role'] = $this->session->userdata('role');
        $data['plh'] = $this->session->userdata('status_plh');
        $data['plt'] = $this->session->userdata('status_plt');

        $this->load->vars($data);
        $this->load->view('header');
        $this->load->view('halamanpengaturan/plh');
        $this->load->view('footer');
    }

    public function edit_plh()
    {
        $id = $this->encryption->decrypt(base64_decode($this->input->post('id')));

        $queryPegawai = $this->pegawai->pilih_pegawai();
        $pegawai = array();
        $pegawai[''] = "Pilih Pegawai";
        foreach ($queryPegawai->result() as $row) {
            $pegawai[$row->id] = $row->nama_gelar;
        }

        $judul = "EDIT DATA PLH";
        $id_pegawai = $this->plh->get_seleksi_plh($id)->row()->pegawai_id;

        $pegawai = form_dropdown('pegawai', $pegawai, $id_pegawai, 'class="select2" id="pegawai"');

        echo json_encode(
            array(
                'st' => 1,
                'judul' => $judul,
                'id' => base64_encode($this->encryption->encrypt($id)),
                'pegawai' => $pegawai
            )
        );
        return;
    }

    public function simpan_plh()
    {
        $id = $this->encryption->decrypt(base64_decode($this->input->post('id')));
        $pegawai = $this->input->post('pegawai');
        //die(var_dump($id .' + '. $pegawai));

        $cekPlh = $this->plh->get_data_plh($pegawai);
        if ($cekPlh->num_rows() > 0) {
            $this->session->set_flashdata(['info' => '3', 'pesan' => 'Gagal Simpan Plh, Pegawai yang ditunjuk sudah menjadi Plh untuk Jabatan lain']);
            redirect('plh');
        } else {
            $dataPlh = array(
                'pegawai_id' => $pegawai,
                'modified_by' => $this->session->userdata('fullname'),
                'modified_on' => date('Y-m-d H:i:s')
            );
            $querySimpan = $this->plh->update_plh($dataPlh, $id);

            if ($querySimpan == 1) {
                $dataPPlh = $this->plh->get_seleksi_plh($id);

                $dataNotif = array(
                    'jenis_pesan' => 'plh',
                    'id_pemohon' => $this->session->userdata("id_pegawai"),
                    'pesan' => 'Anda telah ditunjuk menjadi Plh ' . $dataPPlh->row()->nama_jabatan . '. Silakan login Plh menggunakan akun pribadi.',
                    'id_tujuan' => $pegawai,
                    'created_by' => $this->session->userdata('fullname'),
                    'created_on' => date('Y-m-d H:i:s')
                );

                $this->notif->tambahNotif($dataNotif, 'sys_notif');

                $this->session->set_flashdata(['info' => '1', 'pesan' => 'Plh Berhasil di Pilih']);
                redirect('plh');
            } else {
                $this->session->set_flashdata(['info' => '3', 'pesan' => 'Gagal Simpan, ' . $querySimpan]);
                redirect('plh');
            }
        }
    }

    public function hapus_plh($id)
    {
        $a = str_replace('___', '/', $this->uri->segment(2));
        $id = $this->encryption->decrypt($a);
        //die(var_dump($id_atasan));

        $dataPlh = array(
            'pegawai_id' => null,
            'modified_by' => $this->session->userdata('fullname'),
            'modified_on' => date('Y-m-d H:i:s')
        );
        $querySimpan = $this->plh->update_plh($dataPlh, $id);

        if ($querySimpan == 1) {
            $this->session->set_flashdata(['info' => '1', 'pesan' => 'Plh Berhasil di Hapus']);
            redirect('plh');
        } else {
            $this->session->set_flashdata(['info' => '3', 'pesan' => 'Gagal Hapus, ' . $querySimpan]);
            redirect('plh');
        }
    }

    public function hapus_plh_js()
    {
        $id = $this->session->userdata('userid');
        $jab_id = $this->user->get_user_data($id)->row()->jab_id;
        $dataPlh = array(
            'pegawai_id' => null,
            'modified_by' => $this->session->userdata('fullname'),
            'modified_on' => date('Y-m-d H:i:s')
        );
        $querySimpan = $this->plh->hapus_plh($dataPlh, $jab_id);

        if ($querySimpan == 1) {
            echo json_encode(
                array(
                    'st' => 1
                )
            );
        } else {
            echo json_encode(
                array(
                    'st' => 0
                )
            );
        }

        return;
    }

    #                                #   
    #   PENGATURAN PLH/PLT PEGAWAI   #
    #                                #

    #                             #
    #   PENGATURAN USER PEGAWAI   #
    #                             #

    public function get_user_data()
    {
        $plt = $this->session->userdata('status_plt');
        $role = $this->session->userdata('role');
        if ($plt != '1') {
            $id = $this->session->userdata('userid');

            $queryUser = $this->user->get_user_data($id)->row();
            $data['atasan'] = $this->pegawai->atasan_aktif();
            $data['page'] = 'user';
            $data['role'] = $role;
            $data['plh'] = $this->session->userdata('status_plh');
            $data['plt'] = $plt;

            $data['userid'] = $queryUser->userid;
            $data['atasan_id'] = $queryUser->atasan_id;
            $data['email'] = $queryUser->email;

        } else {
            if ($role != 'admin_satker' || $role != 'validator_kepeg_satker') {
                $this->session->set_flashdata(['info' => '2', 'pesan' => 'Anda tidak memiliki otoriasi untuk membuka menu ini, hanya untuk Admin Satker dan Kepegawaian Satker']);
                redirect('/');
            }
        }

        $this->load->vars($data);
        $this->load->view('header');
        $this->load->view('halamanpengaturan/user');
        $this->load->view('footer');

    }

    public function simpan_data_user()
    {
        $password = $this->input->post('password');

        $this->form_validation->set_rules('email', 'Email', 'trim|required|valid_email');

        if ($password != 'xxxx') {
            $this->form_validation->set_rules('password', 'Password', 'trim|required|min_length[8]');
            $this->form_validation->set_message(['min_length' => '%s Tidak Boleh Kurang Dari %s Karakter']);
        }

        $this->form_validation->set_rules('password', 'Password', 'trim|required');
        $this->form_validation->set_message(['required' => '%s Tidak Boleh Kosong', 'valid_email' => '%s Tidak Sesuai Format'], );

        if ($this->form_validation->run() == FALSE) {
            //echo json_encode(array('st' => 0, 'msg' => 'Tidak Berhasil:<br/>'.validation_errors()));
            $this->session->set_flashdata(['info' => '3', 'pesan' => form_error('password') . form_error('email') . 'Gagal Simpan User, Periksa Kembali Form Input User']);
            redirect('user', validation_errors());
            return;
        }

        $id = $this->encryption->decrypt(base64_decode($this->input->post('id')));
        $email = $this->input->post('email');
        $id_atasan = $this->input->post('atasan');

        $dataPengguna = array(
            'email' => $email,
            'atasan_id' => $id_atasan,
            'modified_by' => $this->session->userdata('fullname'),
            'modified_on' => date('Y-m-d H:i:s')
        );

        if ($password != "xxxx") {
            //die(var_dump("masuk disini"));
            $code_activation = $this->hash_helper->generate_activation_code();
            $dataPengguna['code_activation'] = $code_activation;
            $dataPengguna['password'] = $this->hash_helper->hash_password($password);
        }

        $querySimpan = $this->user->update_pengguna($dataPengguna, $id);
        if ($querySimpan == 1) {
            $this->session->set_flashdata(['info' => '1', 'pesan' => 'Pengguna Berhasil di Perbarui']);
            redirect('user');
        } else {
            $this->session->set_flashdata(['info' => '3', 'pesan' => 'Gagal Simpan, ' . $querySimpan]);
            redirect('user');
        }
    }

    #                             #
    #   PENGATURAN USER PEGAWAI   #
    #                             #


    #                               #
    #   PENGATURAN PROFIL PEGAWAI   #
    #                               #

    public function get_profil_data()
    {
        if ($this->session->userdata('status_plt') == '1' || $this->session->userdata('status_plh') == '1') {
            $queryPlh = $this->plh->cek_plh_jabatan_pegawai($this->session->userdata('id_jabatan'));
            if ($queryPlh->row()->pegawai_id != null) {
                $query = $this->pegawai->get_data_pegawai_aktif_by_jabatan($this->session->userdata('id_jabatan'));
                $id = $query->row()->id;
            } else {
                $query = $this->user->get_user_data($this->session->userdata('userid'));
                $id = $query->row()->pegawai_id;
            }
        } else {
            $query = $this->user->get_user_data($this->session->userdata('userid'));
            $id = $query->row()->pegawai_id;
        }

        if ($this->session->userdata('role') == 'super') {
            redirect('user');
        } elseif ($this->session->userdata('status_plt') == '1' || $this->session->userdata('status_plh') == '1') {
            if (in_array($this->session->userdata('role'), ['super', 'admin_satker', 'validator_kepeg_satker'])) {
                redirect('plh');
            } else {
                $this->session->set_flashdata([
                    'info' => '3',
                    'pesan' => 'Anda tidak memiliki hak akses'
                ]);
                redirect('');
            }
        } else {
            $queryProfil = $this->pegawai->get_pegawai_by('id', $id)->row();

            $data = [
                'id' => $queryProfil->id,
                'nip' => $queryProfil->nip,
                'nama' => $queryProfil->nama,
                'alamat' => $queryProfil->alamat,
                'nama_gelar' => $queryProfil->nama_gelar,
                'gol_id' => $queryProfil->gol_id,
                'jk' => $queryProfil->jk,
                'jab_id' => $queryProfil->jab_id,
                'id_grup' => $queryProfil->id_grup,
                'tmt' => $queryProfil->tmt,
                'nohp' => $queryProfil->nohp,
                'qrcode' => $queryProfil->qrcode_pegawai ?? '',
                'jabatan' => $this->jabatan->all_jabatan_data(),
                'pangkat' => $this->pangkat->all_pangkat_data(),
                'role' => $this->session->userdata('role'),
                'userid' => $this->session->userdata('userid'),
                'plh' => $this->session->userdata('status_plh'),
                'plt' => $this->session->userdata('status_plt'),
                'page' => 'profil'
            ];

            $this->load->vars($data);
            $this->load->view('header');
            $this->load->view('halamanpengaturan/profil');
            $this->load->view('footer');
        }
    }

    public function simpan_data_profil()
    {
        $id = $this->encryption->decrypt(base64_decode($this->input->post('id')));

        $this->form_validation->set_rules([
            ['field' => 'nip', 'label' => 'NIP', 'rules' => 'trim|max_length[18]'],
            ['field' => 'nama_gelar', 'label' => 'Nama Dengan Gelar', 'rules' => 'trim|required|max_length[75]'],
            ['field' => 'nama', 'label' => 'Nama Tanpa Gelar', 'rules' => 'trim|required|max_length[50]'],
            ['field' => 'jabatan', 'label' => 'Jabatan', 'rules' => 'trim|required'],
            ['field' => 'alamat', 'label' => 'Alamat', 'rules' => 'trim|max_length[50]'],
            ['field' => 'ket', 'label' => 'Keterangan', 'rules' => 'trim|max_length[50]'],
            ['field' => 'nohp', 'label' => 'Nomor HP', 'rules' => 'trim|required|max_length[15]'],
            ['field' => 'jenis', 'label' => 'Jenis Pegawai', 'rules' => 'trim|required'],
        ]);

        $this->form_validation->set_message([
            'required' => '%s Tidak Boleh Kosong',
            'max_length' => '%s Tidak Boleh Melebihi %s Karakter'
        ]);

        if ($this->form_validation->run() == FALSE) {
            //echo json_encode(array('st' => 0, 'msg' => 'Tidak Berhasil:<br/>'.validation_errors()));
            $this->session->set_flashdata([
                'info' => '3',
                'pesan' => 'Gagal Simpan Pegawai, Periksa Kembali Form Input Pegawai<br>' . validation_errors()
            ]);
            redirect('profil');
            return;
        }

        $nip = $this->input->post('nip');
        $nama_gelar = ucwords(strtolower($this->input->post('nama_gelar')));
        $nama = ucwords(strtolower($this->input->post('nama')));
        $pangkat = $this->input->post('pangkat');
        $jabatan = $this->input->post('jabatan');
        $alamat = ucwords(strtolower($this->input->post('alamat')));
        $ket = $this->input->post('ket');
        $nohp = $this->input->post('nohp');
        $jenis = $this->input->post('jenis');
        $tmt = $this->input->post('tmt');
        $jk = $this->input->post('jk');

        if ($tmt == "") {
            $tmt = NULL;
        }

        // Konfigurasi untuk upload foto
        $config_foto['upload_path'] = 'assets/dokumen/foto/';
        $config_foto['allowed_types'] = 'png';
        $config_foto['max_size'] = 1024 * 5;
        $config_foto['encrypt_name'] = FALSE;

        $this->load->library('upload');

        // Inisialisasi variabel file path
        $file_path_foto = '';

        // Upload foto jika ada
        if (!empty($_FILES['foto']['name'])) {
            $this->upload->initialize($config_foto);
            if (!$this->upload->do_upload('foto')) {
                $error = $this->upload->display_errors();
                $this->session->set_flashdata(['info' => '3', 'pesan' => 'Gagal Upload Foto, ' . $error]);
                redirect('profil');
                return;
            } else {
                $data = $this->upload->data();
                $file_path_foto = 'assets/dokumen/foto/' . $data['file_name'];

                // Konversi ke WebP
                $webp_path = 'assets/dokumen/foto/' . pathinfo($data['file_name'], PATHINFO_FILENAME) . '.webp';
                $source_image = imagecreatefrompng($file_path_foto);
                imagewebp($source_image, $webp_path);
                imagedestroy($source_image);
                unlink($file_path_foto);
                $file_path_foto = $webp_path;

                // Resize foto
                $resize_config = [
                    'image_library' => 'gd2',
                    'source_image' => $file_path_foto,
                    'maintain_ratio' => TRUE,
                    'width' => 100,
                    'height' => 100
                ];

                $this->load->library('image_lib', $resize_config);
                $this->image_lib->resize();
            }
        }

        $dataPegawai = array(
            'nip' => $nip,
            'nama_gelar' => $nama_gelar,
            'nama' => $nama,
            'golongan_id' => $pangkat,
            'jabatan_id' => $jabatan,
            'alamat' => $alamat,
            'keterangan' => $ket,
            'nohp' => $nohp,
            'tmt' => $tmt,
            'jk' => $jk,
            'jenis_pegawai' => $jenis,
            'diperbaharui_oleh' => $this->session->userdata('fullname'),
            'diperbaharui_tanggal' => date('Y-m-d H:i:s')
        );

        if ($file_path_foto) {
            $dataPegawai['foto'] = $file_path_foto;
        }

        $data_jabatan = $this->jabatan->get_seleksi_jabatan($jabatan);
        if ($data_jabatan->row() && $data_jabatan->row()->struktural == '1') {
            $cekJabatan = $this->pegawai->cek_jabatan_pegawai($jabatan, $id);
            if ($cekJabatan->num_rows() > 0) {
                $this->session->set_flashdata(['info' => '3', 'pesan' => 'Ada Pegawai Aktif Menjabat Jabatan Yang Anda Pilih, Silakan Cek Kembali']);
                redirect('profil');
            }
        }

        $querySimpan = $this->pegawai->update_pegawai($dataPegawai, $id);

        if ($querySimpan == 1) {
            $this->session->set_flashdata(['info' => '1', 'pesan' => 'Pegawai Berhasil di Perbarui']);

            $hari = $this->tanggalhelper->getSelisihHari($tmt, date('Y-m-d'));
            $masa_kerja_tahun = $this->tanggalhelper->konversiMasaKerjaTahun($hari);
            $this->session->set_userdata([
                'fullname' => $nama_gelar,
                'jab_id' => $jabatan,
                'jk' => $jk,
                'id_grup' => $jenis,
                'masa_kerja' => $masa_kerja_tahun,
                'foto' => $file_path_foto
            ]);

            redirect('profil');
        } else {
            $this->session->set_flashdata(['info' => '3', 'pesan' => 'Gagal Simpan, ' . $querySimpan]);
            redirect('profil');
        }
    }

    #                               #
    #   PENGATURAN PROFIL PEGAWAI   #
    #                               #

    #                         #
    #   PENGATURAN APLIKASI   #
    #                         #

    public function get_app_data()
    {
        $data = [
            'userid' => $this->session->userdata('userid'),
            'role' => $this->session->userdata('role'),
            'plh' => $this->session->userdata('status_plh'),
            'plt' => $this->session->userdata('status_plt'),
            'nama_app' => $this->utama->get_konfigurasi('1'),
            'title_app' => $this->utama->get_konfigurasi('2'),
            'kode_satker' => $this->utama->get_konfigurasi('3'),
            'nama_satker' => $this->utama->get_konfigurasi('4'),
            'alamat_satker' => $this->utama->get_konfigurasi('5'),
            'logo_satker' => $this->utama->get_konfigurasi('22'),
            'foto_satker' => $this->utama->get_konfigurasi('14'),
            'kop_satker' => $this->utama->get_konfigurasi('15'),
            'mulai_apel_senin' => $this->utama->get_konfigurasi('30'),
            'selesai_apel_senin' => $this->utama->get_konfigurasi('31'),
            'mulai_apel_jumat' => $this->utama->get_konfigurasi('32'),
            'selesai_apel_jumat' => $this->utama->get_konfigurasi('33'),
            'ip_kantor' => $this->utama->get_konfigurasi('34'),
            'istirahat_mulai' => $this->utama->get_konfigurasi('35'),
            'istirahat_selesai' => $this->utama->get_konfigurasi('36'),
            'istirahat_mulai_jumat' => $this->utama->get_konfigurasi('37'),
            'istirahat_selesai_jumat' => $this->utama->get_konfigurasi('38'),
            'presensi_lokasi' => $this->utama->get_konfigurasi('39'),
            'page' => 'app'
        ];

        $this->load->vars($data);
        $this->load->view('header');
        $this->load->view('halamanpengaturan/app');
        $this->load->view('footer');
    }

    public function simpan_config()
    {
        $id = $this->encryption->decrypt(base64_decode($this->input->post('id')));

        if (in_array($id, ['14', '15', '22'])) {
            $value_awal = $this->utama->get_konfigurasi($id);

            //die(var_dump($value_awal->row()->value));
            # Konfigurasi untuk upload tanda tangan
            $config['upload_path'] = 'assets/dokumen/';
            $config['allowed_types'] = 'png';
            $config['max_size'] = 1024 * 5;
            $config['encrypt_name'] = FALSE;

            $this->load->library('upload');

            $file_path = '';
            if (!empty($_FILES['app']['name'])) {
                $this->upload->initialize($config);
                if (!$this->upload->do_upload('app')) {
                    $error = $this->upload->display_errors();
                    $file_path = $error;
                } else {
                    # Ada file baru, sebelum upload, hapus dulu file yang lama
                    if ($value_awal->row()->value != NULL) {
                        unlink('assets/dokumen/' . $value_awal->row()->value);
                    }

                    $data = $this->upload->data();
                    $file_path = 'assets/dokumen/' . $data['file_name'];

                    // Konversi ke WebP
                    $webp_path = 'assets/dokumen/' . pathinfo($data['file_name'], PATHINFO_FILENAME) . '.webp';
                    $source_image = imagecreatefrompng($file_path);
                    imagewebp($source_image, $webp_path);
                    imagedestroy($source_image);
                    unlink($file_path);
                    $file_path = $webp_path;
                }
            }

            $value = pathinfo($data['file_name'], PATHINFO_FILENAME) . '.webp';
            if ($id == '15') {
                $this->session->set_userdata('kop_satker', $value);
            }
        } else {
            $value = $this->input->post('app');
        }

        $dataConfig = array(
            'value' => $value
        );

        $queryUpdate = $this->utama->update_konfigurasi($dataConfig, $id);
        if ($queryUpdate == 1) {
            $this->session->set_flashdata(['info' => '1', 'pesan' => 'Konfigurasi Berhasil di Perbarui']);
            redirect('app');
        } else {
            $this->session->set_flashdata(['info' => '2', 'pesan' => 'Gagal Simpan, ' . $queryUpdate]);
            redirect('app');
        }
    }

    public function get_status_presensi()
    {
        $status = $this->utama->get_konfigurasi('39')->row()->value;
        $data['status'] = $status;

        echo json_encode($data);
    }

    public function simpan_lokasi()
    {
        $input = json_decode($this->input->raw_input_stream, true);
        $nama = $input['nama'];
        $jenis = $input['tipe'];
        $polygon = json_encode($input['polygon']);

        $query = $this->utama->get_lokasi_kantor($jenis);
        if ($query->num_rows() > 0) {
            $data = [
                'nama' => $nama,
                'polygon_json' => $polygon
            ];

            $this->utama->update_lokasi_kantor($data, $jenis);
        }

        echo json_encode(['status' => true, 'message' => 'Polygon berhasil disimpan']);
    }

    public function get_lokasi()
    {
        $jenis = $this->input->get('tipe');
        $lokasi = $this->utama->get_lokasi_kantor($jenis)->row();
        if ($lokasi) {
            $lokasi->koordinat = json_decode($lokasi->polygon_json); // decode dulu biar rapi
        }
        echo json_encode($lokasi);
    }

    #                         #
    #   PENGATURAN APLIKASI   #
    #                         #

    #                            #
    #   PENGATURAN PETUGAS MPP   #
    #                            #

    public function get_mpp_data()
    {
        $get_data = $this->utama->get_data('ref_mpp')->result();
        $mpp_data = [];
        foreach ($get_data as $row) {
            $nama = $this->pegawai->get_pegawai_by('id', $row->pegawai_id)->row()->nama_gelar;
            $mpp_data[] = [
                'id' => $row->id,
                'nama' => $nama,
                'status' => $row->status
            ];
        }

        $data['mpp_data'] = $mpp_data;
        $data["page"] = 'mpp';
        $data['userid'] = $this->session->userdata('userid');
        $data['role'] = $this->session->userdata('role');
        $data['plh'] = $this->session->userdata('status_plh');
        $data['plt'] = $this->session->userdata('status_plt');

        $this->load->vars($data);
        $this->load->view('header');
        $this->load->view('halamanpengaturan/mpp');
        $this->load->view('footer');
    }

    public function edit_mpp()
    {
        $id = $this->encryption->decrypt(base64_decode($this->input->post('id')));

        $queryPegawai = $this->utama->get_data('v_pegawai');
        $pegawai = array();
        $pegawai[''] = "Pilih Pegawai";
        foreach ($queryPegawai->result() as $row) {
            $pegawai[$row->id] = $row->nama_gelar;
        }

        $status_aktif = ['' => 'Pilih Status Petugas', '0' => 'Non Aktif', '1' => 'Aktif'];
        if ($id == '-1') {
            $judul = "TAMBAH PETUGAS MPP";
            $pegawai_ = form_dropdown('pegawai', $pegawai, '', 'class="form-control select2"  id="pegawai"');
            $stat = form_dropdown('status', $status_aktif, '', 'class="form-select" id="status"');
        } else {
            $judul = "EDIT PETUGAS MPP";
            $query = $this->utama->get_data_petugas_mpp_by('id', $id);
            $id_pegawai = $query->row()->pegawai_id;
            $status = $query->row()->status;

            $pegawai_ = form_dropdown('pegawai', $pegawai, $id_pegawai, 'class="form-control select2"  id="pegawai"');
            $stat = form_dropdown('status', $status_aktif, $status, 'class="form-select" id="status"');
        }

        echo json_encode(
            array(
                'st' => 1,
                'judul' => $judul,
                'id' => base64_encode($this->encryption->encrypt($id)),
                'pegawai' => $pegawai_,
                'status' => $stat
            )
        );
        return;
    }

    public function simpan_mpp()
    {
        $id = $this->encryption->decrypt(base64_decode($this->input->post('id')));
        $pegawai = $this->input->post('pegawai');
        $status = $this->input->post('status');
        //die(var_dump($id .' + '. $pegawai));

        if ($id == '-1') {
            $cekPetugas = $this->utama->get_data_petugas_mpp_by('pegawai_id', $pegawai);
            if ($cekPetugas->num_rows() > 0) {
                $this->session->set_flashdata('info', '3');
                $this->session->set_flashdata('pesan', 'Gagal Simpan Petugas, Pegawai yang ditunjuk sudah menjadi Petugas MPP');
                redirect('mpp');
            } else {
                $data = [
                    'pegawai_id' => $pegawai,
                    'status' => $status,
                    'created_by' => $this->session->userdata('fullname'),
                    'created_on' => date('Y-m-d H:i:s')
                ];

                $query = $this->utama->simpan_data_mpp($data);
            }
        } else {
            $cekPetugas = $this->utama->get_data_petugas_mpp_by('id', $id);
            if ($cekPetugas->num_rows() > 0) {
                $data = [
                    'pegawai_id' => $pegawai,
                    'status' => $status,
                    'modified_by' => $this->session->userdata('fullname'),
                    'modified_on' => date('Y-m-d H:i:s')
                ];
            } else {
                $this->session->set_flashdata('info', '3');
                $this->session->set_flashdata('pesan', 'Gagal Perbarui Petugas, Petugas tidak ditemukan');
                redirect('mpp');
            }

            $query = $this->utama->update_data_mpp($data, $id);
        }


        if ($query == 1) {

            $dataNotif = array(
                'jenis_pesan' => 'plh',
                'id_pemohon' => $this->session->userdata("pegawai_id"),
                'pesan' => 'Anda telah ditunjuk menjadi Petugas Mall Pelayanan Publik (MPP), Silakan Koordinasi dengan bagian Kepegawaian untuk menindaklanjuti.',
                'id_tujuan' => $pegawai,
                'created_by' => $this->session->userdata('fullname'),
                'created_on' => date('Y-m-d H:i:s')
            );

            $this->notif->tambahNotif($dataNotif, 'sys_notif');

            $this->session->set_flashdata('info', '1');
            $this->session->set_flashdata('pesan', 'Petugas MPP Berhasil di Pilih');
            redirect('mpp');
        } else {
            $this->session->set_flashdata('info', '3');
            $this->session->set_flashdata('pesan', 'Gagal Simpan, ' . $query);
            redirect('mpp');
        }

    }

    #                            #
    #   PENGATURAN PETUGAS MPP   #
    #                            #

    public function get_client_data()
    {
        $get_data = $this->utama->get_data('ref_client_app')->result();
        $client_data = [];
        foreach ($get_data as $row) {
            $client_data[] = [
                'id' => $row->id,
                'nama_app' => $row->nama_app,
                'deskripsi' => $row->deskripsi,
                'status' => $row->status
            ];
        }

        $data['client'] = $client_data;
        $data['page'] = 'client';
        $data['userid'] = $this->session->userdata('userid');
        $data['role'] = $this->session->userdata('role');
        $data['plh'] = $this->session->userdata('status_plh');
        $data['plt'] = $this->session->userdata('status_plt');

        $this->load->vars($data);
        $this->load->view('header');
        $this->load->view('halamanpengaturan/client');
        $this->load->view('footer');
    }

    public function edit_client()
    {
        $id = $this->encryption->decrypt(base64_decode($this->input->post('id')));
        $nama_app = '';
        $deskripsi = '';
        $domain = '';
        $ikon = '';

        $status_aktif = ['' => 'Pilih Status Aplikasi', '0' => 'Non Aktif', '1' => 'Aktif'];
        if ($id == '-1') {
            $judul = "TAMBAH APLIKASI CLIENT";
            $stat = form_dropdown('status', $status_aktif, '', 'class="form-select" id="status"');
        } else {
            $judul = "EDIT APLIKASI CLIENT";
            $query = $this->utama->get_data_client_app_by('id', $id);
            $nama_app = $query->row()->nama_app;
            $deskripsi = $query->row()->deskripsi;
            $domain = $query->row()->domain;
            $status = $query->row()->status;
            $ikon = $query->row()->foto ? base_url() . 'assets/img/' . $query->row()->foto : base_url() . 'assets/dokumen/logo_icon.webp';

            $stat = form_dropdown('status', $status_aktif, $status, 'class="form-select" id="status"');
        }

        echo json_encode(
            array(
                'st' => 1,
                'judul' => $judul,
                'id' => base64_encode($this->encryption->encrypt($id)),
                'nama_app' => $nama_app,
                'deskripsi' => $deskripsi,
                'domain' => $domain,
                'ikon' => $ikon,
                'status' => $stat
            )
        );
        return;
    }

    public function simpan_client()
    {
        $id = $this->encryption->decrypt(base64_decode($this->input->post('id')));
        $nama_app = $this->input->post('nama_app');
        $deskripsi = $this->input->post('deskripsi');
        $domain = $this->input->post('domain');
        $status = $this->input->post('status');
        //die(var_dump($this->input->post('foto')));


        # Konfigurasi untuk upload tanda tangan
        $config['upload_path'] = 'assets/img/';
        $config['allowed_types'] = 'png';
        $config['max_size'] = 1024 * 5;
        $config['encrypt_name'] = FALSE;

        $this->load->library('upload');

        $file_path = '';
        if (!empty($_FILES['foto']['name'])) {
            $this->upload->initialize($config);
            if (!$this->upload->do_upload('foto')) {
                $error = $this->upload->display_errors();
                $this->session->set_flashdata(['info' => '3', 'pesan' => 'Gagal Upload Banner Aplikasi, ' . $error]);
                redirect('client');
                return;
            } else {
                $data = $this->upload->data();
                $file_path = 'assets/img/' . $data['file_name'];

                // Konversi ke WebP
                $webp_path = 'assets/img/' . pathinfo($data['file_name'], PATHINFO_FILENAME) . '.webp';
                $source_image = imagecreatefrompng($file_path);
                imagewebp($source_image, $webp_path);
                imagedestroy($source_image);
                unlink($file_path);
                $file_path = pathinfo($data['file_name'], PATHINFO_FILENAME) . '.webp';
            }
        }

        if ($id == '-1') {
            $data = [
                'nama_app' => $nama_app,
                'deskripsi' => $deskripsi,
                'domain' => $domain,
                'status' => $status,
                'foto' => $file_path,
                'created_by' => $this->session->userdata('fullname'),
                'created_on' => date('Y-m-d H:i:s')
            ];

            $query = $this->utama->simpan_data_client($data);
        } else {
            $cekClient = $this->utama->get_data_client_app_by('id', $id);
            if ($cekClient->num_rows() > 0) {
                $data = [
                    'nama_app' => $nama_app,
                    'deskripsi' => $deskripsi,
                    'domain' => $domain,
                    'status' => $status,
                    'foto' => $file_path ? $file_path : $cekClient->row()->foto,
                    'modified_by' => $this->session->userdata('fullname'),
                    'modified_on' => date('Y-m-d H:i:s')
                ];
            } else {
                $this->session->set_flashdata('info', '3');
                $this->session->set_flashdata('pesan', 'Gagal Perbarui Client, Client tidak ditemukan');
                redirect('client');
            }

            $query = $this->utama->update_data_client($data, $id);
        }

        if ($query == 1) {
            $this->session->set_flashdata('info', '1');
            $this->session->set_flashdata('pesan', 'Client Berhasil di Perbarui');
            redirect('client');
        } else {
            $this->session->set_flashdata('info', '3');
            $this->session->set_flashdata('pesan', 'Gagal Simpan, ' . $query);
            redirect('client');
        }

    }

    public function generate_qrcode()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('keluar');
        }

        $id = $this->session->userdata('userid');

        if (empty($id)) {
            $this->session->set_flashdata('info', '3');
            $this->session->set_flashdata('pesan', 'USERID pegawai tidak ditemukan');
            redirect('profil');
        }

        $pegawai = $this->user->get_user_data($id)->row();
        if (empty($pegawai->nip)) {
            $this->session->set_flashdata('info', '3');
            $this->session->set_flashdata('pesan', 'NIP pegawai belum diisi, silakan lengkapi data profil terlebih dahulu');
            redirect('profil');
        }

        $qrContent = site_url('kartu_pegawai/' . $id);
        $filePath = 'assets/dokumen/ttd/qrcode_' . $id . '.png';
        $fullPath = realpath(dirname(__FILE__)) . '/../../' . $filePath;

        $logoConfig = $this->utama->get_konfigurasi('22');
        $logoPath = !empty($logoConfig->row()->value) ? FCPATH . 'assets/dokumen/' . $logoConfig->row()->value : FCPATH . 'assets/dokumen/logo.webp';
        if (!file_exists($logoPath)) {
            $logoPath = FCPATH . 'assets/dokumen/logo.webp';
        }

        try {
            require_once __DIR__ . '/../../vendor/autoload.php';
            $qrCode = new \Endroid\QrCode\QrCode(
                $qrContent,
                null,
                new \Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelHigh(),
                300,
                10
            );
            $logo = \Endroid\QrCode\Logo\Logo::create($logoPath)->setResizeToWidth(60);
            $writer = new \Endroid\QrCode\Writer\PngWriter();
            $result = $writer->write($qrCode, $logo);

            $dir = dirname($fullPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }
            $result->saveToFile($fullPath);

            $this->pegawai->update_pegawai(
                ['qrcode_pegawai' => $filePath],
                $this->session->userdata('pegawai_id')
            );

            $this->session->set_flashdata('info', '1');
            $this->session->set_flashdata('pesan', 'QR Code berhasil dibuat');
        } catch (Exception $e) {
            $this->session->set_flashdata('info', '3');
            $this->session->set_flashdata('pesan', 'Gagal membuat QR Code: ' . $e->getMessage());
        }

        redirect('profil');
    }

    public function generate_qrcode_pegawai()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('keluar');
        }

        $id = $this->input->post('id');
        $query_peg = $this->user->get_user_data($id);
        if ($query_peg->num_rows() > 0)
            $pegawai_id = $query_peg->row()->pegawai_id;
        else {
            echo json_encode([
                'success' => false,
                'pesan' => 'Pegawai baru tidak bisa membuat qrcode, daftarkan dulu, lalu buat qrcode kemudian'
            ]);
            return;
        }

        if (empty($id)) {
            echo json_encode([
                'success' => false,
                'pesan' => 'USERID pegawai tidak ditemukan, periksa apakah pegawai sudah memiliki data user'
            ]);
            return;
        }

        $pegawai = $this->user->get_user_data($id)->row();
        if (empty($pegawai->nip)) {
            echo json_encode([
                'success' => false,
                'pesan' => 'NIP pegawai belum diisi, silakan lengkapi data profil terlebih dahulu'
            ]);
            return;
        }

        $qrContent = site_url('kartu_pegawai/' . $id);
        $filePath = 'assets/dokumen/ttd/qrcode_' . $id . '.png';
        $fullPath = realpath(dirname(__FILE__)) . '/../../' . $filePath;

        $logoConfig = $this->utama->get_konfigurasi('22');
        $logoPath = !empty($logoConfig->row()->value) ? FCPATH . 'assets/dokumen/' . $logoConfig->row()->value : FCPATH . 'assets/dokumen/logo.webp';
        if (!file_exists($logoPath)) {
            $logoPath = FCPATH . 'assets/dokumen/logo.webp';
        }

        try {
            require_once __DIR__ . '/../../vendor/autoload.php';
            $qrCode = new \Endroid\QrCode\QrCode(
                $qrContent,
                null,
                new \Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelHigh(),
                300,
                10
            );
            $logo = \Endroid\QrCode\Logo\Logo::create($logoPath)->setResizeToWidth(60);
            $writer = new \Endroid\QrCode\Writer\PngWriter();
            $result = $writer->write($qrCode, $logo);

            $dir = dirname($fullPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }
            $result->saveToFile($fullPath);

            $this->pegawai->update_pegawai(
                ['qrcode_pegawai' => $filePath],
                $pegawai_id
            );

            echo json_encode([
                'success' => true,
                'pesan' => 'QR Code berhasil dibuat'
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'success' => true,
                'pesan' => 'Gagal membuat QR Code: ' . $e->getMessage()
            ]);
        }
    }
}