<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Order_lain extends MY_Controller {

    function __construct() {
        parent::__construct();
        $this->load->library('ssp');
        $this->load->model('model_pemeriksaan');
        $this->load->model('model_order_lab_lain');
        $this->load->model('model_pemeriksaan_dinkes');
        $this->load->model('model_user');
    }

    function data2() {
        $post = $this->input->post();
        $data['data'] = $this->model_order_lab_lain->dataPemeriksaan($post);
        echo json_encode($data);
    }

    function index() {
        $username = $this->session->userdata('mus_username');
        $data['dataUser'] = $this->model_user->getDataUser($username);
        $data['faskes'] = $this->model_pemeriksaan->getFaskes();
        $data['r'] = $this->input->get('r');
        $data['child'] = $this->get_child2();
        $this->template->load('template', 'order_lain/view', $data);
    }

    public function loadKabupaten() {
        if (!empty($_POST['key'])) {
            $key['key'] = strtolower($_POST['key']);
            $arrParams = array();
            $this->load->library('Rest');
            $url = SIMRS_DOMAIN . "api/referensi/getKabupatenByPropinsi";
            Requests::register_autoloader();
            $headers = wsHeaders();
            $data = Requests::post($url, $headers, $key);
            if ($data->body) {
                $decodedData = json_decode($data->body, TRUE);
                echo '<option value="">...</option>';
                foreach ($decodedData as $key => $value) {
                    if (!empty($selected) && $value['RKO_KODE'] == $selected) {
                        $selected_value = "selected";
                    } else {
                        $selected_value = "";
                    }
                    echo '<option value="' . $value['RKO_KODE'] . '" ' . $selected_value . '>' . $value['RKO_NAMA'] . '</option>';
                }
            }
        }
    }

    public function loadKecamatan() {
        if (!empty($_POST['key'])) {
            $key['key'] = strtolower($_POST['key']);
            $arrParams = array();
            $this->load->library('Rest');
            $url = SIMRS_DOMAIN . "api/referensi/getKecamatanByKabupaten";
            Requests::register_autoloader();
            $headers = wsHeaders();
            $data = Requests::post($url, $headers, $key);
            if ($data->body) {
                $decodedData = json_decode($data->body, TRUE);
                echo '<option value="">...</option>';
                foreach ($decodedData as $key => $value) {
                    if (!empty($selected) && $value['RKC_KODE'] == $selected) {
                        $selected_value = "selected";
                    } else {
                        $selected_value = "";
                    }
                    echo '<option value="' . $value['RKC_KODE'] . '" ' . $selected_value . '>' . $value['RKC_NAMA'] . '</option>';
                }
            }
        }
    }

    public function loadKelurahan() {
        if (!empty($_POST['key'])) {
            $key['key'] = strtolower($_POST['key']);
            $arrParams = array();
            $this->load->library('Rest');
            $url = SIMRS_DOMAIN . "api/referensi/getKelurahanByKecamatan";
            Requests::register_autoloader();
            $headers = wsHeaders();
            $data = Requests::post($url, $headers, $key);
            if ($data->body) {
                $decodedData = json_decode($data->body, TRUE);
                echo '<option value="">...</option>';
                foreach ($decodedData as $key => $value) {
                    if (!empty($selected) && $value['RKL_KODE'] == $selected) {
                        $selected_value = "selected";
                    } else {
                        $selected_value = "";
                    }
                    echo '<option value="' . $value['RKL_KODE'] . '" ' . $selected_value . '>' . $value['RKL_NAMA'] . '</option>';
                }
            }
        }
    }

    public function loadPPKS() {
        if (!empty($_POST['key'])) {
            $key['key'] = strtolower($_POST['key']);
            $arrParams = array();
            $this->load->library('Rest');
            $url = SIMRS_DOMAIN . "api/referensi/getPPKRSByKabupaten";
            Requests::register_autoloader();
            $headers = wsHeaders();
            $data = Requests::post($url, $headers, $key);
            if ($data->body) {
                $decodedData = json_decode($data->body, TRUE);
                echo '<option value="">...</option>';
                foreach ($decodedData as $key => $value) {
                    if (!empty($selected) && $value['MPPKRS_KODE'] == $selected) {
                        $selected_value = "selected";
                    } else {
                        $selected_value = "";
                    }
                    echo '<option data-namappk="' . $value['MPPKRS_NAMA'] . '"  data-refjenis="' . $value['REFJENIS'] . '"  data-kodekemkes="' . $value['MPPKRS_KODE_KEMENKES'] . '"  value="' . $value['MPPKRS_KODE'] . '" ' . $selected_value . '>' . $value['MPPKRS_KODE'] . ' ' . $value['MPPKRS_NAMA'] . '</option>';
                }
            }
        }
    }

    function wsHeaders() {
        $headers = array(
            'Accept' => 'application/json',
            'http_user' => WS_USER,
            'http_pass' => WS_PASSWORD
        );
        return $headers;
    }

    function loadProvinsiKabupatenKecamatan($kel) {
        if (!empty($kel)) {
            $param['key'] = $kel;
            $this->load->library('Rest');
            $url = SIMRS_DOMAIN . "api/referensi/getPropinsiKabupatenKecamatan";
            Requests::register_autoloader();
            $headers = wsHeaders();
            $data = Requests::post($url, $headers, $param);
            if ($data->body) {
                $decodedData = json_decode($data->body, TRUE);
                return $decodedData;
            }
        }
    }

    function loadTarifByKode($kode) {
        if (!empty($kode)) {
            $param['key'] = $kode;
            $this->load->library('Rest');
            $url = SIMRS_DOMAIN . "api/referensi/loadTarifByKode";
            Requests::register_autoloader();
            $headers = wsHeaders();
            $data = Requests::post($url, $headers, $param);
            if ($data->body) {
                $decodedData = json_decode($data->body, TRUE);
                return $decodedData;
            }
        }
    }

    function loadMstProduk() {
        $this->load->library('Rest');
        $param = $this->input->post();
        $result = array();
        $url = SIMRS_DOMAIN . "api/referensi/dataTindakanWoPenunjang";
        Requests::register_autoloader();
        $headers = wsHeaders();
        $data = Requests::post($url, $headers, $param);
        if ($data->body) {
            $decodedData = json_decode($data->body, TRUE);
            if ($decodedData) {
                $dataFormat = array();
                $kodeGroupParent = NULL;
                $kodeSubGroupParent = NULL;
                $strSearchProdukParent = '';
                $strSearchProdukSubParent = '';

                foreach ($decodedData as $row) {
                    if ($row['KODE_PARENT'] != $kodeGroupParent) {
                        $kodeGroupParent = $row['KODE_PARENT'];
                        $kodeSubGroupParent = NULL;

                        $strSearchProdukParent = "";
                        $strSearchProdukSubParent .= $row['NAMA_PARENT'];
                        if (!empty($decodedData)) {
                            foreach ($decodedData as $r) {
                                if (($r['KODE_PARENT'] == $kodeGroupParent) && !empty($r['NAMA_SUB_PARENT'])) {
                                    $strSearchProdukParent .= " " . $r['NAMA_SUB_PARENT'];
                                }
                            }
                        }
                        if (!empty($decodedData)) {
                            foreach ($decodedData as $r) {
                                if ($r['KODE_PARENT'] == $kodeGroupParent) {
                                    $strSearchProdukParent .= " " . $r['NAMA_PRODUK'];
                                }
                            }
                        }
                        $dataFormat[] = array(
                            'IS_PILIH' => '0',
                            'JENIS_ROW' => '2', /* 1 detail produk, 2 group, 3 sub group */
                            'LABEL' => $row['NAMA_PARENT'],
                            'KODE_GROUP' => $row['KODE_PARENT'],
                            'NAMA_GROUP' => $row['NAMA_PARENT'],
                            'KODE_PARENT' => '',
                            'NAMA_PARENT' => '',
                            'KODE_SUB_PARENT' => '',
                            'NAMA_SUB_PARENT' => '',
                            'KODE_PRODUK' => '',
                            'NAMA_PRODUK' => '',
                            'KEY_SEARCH' => $strSearchProdukParent,
                            'NAMA_KLASIFIKASI' => '',
                            'QTY' => '',
                            'JENIS' => '',
                            'VOLUM' => '',
                            'WAKTU_KERJA' => '',
                            'IS_CITO' => '',
                            'IS_SETTING_TARIF' => '1',
                            'TARIF' => '',
                            'TARIF_BIASA' => '',
                            'TARIF_CITO' => '',
                            'IS_CAT' => '0',
                            'NOTIF_CAT' => '',
                            'TIND_RS_JDW' => '',
                            'JENIS_FORM_KHUSUS' => ''
                        );
                    }

                    if ($row['KODE_SUB_PARENT'] != $kodeSubGroupParent) {
                        $kodeSubGroupParent = $row['KODE_SUB_PARENT'];

                        $strSearchProdukSubParent = "";
                        $strSearchProdukSubParent .= $row['NAMA_PARENT'];
                        $strSearchProdukSubParent .= " " . $row['NAMA_SUB_PARENT'];
                        if (!empty($decodedData)) {
                            foreach ($decodedData as $r) {
                                if ($r['KODE_SUB_PARENT'] == $kodeSubGroupParent) {
                                    $strSearchProdukSubParent .= " " . $r['NAMA_PRODUK'];
                                }
                            }
                        }

                        $dataFormat[] = array(
                            'IS_PILIH' => '0',
                            'JENIS_ROW' => '3', /* 1 detail produk, 2 group, 3 sub group */
                            'LABEL' => $row['NAMA_SUB_PARENT'],
                            'KODE_GROUP' => $row['KODE_SUB_PARENT'],
                            'NAMA_GROUP' => $row['NAMA_SUB_PARENT'],
                            'KODE_PARENT' => $row['KODE_PARENT'],
                            'NAMA_PARENT' => $row['NAMA_PARENT'],
                            'KODE_SUB_PARENT' => '',
                            'NAMA_SUB_PARENT' => '',
                            'KODE_PRODUK' => '',
                            'NAMA_PRODUK' => '',
                            'KEY_SEARCH' => $strSearchProdukSubParent,
                            'NAMA_KLASIFIKASI' => '',
                            'QTY' => '',
                            'JENIS' => '',
                            'VOLUM' => '',
                            'WAKTU_KERJA' => '',
                            'IS_CITO' => '',
                            'IS_SETTING_TARIF' => '1',
                            'TARIF' => '',
                            'TARIF_BIASA' => '',
                            'TARIF_CITO' => '',
                            'IS_CAT' => '0',
                            'NOTIF_CAT' => '',
                            'TIND_RS_JDW' => '',
                            'JENIS_FORM_KHUSUS' => ''
                        );
                    }

                    $dataFormat[] = array(
                        'IS_PILIH' => '0',
                        'JENIS_ROW' => '1', /* 1 detail produk, 2 group, 3 sub group */
                        'LABEL' => $row['NAMA_PRODUK'],
                        'KODE_GROUP' => $row['KODE_GROUP'],
                        'NAMA_GROUP' => $row['NAMA_GROUP'],
                        'KODE_PARENT' => $row['KODE_PARENT'],
                        'NAMA_PARENT' => $row['NAMA_PARENT'],
                        'KODE_SUB_PARENT' => $row['KODE_SUB_PARENT'],
                        'NAMA_SUB_PARENT' => $row['NAMA_SUB_PARENT'],
                        'KODE_PRODUK' => $row['KODE_PRODUK'],
                        'NAMA_PRODUK' => $row['NAMA_PRODUK'],
                        'KEY_SEARCH' => $strSearchProdukSubParent,
                        'NAMA_KLASIFIKASI' => $row['NAMA_KLASIFIKASI'],
                        'QTY' => '1',
                        'JENIS' => $row['JENIS'],
                        'VOLUM' => $row['VOLUM'],
                        'WAKTU_KERJA' => $row['WAKTU_KERJA'],
                        'QTY' => '1',
                        'IS_CITO' => '0',
                        'IS_SETTING_TARIF' => $row['IS_SETTING_TARIF'],
                        'TARIF' => $row['TARIF'],
                        'TARIF_BIASA' => $row['TARIF_BIASA'],
                        'TARIF_CITO' => '',
                        'IS_CAT' => $row['IS_CAT'],
                        'NOTIF_CAT' => $row['NOTIF_CAT'],
                        'TIND_RS_JDW' => $row['TIND_RS_JDW'],
                        'JENIS_FORM_KHUSUS' => $row['JENIS_FORM_KHUSUS']
                    );
                }
                $response['jml'] = count($decodedData);
                $response['jml2'] = count($dataFormat);
                $response['data'] = $dataFormat;
            }
            echo json_encode($response);
        }
    }

    public function loadPaketTindakan() {
        $this->load->library('Rest');
        $param = $this->input->post();
        $result = array(
            'data' => NULL,
            'message' => ''
        );

        // Memastikan inputPoliklinik ada dalam parameter
        if (empty($param['inputPoliklinik'])) {
            $result['message'] = 'Sub Poliklinik harus diisi.';
            echo json_encode($result);
            return;
        }

        // Mengambil data paket tindakan
        $url = SIMRS_DOMAIN . "api/referensi/dataPaketTindakanPenunjang";
        Requests::register_autoloader();
        $headers = wsHeaders();
        $data = Requests::post($url, $headers, $param);

        if ($data->body) {
            $decodedData = json_decode($data->body, TRUE);
            if ($decodedData) {
                $isInputPelasana = '0';
                $isInputPelasanaPertindakan = '0';

                // Mengambil setting penunjang
                $urlSetting = SIMRS_DOMAIN . "api/referensi/dataSettingPenunjang";
                $dataSetting = Requests::post($urlSetting, $headers, $param);

                if ($dataSetting->body) {
                    $settingPenunjang = json_decode($dataSetting->body, TRUE);
                    if ($settingPenunjang) {
                        if ($settingPenunjang['IS_PELAKSANA_REG'] == '1' || $settingPenunjang['IS_PELAKSANA_HASIL'] == '1') {
                            $isInputPelasana = '1';
                            if ($settingPenunjang['JENIS_INPUT_PELAKSANA'] == '2') {
                                $isInputPelasanaPertindakan = '1';
                            }
                        }
                    }
                }

                // Memproses data tindakan
                foreach ($decodedData as &$row) {
                    $isInputPelasanaTindakan = $isInputPelasana;
                    if ($isInputPelasana == '1' && $isInputPelasanaPertindakan == '1') {
                        $isInputPelasanaTindakan = '0';
                        if ($row['IS_INPUT_PELAKSANA'] == '1') {
                            $isInputPelasanaTindakan = '1';
                        }
                    }
                    $row['IS_INPUT_PELAKSANA'] = $isInputPelasanaTindakan;
                }
                $result['data'] = $decodedData;
            } else {
                $result['message'] = 'Tidak ada data paket tindakan';
            }
        } else {
            $result['message'] = 'Gagal mendapatkan data dari server.';
        }

        echo json_encode($result);
    }



    function batal2() {
        $toll_id = $this->input->post('idOrder');
        $toll_alasan_batal = $this->input->post('toll_alasan_batal');
        if ($this->session->userdata('mus_grup') == '1') {
            $toll_alasan_batal = $toll_alasan_batal . ' by admin';
        }
        if (!empty($toll_id)) {
            $this->db = $this->load->database('shk', TRUE);
            $data = array(
                'toll_is_batal' => '1',
                'toll_status_order' => '4',
                'toll_keterangan_batal' => $toll_alasan_batal,
                'toll_tgl_batal' => date('Y/m/d h:i:s', time())
            );
            $this->db->where('toll_id', $toll_id);
            $this->db->update('trans_order_lab_lain', $data);
            echo json_encode(array('status' => 1));
        }
    }

    function get_user_id() {
        $this->db = $this->load->database('shk', TRUE);
        $username = $this->session->userdata('mus_username');
        $query = $this->db->query("
            SELECT
                hex(mus.mus_id) id
            FROM mst_user_shk mus
            WHERE mus.mus_username = '$username'
        ");
        $result = $query->row_array();
        print($result['id']);
        die;
    }

    function get_child2() {
        $username = $this->session->userdata('mus_username');
        $kodeParent = $this->session->userdata('mst_faskes_per_shk_mfps_kode');
        $grup = $this->session->userdata('mus_grup');
        $dataChild = $this->model_pemeriksaan_dinkes->child($kodeParent);
        $dataUser = $this->model_user->getDataUser($username);
        $optionChild = '<option value="">- SEMUA FASKES -</option>';
        if ($grup != '1') {
            $optionChild .= '<option value="' . $kodeParent . '" data-alamat="' . $dataUser[0]['mfps_alamat_surat'] . '" data-nama="' . $dataUser[0]['mfps_nama'] . '">' . $dataUser[0]['mfps_nama'] . '</option>';
        }
        foreach ($dataChild as $child) {
            $optionChild .= '<option value="' . $child['kode'] . '" data-alamat="' . $child['alamat'] . '" data-nama="' . $child['nama2'] . '">' . $child['nama'] . ' (' . $child['alamat'] . ')</option>';
        }
        return $optionChild;
    }


    function get_child() {
        $kodeParent = $this->session->userdata('mst_faskes_per_shk_mfps_kode');
        $dataChild = $this->model_pemeriksaan_dinkes->child($kodeParent);
        $optionChild = '<option value="">- SEMUA FASKES -</option>';
        foreach ($dataChild as $child) {
            $optionChild .= '<option value="' . $child['kode'] . '" data-alamat="' . $child['alamat'] . '" data-nama="' . $child['nama2'] . '">' . $child['nama'] . ' ('. $child['alamat'] . ' )</option>';
        }
        return $optionChild;
    }

    public function simpan_order() {
        $response = array(
            'status' => FALSE,
            'msg' => 'Parameter tidak valid.',
        );
        $pasien = $this->input->post('pasien');
        $order = $this->input->post('order');

        $i = 0;
        $params = $data = array();
        if(!isset($this->input->post['id'])){
            $this->model_order_lab_lain->updateData($this->input->post('id'));
        }
        $result = $this->model_order_lab_lain->savePasien($pasien);
        if (!empty($result)) {
            foreach ($order as $key => $value) {
                $params[$i]['toll_id'] = $result;
                $params[$i]['dtoll_kode_produk_generik'] = $value['KODE_PRODUK'];
                $params[$i]['dtoll_nama_produk'] = $value['NAMA_PRODUK'];
                $params[$i]['dtoll_qty'] = $value['QTY'];
                $params[$i]['dtoll_keterangan'] = $value['KETERANGAN_VERIF'];
                $params[$i]['dtoll_hasil_sebelum'] = isset($value['PEMERIKSAAN_SEBELUMNYA']) && $value['PEMERIKSAAN_SEBELUMNYA'] !== '' ? $value['PEMERIKSAAN_SEBELUMNYA'] : null;
                $i++;
            }

            foreach ($params as $key => $value) {
                $data['toll_id'] = $value['toll_id'];
                $data['dtoll_kode_produk_generik'] = $value['dtoll_kode_produk_generik'];
                $data['dtoll_nama_produk'] = $value['dtoll_nama_produk'];
                $data['dtoll_qty'] = $value['dtoll_qty'];
                $data['dtoll_hasil_sebelum'] = $value['dtoll_hasil_sebelum'];
                $data['dtoll_keterangan'] = $value['dtoll_keterangan'];
                $result2 = $this->model_order_lab_lain->saveOrder($data);
            }
            $response['msg'] = 'berhasil menyimpan order ^^';
            $response['status'] = 1;
        } else {
            $response['msg'] = 'terjadi kesalahan pada sistem';
            $response['status'] = 0;
        }
        echo json_encode($response);
    }

    private function mataUang($angka) {
        $format_angka = number_format($angka, "2", ",", ".");
        return "Rp " . $format_angka;
    }

    function tambah() {
        if (isset($_POST['submit'])) {
            $data = array();
            $this->template->load('template', 'order_lain/add', $data);
        } else {
            $username = $this->session->userdata('mus_username');
            $data['dataUser'] = $this->model_user->getDataUser($username);
            $this->template->load('template', 'order_lain/add', $data);
        }
    }

    public function view() {
        $this->load->library('Rest');
        $post = $this->input->post();
        $data['pemeriksaan_tambahan'] = array();
        $data['pemeriksaan'] = $this->model_order_lab_lain->getDataPemeriksaan($post['id_pemeriksaan']);
        $data['status'] = true;

        foreach ($data['pemeriksaan'] as $key => $value) {
            $data['pemeriksaan'][$key]['Tarif'] = $this->loadTarifByKode($value['dtoll_kode_produk_generik'])['TARIF'];
        }

        if ($post['id_data'] != NULL) {
            $url = SIMRS_DOMAIN_TESTING . "api/referensi/loadDataTambahan";
            Requests::register_autoloader();
            $headers = wsHeaders();
            $param['key'] = $post['id_data'];

            // Make the POST request
            $response = Requests::post($url, $headers, $param);

            // Check if the response body is not empty
            if ($response->body) {
                $decodedData = json_decode($response->body, true); // Decode as associative array
                if (json_last_error() === JSON_ERROR_NONE) { // Check for JSON errors
                    $data['pemeriksaan_tambahan'] = $decodedData;
                }
            }
        }

        // Return the final data as JSON
        echo json_encode($data);
    }


    function edit() {
        if (isset($_POST['submit'])) {
            $update = $this->model_order_lab_lain->update();
            redirect('order_lain');
        } else {
            $id_faskes = $this->session->userdata('mst_faskes_per_shk_mfps_kode');
            $id_pemeriksaan = $this->uri->segment(3);
            $params['toll_id'] = $this->uri->segment(3);
            $pemeriksaan_tidak_batal = $this->model_order_lab_lain->dataPemeriksaan(array('toll_id' => $id_pemeriksaan, 'chk_status_aktif' => 'on', 'status_aktif' => 0));
            $is_admin = FALSE;
            $grup = $this->session->userdata('mus_grup');
            if ($grup == '1') {
                $is_admin = TRUE;
            }
            if (!empty($pemeriksaan_tidak_batal)) {
                if ($pemeriksaan_tidak_batal['toll_status_order'] == '1' OR ($pemeriksaan_tidak_batal['toll_status_order'] != '3' AND $is_admin)) {
                    $username = $this->session->userdata('mus_username');
                    $data['dataUser'] = $this->model_user->getDataUser($username);
                    $data['dataPasien'] = $pemeriksaan_tidak_batal;
                    $data['pemeriksaan'] = $this->model_order_lab_lain->getDataPemeriksaan($id_pemeriksaan);
                    foreach ($data['pemeriksaan'] as $key => $value) {
                        $data['pemeriksaan'][$key]['Tarif'] = $this->loadTarifByKode($value['dtoll_kode_produk_generik'])['TARIF'];
                    }
                    $data['kodeAlamat'] = array(
                        'provinsi' => '',
                        'kotakab' => '',
                        'kecamatan' => '',
                        'kelurahan' => ''
                    );
                    $kodeAlamat = $this->loadProvinsiKabupatenKecamatan($data['dataPasien']['toll_kode_kelurahan_pasien']);
                    if (!empty($kodeAlamat)) {
                        $data['kodeAlamat']['provinsi'] = $kodeAlamat['provinsi'];
                        $data['kodeAlamat']['kotakab'] = $kodeAlamat['kotakab'];
                        $data['kodeAlamat']['kecamatan'] = $kodeAlamat['kecamatan'];
                        $data['kodeAlamat']['kelurahan'] = $kodeAlamat['kelurahan'];
                    }
                    $data['child'] = $this->get_child();
                    $this->template->load('template', 'order_lain/edit', $data);                    
                } else {
                    $this->session->set_flashdata('msg_caption', 'Anda tidak dapat mengubah pemeriksaan ini.');
                    $this->template->load('template', 'order_lain/view_gagal');
                }
            } else {
                $this->session->set_flashdata('msg_caption', 'Anda tidak dapat mengubah pemeriksaan ini.');
                $this->template->load('template', 'order_lain/view_gagal');
            }
        }
    }
}

?>