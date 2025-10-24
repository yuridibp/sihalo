<?php
if (!defined('BASEPATH')) exit('No direct script access allowed');

class Grafik extends MY_Controller {

    function __construct() {
        parent::__construct();
        $this->load->library('ssp');
        $this->load->model('model_grafik');
        $this->load->model('model_pemeriksaan');
        $this->load->model('model_pemeriksaan_dinkes');
        $this->load->model('model_user');
    }

    function index() {
        $username = (string)$this->session->userdata('mus_username');
        $data['dataUser'] = $this->model_user->getDataUser($username);
        $data['faskes'] = $this->model_pemeriksaan->getFaskes();
        $data['child'] = $this->get_child2();
        $data['edukasi'] = $this->get_all_edukasi_pdf();
        $this->template->load('template', 'grafik/view', $data);
    }

    /**
     * Helper: safe integer cast and whitelist validation
     */
    private function safe_int($v, $default = 0) {
        if (is_numeric($v)) return (int)$v;
        return $default;
    }

    private function safe_string($s) {
        if ($s === null) return '';
        return trim($this->security->xss_clean((string)$s));
    }

    /**
     * Common: validate tipe param allowed
     */
    private function allowed_tipe($t) {
        $allowed = ['hari','bulan','pekan','tahun'];
        return in_array($t, $allowed) ? $t : 'hari';
    }

    public function jumlahMengirim() {
        // Ambil input POST secara aman
        $post = $this->input->post(NULL, TRUE); // xss_clean = TRUE
        $post['tipe'] = isset($post['tipe']) ? $this->allowed_tipe($post['tipe']) : 'hari';

        // gunakan model dengan parameter yang telah disanitasi
        $result = ($post['tipe'] === 'pekan') ? $this->model_grafik->jumlahMengirimPekan($post) : $this->model_grafik->jumlahMengirim($post);

        $series = $kategori = [];
        if (!empty($result) && is_array($result)) {
            foreach ($result as $row) {
                // pastikan jumlah integer dan tanggal string aman
                $jumlah = $this->safe_int(@$row['jumlah'], 0);
                $tanggal = $this->safe_string(@$row['tanggal']);
                $series[] = $jumlah;
                $kategori[] = $tanggal;
            }
        }

        $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode(['series' => $series, 'categories' => $kategori, 'judul' => 'XNXX']));
    }

    public function jumlahHasil() {
        $post = $this->input->post(NULL, TRUE);
        $post['tipe'] = isset($post['tipe']) ? $this->allowed_tipe($post['tipe']) : 'hari';
        $result = ($post['tipe'] === 'pekan') ? $this->model_grafik->jumlahHasilPekan($post) : $this->model_grafik->jumlahHasil($post);

        $series = $kategori = [];
        if (!empty($result) && is_array($result)) {
            foreach ($result as $row) {
                $jumlah = $this->safe_int(@$row['jumlah'], 0);
                $tanggal = $this->safe_string(@$row['tanggal']);
                $series[] = $jumlah;
                $kategori[] = $tanggal;
            }
        }

        $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode(['series' => $series, 'categories' => $kategori, 'judul' => 'XNXX']));
    }

    public function pieKontribusi() {
        // hanya terima parameter tahunBulan sebagai string (mis: 2025-08)
        $tahunBulan = $this->safe_string($this->input->post('tahunBulan', TRUE));
        $result = $this->model_grafik->pieKontribusi($tahunBulan);

        $series = [];
        if (!empty($result) && is_array($result)) {
            foreach ($result as $row) {
                $name = $this->safe_string(@$row['name']);
                $y = $this->safe_int(@$row['y'], 0);
                $series[] = ['name' => $name, 'y' => $y];
            }
        }

        $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode(['series' => $series]));
    }

    public function byStatus() {
        $post = $this->input->post(NULL, TRUE);
        $post['tipe'] = isset($post['tipe']) ? $this->allowed_tipe($post['tipe']) : 'hari';

        $result = ($post['tipe'] === 'pekan') ? $this->model_grafik->byStatusPekan($post) : $this->model_grafik->byStatus($post);

        // prepare categories and series safely
        $categories = [];
        $map = []; // map tanggal => ['Accepted'=>n,'On Process'=>n, 'Rejected'=>n]

        if (!empty($result) && is_array($result)) {
            foreach ($result as $row) {
                $tanggal = $this->safe_string(@$row['tanggal']);
                $status = $this->safe_string(@$row['status_order']);
                $jumlah = $this->safe_int(@$row['jumlah'], 0);

                if ($tanggal === '') continue;

                if (!isset($map[$tanggal])) {
                    $map[$tanggal] = ['Accepted' => 0, 'On Process' => 0, 'Rejected' => 0];
                    $categories[] = $tanggal;
                }

                // normalisasi status
                if (stripos($status, 'accept') !== false || strtolower($status) === 'accepted') {
                    $map[$tanggal]['Accepted'] += $jumlah;
                } elseif (stripos($status, 'process') !== false || strtolower($status) === 'on process') {
                    $map[$tanggal]['On Process'] += $jumlah;
                } elseif (stripos($status, 'reject') !== false || strtolower($status) === 'rejected') {
                    $map[$tanggal]['Rejected'] += $jumlah;
                } else {
                    // jika ada status lain, bisa diabaikan atau dicatat terpisah
                }
            }
        }

        // bangun series dari map (preserve order categories)
        $accept = $onProgress = $reject = [];
        foreach ($categories as $cat) {
            $accept[] = (int)$map[$cat]['Accepted'];
            $onProgress[] = (int)$map[$cat]['On Process'];
            $reject[] = (int)$map[$cat]['Rejected'];
        }

        $res = [
            ['name' => 'Accept', 'data' => $accept],
            ['name' => 'On Progress', 'data' => $onProgress],
            ['name' => 'Rejected', 'data' => $reject]
        ];

        $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode(['series' => $res, 'categories' => $categories, 'title' => 'XNXX']));
    }

    /**
     * get_child2: kembalikan HTML-safe option tags
     * - gunakan html_escape untuk semua output yang disisipkan di HTML
     */
    function get_child2() {
        $username = $this->safe_string($this->session->userdata('mus_username'));
        $kodeParent = $this->safe_string($this->session->userdata('mst_faskes_per_shk_mfps_kode'));
        $dataChild = $this->model_pemeriksaan_dinkes->child($kodeParent);
        $dataUser = $this->model_user->getDataUser($username);

        // Bangun option, escape semua atribut
        $optionChild = '<option value="">' . html_escape('- SEMUA FASKES -') . '</option>';

        if ($username !== 'admin' && !empty($kodeParent) && !empty($dataUser[0])) {
            $val = html_escape($kodeParent);
            $alamat = html_escape(@$dataUser[0]['mfps_alamat_surat']);
            $nama = html_escape(@$dataUser[0]['mfps_nama']);
            $optionChild .= '<option value="' . $val . '" data-alamat="' . $alamat . '" data-nama="' . $nama . '">' . $nama . '</option>';
        }

        if (!empty($dataChild) && is_array($dataChild)) {
            foreach ($dataChild as $child) {
                $kode = html_escape(@$child['kode']);
                $alamat = html_escape(@$child['alamat']);
                $kodeppk = isset($child['kodeppk']) ? html_escape($child['kodeppk']) : '';
                $nama2 = html_escape(@$child['nama2']);
                $label = html_escape(@$child['nama']);
                $optionChild .= '<option value="' . $kode . '" data-alamat="' . $alamat . '" data-kodeppk="' . $kodeppk . '" data-nama="' . $nama2 . '">' . $label . ' (' . $alamat . ')</option>';
            }
        }

        return $optionChild;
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


public function get_edukasi() {
    $get = $this->input->get();
    if (!empty($get['id'])) {
        $edukasi = $this->model_grafik->getAllEdukasiPdf($get['id']);
        if (!empty($edukasi['file'])) {
            $fileType = strtolower(pathinfo($edukasi['file'], PATHINFO_EXTENSION));
            $inputFileName = 'assets/files/edukasi/' . $edukasi['file'];

            if (file_exists($inputFileName)) {
                $content = file_get_contents($inputFileName);
                if ($content) {
                    ob_clean();

                    // Tentukan header berdasarkan jenis file
                    switch ($fileType) {
                        case 'pdf':
                            header('Content-Type: application/pdf');
                            break;
                        case 'png':
                            header('Content-Type: image/png');
                            break;
                        case 'jpg':
                        case 'jpeg':
                            header('Content-Type: image/jpeg');
                            break;
                        case 'gif':
                            header('Content-Type: image/gif');
                            break;
                        case 'mp4':
                            header('Content-Type: video/mp4');
                            break;
                        default:
                            echo 'Format file tidak didukung.';
                            exit;
                    }

                    header('Content-Length: ' . strlen($content));
                    header('Content-Disposition: inline; filename="' . $edukasi['nama'] . '"');
                    header('Cache-Control: private, max-age=0, must-revalidate');
                    header('Pragma: public');
                    ini_set('zlib.output_compression', '0');
                    
                    die($content);
                } else {
                    echo 'File tidak dapat dimuat.';
                }
            } else {
                echo 'File tidak ditemukan.';
            }
        } else {
            echo 'File tidak ditemukan.';
        }
    } else {
        echo 'Parameter tidak valid.';
    }
}

}
