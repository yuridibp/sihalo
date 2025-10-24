<?php

class Asuransi extends MY_Controller {

    function __construct() {
        parent::__construct();
        $this->load->library('ssp');
        $this->load->model('model_asuransi');
        $this->load->model('model_pemeriksaan');
        $this->load->model('model_user');
    }

    function data() {
        $user_group = $this->session->userdata('mus_grup');
        $data = array();
        if ($user_group == '1') {
            $data = $this->model_asuransi->get();
            foreach ($data as $key => $value) {
                $buttonGenerateAkun = '<button class="btn btn-xs btn-secondary" data-placement="top" title="akun sudah dibuat"><i class="fa fa-telegram fa fa-white"></i></button>';
                if ($value['username'] == null) {
                    $buttonGenerateAkun = '<button class="btn btn-xs btn-success" data-placement="top" title="ingin buat akun?"  onclick="buatAkun(\'' . $value['mfps_kode'] . '\')"><i class="fa fa-telegram fa fa-white"></i></button>';
                }
                $data[$key]['aksi'] = anchor('asuransi/edit/' . $value['mfps_kode'], '<i class="fa fa-edit"></i>', 'class="btn btn-xs btn-primary" data-placement="top" title="Edit"') . '
                ' . '<button class="btn btn-xs btn-danger" data-placement="top" title="Delete" onclick="hapus(\'' . $value['mfps_kode'] . '\')"><i class="fa fa-times fa fa-white"></i></button>' . '
                ' . $buttonGenerateAkun;
            }
        }
        echo json_encode($data);
    }

    function index() {
        $user_group = $this->session->userdata('mus_grup');
        if ($user_group == '1') {
            $this->template->load('template', 'asuransi/view');
        } else {
            $this->session->set_flashdata('msg_caption', 'Anda tidak dapat mengakses menu ini.');
            $this->template->load('template', 'asuransi/view_gagal');
        }
    }

    function add() {
        $user_group = $this->session->userdata('mus_grup');
        if (isset($_POST['submit'])) {
            if ($user_group == '1') {
                $this->model_asuransi->save();
            }
            redirect('asuransi');
        } else {
            if ($user_group == '1') {
                $username = $this->session->userdata('mus_username');
                $data['dataUser'] = $this->model_user->getDataUser($username);
                $this->template->load('template', 'asuransi/add', $data);
            } else {
                $this->session->set_flashdata('msg_caption', 'Anda tidak dapat mengakses menu ini.');
                $this->template->load('template', 'asuransi/view_gagal');
            }
        }
    }

    function edit() {
        $user_group = $this->session->userdata('mus_grup');
        if (isset($_POST['submit'])) {
            if ($user_group == '1') {
                $this->model_asuransi->update();
            }
            redirect('asuransi');
        } else {
            if ($user_group == '1') {
                $kode_asuransi = $this->uri->segment(3);
                $this->db = $this->load->database('shk', TRUE);
                $data['asuransi'] = $this->db->get_where('mst_faskes_perujuk_shk', array('mfps_kode' => $kode_asuransi))->row_array();
                $this->template->load('template', 'asuransi/edit', $data);
            } else {
                $this->session->set_flashdata('msg_caption', 'Anda tidak dapat mengakses menu ini.');
                $this->template->load('template', 'asuransi/view_gagal');
            }
        }
    }

    function buatAkun() {
        $user_group = $this->session->userdata('mus_grup');

        if ($user_group == '1') {
            $kode_asuransi = $this->uri->segment(3);
            $this->db = $this->load->database('shk', TRUE);
            $data = $this->db->get_where('mst_faskes_perujuk_shk', array('mfps_kode' => $kode_asuransi))->row_array();
            if ($data['mfps_email'] !== null) {
                $this->model_asuransi->buatAkun($data);
                $this->session->set_flashdata('msg_caption', 'Akun dengan email ' . $data['mfps_email'] . ' sudah terbuat, silahkan kirim email di menu pengguna sistem');
                $this->template->load('template', 'asuransi/view_gagal');
            } else {
                $this->session->set_flashdata('msg_caption', 'Email Belum Ada, Silahkan Input Email Pengguna.');
                $this->template->load('template', 'asuransi/view_gagal');
            }
        } else {
            $this->session->set_flashdata('msg_caption', 'Anda tidak dapat mengakses menu ini.');
            $this->template->load('template', 'asuransi/view_gagal');
        }
    }

    function delete() {
        $user_group = $this->session->userdata('mus_grup');
        if ($user_group == '1') {
            $kode_asuransi = $this->uri->segment(3);
            if (!empty($kode_asuransi)) {
                $this->db = $this->load->database('shk', TRUE);
                $this->db->where('mfps_kode', $kode_asuransi);
                $this->db->delete('mst_faskes_perujuk_shk');
            }
        }
        redirect('asuransi');
    }

    public function loadKabupaten() {
        $user_group = $this->session->userdata('mus_grup');
        if ($user_group == '1') {
            if (!empty($_POST['key'])) {
                $key1 = explode('_', $_POST['key']);
                $key['key'] = strtolower($key1[0]);
                $arrParams = array();
                $this->load->library('Rest');
                $url = SIMRS_DOMAIN . "api/referensi/getKabupatenByPropinsi";
                Requests::register_autoloader();
                $headers = wsHeaders();
                $data = Requests::post($url, $headers, $key);
                if ($data->body) {
                    $decodedData = json_decode($data->body, TRUE);
                    foreach ($decodedData as $key => $value) {
                        if (!empty($selected) && $value['RKO_NAMA'] == $selected) {
                            $selected_value = "selected";
                        } else {
                            $selected_value = "";
                        }
                        echo '<option value="' . $value['RKO_NAMA'] . '" ' . $selected_value . '>' . $value['RKO_NAMA'] . '</option>';
                    }
                }
            }
        } else {
            echo '';
        }
    }

}
