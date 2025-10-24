<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Confirm_akun extends MY_Controller {

    function __construct() {
        parent::__construct();
        $this->load->library('ssp');
        $this->load->model('model_asuransi');
        $this->load->model('model_confirm_akun');
        $this->load->model('model_pemeriksaan');
        
        // Security headers
        $this->output->set_header('X-Content-Type-Options: nosniff');
        $this->output->set_header('X-Frame-Options: DENY');
        $this->output->set_header('X-XSS-Protection: 1; mode=block');
        $this->output->set_header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        $this->output->set_header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\'; style-src \'self\' \'unsafe-inline\';');
    }

    function data() {
        $this->security_check('1,3');
        $data = $this->model_confirm_akun->get();
        $result = [];

        foreach ($data as $key => $value) {
            $processed_data = $this->process_row_data($value);
            $result[] = $processed_data;
        }

        $this->output_json($result);
    }

    function data2() {
        $this->security_check('1,3');
        $post = $this->sanitize_input($this->input->post());
        $data_from_model = $this->model_confirm_akun->get2($post);
        $result = [];

        // Pastikan kita selalu bekerja dengan array yang konsisten
        $data = isset($data_from_model['data']) ? $data_from_model['data'] : $data_from_model;

        foreach ($data as $key => $value) {
            $processed_data = $this->process_row_data($value);
            $result[] = $processed_data;
        }

        $this->output_json(['data' => $result]);
    }

    /**
     * Process each row data to ensure consistent structure
     */
    private function process_row_data($value) {
        $user_group = $this->session->userdata('mus_grup');

        // Pastikan semua field yang diperlukan ada
        $row_data = [
            'tras_id' => $value['tras_id'] ?? '',
            'mst_faskes_per_shk_mfps_kode' => $value['mst_faskes_per_shk_mfps_kode'] ?? $value['kode_faskes'] ?? '',
            'tras_nama' => $value['tras_nama'] ?? '',
            'tras_email' => $value['tras_email'] ?? '',
            'tras_nama_pic' => $value['tras_nama_pic'] ?? '',
            'tras_no_telp' => $value['tras_no_telp'] ?? '',
            'tras_is_verif' => $value['tras_is_verif'] ?? '',
            'tras_ket_verif' => $value['tras_ket_verif'] ?? '',
            'mus_id' => $value['mus_id'] ?? '',
            'mus_username' => $value['mus_username'] ?? ''
        ];

        // Process status
        $row_data['status'] = $this->determine_status($value);

        // Process action buttons
        $row_data['aksi'] = $this->generate_action_buttons($value);

        return $row_data;
    }

    /**
     * Determine status text based on verification status
     */
    private function determine_status($value) {
        $tras_is_verif = $value['tras_is_verif'] ?? '';
        $tras_ket_verif = $value['tras_ket_verif'] ?? '';

        if ($tras_is_verif == '1') {
            return 'Akun Sudah Dibuat';
        } elseif ($tras_is_verif == '2') {
            return 'Permintaan Ditolak (' . htmlspecialchars($tras_ket_verif, ENT_QUOTES, 'UTF-8') . ')';
        } else {
            return 'Menunggu Konfirmasi';
        }
    }

    /**
     * Generate action buttons based on user permissions and status
     */
    private function generate_action_buttons($value) {
        $user_group = $this->session->userdata('mus_grup');

        if ($user_group == '3') {
            return '-';
        }

        $status = $value['tras_is_verif'] ?? '';
        $disable = ($status == '1' || $status == '2') ? 'disabled' : '';
        $kode_faskes = $value['mst_faskes_per_shk_mfps_kode'] ?? $value['kode_faskes'] ?? '';
        $disable2 = empty($kode_faskes) ? 'disabled' : '';

        // Sanitize IDs untuk prevent XSS
        $safe_id = $this->sanitize_js_string($value['tras_id'] ?? '');
        $safe_mus_id = $this->sanitize_js_string($value['mus_id'] ?? '');

        $buttons = '<button class="btn btn-xs btn-danger" data-placement="top" title="Delete" onclick="hapus(\'' . $safe_id . '\')" ' . $disable . '><i class="fa fa-trash fa fa-white"></i></button>';
        $buttons .= '<button class="btn btn-xs btn-primary" data-placement="top" title="Detail" onclick="detail_akun(\'' . $safe_id . '\')" ' . $disable . '><i class="fa fa-edit fa fa-white"></i></button>';
        $buttons .= '<button class="btn btn-xs btn-success" data-placement="top" title="Kirim Ulang Email" onclick="kirimUlang(\'' . $safe_mus_id . '\')" ' . $disable2 . '><i class="fa fa-pencil fa fa-white"></i></button>';

        return $buttons;
    }

    function index() {
        $user_group = $this->session->userdata('mus_grup');
        if ($user_group == '1' || $user_group == '3') {
            $data['faskes'] = $this->model_pemeriksaan->getFaskes();
            $this->template->load('template', 'confirm_akun/view', $data);
        } else {
            $this->session->set_flashdata('msg_caption', 'Anda tidak dapat mengakses menu ini.');
            $this->template->load('template', 'confirm_akun/view_gagal');
        }
    }

    function buatAkun($params) {
        $this->security_check('1');
        $params = $this->sanitize_input($params);

        if (empty($params['mst_faskes_per_shk_mfps_kode'])) {
            return ['status' => 0, 'pengumuman' => 'Kode faskes tidak valid'];
        }

        $status = $this->model_confirm_akun->buatAkun($params);
        if ($status) {
            $user = $this->db->get_where('mst_user_shk', ['mus_username' => $params['tras_email']])->row_array();
            $this->kirimUlang($user);
            return ['status' => 1, 'pengumuman' => 'Berhasil membuat akun'];
        }

        return ['status' => 0, 'pengumuman' => 'Gagal membuat akun'];
    }

    function detail_akun() {
        $id = $this->sanitize_input($this->input->post('id'));

        if (empty($id) || !$this->is_valid_uuid($id)) {
            $this->output_json(['status' => FALSE, 'data' => [], 'msg' => 'Parameter tidak valid.']);
            return;
        }

        $data_detil = $this->model_confirm_akun->getDataByParam(['tras_id' => $id]);

        if (!empty($data_detil)) {
            $data_detil = $this->sanitize_output_data($data_detil);
            $provinsi_kabupaten = $this->loadProvinsiKabupaten($data_detil['tras_kode_kotakab']);

            if (!empty($provinsi_kabupaten)) {
                $data_detil['provinsi'] = htmlspecialchars($provinsi_kabupaten['provinsi_text'] ?? '', ENT_QUOTES, 'UTF-8');
                $data_detil['kotakab'] = htmlspecialchars($provinsi_kabupaten['kotakab_text'] ?? '', ENT_QUOTES, 'UTF-8');
            }

            $this->output_json(['status' => TRUE, 'data' => $data_detil, 'msg' => '']);
        } else {
            $this->output_json(['status' => FALSE, 'data' => [], 'msg' => 'Pemeriksaan tidak ditemukan.']);
        }
    }

    function loadProvinsiKabupaten($kel) {
        $kel = $this->sanitize_input($kel);

        if (empty($kel) || !preg_match('/^[A-Z0-9]{4,10}$/i', $kel))
            return [];

        $this->load->library('Rest');
        $url = SIMRS_DOMAIN . "api/referensi/getPropinsiKabupaten";
        
        // Register autoloader jika belum
        if (!class_exists('Requests')) {
            require_once APPPATH . 'libraries/Requests.php';
            Requests::register_autoloader();
        }
        
        $headers = $this->wsHeaders();
        $param = ['key' => $kel];

        try {
            $options = [
                'timeout' => 10,
                'verify' => true
            ];
            $data = Requests::post($url, $headers, $param, $options);
            
            if ($data->body) {
                $result = json_decode($data->body, TRUE);
                return is_array($result) ? $result : [];
            }
        } catch (Exception $e) {
            log_message('error', 'Error loadProvinsiKabupaten: ' . $e->getMessage());
        }

        return [];
    }

    function simpanPerubahan() {
        $this->security_check('1');
        $params = $this->sanitize_input($this->input->post());
        $result = ['status' => 0, 'pengumuman' => 'Gagal menyimpan data'];

        // Validasi input wajib
        $required_fields = ['tras_id', 'tras_email', 'statusVerif'];
        foreach ($required_fields as $field) {
            if (empty($params[$field])) {
                $result['pengumuman'] = 'Field ' . $field . ' tidak boleh kosong';
                $this->output_json($result);
                return;
            }
        }

        // Validasi UUID
        if (!$this->is_valid_uuid($params['tras_id'])) {
            $result['pengumuman'] = 'ID tidak valid';
            $this->output_json($result);
            return;
        }

        // Validasi email
        if (!filter_var($params['tras_email'], FILTER_VALIDATE_EMAIL)) {
            $result['pengumuman'] = 'Format email tidak valid';
            $this->output_json($result);
            return;
        }

        // Validasi telepon
        if (!empty($params['tras_no_telp']) && !preg_match('/^[0-9+()\-\.\s]{8,20}$/', $params['tras_no_telp'])) {
            $result['pengumuman'] = 'Format nomor telepon tidak valid';
            $this->output_json($result);
            return;
        }

        if ($params['statusVerif'] == '1') {
            $cekEmail = $this->model_confirm_akun->cekEmail($params['tras_email']);
            if (!empty($cekEmail)) {
                $result['pengumuman'] = 'Email sudah terdaftar';
                $this->output_json($result);
                return;
            }
        }

        $status = $this->model_confirm_akun->simpanPerubahan($params);
        if ($status) {
            if ($params['statusVerif'] == '1') {
                $res = $this->buatAkun($params);
                if ($res['status']) {
                    $result = $res;
                }
            } else {
                $result = ['status' => 1, 'pengumuman' => 'Berhasil menyimpan data'];
            }
        }

        $this->output_json($result);
    }

    function cekDataTerdaftar() {
        $idPpkrs = $this->sanitize_input($this->input->post('idPpkrs'));
        $result = ['status' => FALSE, 'data' => []];

        if (!empty($idPpkrs) && preg_match('/^[A-Z0-9]{1,20}$/i', $idPpkrs)) {
            $data_detil = $this->model_confirm_akun->getDataSudahAda($idPpkrs);
            if (!empty($data_detil)) {
                $result = [
                    'status' => TRUE,
                    'data' => $this->sanitize_output_data($data_detil)
                ];
            } else {
                $result['msg'] = 'Faskes belum pernah didaftarkan.';
            }
        } else {
            $result['msg'] = 'Parameter tidak valid.';
        }

        $this->output_json($result);
    }

    function hapus() {
        $this->security_check('1');
        $kode_user = $this->sanitize_input($this->uri->segment(3));

        if (!empty($kode_user) && $this->is_valid_uuid($kode_user)) {
            $this->db = $this->load->database('shk', TRUE);
            $this->db->where('tras_id', $kode_user);
            $this->db->delete('trans_req_akun_sihalo');
        }

        redirect('user');
    }

    public function kirimUlang($user) {
        $this->security_check('1');

        if (empty($user) || empty($user['mus_username'])) {
            return false;
        }

        $user = $this->sanitize_input($user);

        if (!filter_var($user['mus_username'], FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $email_content = '';
        // $email_content = $this->load->view('email/template_akun', $user, TRUE);

        $post = [
            'subject' => 'Anda sudah terdaftar di Sistem Informasi Hasil Laboratorium RSUP Dr. Sardjito Yogyakarta',
            'bcc' => 'yuridibp@gmail.com',
            'content' => $email_content,
            'is_html' => '1',
            'source' => 'development',
            'reply_to' => 'nanda@sardjito.co.id',
            'to' => $user['mus_username'] . ', zeze.vbnet@gmail.com'
        ];

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://api.sardjito.co.id/email/send_email',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $post,
            CURLOPT_HTTPHEADER => [
                'S-Api-Key: g4cs8ko0ogwo40cs848sgo4wck0k4c4g8ww4c0cc',
                'S-Token: eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJhcGlfa2V5IjoiZzRjczhrbzBvZ3dvNDBjczg0OHNnbzR3Y2swazRjNGc4d3c0YzBjYyIsInRpbWVzdGFtcCI6MTcwMTEzOTIwOH0.6x515nz7pXi37ucSEmR-RgT0rrnurna-3cQfZ8FrnHU'
            ],
        ]);

        $response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($http_code === 200) {
            $json = json_decode($response, true);
            if (isset($json['data']['status']) && $json['data']['status'] == 'success') {
                $this->session->set_flashdata('msg_caption', 'Password Berhasil Dikirim Ulang');
                return true;
            }
        }

        $this->session->set_flashdata('msg_caption', 'Kegagalan Di Sistem, Hubungi Yang Bersangkutan');
        return false;
    }

    public function get_faskes() {
        $provinsi = $this->sanitize_input($this->input->post('provinsi'));
        $kabupaten = $this->sanitize_input($this->input->post('kabupaten'));

        $response = ['status' => FALSE, 'data' => [], 'msg' => 'Parameter tidak valid.'];

        if (empty($provinsi) || empty($kabupaten) || 
            !preg_match('/^[A-Z0-9]{2,10}$/i', $provinsi) || 
            !preg_match('/^[A-Z0-9]{4,10}$/i', $kabupaten)) {
            $this->output_json($response);
            return;
        }

        $dataChild = $this->model_confirm_akun->faskes($provinsi, $kabupaten);
        $optionChild = '';

        foreach ($dataChild as $child) {
            $safe_alamat = htmlspecialchars($child['alamat'] ?? '', ENT_QUOTES, 'UTF-8');
            $safe_nama2 = htmlspecialchars($child['nama2'] ?? '', ENT_QUOTES, 'UTF-8');
            $safe_nama = htmlspecialchars($child['nama'] ?? '', ENT_QUOTES, 'UTF-8');
            $safe_kode = htmlspecialchars($child['kode'] ?? '', ENT_QUOTES, 'UTF-8');

            $optionChild .= '<option value="' . $safe_kode . '" data-alamat="' . $safe_alamat . '" data-nama="' . $safe_nama2 . '">' . $safe_nama . ' (' . $safe_alamat . ')</option>';
        }

        if (!empty($optionChild)) {
            $response = ['status' => TRUE, 'data' => $optionChild, 'msg' => ''];
        }

        $this->output_json($response);
    }

    /**
     * Security Helper Methods
     */
    private function security_check($allowed_groups) {
        if (!$this->session->userdata('logged_in')) {
            redirect('auth');
            exit;
        }

        $user_group = $this->session->userdata('mus_grup');
        $allowed = explode(',', $allowed_groups);

        if (!in_array($user_group, $allowed)) {
            $this->session->set_flashdata('msg_caption', 'Anda tidak dapat mengakses menu ini.');
            $this->template->load('template', 'confirm_akun/view_gagal');
            exit;
        }
    }

    private function sanitize_input($data) {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->sanitize_input($value);
            }
            return $data;
        }

        if (!is_string($data)) {
            return $data;
        }

        // Remove null bytes and trim
        $data = trim(str_replace("\0", '', $data));
        
        // Basic XSS protection
        $data = htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        
        return $data;
    }

    private function sanitize_js_string($string) {
        $string = $this->sanitize_input($string);
        // Escape untuk JavaScript string
        $string = str_replace(["'", "\"", "\\", "\n", "\r", "\t"], ["\\'", "\\\"", "\\\\", "\\n", "\\r", "\\t"], $string);
        return $string;
    }

    private function sanitize_output_data($data) {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                if (!in_array($key, ['aksi', 'mus_password'])) { // Jangan sanitize kolom aksi dan password
                    $data[$key] = htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
                }
            }
        }
        return $data;
    }

    private function output_json($data) {
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    private function is_valid_uuid($uuid) {
        if (empty($uuid)) return false;
        // Pattern untuk UUID (tanpa dash atau dengan dash)
        $pattern = '/^[a-f0-9]{8}-?[a-f0-9]{4}-?[a-f0-9]{4}-?[a-f0-9]{4}-?[a-f0-9]{12}$/i';
        return preg_match($pattern, $uuid) === 1;
    }

    function wsHeaders() {
        $headers = array(
            'Accept' => 'application/json',
            'Content-Type' => 'application/x-www-form-urlencoded',
            'http_user' => defined('WS_USER') ? WS_USER : '',
            'http_pass' => defined('WS_PASSWORD') ? WS_PASSWORD : ''
        );

        return $headers;
    }

}