<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pengiriman_sample extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('model_pengiriman_sample');
        $this->load->model('model_pemeriksaan_dinkes');
        $this->load->model('model_user');

        $this->output->set_header("X-Frame-Options: SAMEORIGIN");
        $this->output->set_header("X-Content-Type-Options: nosniff");
        $this->output->set_header("Referrer-Policy: no-referrer-when-downgrade");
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
        $data['title'] = 'Pengiriman Sampel';
        $data['child'] = $this->get_child2();
        $data['detail_faskes'] = $this->model_pemeriksaan_dinkes->get_jenis_faskes();
        $this->template->load('template', 'pengiriman_sample/view_pengiriman', $data);
    }

    public function data_riwayat()
    {
        $this->enforce_same_origin();
        $post = $this->input->post(null, true);
        $post['detail_faskes'] = $this->model_pemeriksaan_dinkes->get_jenis_faskes();
        $post['belumTerima'] = FALSE;

        $dataRiwayat = $this->model_pengiriman_sample->dataRiwayat($post);
        $response = ['status'=>!empty($dataRiwayat), 'data'=>$dataRiwayat, 'msg'=>!empty($dataRiwayat) ? '' : 'Tidak ditemukan data pemeriksaan.'];
        echo json_encode($response);
    }

    public function data_pemeriksaan()
    {
        $this->enforce_same_origin();
        $post = $this->input->post(null, true);
        $post['detail_faskes'] = $this->model_pemeriksaan_dinkes->get_jenis_faskes();
        $dataPemeriksaan = $this->model_pengiriman_sample->dataPemeriksaan($post);
        $response = ['status'=>!empty($dataPemeriksaan), 'data'=>$dataPemeriksaan, 'msg'=>!empty($dataPemeriksaan) ? '' : 'Tidak ditemukan data pemeriksaan.'];
        echo json_encode($response);
    }

    public function simpan()
    {
        $this->enforce_same_origin();
        $post = $this->input->post(null, true);
        $response = ['status'=>FALSE, 'msg'=>'Parameter tidak valid.'];

        if (empty($post['ids']) || !is_array($post['ids'])) {
            $response['msg'] = 'Belum ada data yang dipilih.';
            echo json_encode($response); return;
        }

        $ok = $this->model_pengiriman_sample->simpan($post);
        if ($ok) {
            $response['status'] = TRUE;
            $response['msg'] = 'Pengiriman sample berhasil disimpan.';
            $this->session->set_flashdata('msg_caption', $response['msg']);
            $this->template->load('template', 'pengiriman_sample/view_berhasil', ['title'=>'Pengiriman Sampel']);
        } else {
            $response['msg'] = 'Gagal simpan database.';
            $this->session->set_flashdata('msg_caption', $response['msg']);
            $this->template->load('template', 'pengiriman_sample/view_gagal', ['title'=>'Pengiriman Sampel']);
        }
    }

    public function get_child2()
    {
        $username = $this->session->userdata('mus_username');
        $kodeParent = $this->session->userdata('mst_faskes_per_shk_mfps_kode');
        $grup = $this->session->userdata('mus_grup');
        $dataChild = $this->model_pemeriksaan_dinkes->child($kodeParent);
        $dataUser = $this->model_user->getDataUser($username);

        $option = [];
        $option[] = ['value'=>'','label'=>'- SEMUA FASKES -'];
        if ($grup != '1') {
            $option[] = ['value'=>$kodeParent, 'label'=>($dataUser[0]['mfps_nama'] ?? '')];
        }
        foreach ($dataChild as $child) {
            $label = ($child['nama'] ?? '') . ' (' . ($child['alamat'] ?? '') . ')';
            $option[] = ['value'=>$child['kode'] ?? '', 'label'=>$label, 'data'=>['alamat'=>$child['alamat'] ?? '', 'nama2'=>$child['nama2'] ?? '']];
        }
        return $option;
    }

    public function download_daftar_pengiriman()
    {
        $get = $this->input->get(null, true);
        if (!empty($get['no_resi']) && !empty($get['tgl_kirim'])) {
            $get['detail_faskes'] = $this->model_pemeriksaan_dinkes->get_jenis_faskes();
            $detailPengiriman = $this->model_pengiriman_sample->detailRiwayat($get);
            if (!empty($detailPengiriman)) {
                $data = ['detailPengiriman'=>$detailPengiriman,'tgl_kirim'=>$get['tgl_kirim'],'no_resi'=>$get['no_resi']];
                $this->load->library('pdf_no_header');
                $this->load->view('pengiriman_sample/view_pdf_daftar_pengiriman', $data);
            } else {
                echo 'Data tidak ditemukan.';
            }
        } else {
            echo 'Parameter tidak valid.';
        }
    }

    public function simpan_no_resi_real()
    {
        $this->enforce_same_origin();
        $post = $this->input->post(null, true);
        $response = ['status'=>FALSE,'msg'=>'Parameter tidak valid.'];

        if (!empty($post['no_resi']) && !empty($post['tgl_kirim']) && !empty($post['no_resi_real'])) {
            $simpan = $this->model_pengiriman_sample->simpanResiReal($post);
            if ($simpan) {
                $response['status'] = TRUE;
                $response['msg'] = 'No. Resi Real berhasil disimpan.';
            } else {
                $response['msg'] = 'Proses simpan database gagal';
            }
        }
        echo json_encode($response);
    }
}
