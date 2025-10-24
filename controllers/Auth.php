<?php
defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . "libraries/Captcha/CaptchaBuilderInterface.php";
require_once APPPATH . "libraries/Captcha/CaptchaBuilder.php";

class Auth extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('model_user');
        $this->load->library(['form_validation', 'session']);
        $this->load->helper(['url', 'security']);
        
        // Security headers
        $this->output->set_header('X-Content-Type-Options: nosniff');
        $this->output->set_header('X-Frame-Options: DENY');
        $this->output->set_header('X-XSS-Protection: 1; mode=block');
        $this->output->set_header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        $this->output->set_header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\'; style-src \'self\' \'unsafe-inline\'; img-src \'self\' data:;');
    }

    public function index()
    {
        // Buat CAPTCHA baru
        $capcay = new CaptchaBuilder();
        $capcay->setIgnoreAllEffects(true);
        $captcha = $capcay->build();
        $this->session->set_userdata("capcay_code", $captcha->getPhrase());

        // Kirim ke view
        $data = [
            'capcay' => $captcha->inline(),
            'phrase' => $captcha->getPhrase()
        ];

        $this->load->view("auth/login", $data);
    }

    public function reset_password()
    {
        if ($this->input->post()) {
            $this->form_validation->set_rules("email", "Email", "required|trim|valid_email|max_length[150]");
            $this->form_validation->set_message('required', '%s tidak boleh kosong');
            $this->form_validation->set_message('valid_email', '%s tidak valid');

            if (!$this->form_validation->run()) {
                $this->session->set_flashdata('msg_caption', validation_errors());
                redirect('auth');
                return;
            }

            $email = $this->security->xss_clean(strip_tags($this->input->post('email', TRUE)));
            $capcay_input = $this->security->xss_clean(strip_tags($this->input->post('inputSecurityCodeForget', TRUE)));

            if (strtolower($this->session->userdata('capcay_code')) !== strtolower($capcay_input)) {
                $this->session->set_flashdata('msg_caption', 'Security Code tidak valid');
                redirect('auth');
                return;
            }

            // Nonaktifkan pengiriman email sementara (untuk keamanan, hindari email spoofing)
            $this->session->set_flashdata('msg_caption', 'Untuk sementara fitur reset password belum diaktifkan.');
            redirect('auth');
        } else {
            redirect('auth');
        }
    }

    public function check_login()
    {
        if ($this->input->post()) {
            $this->load->library("form_validation");
            $this->form_validation->set_rules("username", "Username", "required|trim|alpha_numeric|max_length[100]");
            $this->form_validation->set_rules("password", "Password", "required|trim|max_length[100]");
            $this->form_validation->set_rules("inputSecurityCode", "Security Code", "required|trim|max_length[10]");
            $this->form_validation->set_message('required', '%s tidak boleh kosong');

            if (!$this->form_validation->run()) {
                $this->session->set_flashdata('msg_caption', validation_errors());
                redirect('auth');
                return;
            }

            // Cek CAPTCHA
            $inputCapcay = strtolower($this->security->xss_clean(strip_tags($this->input->post("inputSecurityCode", TRUE))));
            $sessionCapcay = strtolower($this->session->userdata("capcay_code"));
            if ($inputCapcay !== $sessionCapcay) {
                $this->session->set_flashdata('msg_caption', 'Security Code tidak valid');
                redirect('auth');
                return;
            }

            // Ambil input aman
            $username = $this->security->xss_clean(strip_tags($this->input->post('username', TRUE)));
            $password = strip_tags($this->input->post('password', TRUE));

            $user = $this->model_user->login($username, $password);
            if (!empty($user)) {
                // Hanya data aman disimpan di session
                $userdata = [
                    'mus_id' => $user['mus_id'],
                    'mus_username' => $user['mus_username'],
                    'mus_grup' => $user['mus_grup'],
                    'logged_in' => TRUE
                ];
                $this->session->set_userdata($userdata);

                redirect('grafik');
            } else {
                $this->session->set_flashdata('msg_caption', 'Username atau Password salah.');
                redirect('auth');
            }
        } else {
            redirect('auth');
        }
    }

    public function logout()
    {
        $this->session->sess_destroy();
        redirect('auth');
    }

    public function reload_capcay()
    {
        $capcay = new CaptchaBuilder();
        $capcay->setIgnoreAllEffects(true);
        $captcha = $capcay->build();
        $this->session->set_userdata("capcay_code", $captcha->getPhrase());

        // Hasil JSON aman
        $output = [
            'image' => $captcha->inline()
        ];

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($output));
    }
}