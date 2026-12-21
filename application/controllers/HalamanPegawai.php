<?php

/**
 * @property CI_Config $config
 * @property CI_Input $input
 * @property CI_Model $model
 * @property ModelPegawai $pegawai
 * @property ModelJabatan $jabatan
 * @property ModelPangkat $pangkat
 * @property ModelPegawai $pegawai
 * @property CI_Model $notif
 * @property CI_Upload $upload
 * @property CI_Encryption $encryption
 * @property CI_Session $session
 * @property CI_Form_validation $form_validation
 */

class HalamanPegawai extends CI_Controller
{
    function __construct()
    {
        parent::__construct();

        $this->load->model('pengaturan/ModelPegawai', 'pegawai');
        $this->load->model('ModelJabatan', 'jabatan');
        $this->load->model('ModelNotifikasi', 'notif');
        $this->load->library('image_lib');
        $token = $this->input->cookie('sso_token');
        if (!$token) {
            $this->session->sess_destroy();
        }

        if (!$this->session->userdata('logged_in')) {
            redirect('keluar');
        }

    }

    public function index()
    {
        $data['pegawai'] = $this->pegawai->all_pegawai_data();
        $data['page'] = 'daftar';
        $data['role'] = $this->session->userdata('role');
        $data['userid'] = $this->session->userdata('userid');

        $this->load->vars($data);
        $this->load->view('header');
        $this->load->view('halamanpegawai/lis_pegawai');
    }

    public function simpan()
    {
        if (!$this->validasiPegawai()) {
            return $this->jsonGagal('Tidak Berhasil:<br/>' . validation_errors());
        }

        $id = $this->encryption->decrypt(base64_decode($this->input->post('id')));
        $input = $this->ambilInputPegawai();

        if (!$id && $this->isPegawaiDuplikat($input['nip'], $input['nohp'])) {
            return $this->jsonGagal('Pegawai sudah terdaftar, atau nomor hp sudah digunakan, cek kembali daftar pegawai');
        }

        $foto = $this->uploadFoto();
        if ($foto === false) {
            return $this->jsonGagal('Upload Foto Gagal: ' . $this->upload->display_errors());
        }
        if ($foto) {
            $input['foto'] = $foto;
        }

        if ($this->isJabatanStrukturalTerisi($input['jabatan_id'], $id, $input['status_pegawai'])) {
            return $this->jsonGagal('Ada Pegawai Aktif Menjabat Jabatan Yang Anda Pilih, Silakan Cek Kembali');
        }

        if ($id) {
            $input += ['diperbaharui_oleh' => $this->session->userdata('fullname'), 'diperbaharui_tanggal' => date('Y-m-d H:i:s')];
            $this->kirimNotifPerubahanStatus($id, $input['status_pegawai']);
            $simpan = $this->pegawai->update_pegawai($input, $id);
            $pesan = 'Pegawai Berhasil di Perbarui';
        } else {
            $input += ['diinput_oleh' => $this->session->userdata('fullname'), 'diinput_tanggal' => date('Y-m-d H:i:s')];
            $simpan = $this->pegawai->tambah_pegawai($input);
            $pesan = 'Pegawai Berhasil di Tambahkan';
        }

        return $simpan == 1
            ? $this->jsonSukses($pesan)
            : $this->jsonGagal('Gagal Simpan, ' . $simpan);
    }

    private function isPegawaiDuplikat($nip, $nohp)
    {
        $cek = $nip
            ? $this->pegawai->get_data_pegawai_by_nip($nip)
            : $this->pegawai->get_data_pegawai_by_nohp($nohp);

        return $cek->num_rows() > 0;
    }

    private function isJabatanStrukturalTerisi($jabatanId, $idPegawai = null, $stat = '1')
    {
        // Kalo update tapi statusnya non-aktif, gak perlu cek, dia gak ngerebut jabatan
        if ($idPegawai && $stat != '1') {
            return false;
        }

        $strukturalIds = array_column($this->jabatan->get_jabatan_struktural(), 'id');
        if (!in_array($jabatanId, $strukturalIds)) {
            return false;
        }

        return $idPegawai
            ? $this->pegawai->cek_jabatan_pegawai($jabatanId, $idPegawai)->num_rows() > 0
            : $this->pegawai->cek_jabatan_baru_pegawai($jabatanId)->num_rows() > 0;
    }

    private function uploadFoto()
    {
        if (empty($_FILES['foto']['name'])) {
            return null; // Gak upload, bukan error
        }

        $config = [
            'upload_path' => 'assets/dokumen/foto/',
            'allowed_types' => 'png',
            'max_size' => 1024 * 5,
            'encrypt_name' => FALSE
        ];

        $this->load->library('upload');
        $this->upload->initialize($config);

        if (!$this->upload->do_upload('foto')) {
            return false;
        }

        $data = $this->upload->data();
        $pngPath = 'assets/dokumen/foto/' . $data['file_name'];
        $webpPath = 'assets/dokumen/foto/' . pathinfo($data['file_name'], PATHINFO_FILENAME) . '.webp';

        // Convert ke WebP + hapus PNG asli
        $img = imagecreatefrompng($pngPath);
        imagewebp($img, $webpPath);
        imagedestroy($img);
        unlink($pngPath);

        // Resize 100x100
        $this->load->library('image_lib', [
            'image_library' => 'gd2',
            'source_image' => $webpPath,
            'maintain_ratio' => TRUE,
            'width' => 100,
            'height' => 100
        ]);
        $this->image_lib->resize();

        return $webpPath;
    }

    private function kirimNotifPerubahanStatus($id, $statBaru)
    {
        $cur = $this->pegawai->get_pegawai_by('id', $id)->row()->status_pegawai;
        if ($cur == $statBaru)
            return;

        $pesan = $statBaru == '0'
            ? 'Anda telah diberhentikan sebagai pengguna LITERASI MS BANDA ACEH karena Mutasi/Pensiun. Terima Kasih atas Pengabdian, sampai jumpa di lain hari.'
            : 'Anda telah diaktifkan kembali sebagai pengguna LITERASI MS BANDA ACEH. Selamat datang kembali, mari berjuang bersama.';

        $this->notif->tambahNotif([
            'jenis_pesan' => 'user',
            'id_pemohon' => $this->session->userdata('userid'),
            'pesan' => $pesan,
            'id_tujuan' => $id,
            'created_by' => $this->session->userdata('fullname'),
            'created_on' => date('Y-m-d H:i:s')
        ], 'sys_notif');
    }

    private function jsonSukses($pesan)
    {
        echo json_encode(['success' => true, 'pesan' => $pesan]);
        return;
    }

    private function jsonGagal($pesan)
    {
        echo json_encode(['success' => false, 'pesan' => $pesan]);
        return;
    }

    private function validasiPegawai()
    {
        $this->form_validation->set_rules('nip', 'NIP', 'trim|max_length[18]');
        $this->form_validation->set_rules('nama_gelar', 'Nama Dengan Gelar', 'trim|required|max_length[75]');
        $this->form_validation->set_rules('nama', 'Nama Tanpa Gelar', 'trim|required|max_length[50]');
        $this->form_validation->set_rules('jabatan', 'Jabatan', 'trim|required');
        $this->form_validation->set_rules('alamat', 'Alamat', 'trim|max_length[50]');
        $this->form_validation->set_rules('ket', 'Keterangan', 'trim|max_length[50]');
        $this->form_validation->set_rules('nohp', 'Nomor HP', 'trim|required|max_length[15]');
        $this->form_validation->set_rules('stat', 'Status Pegawai', 'trim|required');
        $this->form_validation->set_rules('jenis', 'Jenis Pegawai', 'trim|required');
        $this->form_validation->set_message(['required' => '%s Tidak Boleh Kosong', 'max_length' => '%s Tidak Boleh Melebihi %s Karakter']);

        return $this->form_validation->run();
    }

    private function ambilInputPegawai()
    {
        return [
            'nip' => $this->input->post('nip') ?: null,
            'nama_gelar' => $this->input->post('nama_gelar'),
            'nama' => $this->input->post('nama'),
            'golongan_id' => $this->input->post('pangkat'),
            'jabatan_id' => $this->input->post('jabatan'),
            'alamat' => $this->input->post('alamat') ?: null,
            'keterangan' => $this->input->post('ket') ?: null,
            'nohp' => $this->input->post('nohp'),
            'tmt' => $this->input->post('tmt') ?: null,
            'jk' => $this->input->post('jk') ?: null,
            'status_pegawai' => $this->input->post('stat'),
            'jenis_pegawai' => $this->input->post('jenis') ?: null,
        ];
    }

    public function detail_pegawai()
    {
        $data = $this->pegawai->get_seleksi_pegawai();

        $this->load->view('header', $data);
        $this->load->view('halamanpegawai/detail_pegawai', $data);
        $this->load->view('footer', $data);
    }
}