<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Hardened Penerimaan_bhp controller
 * - Input sanitized with $this->input->post(null, true)
 * - Uses Query Builder via model (no raw concatenated SQL)
 * - Same-origin check for POST (lightweight CSRF mitigation per request)
 * - Security headers added
 * - Outputs JSON with escaped values on views (views must escape too)
 */

class Penerimaan_bhp extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('model_penerimaan_bhp');
        $this->load->model('model_user');

        // Security headers
        $this->output->set_header("X-Frame-Options: SAMEORIGIN");
        $this->output->set_header("X-Content-Type-Options: nosniff");
        $this->output->set_header("Referrer-Policy: no-referrer-when-downgrade");
        $this->output->set_header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:;");
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            $this->output->set_header("Strict-Transport-Security: max-age=63072000; includeSubDomains; preload");
        }

        $this->load->library('session');
        $this->load->helper(['url','security']);
    }

    /**
     * Minimal same-origin enforcement for POST endpoints (not a CSRF token)
     */
    private function enforce_same_origin()
    {
        if ($this->input->method(true) === 'POST') {
            $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : null;
            $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : null;
            $base = rtrim(site_url(), '/');
            if ($origin) {
                if (strpos($origin, $base) !== 0) {
                    show_error('Invalid request origin', 400);
                }
            } elseif ($referer) {
                if (strpos($referer, $base) !== 0) {
                    show_error('Invalid request referer', 400);
                }
            } else {
                show_error('Missing origin/referer', 400);
            }
        }
    }

    public function index()
    {
        $data['title'] = 'Penerimaan BHP';
        // Authorization: only faskes users can access
        if ($this->session->userdata('mst_faskes_per_shk_mfps_kode')) {
            $this->template->load('template', 'penerimaan_bhp/view_penerimaan_bhp', $data);
        } else {
            $this->session->set_flashdata('msg_caption', 'Anda tidak diijinkan mengakses halaman ini.');
            $this->template->load('template', 'penerimaan_bhp/view_gagal', $data);
        }
    }

    /**
     * POST JSON endpoint to get pengiriman data (safe)
     * expects: chk_tgl_pengiriman + tgl_awal + tgl_akhir OR id
     */
    public function get_data_pengiriman()
    {
        $this->enforce_same_origin();
        $response = ['status' => FALSE, 'data' => [], 'msg' => 'Parameter tidak valid.'];
        $post = $this->input->post(null, true);

        if (!$this->session->userdata('mst_faskes_per_shk_mfps_kode')) {
            $response['msg'] = 'Anda tidak diijinkan mengakses fungsi ini.';
            echo json_encode($response); exit;
        }

        if (( !empty($post['chk_tgl_pengiriman']) && !empty($post['tgl_awal']) && !empty($post['tgl_akhir']) ) || !empty($post['id'])) {
            $data_pengiriman = $this->model_penerimaan_bhp->getDataPengiriman($post);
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

    /**
     * POST endpoint to mark penerimaan (accept) of a pengiriman
     * expects: tgl_terima, jam_terima, id
     */
    public function simpan_penerimaan()
    {
        $this->enforce_same_origin();
        $response = ['status'=>FALSE, 'msg'=>'Parameter tidak valid.'];
        $post = $this->input->post(null, true);

        if (empty($post['tgl_terima']) || empty($post['jam_terima'])) {
            $response['msg'] = 'Tanggal dan Jam Penerimaan harus diisi.';
            echo json_encode($response); exit;
        }
        if (empty($post['id'])) {
            $response['msg'] = 'Pengiriman tidak valid.';
            echo json_encode($response); exit;
        }

        // Load existing pengiriman safely
        $data_pengiriman = $this->model_penerimaan_bhp->getDataPengiriman(['id' => $post['id']]);
        if (empty($data_pengiriman)) {
            $response['msg'] = 'Pengiriman tidak ditemukan.';
            echo json_encode($response); exit;
        }

        // Authorization: only intended faskes may receive
        $mfps_kode = $this->session->userdata('mst_faskes_per_shk_mfps_kode');
        if ($data_pengiriman['faskes_kode'] != $mfps_kode) {
            $response['msg'] = 'Anda tidak memiliki hak akses untuk menerima pengiriman ini.';
            echo json_encode($response); exit;
        }

        // Prevent double acceptance
        if (!empty($data_pengiriman['tgl_terima'])) {
            $response['msg'] = 'Pengiriman sudah diterima, tidak dapat diterima kembali.';
            echo json_encode($response); exit;
        }

        // perform save via model (model must use prepared/builder)
        $ok = $this->model_penerimaan_bhp->simpan($post);
        if ($ok) {
            $response['status'] = TRUE;
            $response['msg'] = 'Data pengiriman berhasil diterima.';
        } else {
            $response['msg'] = 'Gagal simpan database.';
        }

        echo json_encode($response);
    }
}
