<?php
if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Create_akun extends CI_Controller {

    function __construct() {
        parent::__construct();
        $this->load->model('model_asuransi');
        $this->load->model('model_create_akun');
        
        // Security headers
        $this->output->set_header('X-Content-Type-Options: nosniff');
        $this->output->set_header('X-Frame-Options: DENY');
        $this->output->set_header('X-XSS-Protection: 1; mode=block');
        $this->output->set_header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    function index() {
        $data['pengumuman'] = '';
        $this->load->view("create_akun/view", $data);
    }

    function add() {
        // Rate limiting protection
        if (!$this->check_rate_limit()) {
            $this->session->set_flashdata('msg_caption', 'Terlalu banyak percobaan. Silakan coba lagi nanti.');
            redirect('auth');
            return;
        }

        if ($this->input->post()) {
            $params = $this->sanitize_input($this->input->post());
            
            // Enhanced input validation
            $validation_errors = $this->validate_registration_input($params);
            if (!empty($validation_errors)) {
                $this->session->set_flashdata('msg_caption', $validation_errors[0]);
                redirect('auth');
                return;
            }

            $this->load->library("form_validation");
            
            // CAPTCHA validation
            if (CAPCA_AKTIF) {
                if (CAPCA_AKTIF_IS == '1') {
                    if (!$this->validate_recaptcha()) {
                        $this->session->set_flashdata('msg_caption', 'Verifikasi reCAPTCHA gagal');
                        redirect('auth');
                        return;
                    }
                } else {
                    if (!$this->validate_security_code()) {
                        $this->session->set_flashdata('msg_caption', 'Security Code tidak valid');
                        redirect('auth');
                        return;
                    }
                }
            }

            // Check for existing email
            if ($this->model_create_akun->check_existing_email($params['mfps_email'])) {
                $this->session->set_flashdata('msg_caption', 'Email sudah terdaftar');
                redirect('auth');
                return;
            }

            // Save data
            if ($this->model_create_akun->saveYangBelumAda($params)) {
                $this->session->set_flashdata('msg_caption4', 'Permintaan Akun Sudah Diterima, Harap Sabar Menunggu Untuk Dikonfirmasi Oleh Administrator. Lalu Password Akan Dikiriman Ke Email.');
            } else {
                $this->session->set_flashdata('msg_caption', 'Gagal menyimpan data. Silakan coba lagi.');
            }
            
            redirect('auth');
        }
    }

    /**
     * Validate reCAPTCHA
     */
    private function validate_recaptcha() {
        $recaptchaResponse = trim($this->input->post('g-recaptcha-response', true));
        
        if (empty($recaptchaResponse)) {
            return false;
        }

        $credential = array(
            'secret' => CAPCA_SECRET_KEY,
            'response' => $recaptchaResponse,
            'remoteip' => $this->get_client_ip()
        );

        $verify = curl_init();
        curl_setopt_array($verify, [
            CURLOPT_URL => "https://www.google.com/recaptcha/api/siteverify",
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($credential),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10
        ]);

        $response = curl_exec($verify);
        $curl_error = curl_error($verify);
        curl_close($verify);

        if ($curl_error) {
            log_message('error', 'reCAPTCHA curl error: ' . $curl_error);
            return false;
        }

        $status = json_decode($response, true);
        return isset($status['success']) && $status['success'] === true;
    }

    /**
     * Validate security code
     */
    private function validate_security_code() {
        $capcay = $this->input->post("inputSecurityCodeRegister", true);
        $session_code = $this->session->userdata("capcay_code");
        
        if (empty($capcay) || empty($session_code)) {
            return false;
        }

        return strtolower($session_code) === strtolower($capcay);
    }

    /**
     * Enhanced input validation
     */
    private function validate_registration_input($params) {
        $errors = [];

        // Required fields validation
        $required_fields = [
            'mfps_nama' => 'Nama Faskes',
            'mfps_email' => 'Email',
            'mfps_no_telp' => 'Nomor Telepon',
            'mfps_nama_pic_shk' => 'Nama PIC',
            'mfps_jenis_faskes' => 'Jenis Faskes',
            'propinsi' => 'Propinsi',
            'kabupaten' => 'Kabupaten'
        ];

        foreach ($required_fields as $field => $label) {
            if (empty($params[$field])) {
                $errors[] = "$label tidak boleh kosong";
            }
        }

        // Email validation
        if (!empty($params['mfps_email']) && !filter_var($params['mfps_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid';
        }

        // Phone number validation (basic)
        if (!empty($params['mfps_no_telp']) && !preg_match('/^[0-9+() -]{8,20}$/', $params['mfps_no_telp'])) {
            $errors[] = 'Format nomor telepon tidak valid';
        }

        // Name validation (alphanumeric and basic symbols)
        if (!empty($params['mfps_nama']) && !preg_match('/^[a-zA-Z0-9\s\-\.\,\$\$\&]{3,200}$/', $params['mfps_nama'])) {
            $errors[] = 'Format nama faskes tidak valid';
        }

        // PIC name validation
        if (!empty($params['mfps_nama_pic_shk']) && !preg_match('/^[a-zA-Z\s\.]{3,100}$/', $params['mfps_nama_pic_shk'])) {
            $errors[] = 'Format nama PIC tidak valid';
        }

        return $errors;
    }

    /**
     * Rate limiting protection
     */
    private function check_rate_limit() {
        $ip = $this->get_client_ip();
        $key = 'rate_limit_' . md5($ip);
        $limit = 5; // 5 attempts
        $timeout = 900; // 15 minutes

        $attempts = $this->session->userdata($key) ?: 0;
        $last_attempt = $this->session->userdata($key . '_time') ?: 0;

        // Reset if timeout passed
        if (time() - $last_attempt > $timeout) {
            $attempts = 0;
        }

        if ($attempts >= $limit) {
            return false;
        }

        // Increment attempts
        $this->session->set_userdata($key, $attempts + 1);
        $this->session->set_userdata($key . '_time', time());

        return true;
    }

    /**
     * Get client IP address securely
     */
    private function get_client_ip() {
        $ip = $this->input->ip_address();
        
        // Validate IP format
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return $ip;
        }
        
        return '0.0.0.0';
    }

    /**
     * Input sanitization
     */
    private function sanitize_input($data) {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->sanitize_input($value);
            }
            return $data;
        }
        
        // Remove null bytes and trim
        $data = trim(str_replace("\0", '', $data));
        
        // Basic XSS protection
        $data = htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        
        return $data;
    }

    public function loadKabupaten() {
        $this->validate_ajax_request();
        
        $key = $this->input->post('key', true);
        if (!empty($key) && preg_match('/^[A-Z0-9]{2,10}$/i', $key)) {
            $this->load_referensi_data('getKabupatenByPropinsi', $key, 'RKO_KODE', 'RKO_NAMA');
        } else {
            echo '<option value="">...</option>';
        }
    }

    public function loadKecamatan() {
        $this->validate_ajax_request();
        
        $key = $this->input->post('key', true);
        if (!empty($key) && preg_match('/^[A-Z0-9]{4,10}$/i', $key)) {
            $this->load_referensi_data('getKecamatanByKabupaten', $key, 'RKC_KODE', 'RKC_NAMA');
        } else {
            echo '<option value="">...</option>';
        }
    }

    public function loadKelurahan() {
        $this->validate_ajax_request();
        
        $key = $this->input->post('key', true);
        if (!empty($key) && preg_match('/^[A-Z0-9]{6,10}$/i', $key)) {
            $this->load_referensi_data('getKelurahanByKecamatan', $key, 'RKL_KODE', 'RKL_NAMA');
        } else {
            echo '<option value="">...</option>';
        }
    }

    public function loadPPKS() {
        $this->validate_ajax_request();
        
        $key = $this->input->post('key', true);
        if (!empty($key) && preg_match('/^[A-Z0-9]{4,10}$/i', $key)) {
            $this->load_referensi_data('getPPKRSByKabupaten', $key, 'MPPKRS_KODE', 'MPPKRS_NAMA', true);
        } else {
            echo '<option value="">...</option>';
        }
    }

    /**
     * Generic method to load referensi data with security
     */
    private function load_referensi_data($endpoint, $key, $code_field, $name_field, $extra_data = false) {
        $param = ['key' => strtolower($key)];
        
        $this->load->library('Rest');
        $url = SIMRS_DOMAIN . "api/referensi/" . $endpoint;
        
        Requests::register_autoloader();
        $headers = $this->wsHeaders();
        
        try {
            $data = Requests::post($url, $headers, $param, [
                'timeout' => 10,
                'verify' => true
            ]);
            
            if ($data->success && $data->body) {
                $decodedData = json_decode($data->body, true);
                
                if (json_last_error() === JSON_ERROR_NONE && is_array($decodedData)) {
                    echo '<option value="">...</option>';
                    foreach ($decodedData as $value) {
                        if (isset($value[$code_field], $value[$name_field])) {
                            $safe_code = htmlspecialchars($value[$code_field], ENT_QUOTES, 'UTF-8');
                            $safe_name = htmlspecialchars($value[$name_field], ENT_QUOTES, 'UTF-8');
                            
                            if ($extra_data) {
                                $safe_namappk = htmlspecialchars($value['MPPKRS_NAMA'] ?? '', ENT_QUOTES, 'UTF-8');
                                $safe_refjenis = htmlspecialchars($value['REFJENIS'] ?? '', ENT_QUOTES, 'UTF-8');
                                $safe_kodekemkes = htmlspecialchars($value['MPPKRS_KODE_KEMENKES'] ?? '', ENT_QUOTES, 'UTF-8');
                                
                                echo '<option data-namappk="' . $safe_namappk . '" data-refjenis="' . $safe_refjenis . '" data-kodekemkes="' . $safe_kodekemkes . '" value="' . $safe_code . '">' . $safe_name . '</option>';
                            } else {
                                echo '<option value="' . $safe_code . '">' . $safe_name . '</option>';
                            }
                        }
                    }
                    return;
                }
            }
        } catch (Exception $e) {
            log_message('error', 'Error loading referensi data: ' . $e->getMessage());
        }
        
        echo '<option value="">...</option>';
    }

    /**
     * Validate AJAX requests
     */
    private function validate_ajax_request() {
        // Check if it's an AJAX request
        if (!$this->input->is_ajax_request()) {
            show_error('Akses tidak diizinkan', 403);
        }
        
        // Additional security checks can be added here
    }

    function wsHeaders() {
        $headers = array(
            'Accept' => 'application/json',
            'Content-Type' => 'application/x-www-form-urlencoded',
            'http_user' => WS_USER,
            'http_pass' => WS_PASSWORD
        );

        return $headers;
    }

    function loadProvinsiKabupatenKecamatan($kel) {
        if (!empty($kel) && preg_match('/^[A-Z0-9]{8,10}$/i', $kel)) {
            $param = ['key' => $this->sanitize_input($kel)];
            
            $this->load->library('Rest');
            $url = SIMRS_DOMAIN . "api/referensi/getPropinsiKabupatenKecamatan";
            Requests::register_autoloader();
            $headers = $this->wsHeaders();
            
            try {
                $data = Requests::post($url, $headers, $param, [
                    'timeout' => 10,
                    'verify' => true
                ]);
                
                if ($data->body) {
                    $decodedData = json_decode($data->body, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        return $decodedData;
                    }
                }
            } catch (Exception $e) {
                log_message('error', 'Error loadProvinsiKabupatenKecamatan: ' . $e->getMessage());
            }
        }
        
        return [];
    }

    /**
     * Security headers for all responses
     */
    private function set_security_headers() {
        $this->output->set_header('X-Content-Type-Options: nosniff');
        $this->output->set_header('X-Frame-Options: DENY');
        $this->output->set_header('X-XSS-Protection: 1; mode=block');
        $this->output->set_header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        $this->output->set_header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\' https://www.google.com https://www.gstatic.com; style-src \'self\' \'unsafe-inline\';');
    }
}   