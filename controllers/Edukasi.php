<?php

if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Edukasi extends MY_Controller {

    function __construct() {
        parent::__construct();
        $this->load->library('ssp');
        $this->load->model('model_grafik');
    }

    function index() {
        $data['edukasi'] = $this->get_all_edukasi_pdf();
        $this->template->load('template', 'edukasi/view', $data);
    }

function get_all_edukasi_pdf() {
    $html = '';
    $list_edukasi = $this->model_grafik->getAllEdukasiPdf();

    if (!empty($list_edukasi)) {
        $pdfHtml = ''; // Untuk PDF
        $videoHtml = ''; // Untuk Video

        foreach ($list_edukasi as $value) {
            $fileType = strtolower(pathinfo($value['file'], PATHINFO_EXTENSION));
            $filePath = 'assets/files/edukasi/' . $value['file'];
            $thumbnail = 'assets/files/edukasi/thumbnails/' . pathinfo($value['file'], PATHINFO_FILENAME) . '.jpg';

            if ($fileType == 'mp4') {
                // Jika file adalah MP4, tambahkan ke bagian video
                $videoHtml .= '<div style="display: inline-block; text-align: center; margin: 10px;">
                                <video width="160" height="210" controls poster="' . $thumbnail . '" style="border-style: groove;">
                                    <source src="' . $filePath . '" type="video/mp4">
                                    Browser Anda tidak mendukung tag video.
                                </video>
                                <div><span>' . $value['nama'] . '</span></div>
                               </div>';
            } elseif ($fileType == 'pdf') {
                // Jika file adalah PDF, tambahkan ke bagian PDF
                $pdfHtml .= '<div style="display: inline-block; text-align: center; margin: 10px;">
                                <div>
                                    <canvas id="edukasi' . $value['kode'] . '" class="edukasi" title="' . $value['nama'] . '" 
                                    data-kode="' . $value['kode'] . '" height="210" width="160" style="border-style: groove;">
                                    </canvas>
                                </div>
                                <div><span>' . $value['nama'] . '</span></div>
                             </div>';
            }
        }

        // Susun HTML hanya jika ada kontennya
        $html .= '<div class="col-xs-12"><div class="box box-primary">';

        if (!empty($pdfHtml)) {
            $html .= '
            <div class="box-header with-border">
                <h3 class="box-title">Informasi & Edukasi (PDF)</h3>
            </div>
            <div class="box-body">
                <div class="scroll-container">' . $pdfHtml . '</div>
            </div>';
        }

        if (!empty($videoHtml)) {
            $html .= '
            <div class="box-header with-border">
                <h3 class="box-title">Informasi & Edukasi (Video)</h3>
            </div>
            <div class="box-body">
                <div class="scroll-container">' . $videoHtml . '</div>
            </div>';
        }

        $html .= '</div></div>';
    }

    return $html;
}
}
