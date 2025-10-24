<?php
if (!defined('BASEPATH'))
exit('No direct script access allowed');

require_once APPPATH . "libraries/Captcha/CaptchaBuilderInterface.php";
require_once APPPATH . "libraries/Captcha/CaptchaBuilder.php";

class Welcome extends CI_Controller {

	/**
	 * Index Page for this controller.
	 *
	 * Maps to the following URL
	 * 		http://example.com/index.php/welcome
	 *	- or -
	 * 		http://example.com/index.php/welcome/index
	 *	- or -
	 * Since this controller is set as the default controller in
	 * config/routes.php, it's displayed at http://example.com/
	 *
	 * So any other public methods not prefixed with an underscore will
	 * map to /index.php/welcome/<method_name>
	 * @see https://codeigniter.com/user_guide/general/urls.html
	 */
	public function index(){
		// echo '<pre>' . print_r($_SESSION, TRUE) . '</pre>';
		if(!empty($this->session->userdata('mus_id'))){
			$data = '';
			$this->template->load('template', 'dashboard', $data);
		}else{
			$capcay = new CaptchaBuilder();
			$capcay->setIgnoreAllEffects(true);
			$captcha = $capcay->build();
			$this->session->set_userdata("capcay_code", $captcha->getPhrase());
			
			$data['capcay'] = $captcha->inline();
			$data['phrase'] = $captcha->getPhrase();
			$this->load->view('auth/login', $data);

			// $this->load->view('auth/login');
		}
	}
}
