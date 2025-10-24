<?php
if (!defined('BASEPATH')) exit('No direct script access allowed');

require_once APPPATH . "libraries/Captcha/CaptchaBuilderInterface.php";
require_once APPPATH . "libraries/Captcha/CaptchaBuilder.php";

class Akun extends MY_Controller {
    private $max_attempts = 5;
    private $lock_minutes = 15;
    private $captcha_timeout = 300; // 5 minutes

    public function __construct() {
        parent::__construct();
        $this->load->library('ssp');
        $this->load->model('model_akun');
        $this->load->library('form_validation');
        
        // Security headers
        $this->set_security_headers();
    }

    public function index() {
        // Check if user is logged in
        if (!$this->session->userdata('logged_in')) {
            $this->security_redirect('Session telah habis, silahkan login terlebih dahulu.', 'auth');
            return;
        }

        // Check if user is rate limited
        if ($this->is_rate_limited()) {
            $data['error'] = 'Terlalu banyak percobaan. Silakan coba lagi nanti.';
            $this->template->load('template', 'akun/view', $data);
            return;
        }

        try {
            $capcay = new CaptchaBuilder();
            $capcay->setIgnoreAllEffects(true);
            $captcha = $capcay->build();
            
            $this->session->set_userdata([
                "capcay_code" => $captcha->getPhrase(),
                "capcay_expire" => time() + $this->captcha_timeout
            ]);

            $data = [
                'capcay' => $captcha->inline(),
                'phrase' => $captcha->getPhrase()
            ];
        } catch (Exception $e) {
            log_message('error', 'CAPTCHA generation failed: ' . $e->getMessage());
            $data = [
                'capcay' => '',
                'phrase' => ''
            ];
        }

        $this->template->load('template', 'akun/view', $data);
    }

    public function simpan() {
        // Check if user is logged in
        if (!$this->session->userdata('logged_in')) {
            $this->output_json_error('Session telah habis, silahkan login terlebih dahulu.');
            return;
        }

        // Rate limiting check
        if ($this->is_rate_limited()) {
            $this->output_json_error('Terlalu banyak percobaan. Silakan coba lagi nanti.');
            return;
        }

        // Validate request method
        if ($this->input->method() !== 'post') {
            $this->output_json_error('Metode request tidak diizinkan.');
            return;
        }

        // Validate CAPTCHA
        $capcay_input = $this->sanitize_input($this->input->post('inputSecurityCode', true));
        if (!$this->validate_captcha($capcay_input)) {
            $this->increment_attempts();
            $this->output_json_error('Security Code tidak valid atau telah kadaluarsa.');
            return;
        }

        // Server-side validation
        // $this->form_validation->set_rules('old', 'Password Lama', 'required|min_length[8]|max_length[255]|trim');
        $this->form_validation->set_rules('new', 'Password Baru', 'required|min_length[8]|max_length[255]|trim');
        $this->form_validation->set_rules('confirm', 'Konfirmasi Password', 'required|matches[new]|trim');

        if ($this->form_validation->run() === FALSE) {
            $this->increment_attempts();
            $errors = validation_errors();
            $this->output_json_error($errors ?: 'Input tidak valid. Pastikan semua kolom terisi dengan benar.');
            return;
        }

        // Sanitize inputs
        $old_password = $this->input->post('old', true);
        $new_password = $this->input->post('new', true);
        $confirm_password = $this->input->post('confirm', true);
        $username = $this->session->userdata('mus_username');

        // Additional validation
        if (!$this->validate_password_input($old_password, $new_password, $confirm_password)) {
            $this->increment_attempts();
            return;
        }

        // Check password strength
        if (!$this->is_strong_password($new_password)) {
            $this->increment_attempts();
            $this->output_json_error('Password harus minimal 8 karakter dan mengandung huruf besar, huruf kecil, serta angka.');
            return;
        }

        // Verify old password
        if (!$this->model_akun->cek($username, $old_password)) {
            $this->increment_attempts();
            $this->output_json_error('Password lama salah.');
            return;
        }

        // Update password with transaction
        $this->db->trans_begin();
        $updated = $this->model_akun->update_password($username, $new_password);
        
        if ($this->db->trans_status() === FALSE || !$updated) {
            $this->db->trans_rollback();
            $this->increment_attempts();
            $this->output_json_error('Terjadi kesalahan saat menyimpan perubahan.');
            return;
        }
        
        $this->db->trans_commit();

        // Success - reset attempts and log event
        $this->reset_attempts();
        $this->log_password_change($username);

        // Send notification
        $this->send_password_change_notification($username);

        // Prepare success response
        $response = [
            'status' => 'success',
            'message' => 'Password telah berhasil diubah. Anda akan diarahkan ke halaman login.',
            'redirect_url' => site_url('auth')
        ];

        $this->output->set_content_type('application/json')->set_output(json_encode($response));
    }

    /**
     * Security Methods
     */
    
    private function set_security_headers() {
        $this->output->set_header('X-Content-Type-Options: nosniff');
        $this->output->set_header('X-Frame-Options: DENY');
        $this->output->set_header('X-XSS-Protection: 1; mode=block');
        $this->output->set_header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        // PERBAIKAN: Tambahkan data: ke img-src untuk mengizinkan gambar base64
        $this->output->set_header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\'; style-src \'self\' \'unsafe-inline\'; img-src \'self\' data:;');
    }

    private function sanitize_input($data) {
        if (is_array($data)) {
            return array_map([$this, 'sanitize_input'], $data);
        }
        
        if (!is_string($data)) {
            return $data;
        }
        
        $data = trim($data ?? '');
        $data = str_replace("\0", '', $data);
        return htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private function validate_captcha($input) {
        $session_code = $this->session->userdata("capcay_code");
        $expire_time = $this->session->userdata("capcay_expire");
        
        // Clear expired CAPTCHA
        if (!empty($expire_time) && time() > $expire_time) {
            $this->session->unset_userdata(["capcay_code", "capcay_expire"]);
            return false;
        }
        
        return !empty($session_code) && 
               !empty($expire_time) && 
               time() <= $expire_time && 
               strtolower($session_code) === strtolower($input);
    }

    private function validate_password_input($old, $new, $confirm) {
        if (empty($old) || empty($new) || empty($confirm)) {
            $this->output_json_error('Semua field password harus diisi.');
            return false;
        }

        if ($old === $new) {
            $this->output_json_error('Password baru tidak boleh sama dengan password lama.');
            return false;
        }

        if ($new !== $confirm) {
            $this->output_json_error('Password baru dan konfirmasi password tidak sama.');
            return false;
        }

        return true;
    }

    private function is_strong_password($password) {
        if (strlen($password) < 8) return false;
        if (!preg_match('/[0-9]/', $password)) return false;
        if (!preg_match('/[a-z]/', $password)) return false;
        if (!preg_match('/[A-Z]/', $password)) return false;
        return true;
    }

    private function security_redirect($message, $redirect_to = 'akun', $type = 'danger') {
        $this->session->set_flashdata('msg_class', $type);
        $this->session->set_flashdata('msg_caption', $message);
        redirect($redirect_to);
    }

    private function output_json_error($message) {
        $response = [
            'status' => 'error',
            'message' => $message
        ];
        $this->output->set_content_type('application/json')->set_output(json_encode($response));
    }

    /**
     * Rate Limiting Methods
     */
    
    private function is_rate_limited() {
        $user_id = $this->session->userdata('mus_id');
        if (empty($user_id)) {
            return false;
        }

        $key = 'rate_limit_akun_' . md5($user_id);
        $attempts = $this->session->userdata($key) ?: 0;
        $lock_time = $this->session->userdata($key . '_lock') ?: 0;

        // Check if still locked
        if ($lock_time > 0 && time() < $lock_time) {
            return true;
        }

        // Reset if lock time has passed
        if ($lock_time > 0 && time() >= $lock_time) {
            $this->reset_attempts();
            return false;
        }

        return $attempts >= $this->max_attempts;
    }

    private function increment_attempts() {
        $user_id = $this->session->userdata('mus_id');
        if (empty($user_id)) {
            return;
        }

        $key = 'rate_limit_akun_' . md5($user_id);
        $attempts = $this->session->userdata($key) ?: 0;
        $attempts++;
        
        $this->session->set_userdata([
            $key => $attempts,
            $key . '_time' => time()
        ]);

        if ($attempts >= $this->max_attempts) {
            $lock_until = time() + ($this->lock_minutes * 60);
            $this->session->set_userdata($key . '_lock', $lock_until);
            log_message('warning', "User {$user_id} rate limited for password changes until " . date('Y-m-d H:i:s', $lock_until));
        }
    }

    private function reset_attempts() {
        $user_id = $this->session->userdata('mus_id');
        if (empty($user_id)) {
            return;
        }

        $key = 'rate_limit_akun_' . md5($user_id);
        $this->session->unset_userdata([$key, $key . '_time', $key . '_lock']);
    }

    /**
     * Logging & Notification Methods
     */
    
    private function log_password_change($username) {
        $log_data = [
            'timestamp' => date('Y-m-d H:i:s'),
            'username' => $username,
            'action' => 'password_change',
            'ip_address' => $this->input->ip_address(),
            'user_agent' => $this->input->user_agent()
        ];
        
        log_message('info', "PASSWORD_CHANGE: " . json_encode($log_data));
    }

    private function send_password_change_notification($username) {
        // Get user data
        $user = $this->model_akun->get_by_username($username);
        if (empty($user)) {
            log_message('error', "Failed to send notification: User {$username} not found");
            return;
        }

        $subject = 'Pemberitahuan: Perubahan Password - SIHALO';
        $content = "
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset='UTF-8'>
                <title>Notifikasi Perubahan Password</title>
            </head>
            <body>
                <p>Halo,</p>
                <p>Ini adalah pemberitahuan bahwa password akun Anda pada aplikasi SIHALO telah berhasil diubah.</p>
                <p><strong>Detail Perubahan:</strong></p>
                <ul>
                    <li>Waktu: " . date('Y-m-d H:i:s') . "</li>
                    <li>IP Address: " . $this->input->ip_address() . "</li>
                    <li>User Agent: " . $this->input->user_agent() . "</li>
                </ul>
                <p>Jika Anda tidak melakukan perubahan ini, segera hubungi administrator sistem.</p>
                <p>Hormat kami,<br/><strong>Tim SIHALO RSUP Dr. Sardjito</strong></p>
            </body>
            </html>";

        try {
            $curl = curl_init();
            $post = [
                'to' => $user['mus_username'], // Using username as email
                'subject' => $subject,
                'content' => $content,
                'is_html' => '1',
                'source' => 'sihalo_system'
            ];
            
            curl_setopt_array($curl, [
                CURLOPT_URL => 'https://api.sardjito.co.id/email/send_email',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $post,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => [
                    'S-Api-Key: ' . (defined('EMAIL_API_KEY') ? EMAIL_API_KEY : ''),
                    'S-Token: ' . (defined('EMAIL_API_TOKEN') ? EMAIL_API_TOKEN : '')
                ]
            ]);
            
            $response = curl_exec($curl);
            $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $curl_error = curl_error($curl);
            curl_close($curl);

            if ($http_code !== 200) {
                log_message('error', "Email notification failed - HTTP: {$http_code}, Error: {$curl_error}");
            } else {
                log_message('info', "Password change notification sent to {$user['mus_username']}");
            }
        } catch (Exception $e) {
            log_message('error', 'Email notification error: ' . $e->getMessage());
        }
    }

    public function reload_capcay() {
        // Validate AJAX request
        if (!$this->input->is_ajax_request()) {
            $this->output->set_status_header(403)->set_output(json_encode([
                'status' => 'error',
                'message' => 'Access forbidden'
            ]));
            return;
        }

        try {
            $capcay = new CaptchaBuilder();
            $capcay->setIgnoreAllEffects(true);
            $captcha = $capcay->build();
            
            $this->session->set_userdata([
                "capcay_code" => $captcha->getPhrase(),
                "capcay_expire" => time() + $this->captcha_timeout
            ]);

            $output = [
                'image' => $captcha->inline(),
                'status' => 'success'
            ];
        } catch (Exception $e) {
            log_message('error', 'CAPTCHA reload failed: ' . $e->getMessage());
            $output = [
                'image' => '',
                'status' => 'error',
                'message' => 'Failed to generate CAPTCHA'
            ];
        }

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($output));
    }
}