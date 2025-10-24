<?php

class Dinkes extends MY_Controller {

    function __construct() {
        parent::__construct();
        $this->load->library('ssp');
        $this->load->model('model_dinkes');
    }

    function index() {
        $user_group = $this->session->userdata('mus_grup');
        if ($user_group == '1') {
            $this->template->load('template', 'dinkes/view');
        } else {
            $this->session->set_flashdata('msg_caption', 'Anda tidak dapat mengakses menu ini.');
            $this->template->load('template', 'dinkes/view_gagal');
        }
    }

    function data() {
        $user_group = $this->session->userdata('mus_grup');
        $data = array();
        if ($user_group == '1') {
            $data = $this->model_dinkes->get();
        }
        echo json_encode($data);
    }

    function add() {
        $user_group = $this->session->userdata('mus_grup');
        $post = $this->input->post();
        if (isset($post['submit'])) {
            if ($user_group == '1') {
                $post['arr_child'] = explode(',', $post['str_child']);
                $simpan = $this->model_dinkes->simpan($post);
            }
            redirect('dinkes');
        } else {
            if ($user_group == '1') {
                $id = $this->uri->segment(3);
                $data['parent'] = $id;
                if (!empty($data['parent'])) {
                    $data['ppk'] = $this->get_option_ppk();
                } else {
                    $data['ppk'] = $this->get_option_ppk2();
                }
                $this->template->load('template', 'dinkes/add', $data);
            } else {
                $this->session->set_flashdata('msg_caption', 'Anda tidak dapat mengakses menu ini.');
                $this->template->load('template', 'dinkes/view_gagal');
            }
        }
    }

    function edit() {
        $user_group = $this->session->userdata('mus_grup');
        $post = $this->input->post();
        if (isset($post['submit'])) {
            if ($user_group == '1') {
                $this->model_dinkes->update($post);
            }
            redirect('dinkes');
            // echo json_encode($post);
        } else {
            if ($user_group == '1') {
                $id = $this->uri->segment(3);
                $data['parent'] = $id;
                $data['parent_text'] = $this->model_dinkes->get_nama_mfps($id);
                $data['child'] = json_encode($this->model_dinkes->child($id));
                $this->template->load('template', 'dinkes/edit', $data);
            } else {
                $this->session->set_flashdata('msg_caption', 'Anda tidak dapat mengakses menu ini.');
                $this->template->load('template', 'dinkes/view_gagal');
            }
        }
    }

    function delete() {
        // $id = $this->uri->segment(3);
        // if (!empty($id)) {
        //     $this->model_dinkes->delete($id);
        // }
        redirect('dinkes');
    }

    function get_option_ppk() {
        $user_group = $this->session->userdata('mus_grup');
        $optionPpk = '';
        if ($user_group == '1') {
            $dataPpk = $this->model_dinkes->ppk_aktif();
            foreach ($dataPpk as $ppk) {
                $optionPpk .= '<option value="' . $ppk['id'] . '" data-propinsi="' . $ppk['propinsi'] . '" data-kabupaten="' . $ppk['kabupaten'] . '">' . $ppk['text'] . '</option>';
            }
        }
        return $optionPpk;
    }

    function get_option_ppk2() {
        $user_group = $this->session->userdata('mus_grup');
        $optionPpk = '';
        if ($user_group == '1') {
            $dataPpk = $this->model_dinkes->ppk_aktif2();
            foreach ($dataPpk as $ppk) {
                $optionPpk .= '<option value="' . $ppk['id'] . '" data-propinsi="' . $ppk['propinsi'] . '" data-kabupaten="' . $ppk['kabupaten'] . '">' . $ppk['text'] . '</option>';
            }
        }
        return $optionPpk;
    }

    function get_ppk_prov_kab() {
        $user_group = $this->session->userdata('mus_grup');
        $dataPpk = array();
        if ($user_group == '1') {
            $post = $this->input->post();
            $dataPpk = $this->model_dinkes->ppk_aktif_by_prov_kab($post);
        }
        echo json_encode($dataPpk);
    }

    function get_detail() {
        $response = array(
            'status' => FALSE,
            'data' => array(),
            'msg' => 'Parameter tidak valid.'
        );
        $id = $this->input->post('id');
        if (!empty($id)) {
            $data = $this->model_dinkes->get_detail($id);
            if (!empty($data)) {
                $response['status'] = TRUE;
                $response['data'] = $data;
                $response['msg'] = '';
            } else {
                $response['msg'] = 'Data tidak ditemukan.';
            }
        }

        echo json_encode($response);
    }

}
