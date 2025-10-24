<?php

class User extends MY_Controller {

    function __construct() {
        parent::__construct();
        $this->load->library('ssp');
        $this->load->model('model_user');
        $this->load->model('model_pemeriksaan');
    }

    function index() {
        //print_r($this->session->userdata('mus_grup')); die;
        if ($this->session->userdata('mus_grup') == 1) {
            $data['faskes'] = $this->model_user->getUserAll();
            $this->template->load('template', 'user/view', $data);
        } else {
            redirect('tampilan_utama');
        }
    }

    function add() {
        if (isset($_POST['submit'])) {
            $this->model_user->save();
            redirect('user');
        } else {
            $data['faskes'] = $this->model_pemeriksaan->getFaskes();
            $this->template->load('template', 'user/add', $data);
        }
    }

    function edit() {
        if (isset($_POST['submit'])) {
            $update = $this->model_user->update();
            redirect('user');
        } else {
            $id_user = $this->uri->segment(3);
            $this->db = $this->load->database('shk', TRUE);
            $data['faskes'] = $this->model_pemeriksaan->getFaskes();
            $data['user'] = $this->db->get_where('mst_user_shk', array('mus_id' => $id_user))->row_array();
            $this->template->load('template', 'user/edit', $data);
        }
    }

    function hapus() {
        $kode_user = $this->uri->segment(3);
        if (!empty($kode_user)) {
            $this->db = $this->load->database('shk', TRUE);
            $this->db->where('mus_id', $kode_user);
            $this->db->delete('mst_user_shk');
        }
        redirect('user');
    }

public function export_excel() {
    $this->load->library('CPHP_excel');
    $this->load->helper('download');

    $objPHPExcel = new PHPExcel();
    $objPHPExcel->getActiveSheet()->setCellValue('A1', 'USERNAME');
    $objPHPExcel->getActiveSheet()->setCellValue('B1', 'NAMA PPKRS');
    $objPHPExcel->getActiveSheet()->setCellValue('C1', 'KODE PPKRS');

    $data = $this->model_user->getUserAll();
    $no = 2;

    foreach ($data as $value) {
        $objPHPExcel->getActiveSheet()->setCellValue('A' . $no, $value['username']);
        $objPHPExcel->getActiveSheet()->setCellValue('B' . $no, $value['namafaskes']);
        $objPHPExcel->getActiveSheet()->setCellValue('C' . $no, $value['kodePPK']);
        $no++;
    }

    // Simpan output ke memori (tanpa menyimpan ke server)
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="data-user.xlsx"');
    header('Cache-Control: max-age=0');

    $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
    $objWriter->save('php://output');
}

    public function kirimBaru() {
        if ($this->session->userdata('mus_grup') == 1) {
            $id_user = $this->uri->segment(3);
            $this->db = $this->load->database('shk', TRUE);
            $user = $this->db->get_where('mst_user_shk', array('mus_id' => $id_user))->row_array();
            $msg = '';
                if ($user['mus_username']) {
                    $password = substr(str_shuffle(CONS_VARIABEL_GENERATE_PASSWORD), 0, 8);
                    $data['password'] = $password;
                    $data['mus_username'] = $user['mus_username'];
                    $curl = curl_init();

                    $post['subject'] = ' Anda sudah terdaftar di Sistem Informasi Hasil Laboratorium RSUP Dr. Sardjito Yogyakarta';
                    $post['content'] = '
                    <!doctype html>
                    <html>
                    <head>
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
                    <title> Anda sudah terdaftar di Sistem Informasi Hasil Laboratorium RSUP Dr. Sardjito Yogyakartal</title>
                    <style>
                    @media only screen and (max-width: 620px) {
                        table.body h1 {
                            font-size: 28px !important;
                            margin-bottom: 10px !important;
                        }

                        table.body p,
                        table.body ul,
                        table.body ol,
                        table.body td,
                        table.body span,
                        table.body a {
                            font-size: 16px !important;
                        }

                        table.body .wrapper,
                        table.body .article {
                            padding: 10px !important;
                        }

                        table.body .content {
                            padding: 0 !important;
                        }

                        table.body .container {
                            padding: 0 !important;
                            width: 100% !important;
                        }

                        table.body .main {
                            border-left-width: 0 !important;
                            border-radius: 0 !important;
                            border-right-width: 0 !important;
                        }

                        table.body .btn table {
                            width: 100% !important;
                        }

                        table.body .btn a {
                            width: 100% !important;
                        }

                        table.body .img-responsive {
                            height: auto !important;
                            max-width: 100% !important;
                            width: auto !important;
                        }
                    }
                    @media all {
                        .ExternalClass {
                            width: 100%;
                        }

                        .ExternalClass,
                        .ExternalClass p,
                        .ExternalClass span,
                        .ExternalClass font,
                        .ExternalClass td,
                        .ExternalClass div {
                            line-height: 100%;
                        }

                        .apple-link a {
                            color: inherit !important;
                            font-family: inherit !important;
                            font-size: inherit !important;
                            font-weight: inherit !important;
                            line-height: inherit !important;
                            text-decoration: none !important;
                        }
                        #MessageViewBody a {
                        color: inherit;
                        text-decoration: none;
                        font-size: inherit;
                        font-family: inherit;
                        font-weight: inherit;
                        line-height: inherit;
                    }

                    .btn-primary table td:hover {
                        background-color: #34495e !important;
                    }

                    .btn-primary a:hover {
                        background-color: #34495e !important;
                        border-color: #34495e !important;
                    }
                }
                </style>
                </head>
                <body style="background-color: #f6f6f6; font-family: sans-serif; -webkit-font-smoothing: antialiased; font-size: 14px; line-height: 1.4; margin: 0; padding: 0; -ms-text-size-adjust: 100%; -webkit-text-size-adjust: 100%;">
                <span class="preheader" style="color: transparent; display: none; height: 0; max-height: 0; max-width: 0; opacity: 0; overflow: hidden; mso-hide: all; visibility: hidden; width: 0;">Pemberitahuan Penting!</span>
                <table role="presentation" border="0" cellpadding="0" cellspacing="0" class="body" style="border-collapse: separate; mso-table-lspace: 0pt; mso-table-rspace: 0pt; background-color: #f6f6f6; width: 100%;" width="100%" bgcolor="#f6f6f6">
                <tr>
                <td style="font-family: sans-serif; font-size: 14px; vertical-align: top;" valign="top">&nbsp;</td>
                <td class="container" style="font-family: sans-serif; font-size: 14px; vertical-align: top; display: block; max-width: 580px; padding: 10px; width: 580px; margin: 0 auto;" width="580" valign="top">
                <div class="content" style="box-sizing: border-box; display: block; margin: 0 auto; max-width: 580px; padding: 10px;">

                <!-- START CENTERED WHITE CONTAINER -->
                <table role="presentation" class="main" style="border-collapse: separate; mso-table-lspace: 0pt; mso-table-rspace: 0pt; background: #ffffff; border-radius: 3px; width: 100%;" width="100%">

                <!-- START MAIN CONTENT AREA -->
                <tr>
                <td class="wrapper" style="font-family: sans-serif; font-size: 14px; vertical-align: top; box-sizing: border-box; padding: 20px;" valign="top">
                <table role="presentation" border="0" cellpadding="0" cellspacing="0" style="border-collapse: separate; mso-table-lspace: 0pt; mso-table-rspace: 0pt; width: 100%;" width="100%">
                <tr>
                <td style="font-family: sans-serif; font-size: 14px; vertical-align: top;" valign="top">
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;">Salam Sehat !</p>
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;">Berikut ini adalah informasi penting mengenai username dan password Anda untuk login ke aplikasi sihalo.sardjito.co.id</p>
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;">Username : ' . $user['mus_username'] . '</p>
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;">Password : ' . $password . '</p>
                </td>
                </tr>
                </tbody>
                </table>
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;">Pastikan Anda menjaga kerahasiaan informasi ini dan tidak memberikannya kepada pihak lain. Kami sarankan untuk mengubah password secara berkala demi keamanan akun Anda.</p>
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;">Jika Anda mengalami masalah dalam mengakses atau menggunakan aplikasi, jangan ragu untuk menghubungi Tim dukungan kami di Instalasi Sistem Informasi Management Rumah Sakit (Email: it@sardjito.co.id ), RSUP Dr. Sardjito Yogyakarta.</p>
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;"> Terima kasih telah menggunakan aplikasi sihalo.sardjito.co.id</p>
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;">  Semoga Anda mendapatkan pengalaman yang menyenangkan dan sukses dalam menggunakan aplikasi kami!</p>
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;"> Hormat Kami, </p>
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;"> Team Sihalo :)</p>
                </td>
                </tr>
                </table>
                </td>
                </tr>

                <!-- END MAIN CONTENT AREA -->
                </table>
                <!-- END CENTERED WHITE CONTAINER -->

                <!-- START FOOTER -->
                <div class="footer" style="clear: both; margin-top: 10px; text-align: center; width: 100%;">
                <table role="presentation" border="0" cellpadding="0" cellspacing="0" style="border-collapse: separate; mso-table-lspace: 0pt; mso-table-rspace: 0pt; width: 100%;" width="100%">
                <tr>
                <td class="content-block" style="font-family: sans-serif; vertical-align: top; padding-bottom: 10px; padding-top: 10px; color: #999999; font-size: 12px; text-align: center;" valign="top" align="center">
                <span class="apple-link" style="color: #999999; font-size: 12px; text-align: center;">RSUP Dr. Sardjito</span>
                </td>
                </tr>
                <tr>
                <td class="content-block powered-by" style="font-family: sans-serif; vertical-align: top; padding-bottom: 10px; padding-top: 10px; color: #999999; font-size: 12px; text-align: center;" valign="top" align="center">
                Powered by <a href="http://htmlemail.io" style="color: #999999; font-size: 12px; text-align: center; text-decoration: none;">HTMLemail</a>.
                </td>
                </tr>
                </table>
                </div>
                <!-- END FOOTER -->

                </div>
                </td>
                <td style="font-family: sans-serif; font-size: 14px; vertical-align: top;" valign="top">&nbsp;</td>
                </tr>
                </table>
                </body>
                </html>';
                    $post['is_html'] = '1';
                    $post['source'] = 'development';
                    $post['reply_to'] = 'nanda@sardjito.co.id';
                    $post['to'] = $user['mus_username'].', zeze.vbnet@gmail.com';

                    curl_setopt_array($curl, array(
                        CURLOPT_URL => 'https://api.sardjito.co.id/email/send_email',
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_ENCODING => '',
                        CURLOPT_MAXREDIRS => 10,
                        CURLOPT_TIMEOUT => 0,
                        CURLOPT_FOLLOWLOCATION => true,
                        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                        CURLOPT_CUSTOMREQUEST => 'POST',
                        CURLOPT_POSTFIELDS => $post,
                        CURLOPT_HTTPHEADER => array(
                            'S-Api-Key: g4cs8ko0ogwo40cs848sgo4wck0k4c4g8ww4c0cc',
                            'S-Token: eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJhcGlfa2V5IjoiZzRjczhrbzBvZ3dvNDBjczg0OHNnbzR3Y2swazRjNGc4d3c0YzBjYyIsInRpbWVzdGFtcCI6MTY5OTkyMTkzMH0.vgKByBETugZGwkCDE_jVuk8XhvOOXcHPZhud50Y6TxY'
                        ),
                    ));

                    $response = curl_exec($curl);
                    $json = json_decode($response);
                    $this->model_user->ubahPassword($data);
                    if ($json->data->status == 'success') {
                        $this->session->set_flashdata('msg_caption', 'Password Baru Berhasil Dibuat');
                    }
                } else {
                    $this->session->set_flashdata('msg_caption', 'Kegagalan Di Sistem, Hubungi Yang Bersangkutan');
                }
            
            if ($this->session->userdata('mus_grup') == 1) {
                redirect('user');
            } else {
                redirect('tampilan_utama');
            }
        } else {
            redirect('tampilan_utama');
        }
    }

    public function kirimUlang() {
        if ($this->session->userdata('mus_grup') == 1) {
            $id_user = $this->uri->segment(3);
            $this->db = $this->load->database('shk', TRUE);
            $user = $this->db->get_where('mst_user_shk', array('mus_id' => $id_user))->row_array();
            $msg = '';
                if ($user['mus_username']) {
                    $curl = curl_init();
                    $post['subject'] = ' Anda sudah terdaftar di Sistem Informasi Hasil Laboratorium RSUP Dr. Sardjito Yogyakarta';
                    $post['bcc'] = 'yuridibp@gmail.com';
                    $post['content'] = '
                    <!doctype html>
                    <html>
                    <head>
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
                    <title> Anda sudah terdaftar di Sistem Informasi Hasil Laboratorium RSUP Dr. Sardjito Yogyakartal</title>
                    <style>
                    @media only screen and (max-width: 620px) {
                        table.body h1 {
                            font-size: 28px !important;
                            margin-bottom: 10px !important;
                        }

                        table.body p,
                        table.body ul,
                        table.body ol,
                        table.body td,
                        table.body span,
                        table.body a {
                            font-size: 16px !important;
                        }

                        table.body .wrapper,
                        table.body .article {
                            padding: 10px !important;
                        }

                        table.body .content {
                            padding: 0 !important;
                        }

                        table.body .container {
                            padding: 0 !important;
                            width: 100% !important;
                        }

                        table.body .main {
                            border-left-width: 0 !important;
                            border-radius: 0 !important;
                            border-right-width: 0 !important;
                        }

                        table.body .btn table {
                            width: 100% !important;
                        }

                        table.body .btn a {
                            width: 100% !important;
                        }

                        table.body .img-responsive {
                            height: auto !important;
                            max-width: 100% !important;
                            width: auto !important;
                        }
                    }
                    @media all {
                        .ExternalClass {
                            width: 100%;
                        }

                        .ExternalClass,
                        .ExternalClass p,
                        .ExternalClass span,
                        .ExternalClass font,
                        .ExternalClass td,
                        .ExternalClass div {
                            line-height: 100%;
                        }

                        .apple-link a {
                            color: inherit !important;
                            font-family: inherit !important;
                            font-size: inherit !important;
                            font-weight: inherit !important;
                            line-height: inherit !important;
                            text-decoration: none !important;
                        }
                        #MessageViewBody a {
                        color: inherit;
                        text-decoration: none;
                        font-size: inherit;
                        font-family: inherit;
                        font-weight: inherit;
                        line-height: inherit;
                    }

                    .btn-primary table td:hover {
                        background-color: #34495e !important;
                    }

                    .btn-primary a:hover {
                        background-color: #34495e !important;
                        border-color: #34495e !important;
                    }
                }
                </style>
                </head>
                <body style="background-color: #f6f6f6; font-family: sans-serif; -webkit-font-smoothing: antialiased; font-size: 14px; line-height: 1.4; margin: 0; padding: 0; -ms-text-size-adjust: 100%; -webkit-text-size-adjust: 100%;">
                <span class="preheader" style="color: transparent; display: none; height: 0; max-height: 0; max-width: 0; opacity: 0; overflow: hidden; mso-hide: all; visibility: hidden; width: 0;">Pemberitahuan Penting!</span>
                <table role="presentation" border="0" cellpadding="0" cellspacing="0" class="body" style="border-collapse: separate; mso-table-lspace: 0pt; mso-table-rspace: 0pt; background-color: #f6f6f6; width: 100%;" width="100%" bgcolor="#f6f6f6">
                <tr>
                <td style="font-family: sans-serif; font-size: 14px; vertical-align: top;" valign="top">&nbsp;</td>
                <td class="container" style="font-family: sans-serif; font-size: 14px; vertical-align: top; display: block; max-width: 580px; padding: 10px; width: 580px; margin: 0 auto;" width="580" valign="top">
                <div class="content" style="box-sizing: border-box; display: block; margin: 0 auto; max-width: 580px; padding: 10px;">

                <!-- START CENTERED WHITE CONTAINER -->
                <table role="presentation" class="main" style="border-collapse: separate; mso-table-lspace: 0pt; mso-table-rspace: 0pt; background: #ffffff; border-radius: 3px; width: 100%;" width="100%">

                <!-- START MAIN CONTENT AREA -->
                <tr>
                <td class="wrapper" style="font-family: sans-serif; font-size: 14px; vertical-align: top; box-sizing: border-box; padding: 20px;" valign="top">
                <table role="presentation" border="0" cellpadding="0" cellspacing="0" style="border-collapse: separate; mso-table-lspace: 0pt; mso-table-rspace: 0pt; width: 100%;" width="100%">
                <tr>
                <td style="font-family: sans-serif; font-size: 14px; vertical-align: top;" valign="top">
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;">Salam Sehat !</p>
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;">Berikut ini adalah informasi penting mengenai username dan password Anda untuk login ke aplikasi sihalo.sardjito.co.id</p>
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;">Username : ' . $user['mus_username'] . '</p>
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;">Password : ' . $user['mu_ip_login'] . '</p>
                </td>
                </tr>
                </tbody>
                </table>
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;">Pastikan Anda menjaga kerahasiaan informasi ini dan tidak memberikannya kepada pihak lain. Kami sarankan untuk mengubah password secara berkala demi keamanan akun Anda.</p>
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;">Jika Anda mengalami masalah dalam mengakses atau menggunakan aplikasi, jangan ragu untuk menghubungi Tim dukungan kami di Instalasi Sistem Informasi Management Rumah Sakit (Email: it@sardjito.co.id ), RSUP Dr. Sardjito Yogyakarta.</p>
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;"> Terima kasih telah menggunakan aplikasi sihalo.sardjito.co.id</p>
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;">  Semoga Anda mendapatkan pengalaman yang menyenangkan dan sukses dalam menggunakan aplikasi kami!</p>
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;"> Hormat Kami, </p>
                <p style="font-family: sans-serif; font-size: 14px; font-weight: normal; margin: 0; margin-bottom: 15px;"> Team Sihalo :)</p>
                </td>
                </tr>
                </table>
                </td>
                </tr>

                <!-- END MAIN CONTENT AREA -->
                </table>
                <!-- END CENTERED WHITE CONTAINER -->

                <!-- START FOOTER -->
                <div class="footer" style="clear: both; margin-top: 10px; text-align: center; width: 100%;">
                <table role="presentation" border="0" cellpadding="0" cellspacing="0" style="border-collapse: separate; mso-table-lspace: 0pt; mso-table-rspace: 0pt; width: 100%;" width="100%">
                <tr>
                <td class="content-block" style="font-family: sans-serif; vertical-align: top; padding-bottom: 10px; padding-top: 10px; color: #999999; font-size: 12px; text-align: center;" valign="top" align="center">
                <span class="apple-link" style="color: #999999; font-size: 12px; text-align: center;">RSUP Dr. Sardjito</span>
                </td>
                </tr>
                <tr>
                <td class="content-block powered-by" style="font-family: sans-serif; vertical-align: top; padding-bottom: 10px; padding-top: 10px; color: #999999; font-size: 12px; text-align: center;" valign="top" align="center">
                Powered by <a href="http://htmlemail.io" style="color: #999999; font-size: 12px; text-align: center; text-decoration: none;">HTMLemail</a>.
                </td>
                </tr>
                </table>
                </div>
                <!-- END FOOTER -->

                </div>
                </td>
                <td style="font-family: sans-serif; font-size: 14px; vertical-align: top;" valign="top">&nbsp;</td>
                </tr>
                </table>
                </body>
                </html>';
                    $post['is_html'] = '1';
                    $post['source'] = 'development';
                    $post['reply_to'] = 'nanda@sardjito.co.id';
                    $post['to'] = $user['mus_username'].', zeze.vbnet@gmail.com';

                    curl_setopt_array($curl, array(
                        CURLOPT_URL => 'https://api.sardjito.co.id/email/send_email',
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_ENCODING => '',
                        CURLOPT_MAXREDIRS => 10,
                        CURLOPT_TIMEOUT => 0,
                        CURLOPT_FOLLOWLOCATION => true,
                        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                        CURLOPT_CUSTOMREQUEST => 'POST',
                        CURLOPT_POSTFIELDS => $post,
                        CURLOPT_HTTPHEADER => array(
                            'S-Api-Key: g4cs8ko0ogwo40cs848sgo4wck0k4c4g8ww4c0cc',
                            'S-Token: eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJhcGlfa2V5IjoiZzRjczhrbzBvZ3dvNDBjczg0OHNnbzR3Y2swazRjNGc4d3c0YzBjYyIsInRpbWVzdGFtcCI6MTY5OTkyMTkzMH0.vgKByBETugZGwkCDE_jVuk8XhvOOXcHPZhud50Y6TxY'
                        ),
                    ));

                    $response = curl_exec($curl);
                    $json = json_decode($response);
                    if ($json->data->status == 'success') {
                        $this->session->set_flashdata('msg_caption', 'Password Berhasil Dikirim Ulang');
                    }
                } else {
                    $this->session->set_flashdata('msg_caption', 'Kegagalan Di Sistem, Hubungi Yang Bersangkutan');
                }            
            if ($this->session->userdata('mus_grup') == 1) {
                redirect('user');
            } else {
                redirect('tampilan_utama');
            }
        } else {
            redirect('tampilan_utama');
        }
    }

    function get_user_id() {
        $this->db = $this->load->database('shk', TRUE);
        $username = $this->session->userdata('mus_username');
        $query = $this->db->query("
            SELECT
                hex(mus.mus_id) id
            FROM mst_user_shk mus
            WHERE mus.mus_username = '$username'
        ");
        $result = $query->row_array();
        return $result['id'];
    }

    function getMaxNumber($params) {
        $this->db = $this->load->database('shk', TRUE);
        $username = $this->session->userdata('mus_username');
        $query = $this->db->query("
            SELECT 
            CASE WHEN max(tols_no_dbs) IS NULL THEN '2306090001' ELSE max(tols_no_dbs) END AS NUMBER
            FROM trans_order_lab_shk WHERE tols_no_dbs LIKE '%" . $params . "%'
            ");
        $result = $query->row_array();
        return $result['NUMBER'] + 1;
    }

    public function testWa(){
        if ($this->session->userdata('mus_grup') == 1) {
            $id_user = $this->uri->segment(3);
            $this->db = $this->load->database('shk', TRUE);
            $user = $this->model_user->getDataUserId($id_user)[0];
            if($user){
                $noHp = str_replace('-','',$user['notelpFaskes']);
                $noHp2 = str_replace('-','',$user['notelpDinke']);
                $password = $user['password'];
                $username = $user['username'];
                $kirimPertama = $this->kirimWA($username,$password,$noHp);
                if ($kirimPertama) {
                    $kirimKedua = $this->kirimWA($username,$password,$noHp2);
                    if ($kirimKedua) {
                        $this->session->set_flashdata('msg_caption', 'Password Berhasil Dikirim Ulang');
                    } else {
                        $this->session->set_flashdata('msg_caption', 'Kegagalan Di Sistem Untuk Mengirim WA Ke Dinkes, Hubungi Yang Bersangkutan');
                    }
                } else {
                    $this->session->set_flashdata('msg_caption', 'Kegagalan Di Sistem, Hubungi Yang Bersangkutan');
                }
                redirect('user');
            }
        }
    }

    public function kirimWA($username='',$password='',$noHp=''){
        if ($this->session->userdata('mus_grup') == 1) {
            $this->load->library('Rest');
            $param['isi_pesan'] = 'Salam Sehat !

            Berikut ini adalah informasi penting mengenai username dan password Anda untuk login ke aplikasi sihalo.sardjito.co.id

            Username : '.$username.'

            Password : '.$password.'

            Pastikan Anda menjaga kerahasiaan informasi ini dan tidak memberikannya kepada pihak lain. Kami sarankan untuk mengubah password secara berkala demi keamanan akun Anda.

            Jika Anda mengalami masalah dalam mengakses atau menggunakan aplikasi, jangan ragu untuk menghubungi Tim dukungan kami di Instalasi Sistem Informasi Management Rumah Sakit (Email: it@sardjito.co.id ), RSUP Dr. Sardjito Yogyakarta.

            Terima kasih telah menggunakan aplikasi sihalo.sardjito.co.id

            Semoga Anda mendapatkan pengalaman yang menyenangkan dan sukses dalam menggunakan aplikasi kami!

            Hormat Kami,

            Team Sihalo :)';
            $param['url_file'] = '';
            $param['nama_aplikasi'] = 'Sihalo';
            $param['server_wa'] = '2';
            $param['no_hp'] = $noHp;

            $result = array();
            $url = SIMRS_DOMAIN . "api/Wa/send";
            Requests::register_autoloader();
            $headers = wsHeaders();
            $data = Requests::post($url, $headers, $param);
            $json = json_decode($data->body);
            if ($json->data->status == '1') {
                return true;
            } else {
                return false;
            }
        } else {
            redirect('tampilan_utama');
        }
    }
}
?>


