<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Controller extends CI_Controller {
    public $_formatPrinter = array();

	public function __construct(){
		parent::__construct();
        $this->load->model('model_user');


        if(empty($this->session->userdata('mus_id'))){
            $this->session->sess_destroy();
            redirect('auth');
        }else{
            $loginUser = $this->model_user->c_login($this->session->userdata('mus_username'), $this->session->userdata('mus_id'));
            if(empty($loginUser)) {
                redirect('auth');
            }
        }
    }
}