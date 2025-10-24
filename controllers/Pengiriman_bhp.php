<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pengiriman_bhp extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('model_pengiriman_bhp');
        $this->load->model('model_user');

        $this->output->set_header("X-Frame-Options: SAMEORIGIN");
        $this->output->set_header("X-Content-Type-Options: nosniff");
        $this->output->set_header("Referrer-Policy: no-referrer-when-downgrade");
        $this->output->set_header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:;");
    }

    private function enforce_same_origin()
    {
        if ($this->input->method(true) === 'POST') {
            $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : null;
            $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : null;
            $base = rtrim(site_url(), '/');
            if ($origin) {
                if (strpos($origin, $base) !== 0) show_error('Invalid request origin', 400);
            } elseif ($referer) {
                if (strpos($referer, $base) !== 0) show_error('Invalid request referer', 400);
            } else {
                show_error('Missing origin/referer', 400);
            }
        }
    }

    public function index()
    {
        $data['title'] = 'Pengiriman BHP';
        if ($this->session->userdata('mus_grup') == '1') {
            $this->template->load('template', 'pengiriman_bhp/view_pengiriman_bhp', $data);
        } else {
            $this->session->set_flashdata('msg_caption', 'Anda tidak diijinkan mengakses halaman ini.');
            $this->template->load('template', 'pengiriman_bhp/view_gagal', $data);
        }
    }

    public function get_data_pengiriman()
    {
        $this->enforce_same_origin();
        $response = ['status'=>FALSE, 'data'=>[], 'msg'=>'Parameter tidak valid.'];
        $post = $this->input->post(null, true);

        if ($this->session->userdata('mus_grup') != '1') {
            $response['msg'] = 'Anda tidak diijinkan mengakses fungsi ini.';
            echo json_encode($response); exit;
        }

        if (( !empty($post['chk_tgl_pengiriman']) && !empty($post['tgl_awal']) && !empty($post['tgl_akhir']) ) || !empty($post['faskes']) || !empty($post['id'])) {
            $data_pengiriman = $this->model_pengiriman_bhp->getDataPengiriman($post);
            if ($data_pengiriman) {
                $response['status'] = TRUE;
                $response['data'] = $data_pengiriman;
                $response['msg'] = '';
            } else {
                $response['msg'] = 'Data tidak ditemukan.';
            }
        }
        echo json_encode($response);
    }

    public function simpan_pengiriman()
    {
        $this->enforce_same_origin();
        $response = ['status'=>FALSE, 'msg'=>'Parameter tidak valid.'];
        $post = $this->input->post(null, true);

        // basic server-side validation
        if (empty($post['faskes'])) {
            $response['msg'] = 'Faskes tujuan harus dipilih.';
            echo json_encode($response); exit;
        }
        if (empty($post['kode_bhp'])) {
            $response['msg'] = 'Kode BHP harus diisi.';
            echo json_encode($response); exit;
        }
        if (empty($post['nama_bhp'])) {
            $response['msg'] = 'Nama BHP harus diisi.';
            echo json_encode($response); exit;
        }
        if (empty($post['tgl_kirim']) || empty($post['jam_kirim'])) {
            $response['msg'] = 'Tanggal dan Jam Pengiriman harus diisi.';
            echo json_encode($response); exit;
        }
        if (empty($post['jumlah'])) {
            $response['msg'] = 'Jumlah harus diisi.';
            echo json_encode($response); exit;
        }

        // if editing existing, check permission via model
        $flag_simpan = TRUE;
        if (!empty($post['id'])) {
            $flag_simpan = $this->model_pengiriman_bhp->cekBolehSimpan($post['id']);
        }

        if (!$flag_simpan) {
            $response['msg'] = 'Data tidak boleh diubah (status tidak memungkinkan).';
            echo json_encode($response); exit;
        }

        $ok = $this->model_pengiriman_bhp->simpan($post);
        if ($ok) {
            $response['status'] = TRUE;
            $response['msg'] = 'Data pengiriman berhasil disimpan.';
        } else {
            $response['msg'] = 'Gagal simpan database.';
        }
        echo json_encode($response);
    }
}
