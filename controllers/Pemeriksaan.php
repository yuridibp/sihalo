<?php

class Pemeriksaan extends MY_Controller
{
    function __construct() {
        parent::__construct();
        $this->load->library('ssp');
        $this->load->model('model_pemeriksaan');
        $this->load->model('model_pemeriksaan_dinkes');
        $this->load->model('model_user');
    }

//------disini

 /**
     * Sanitize input data untuk mencegah XSS dan injection
     */
    private function sanitize_input($data) {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->sanitize_input($value);
            }
            return $data;
        }
        
        if ($data === null || $data === '') {
            return $data;
        }
        
        // Hapus whitespace di awal dan akhir
        $data = trim($data);
        
        // Escape HTML characters
        $data = htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        
        // Hapus karakter kontrol (kecuali tab, newline, carriage return)
        $data = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $data);
        
        return $data;
    }
    
    /**
     * Validasi format angka (mendukung >, <, =)
     */
    private function validate_numeric($value) {
        if ($value === null || $value === '') return false;
        return preg_match('/^[><=]?\d*\.?\d+$/', $value);
    }
    
    /**
     * Validasi format tanggal YYYY-MM-DD
     */
    private function validate_date($date) {
        if ($date === null || $date === '') return false;
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return false;
        
        $date_obj = DateTime::createFromFormat('Y-m-d', $date);
        return $date_obj && $date_obj->format('Y-m-d') === $date;
    }
    
    /**
     * Validasi ID (numeric)
     */
    private function validate_id($id) {
        if ($id === null || $id === '') return false;
        return preg_match('/^\d+$/', $id);
    }
    
    /**
     * Validasi input text
     */
    private function validate_text($text, $max_length = 255) {
        if ($text === null) return true; // Null diizinkan
        if (strlen($text) > $max_length) return false;
        return preg_match('/^[a-zA-Z0-9\s\-\_\.\,\(\)\@\#\&\+\=\/\?\%\*\:\;\|\!\$\' ]*$/', $text);
    }


    public function data2() {
        // Sanitasi semua input
        $post_data = $this->sanitize_input($this->input->post());
        
        // Validasi parameter yang diperlukan
        if (isset($post_data['tgl_awal']) && !$this->validate_date($post_data['tgl_awal'])) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => false,
                'message' => 'Format tanggal awal tidak valid'
            ]));
            return;
        }
        
        if (isset($post_data['tgl_akhir']) && !$this->validate_date($post_data['tgl_akhir'])) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => false,
                'message' => 'Format tanggal akhir tidak valid'
            ]));
            return;
        }
        
        // Validasi rentang tanggal (maksimal 30 hari)
        if (isset($post_data['tgl_awal']) && isset($post_data['tgl_akhir'])) {
            $tgl_awal = DateTime::createFromFormat('Y-m-d', $post_data['tgl_awal']);
            $tgl_akhir = DateTime::createFromFormat('Y-m-d', $post_data['tgl_akhir']);
            $interval = $tgl_awal->diff($tgl_akhir);
            
            if ($interval->days > 30) {
                $this->output->set_content_type('application/json')->set_output(json_encode([
                    'status' => false,
                    'message' => 'Rentang tanggal tidak boleh lebih dari 30 hari'
                ]));
                return;
            }
            
            if ($tgl_akhir < $tgl_awal) {
                $this->output->set_content_type('application/json')->set_output(json_encode([
                    'status' => false,
                    'message' => 'Tanggal akhir tidak boleh kurang dari tanggal awal'
                ]));
                return;
            }
        }
        
        // Validasi parameter text
        if (isset($post_data['no_shk']) && !$this->validate_text($post_data['no_shk'], 50)) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => false,
                'message' => 'Parameter No. SHK tidak valid'
            ]));
            return;
        }
        
        if (isset($post_data['no_rm']) && !$this->validate_text($post_data['no_rm'], 50)) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => false,
                'message' => 'Parameter No. RM tidak valid'
            ]));
            return;
        }
        
        if (isset($post_data['nama_pasien']) && !$this->validate_text($post_data['nama_pasien'], 100)) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => false,
                'message' => 'Parameter nama pasien tidak valid'
            ]));
            return;
        }
        
        try {
            // Panggil model dengan parameter yang sudah divalidasi
            $data = $this->model_pemeriksaan->dataPemeriksaan($post_data);
            
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => true,
                'data' => $data
            ]));
        } catch (Exception $e) {
            log_message('error', 'Error in data2: ' . $e->getMessage());
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => false,
                'message' => 'Terjadi kesalahan sistem'
            ]));
        }
    }

    function index() {
        $username = $this->session->userdata('mus_username');
        $data['dataUser'] = $this->model_user->getDataUser($username);
        $data['faskes'] = $this->model_pemeriksaan->getFaskes();

        $data['r'] = htmlspecialchars($this->input->get('r'), ENT_QUOTES, 'UTF-8');
        $data['child'] = $this->get_child2();

        $this->template->load('template', 'pemeriksaan/view', $data);
    }

    function add() {
        if (isset($_POST['submit'])) {
            $post = $this->input->post();
            
            // Validate and sanitize input
            $validation = $this->validate_pemeriksaan_input($post);
            if (!$validation['status']) {
                $this->session->set_flashdata('msg_caption', $validation['message']);
                $this->template->load('template', 'pemeriksaan/view_gagal');
                return;
            }
            
            $simpan = $this->model_pemeriksaan->save();
            $tglLahir = $post['tpshk_tgl_lahir'] . ' ' . $post['tpshk_tgl_lahir_jam'];
            $tglAmbilSpesimen = $post['tpshk_tgl_ambil_spesimen'] . ' ' . $post['tpshk_tgl_ambil_spesimen_jam'];
            $dateTglLahir = DateTime::createFromFormat('Y-m-d H:i', $tglLahir);
            $dateToday = DateTime::createFromFormat('Y-m-d H:i', date('Y-m-d H:i'));
            if ($dateTglLahir < $dateToday) {
                $dateTglAmbilSpesimen = DateTime::createFromFormat('Y-m-d H:i', $tglAmbilSpesimen);
                $umurAmbilSpesimen = 24 * (int) $dateTglAmbilSpesimen->diff($dateTglLahir)->format('%d') + (int) $dateTglAmbilSpesimen->diff($dateTglLahir)->format('%h');
                if ($simpan) {
                    $no_shk = $simpan;
                    $umur_spesimen = $umurAmbilSpesimen;
                    $this->session->set_flashdata('no_shk', $no_shk);
                    $this->session->set_flashdata('umur_spesimen', $umur_spesimen);
                    redirect('pemeriksaan');
                } else {
                    $this->session->set_flashdata('msg_caption', 'Gagal simpan pada database. Silahkan diulang kembali.');
                    $this->template->load('template', 'pemeriksaan/view_gagal');
                }
            } else {
                $this->session->set_flashdata('msg_caption', 'Tanggal lahir tidak boleh melewati waktu sekarang.');
                $this->template->load('template', 'pemeriksaan/view_gagal');
            }
        }
    }

    function tambah() {
        if (isset($_POST['submit'])) {
            $data = array();
            $this->template->load('template', 'pemeriksaan/add', $data);
        } else {
            $username = $this->session->userdata('mus_username');
            $data['dataUser'] = $this->model_user->getDataUser($username);
            $this->template->load('template', 'pemeriksaan/add', $data);
        }
    }
    
    public function edit() {
        if ($this->input->post('submit')) {
            $update = $this->model_pemeriksaan->update();
            redirect('pemeriksaan');
            return;
        }

        $id_faskes = $this->session->userdata('mst_faskes_per_shk_mfps_kode');
        $id_pemeriksaan = $this->uri->segment(3);

        // ✅ Validasi ID aman (alfanumerik saja, max 64)
        if (empty($id_pemeriksaan) || !preg_match('/^[a-zA-Z0-9]+$/', $id_pemeriksaan) || strlen($id_pemeriksaan) > 64) {
            show_404();
        }

        $params['tols_id'] = $id_pemeriksaan;
        $pemeriksaan_tidak_batal = $this->model_pemeriksaan->dataPemeriksaan([
            'tols_id' => $id_pemeriksaan,
            'chk_status_aktif' => 'on',
            'status_aktif' => 0
        ]);

        $is_admin = ($this->session->userdata('mus_grup') == '1');

        if (!empty($pemeriksaan_tidak_batal)) {
            $status_order = $pemeriksaan_tidak_batal['status_order_angka'] ?? '';
            if ($status_order == '3' || ($status_order != '2' && $is_admin)) {
                $username = $this->session->userdata('mus_username');
                $data['dataUser'] = $this->model_user->getDataUser($username);
                $data['pemeriksaan'] = $this->model_pemeriksaan->getDataByParam($params);

                $data['kodeAlamat'] = [
                    'provinsi' => '',
                    'kotakab' => '',
                    'kecamatan' => '',
                    'kelurahan' => ''
                ];

                if (!empty($data['pemeriksaan']['tpshk_kode_kelurahan_pas'])) {
                    $kodeAlamat = $this->loadProvinsiKabupatenKecamatan($data['pemeriksaan']['tpshk_kode_kelurahan_pas']);
                    if (!empty($kodeAlamat)) {
                        $data['kodeAlamat'] = [
                            'provinsi' => $kodeAlamat['provinsi'] ?? '',
                            'kotakab' => $kodeAlamat['kotakab'] ?? '',
                            'kecamatan' => $kodeAlamat['kecamatan'] ?? '',
                            'kelurahan' => $kodeAlamat['kelurahan'] ?? ''
                        ];
                    }
                }

                $this->template->load('template', 'pemeriksaan/edit', $data);
            } else {
                $this->session->set_flashdata('msg_caption', 'Anda tidak dapat mengubah pemeriksaan ini.');
                $this->template->load('template', 'pemeriksaan/view_gagal');
            }
        } else {
            $this->session->set_flashdata('msg_caption', 'Data pemeriksaan tidak ditemukan.');
            $this->template->load('template', 'pemeriksaan/view_gagal');
        }
    }


    function batal() {
        $tols_id = $this->uri->segment(3);
        
        // Validate ID
        if (!is_numeric($tols_id) || $tols_id <= 0) {
            show_404();
        }
        
        if (!empty($tols_id)) {
            $this->db = $this->load->database('shk', TRUE);
            $data = array(
                'tpshk_is_batal' => '1',
            );
            $this->db->where('tols_id', $tols_id);
            $this->db->update('trans_order_lab_shk', $data);
        }
        redirect('pemeriksaan');
    }

    public function batal2() {
        // Sanitasi input
        $post_data = $this->sanitize_input($this->input->post());
        
        // Validasi input
        if (!isset($post_data['idPemeriksaan']) || !$this->validate_id($post_data['idPemeriksaan'])) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => false,
                'message' => 'ID pemeriksaan tidak valid'
            ]));
            return;
        }
        
        if (!isset($post_data['tpshk_alasan_batal']) || empty(trim($post_data['tpshk_alasan_batal']))) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => false,
                'message' => 'Alasan batal harus diisi'
            ]));
            return;
        }
        
        if (!$this->validate_text($post_data['tpshk_alasan_batal'], 500)) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => false,
                'message' => 'Alasan batal mengandung karakter tidak valid'
            ]));
            return;
        }
        
        try {
            // Batalkan pemeriksaan
            $result = $this->model_pemeriksaan->batal_pemeriksaan(
                $post_data['idPemeriksaan'], 
                $post_data['tpshk_alasan_batal']
            );
            
            if ($result) {
                $this->output->set_content_type('application/json')->set_output(json_encode([
                    'status' => true,
                    'message' => 'Pemeriksaan berhasil dibatalkan'
                ]));
            } else {
                $this->output->set_content_type('application/json')->set_output(json_encode([
                    'status' => false,
                    'message' => 'Gagal membatalkan pemeriksaan'
                ]));
            }
        } catch (Exception $e) {
            log_message('error', 'Error in batal2: ' . $e->getMessage());
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => false,
                'message' => 'Terjadi kesalahan sistem'
            ]));
        }
    }

    public function cetak() {
        $post['no_dbs'] = $this->uri->segment(3);

        // 🧩 Validasi segment
        if (empty($post['no_dbs']) || !preg_match('/^[a-zA-Z0-9]+$/', $post['no_dbs'])) {
            show_404();
        }

        $this->load->library('Rest');
        $url = SIMRS_DOMAIN . "api/shk/get_pdf";
        Requests::register_autoloader();
        $headers = wsHeaders();

        $data = Requests::post($url, $headers, $post);

        // 🧩 Pastikan response valid
        if (empty($data) || empty($data->body)) {
            show_error('Response dari server kosong atau gagal diakses.', 500);
            return;
        }

        $decodedData = json_decode($data->body, TRUE);

        // 🧩 Validasi hasil decoding
        if (json_last_error() !== JSON_ERROR_NONE) {
            show_error('Format data dari server tidak valid: ' . json_last_error_msg(), 500);
            return;
        }

        // 🧩 Cek key sebelum akses
        if (empty($decodedData) || !isset($decodedData['status'])) {
            show_error('Respons dari API tidak memiliki field status.', 500);
            return;
        }

        // 🧩 Cek apakah status sukses dan data lengkap
        if (!empty($decodedData['status']) && isset($decodedData['data']['TKPAS_ID'], $decodedData['data']['NORM'])) {

            $id = $decodedData['data']['TKPAS_ID'];
            $norm = $decodedData['data']['NORM'];

            $url = SIMRS_DOMAIN . "api/cetak_shk/ws_cetak_shk?id={$id}&no_rm={$norm}";
            $hasil = '';
            $message = '';

            try {
                $hasil = @file_get_contents($url);
            } catch (Exception $e) {
                $message = $e->getMessage();
            }

            // 🧩 Validasi hasil cetak
            if (!empty($hasil) && strlen($hasil) > 100) {
                header("Content-Type: application/pdf");
                echo $hasil;
            } else {
                show_error('Identitas data tidak lengkap atau file PDF gagal diambil. ' . html_escape($message), 500);
            }
        } else {
            show_error('Identitas data tidak lengkap.', 500);
        }
    }


    public function loadKabupaten()
    {
        if (!empty($_POST['key'])) {
            $key['key'] = strtolower($this->security->xss_clean($_POST['key']));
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
                    echo '<option value="' . htmlspecialchars($value['RKO_KODE'], ENT_QUOTES, 'UTF-8') . '" ' . $selected_value . '>' . htmlspecialchars($value['RKO_NAMA'], ENT_QUOTES, 'UTF-8') . '</option>';
                }
            }
        }
    }

    public function loadKecamatan()
    {
        if (!empty($_POST['key'])) {
            $key['key'] = strtolower($this->security->xss_clean($_POST['key']));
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
                    echo '<option value="' . htmlspecialchars($value['RKC_KODE'], ENT_QUOTES, 'UTF-8') . '" ' . $selected_value . '>' . htmlspecialchars($value['RKC_NAMA'], ENT_QUOTES, 'UTF-8') . '</option>';
                }
            }
        }
    }

    public function loadKelurahan()
    {
        if (!empty($_POST['key'])) {
            $key['key'] = strtolower($this->security->xss_clean($_POST['key']));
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
                    echo '<option value="' . htmlspecialchars($value['RKL_KODE'], ENT_QUOTES, 'UTF-8') . '" ' . $selected_value . '>' . htmlspecialchars($value['RKL_NAMA'], ENT_QUOTES, 'UTF-8') . '</option>';
                }
            }
        }
    }

    public function loadPPKS()
    {
        if (!empty($_POST['key'])) {
            $key['key'] = strtolower($this->security->xss_clean($_POST['key']));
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
                    echo '<option data-namappk="' . htmlspecialchars($value['MPPKRS_NAMA'], ENT_QUOTES, 'UTF-8') . '"  data-refjenis="' . htmlspecialchars($value['REFJENIS'], ENT_QUOTES, 'UTF-8') . '"  data-kodekemkes="' . htmlspecialchars($value['MPPKRS_KODE_KEMENKES'], ENT_QUOTES, 'UTF-8') . '"  value="' . htmlspecialchars($value['MPPKRS_KODE'], ENT_QUOTES, 'UTF-8') . '" ' . $selected_value . '>'. htmlspecialchars($value['MPPKRS_KODE'], ENT_QUOTES, 'UTF-8') .' ' . htmlspecialchars($value['MPPKRS_NAMA'], ENT_QUOTES, 'UTF-8') . '</option>';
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
            $param['key'] = $this->security->xss_clean($kel);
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

    function getPropinsiKabupatenKecamatan($kel) {
        if (!empty($kel)) {
            $param['key'] = $this->security->xss_clean($kel);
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

    function get_user_id() {
        $this->db = $this->load->database('shk', TRUE);
        $username = $this->session->userdata('mus_username');
        $query = $this->db->query("
            SELECT
                hex(mus.mus_id) id
            FROM mst_user_shk mus
            WHERE mus.mus_username = ?
        ", array($username));
        $result = $query->row_array();
        print($result['id']); die;
    }

    function get_child2() {
        $username = $this->session->userdata('mus_username');
        $kodeParent = $this->session->userdata('mst_faskes_per_shk_mfps_kode');
        $grup = $this->session->userdata('mus_grup');
        $dataChild = $this->model_pemeriksaan_dinkes->child($kodeParent);
        $dataUser = $this->model_user->getDataUser($username);
        $optionChild = '<option value="">- SEMUA FASKES -</option>';
        if ($grup != '1') {
            $optionChild .= '<option value="' . htmlspecialchars($kodeParent, ENT_QUOTES, 'UTF-8') . '" data-alamat="' . htmlspecialchars($dataUser[0]['mfps_alamat_surat'], ENT_QUOTES, 'UTF-8') . '" data-nama="' . htmlspecialchars($dataUser[0]['mfps_nama'], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($dataUser[0]['mfps_nama'], ENT_QUOTES, 'UTF-8') . '</option>';
        }
        foreach ($dataChild as $child) {
            $optionChild .= '<option value="' . htmlspecialchars($child['kode'], ENT_QUOTES, 'UTF-8') . '" data-alamat="' . htmlspecialchars($child['alamat'], ENT_QUOTES, 'UTF-8') . '" data-nama="' . htmlspecialchars($child['nama2'], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($child['nama'], ENT_QUOTES, 'UTF-8') . ' (' . htmlspecialchars($child['alamat'], ENT_QUOTES, 'UTF-8') . ')</option>';
        }
        return $optionChild;
    }

    public function get_hasil() {
        $response = array(
            'status' => FALSE,
            'msg' => 'Parameter tidak valid.',
            'data' => array()
        );
        $post = $this->input->post();
        
        // Validate ID
        if (empty($post['id']) || !is_numeric($post['id'])) {
            echo json_encode($response);
            return;
        }
        
        $data_pemeriksaan = $this->model_pemeriksaan->dataPemeriksaan(array('tols_id' => $post['id']));
        if (!empty($data_pemeriksaan)) {
            if (!empty($data_pemeriksaan['hasil'])) {
                // nilai rujukan >= 20.00
                if (substr($data_pemeriksaan['hasil'], 0, 2) == '>=') {
                    if ((float)substr($data_pemeriksaan['hasil'], 2) >= 20) {
                        $response['status'] = TRUE;
                        $response['msg'] = '';
                        $response['data'] = $data_pemeriksaan;
                    } else {
                        $response['msg'] = 'Hasil skrining < 20.00. Tidak perlu menginput hasil TSH dan FT4.';
                    }
                } else if (substr($data_pemeriksaan['hasil'], 0, 2) == '<=') {
                    $response['msg'] = 'Hasil skrining < 20.00';
                } else if (substr($data_pemeriksaan['hasil'], 0, 1) == '>') {
                    if ((float)substr($data_pemeriksaan['hasil'], 1) >= 20) {
                        $response['status'] = TRUE;
                        $response['msg'] = '';
                        $response['data'] = $data_pemeriksaan;
                    } else {
                        $response['msg'] = 'Hasil skrining < 20.00. Tidak perlu menginput hasil TSH dan FT4.';
                    }
                } else if (substr($data_pemeriksaan['hasil'], 0, 1) == '<') {
                    $response['msg'] = 'Hasil skrining < 20.00. Tidak perlu menginput hasil TSH dan FT4.';
                } else if ((float)$data_pemeriksaan['hasil'] >= 20) {
                    $response['status'] = TRUE;
                    $response['msg'] = '';
                    $response['data'] = $data_pemeriksaan;
                } else {
                    $response['msg'] = 'Hasil skrining < 20.00. Tidak perlu menginput hasil TSH dan FT4.';
                }
            } else {
                $response['msg'] = 'Belum ada hasil skrining.';
            }
        } else {
            $response['msg'] = 'Data pemeriksaan tidak ditemukan.';
        }
        echo json_encode($response);
    }

public function simpan_hasil() {
        // Sanitasi input
        $post_data = $this->sanitize_input($this->input->post());
        
        // Set rules validasi
        $this->form_validation->set_rules('id', 'ID', 'required|numeric');
        $this->form_validation->set_rules('hasil_tsh', 'Hasil TSH', 'required');
        $this->form_validation->set_rules('hasil_ft4', 'Hasil FT4', 'required');
        $this->form_validation->set_rules('hasil_tanggal', 'Tanggal Hasil', 'required');
        $this->form_validation->set_rules('hasil_lokasi', 'Lokasi Pemeriksaan', 'max_length[100]');
        
        if (!$this->form_validation->run()) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => false,
                'message' => 'Data tidak valid: ' . validation_errors()
            ]));
            return;
        }
        
        // Validasi tambahan
        if (!$this->validate_id($post_data['id'])) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => false,
                'message' => 'ID pemeriksaan tidak valid'
            ]));
            return;
        }
        
        if (!$this->validate_numeric($post_data['hasil_tsh'])) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => false,
                'message' => 'Format hasil TSH tidak valid'
            ]));
            return;
        }
        
        if (!$this->validate_numeric($post_data['hasil_ft4'])) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => false,
                'message' => 'Format hasil FT4 tidak valid'
            ]));
            return;
        }
        
        if (!$this->validate_date($post_data['hasil_tanggal'])) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => false,
                'message' => 'Format tanggal hasil tidak valid'
            ]));
            return;
        }
        
        if (isset($post_data['hasil_lokasi']) && !$this->validate_text($post_data['hasil_lokasi'], 100)) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => false,
                'message' => 'Lokasi pemeriksaan mengandung karakter tidak valid'
            ]));
            return;
        }
        
        try {
            // Simpan ke database
            $result = $this->model_pemeriksaan->simpan_hasil($post_data);
            
            if ($result) {
                $this->output->set_content_type('application/json')->set_output(json_encode([
                    'status' => true,
                    'message' => 'Data berhasil disimpan'
                ]));
            } else {
                $this->output->set_content_type('application/json')->set_output(json_encode([
                    'status' => false,
                    'message' => 'Gagal menyimpan data'
                ]));
            }
        } catch (Exception $e) {
            log_message('error', 'Error in simpan_hasil: ' . $e->getMessage());
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => false,
                'message' => 'Terjadi kesalahan sistem'
            ]));
        }
    }
    
    private function validate_pemeriksaan_input($post) {
        // Basic validation
        $required_fields = [
            'tpshk_nama_bayi', 'tpshk_status_bayi', 'tpshk_umur_kehamilan', 
            'tpshk_berat_lahir', 'tpshk_gender', 'tpshk_tgl_lahir',
            'tpshk_tgl_ambil_spesimen', 'tpshk_pengambilan_darah',
            'tols_is_transfusi_darah', 'tpshk_is_konsumsi_antitiroid',
            'tpshk_is_terapi_steroid', 'tpshk_is_ada_kelainan_bawaan',
            'tols_is_wajah_mongoloid', 'tpshk_is_bayi_sakit',
            'tpshk_nama_ibu', 'tpshk_nik_ibu', 'tpshk_alamat_pasien'
        ];
        
        foreach ($required_fields as $field) {
            if (empty($post[$field])) {
                return ['status' => false, 'message' => 'Field ' . $field . ' harus diisi'];
            }
        }
        
        // Numeric field validation
        $numeric_fields = ['tpshk_umur_kehamilan', 'tpshk_berat_lahir', 'tpshk_panjang_lahir'];
        foreach ($numeric_fields as $field) {
            if (!empty($post[$field]) && !is_numeric($post[$field])) {
                return ['status' => false, 'message' => 'Field ' . $field . ' harus berupa angka'];
            }
        }
        
        // Date validation
        $date_fields = ['tpshk_tgl_lahir', 'tpshk_tgl_ambil_spesimen'];
        foreach ($date_fields as $field) {
            if (!empty($post[$field]) && !$this->validate_date($post[$field])) {
                return ['status' => false, 'message' => 'Format tanggal ' . $field . ' tidak valid'];
            }
        }
        
        return ['status' => true, 'message' => 'Validasi berhasil'];
    }
    
    // private function validate_date($date) {
    //     $d = DateTime::createFromFormat('Y-m-d', $date);
    //     return $d && $d->format('Y-m-d') === $date;
    // }
}
?>