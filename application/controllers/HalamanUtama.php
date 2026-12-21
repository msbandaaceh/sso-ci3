<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * @property ModelUtama $model
 * @property ModelLogin $login
 * @property CI_Session $session
 * @property CI_Input $input
 */

class HalamanUtama extends CI_Controller
{
    function __construct()
    {
        parent::__construct();

        $this->load->model('ModelUtama', 'utama');
        $this->load->model('ModelLogin', 'login');
        $token = $this->input->cookie('sso_token');
        if (!$token) {
            $this->session->sess_destroy();
        }

        #die(var_dump($this->session->all_userdata()));
    }

    public function index()
    {
        $data['jwt'] = $this->session->userdata('jwt');

        $query = $this->utama->get_data_client();

        $data['hasil'] = $query->result();
        $data['page'] = 'dashboard';

        if (!$this->session->userdata('logged_in')) {

            $data['nama_satker'] = $this->login->get_konfigurasi('4')->row()->value;
            $data['logo_satker'] = 'assets/dokumen/' . $this->login->get_konfigurasi('22')->row()->value;
            $data['nama_app'] = $this->login->get_konfigurasi('1')->row()->value;
            $data['title_app'] = $this->login->get_konfigurasi('2')->row()->value;
            $this->load->view('halamanutama/landing_page', $data);
        } else {
            $data['role'] = $this->session->userdata('role');
            $this->load->view('header', $data);
            $this->load->view('halamanutama/dashboard', $data);
        }
    }

    public function kalender_pegawai()
    {
        $data['page'] = 'kalender_pegawai';
        $data['role'] = $this->session->userdata('role');

        $this->load->vars($data);
        $this->load->view('header');
        $this->load->view('halamankalender/kalender_pegawai');
    }

    public function get_cuti_kalender()
    {
        $start = $this->input->get('start');
        $end = $this->input->get('end');

        $events = $this->utama->proses_data_kalender($start, $end);

        echo json_encode($events);
    }
}