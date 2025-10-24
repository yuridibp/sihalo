<?php

class Pemeriksaan_dinkes extends MY_Controller
{
    function __construct() {
        parent::__construct();
        $this->load->library('ssp');
        $this->load->model('model_dinkes');
        $this->load->model('model_pemeriksaan_dinkes');
        $this->load->model('model_pemeriksaan');
        $this->load->model('model_user');
    }

    function index() {
        $hak_akses = $this->model_pemeriksaan_dinkes->hak_akses();
        if ($hak_akses) {
            $data['child'] = $this->get_child2();
            $data['faskes'] = $this->model_pemeriksaan_dinkes->get_jenis_faskes();
            $this->template->load('template', 'pemeriksaan_dinkes/view', $data);
        } else {
            $this->session->set_flashdata('msg_caption', 'Halaman ini hanya dapat diakses oleh grup Admin / Dinas Kesehatan');
            $this->template->load('template', 'pemeriksaan_dinkes/view_gagal');
        }
    }

    function data() {
    	clearstatcache();
        $post = $this->input->post();
        $data = $this->model_pemeriksaan_dinkes->get($post);
        foreach ($data as $key => $value) {
            $kodeAlamat = $this->loadProvinsiKabupatenKecamatan($value['kode_kelurahan']);
	    //print_r($kodeAlamat); die;
            if(isset($kodeAlamat)){
                $data[$key]['kelurahan_text'] = $kodeAlamat['kelurahan_text'];
                $data[$key]['propinsi_text'] = $kodeAlamat['provinsi_text'];
                $data[$key]['kabupaten_text'] = $kodeAlamat['kotakab_text'];
                $data[$key]['kecamatan_text'] = $kodeAlamat['kecamatan_text'];
            }
            else{
                $data[$key]['kelurahan_text'] = '-';
                $data[$key]['propinsi_text'] =  '-';
                $data[$key]['kabupaten_text'] =  '-';
                $data[$key]['kecamatan_text'] =  '-';
            }

            // $data[$key]['kelurahan_text'] = 'dalam pengembangan';
            // $data[$key]['propinsi_text'] = 'dalam pengembangan';
            // $data[$key]['kabupaten_text'] = 'dalam pengembangan';
            // $data[$key]['kecamatan_text'] = 'dalam pengembangan';
        }   
        echo json_encode($data);
    }

    function detail_pemeriksaan() {
        $response = array(
            'status' => FALSE,
            'data' => array(),
            'msg' => 'Parameter tidak valid.'
        );
        $id = $this->input->post('id');
        if (!empty($id)) {
            $data_pemeriksaan = $this->model_pemeriksaan->getDataByParam(array('tols_id' => $id));
            $data_pemeriksaan['provinsi'] = '';
            $data_pemeriksaan['kotakab'] = '';
            $data_pemeriksaan['kecamatan'] = '';
            $data_pemeriksaan['kelurahan'] = '';
            if (!empty($data_pemeriksaan)) {
                $provinsi_kelurahan = $this->loadProvinsiKabupatenKecamatan($data_pemeriksaan['tpshk_kode_kelurahan_pas']);
                if (!empty($provinsi_kelurahan)) {
                    $data_pemeriksaan['provinsi'] = $provinsi_kelurahan['provinsi_text'];
                    $data_pemeriksaan['kotakab'] = $provinsi_kelurahan['kotakab_text'];
                    $data_pemeriksaan['kecamatan'] = $provinsi_kelurahan['kecamatan_text'];
                    $data_pemeriksaan['kelurahan'] = $provinsi_kelurahan['kelurahan_text'];
                }
                $response['status'] = TRUE;
                $response['data'] = $data_pemeriksaan;
                $response['msg'] = '';
            } else {
                $response['msg'] = 'Pemeriksaan tidak ditemukan.';
            }
        }
        echo json_encode($response);
    }


    public function export_excel() {
        $this->load->library('CPHP_excel');
        $this->load->helper('download');

        $post = $this->input->post();
        $data = $this->model_pemeriksaan_dinkes->get($post);

        // Proses data alamat
        foreach ($data as $key => $value) {
            $kodeAlamat = $this->loadProvinsiKabupatenKecamatan($value['kode_kelurahan']);
            $data[$key]['kelurahan_text'] = isset($kodeAlamat) ? $kodeAlamat['kelurahan_text'] : '-';
            $data[$key]['propinsi_text'] = isset($kodeAlamat) ? $kodeAlamat['provinsi_text'] : '-';
            $data[$key]['kabupaten_text'] = isset($kodeAlamat) ? $kodeAlamat['kotakab_text'] : '-';
            $data[$key]['kecamatan_text'] = isset($kodeAlamat) ? $kodeAlamat['kecamatan_text'] : '-';
        }

        // Buat file Excel
        $objPHPExcel = new PHPExcel();
        $sheet = $objPHPExcel->getActiveSheet();

        // Header kolom
        $headerColumns = [
            'No', 'No RM', 'No SHK', 'Provinsi', 'Kabupaten', 'Sumber Pembiayaan',
            'Nama Faskes', 'Nama', 'Ibu', 'NIK Ibu', 'Ayah', 'Tanggal Lahir',
            'Tanggal Ambil Sampel', 'Gender', 'Alamat', 'Provinsi (Text)', 'Kabupaten (Text)',
            'Kecamatan (Text)', 'Kelurahan (Text)', 'Telepon Faskes', 'Umur', 'Berat',
            'Panjang', 'Status', 'Konsumsi Tiroid', 'Kelainan Bawaan', 'Bayi Sakit',
            'Pengobatan Bayi', 'Jenis Pengobatan', 'Tanggal Kirim Sampel', 'Hasil', 'G6PD', 'SHAK', 'Kesimpulan'
        ];

        // Set header kolom di Excel
        $col = 'A';
        foreach ($headerColumns as $header) {
            $sheet->setCellValue($col . '1', $header);
            $col++;
        }

        // Isi data ke dalam Excel
        $row = 2;
        foreach ($data as $index => $value) {
            $col = 'A';
            $sheet->setCellValue($col++ . $row, $index + 1);
            $sheet->setCellValue($col++ . $row, $value['no_rm']);
            $sheet->setCellValue($col++ . $row, $value['no_shk']);
            $sheet->setCellValue($col++ . $row, $value['propinsi']);
            $sheet->setCellValue($col++ . $row, $value['kabupaten']);
            $sheet->setCellValue($col++ . $row, $value['sumber_pembiayaan']);
            $sheet->setCellValue($col++ . $row, $value['nama_faskes_raw']);
            $sheet->setCellValue($col++ . $row, $value['nama']);
            $sheet->setCellValue($col++ . $row, $value['ibu']);
            $sheet->setCellValue($col++ . $row, "'" . $value['nik_ibu']); // Supaya NIK tidak jadi format angka
            $sheet->setCellValue($col++ . $row, $value['ayah']);
            $sheet->setCellValue($col++ . $row, $value['tgl_lahir']);
            $sheet->setCellValue($col++ . $row, $value['tgl_ambil_sampel']);
            $sheet->setCellValue($col++ . $row, $value['gender']);
            $sheet->setCellValue($col++ . $row, $value['alamat']);
            $sheet->setCellValue($col++ . $row, $value['propinsi_text']);
            $sheet->setCellValue($col++ . $row, $value['kabupaten_text']);
            $sheet->setCellValue($col++ . $row, $value['kecamatan_text']);
            $sheet->setCellValue($col++ . $row, $value['kelurahan_text']);
            $sheet->setCellValue($col++ . $row, $value['telp_faskes']);
            $sheet->setCellValue($col++ . $row, $value['umur']);
            $sheet->setCellValue($col++ . $row, $value['berat']);
            $sheet->setCellValue($col++ . $row, $value['panjang']);
            $sheet->setCellValue($col++ . $row, $value['status']);
            $sheet->setCellValue($col++ . $row, $value['is_konsumsi_tiroid']);
            $sheet->setCellValue($col++ . $row, $value['is_kelainan_bawaan']);
            $sheet->setCellValue($col++ . $row, $value['is_bayi_sakit']);
            $sheet->setCellValue($col++ . $row, $value['is_pengobatan_bayi']);
            $sheet->setCellValue($col++ . $row, $value['pengobatan_bayi']);
            $sheet->setCellValue($col++ . $row, $value['tgl_kirim_sampel']);
            $sheet->setCellValue($col++ . $row, $value['hasil']);
            $sheet->setCellValue($col++ . $row, '');
            $sheet->setCellValue($col++ . $row, '');
            // $sheet->setCellValue($col++ . $row, $value['g6pd']);
            // $sheet->setCellValue($col++ . $row, $value['shak']);
            $sheet->setCellValue($col++ . $row, $value['kesimpulan']);
            $row++;
        }

        // Output file langsung ke browser
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="data_pemeriksaan.xlsx"');
        header('Cache-Control: max-age=0');

        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
        $objWriter->save('php://output');
        exit; // Tambahkan ini
    }


    function add() {
        $post = $this->input->post();
        if (isset($post['submit'])) {
            $valid = $this->valid($post);
            if ($valid['status']) {
                $parent = $this->session->userdata('mst_faskes_per_shk_mfps_kode');
                $child = $post['mst_faskes_per_shk_mfps_kode'];
                $validParent = $this->model_pemeriksaan_dinkes->hak_akses_parent_propkab($parent, $child);
                $is_admin = FALSE;
                $grup = $this->session->userdata('mus_grup');
                if ($grup == '1') {
                    $is_admin = TRUE;
                }
                if ($validParent OR $is_admin) {
                    // $strAlamat = $this->model_pemeriksaan_dinkes->get_alamat($post['mst_faskes_per_shk_mfps_kode']);
                    // $alamat = explode(',', $strAlamat);
                    // $post['tols_kabupaten_faskes'] = $alamat[0];
                    // $post['tols_propinsi_faskes'] = $alamat[1];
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
                            redirect('pemeriksaan_dinkes');
                        } else {
                            $this->session->set_flashdata('msg_caption', 'Gagal simpan pada database. Silahkan diulang kembali.');
                            $this->template->load('template', 'pemeriksaan_dinkes/view_gagal');
                        }
                    } else {
                        $this->session->set_flashdata('msg_caption', 'Tanggal lahir tidak boleh melewati waktu sekarang.');
                        $this->template->load('template', 'pemeriksaan_dinkes/view_gagal');
                    }
                } else {
                    $this->session->set_flashdata('msg_caption', 'Tidak dapat menambahkan pemeriksaan dengan Faskes yang dipilih.');
                    $this->template->load('template', 'pemeriksaan_dinkes/view_gagal');
                }
            } else {
                $this->session->set_flashdata('msg_caption', $valid['msg']);
                $this->template->load('template', 'pemeriksaan_dinkes/view_gagal');
            }
        } else {
            $data['child'] = $this->get_child();
            $data['faskes'] = $this->model_pemeriksaan_dinkes->get_jenis_faskes();
            $this->template->load('template', 'pemeriksaan_dinkes/add', $data);
        }
    }

    function batal() {
        $id = $this->uri->segment(3);
        if (!empty($id)) {
            $this->model_pemeriksaan_dinkes->batal($id);
        }
        redirect('pemeriksaan_dinkes');
    }

    function edit() {
        $post = $this->input->post();
        if (isset($post['submit'])) {
            $update = $this->model_pemeriksaan->update();
            redirect('pemeriksaan_dinkes');
        } else {
            $parent = $this->session->userdata('mst_faskes_per_shk_mfps_kode');
            $idPemeriksaan = $this->uri->segment(3);
            $params['tols_id'] = $this->uri->segment(3);
            $validPemeriksaan = $this->model_pemeriksaan_dinkes->hak_akses_parent_pemeriksaan($parent, $idPemeriksaan);
            $pemeriksaanTidakBatal = $this->model_pemeriksaan_dinkes->get(array('id' => $idPemeriksaan, 'chk_status_aktif' => 'on', 'status_aktif' => 0));
            $is_admin = FALSE;
            $grup = $this->session->userdata('mus_grup');
            if ($grup == '1') {
                $is_admin = TRUE;
            }
            if (!empty($pemeriksaanTidakBatal) AND ($validPemeriksaan OR $is_admin)) {
                if ($pemeriksaanTidakBatal['status_order_angka'] == '3' OR ($pemeriksaanTidakBatal['status_order_angka'] != '2' AND $is_admin)) {
                    $data['child'] = $this->get_child();
                    $username = $this->session->userdata('mus_username');
                    $data['dataUser'] = $this->model_user->getDataUser($username);
                    $data['pemeriksaan'] = $this->model_pemeriksaan->getDataByParam($params);
                    $data['kodeAlamat'] = array(
                        'provinsi' => '',
                        'kotakab' => '',
                        'kecamatan' => '',
                        'kelurahan' => ''
                    );
                    $kodeAlamat = $this->loadProvinsiKabupatenKecamatan($data['pemeriksaan']['tpshk_kode_kelurahan_pas']);
                    if (!empty($kodeAlamat)) {
                        $data['kodeAlamat']['provinsi'] = $kodeAlamat['provinsi'];
                        $data['kodeAlamat']['kotakab'] = $kodeAlamat['kotakab'];
                        $data['kodeAlamat']['kecamatan'] = $kodeAlamat['kecamatan'];
                        $data['kodeAlamat']['kelurahan'] = $kodeAlamat['kelurahan'];
                    }
                    $this->template->load('template', 'pemeriksaan_dinkes/edit', $data);
                } else {
                    $this->session->set_flashdata('msg_caption', 'Anda tidak dapat mengubah pemeriksaan ini.');
                    $this->template->load('template', 'pemeriksaan_dinkes/view_gagal');
                }
            } else {
                $this->session->set_flashdata('msg_caption', 'Anda tidak dapat mengubah pemeriksaan ini.');
                $this->template->load('template', 'pemeriksaan_dinkes/view_gagal');
            }
        }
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

    function valid($param) {
        $result = array(
            'status' => FALSE,
            'mgs' => 'Parameter tidak valid'
        );
        if (empty($param['tols_tgl_order'])) {
            $result['msg'] = 'Tanggal Order tidak boleh kosong';
        } else if (empty($param['tols_id_pasien'])) {
            $result['msg'] = 'No. RM tidak boleh kosong';
        } else if (empty($param['tpshk_nama_bayi'])) {
            $result['msg'] = 'Nama Bayi tidak boleh kosong';
        } else if (empty($param['tpshk_umur_kehamilan'])) {
            $result['msg'] = 'Umur Kehamilan tidak boleh kosong';
        } else if (empty($param['tpshk_berat_lahir'])) {
            $result['msg'] = 'Berat Kelahiran tidak boleh kosong';
        } else if (empty($param['tpshk_tgl_lahir'])) {
            $result['msg'] = 'Tanggal Lahir tidak boleh kosong';
        } else if (empty($param['tpshk_tgl_ambil_spesimen'])) {
            $result['msg'] = 'Tanggal Ambil Spesimen tidak boleh kosong';
        } else if (empty($param['tpshk_pengambilan_darah'])) {
            $result['msg'] = 'Lokasi Pengambilan tidak boleh kosong';
        } else if (empty($param['tpshk_status_bayi'])) {
            $result['msg'] = 'Status Bayi tidak boleh kosong';
        } else if (empty($param['tpshk_nama_ibu'])) {
            $result['msg'] = 'Nama Ibu tidak boleh kosong';
        } else if (empty($param['tpshk_nik_ibu'])) {
            $result['msg'] = 'NIK Ibu tidak boleh kosong';
        } else if (empty($param['mst_faskes_per_shk_mfps_kode'])) {
            $result['msg'] = 'Faskes tidak boleh kosong';
        } else if (empty($param['tols_sumber_pembiayaan'])) {
            $result['msg'] = 'Sumber Pembiayaan tidak boleh kosong';
        }  else {
            $result['status'] = TRUE;
            $result['msg'] = '';
        }
        return $result;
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

    public function get_faskes() {
        $response = array(
            'status' => FALSE,
            'data' => array(),
            'msg' => 'Parameter tidak valid.'
        );
        $provinsi = $this->input->post('provinsi');
        $kabupaten = $this->input->post('kabupaten');

        $username = $this->session->userdata('mus_username');
        $kodeParent = $this->session->userdata('mst_faskes_per_shk_mfps_kode');
        $grup = $this->session->userdata('mus_grup');
        $dataChild = $this->model_pemeriksaan_dinkes->child($kodeParent, $provinsi, $kabupaten);
        $dataUser = $this->model_user->getDataUser($username);
        $optionChild = '<option value="0">- SEMUA FASKES -</option>';
        if ($grup != '1') {
            $optionChild .= '<option value="' . $kodeParent . '" data-alamat="' . $dataUser[0]['mfps_alamat_surat'] . '" data-nama="' . $dataUser[0]['mfps_nama'] . '">' . $dataUser[0]['mfps_nama'] . '</option>';
        }
        foreach ($dataChild as $child) {
            $optionChild .= '<option value="' . $child['kode'] . '" data-alamat="' . $child['alamat'] . '" data-nama="' . $child['nama2'] . '">' . $child['nama'] . ' (' . $child['alamat'] . ')</option>';
        }
        if (!empty($optionChild)) {
            $response['status'] = TRUE;
            $response['data'] = $optionChild;
            $response['msg'] = '';
        }
        echo json_encode($response);
    }

    public function get_hasil() {
        $response = array(
            'status' => FALSE,
            'msg' => 'Parameter tidak valid.',
            'data' => array()
        );
        $post = $this->input->post();
        if (!empty($post['id'])) {
            $data_pemeriksaan = $this->model_pemeriksaan_dinkes->get(array('id' => $post['id']));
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
        }
        echo json_encode($response);
    }

    public function simpan_hasil() {
        $response = array(
            'status' => FALSE,
            'msg' => 'Parameter tidak valid.',
        );
        $post = $this->input->post();
        if (!empty($post['id'])) {
            $data_pemeriksaan = $this->model_pemeriksaan_dinkes->get(array('id' => $post['id']));
            if (!empty($data_pemeriksaan)) {
                if (!empty($post['hasil_tsh']) AND !empty($post['hasil_ft4'])) {
                    $pattern = '/^[>\<]?\d*[.]?\d*$/';
                    $cek_tsh = preg_match($pattern, $post['hasil_tsh']);
                    $cek_ft4 = preg_match($pattern, $post['hasil_ft4']);
                    if (!$cek_tsh AND !$cek_ft4) {
                        $response['msg'] = 'Hasil TSH dan FT4 tidak valid.';
                    } else if (!$cek_tsh) {
                        $response['msg'] = 'Hasil TSH tidak valid.';
                    } else if (!$cek_ft4) {
                        $response['msg'] = 'Hasil FT4 tidak valid.';
                    } else {
                        $simpan = $this->model_pemeriksaan_dinkes->simpan_hasil($post);
                        if ($simpan) {
                            $response['status'] = TRUE;
                            $response['msg'] = 'Berhasil menyimpan hasil TSH dan FT4.';
                        } else {
                            $response['msg'] = 'Gagal simpan database.';
                        }
                    }
                } else {
                    $response['msg'] = 'Hasil TSH dan FT4 tidak boleh kosong.';
                }
            } else {
                $response['msg'] = 'Pemeriksaan tidak ditemukan atau Anda tidak memiliki hak akses atas pemeriksaan ini.';
            }
        }
        echo json_encode($response);
    }
}