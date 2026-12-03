<?php

namespace Eksemplar\Controllers;

/**
 * EksemplarFormController
 *
 * Menangani create dan edit eksemplar.
 */
class EksemplarFormController extends \Base\Controllers\BaseController
{
    use EksemplarBase;

    function __construct()
    {
        $this->initEksemplarBase();
    }

    // ----------------------------------------------------------------
    // CREATE
    // ----------------------------------------------------------------

    public function create()
    {
        $this->data['title'] = 'Tambah Eksemplar';

        $NomorInduk = $this->db->table('settingparameters')->where('Name', 'NomorInduk')->get()->getRow()->Value ?: "Otomatis";

        $this->data['NomorInduk'] = ($NomorInduk == "Manual") ? "True" : "False";
        $this->data['barcodeUsesItemId'] = $this->getNumberSource('FormatNomorBarcode') === 'Item ID';
        $this->data['rfidUsesItemId'] = $this->getNumberSource('FormatNomorRFID') === 'Item ID';

        $this->validation->setRules([
            'Catalog_id'          => ['label' => 'Judul Katalog',       'rules' => 'required'],
            'ISDRM'               => ['label' => 'Jenis DRM',             'rules' => 'required|in_list[0,1]'],
            'Location_Library_id' => ['label' => 'Lokasi Perpustakaan', 'rules' => 'required'],
            'Location_id'         => ['label' => 'Lokasi Ruang',        'rules' => 'required'],
            'Source_id'           => ['label' => 'Sumber Pengadaan',    'rules' => 'required'],
            'Partner_id'          => ['label' => 'Nama Sumber',         'rules' => 'required'],
            'Media_id'            => ['label' => 'Bentuk Fisik',        'rules' => 'required'],
            'Category_id'         => ['label' => 'Kategori Koleksi',    'rules' => 'required'],
            'TanggalPengadaan'    => ['label' => 'Tanggal Pengadaan',   'rules' => 'required'],
            'JumlahEksemplar'     => ['label' => 'Jumlah Eksemplar',    'rules' => 'required|is_natural_no_zero'],
        ]);

        if ($this->request->getPost()) {
            if ($this->validation->withRequest($this->request)->run()) {
                helper('form');
                $post     = $this->request->getPost();
                $redirect = isset($post['redirect']) ? $post['redirect'] : '';

                $total       = $post['JumlahEksemplar'];
                $Catalog_id  = isset($post['Catalog_id']) ? $post['Catalog_id'] : null;

                if (empty($Catalog_id)) {
                    $this->session->setFlashdata('swal_icon',  'warning');
                    $this->session->setFlashdata('swal_title', 'Peringatan');
                    $this->session->setFlashdata('swal_text',  'Judul Katalog tidak boleh kosong');
                    return redirect()->back()->withInput();
                }

                $catalogRow   = $this->db->table('catalogs')
                                         ->where('ID', $Catalog_id)
                                         ->get()->getRow();
                $worksheet_id = (!empty($catalogRow) && isset($catalogRow->Worksheet_id)) ? $catalogRow->Worksheet_id : '';

                $barcodeSource = $this->getNumberSource('FormatNomorBarcode');
                $rfidSource    = $this->getNumberSource('FormatNomorRFID');

                $lockName = 'collections_numbering_' . substr(sha1($this->db->getDatabase()), 0, 16);
                $lockAcquired = false;

                try {
                    $lock = $this->db->query('SELECT GET_LOCK(?, 30) AS acquired', [$lockName])->getRow();
                    if ((int) ($lock->acquired ?? 0) !== 1) {
                        throw new \RuntimeException('Penomoran koleksi sedang digunakan. Silakan coba lagi.');
                    }
                    $lockAcquired = true;

                    for ($attempt = 1; $attempt <= 3; $attempt++) {
                        if (!$this->db->transBegin()) {
                            throw new \RuntimeException('Transaksi penambahan eksemplar gagal dimulai.');
                        }

                        try {
                            for ($i = 1; $i <= $total; $i++) {
                                $manualBarcode = '';
                                $manualRfid    = '';
                                if ($NomorInduk == "Manual") {
                                    $idx     = $i - 1;
                                    $noInduk = isset($post['NoInduk' . $idx]) ? $post['NoInduk' . $idx] : '';
                                    // Barcode/RFID manual; kosong = ikut logika otomatis di bawah
                                    $manualBarcode = trim((string) ($post['NomorBarcode' . $idx] ?? ''));
                                    $manualRfid    = trim((string) ($post['RFID' . $idx] ?? ''));
                                } else {
                                    $collectionData = [
                                        'worksheet_id' => $worksheet_id,
                                        'category_id'  => isset($post['Category_id']) ? $post['Category_id'] : null,
                                        'media_id'     => isset($post['Media_id']) ? $post['Media_id'] : null,
                                        'source_id'    => isset($post['Source_id']) ? $post['Source_id'] : null,
                                        'partner_id'   => isset($post['Partner_id']) ? $post['Partner_id'] : null,
                                    ];
                                    $noInduk = $this->generateNomorBarcode($collectionData, 1);
                                }

                                $save = [
                                    'Catalog_id'          => $post['Catalog_id'],
                                    'ISDRM'               => $post['ISDRM'],
                                    'Location_Library_id' => $post['Location_Library_id'],
                                    'Location_id'         => $post['Location_id'],
                                    'NomorBarcode'        => 'pending-' . bin2hex(random_bytes(16)),
                                    'NoInduk'             => $noInduk,
                                    'RFID'                => null,
                                    'CallNumber'          => isset($post['CallNumber']) ? $post['CallNumber'] : '',
                                    'IsQUARANTINE'        => '0',
                                    'CreateBy'            => user_id(),
                                    'CreateDate'          => date("Y-m-d H:i:s"),
                                    'UpdateBy'            => user_id(),
                                    'UpdateDate'          => date("Y-m-d H:i:s"),
                                ];

                                if (!empty($post['TanggalPengadaan'])) $save['TanggalPengadaan'] = $post['TanggalPengadaan'];
                                if (!empty($post['Rule_id']))          $save['Rule_id']           = $post['Rule_id'];
                                if (!empty($post['Category_id']))      $save['Category_id']       = $post['Category_id'];
                                if (!empty($post['Currency']))         $save['Currency']          = $post['Currency'];
                                if (!empty($post['Media_id']))         $save['Media_id']          = $post['Media_id'];
                                if (!empty($post['Source_id']))        $save['Source_id']         = $post['Source_id'];
                                if (!empty($post['Status_id']))        $save['Status_id']         = $post['Status_id'];
                                if (!empty($post['Partner_id']))       $save['Partner_id']        = $post['Partner_id'];
                                if (!empty($post['Price']))            $save['Price']             = $post['Price'];
                                if (!empty($post['PriceType']))        $save['PriceType']         = $post['PriceType'];

                                if (!empty($post['EDISISERIAL']))                 $save['EDISISERIAL']                 = $post['EDISISERIAL'];
                                if (!empty($post['TANGGAL_TERBIT_EDISI_SERIAL'])) $save['TANGGAL_TERBIT_EDISI_SERIAL'] = $post['TANGGAL_TERBIT_EDISI_SERIAL'];

                                $save['ISOPAC'] = !empty($post['ISOPAC']) ? 1 : 0;

                                if (!$this->db->table('collections')->insert($save)) {
                                    $error = $this->db->error();
                                    throw new \RuntimeException($error['message'] ?: 'Gagal menyimpan eksemplar.', (int) $error['code']);
                                }

                                $itemId = $this->db->insertID();
                                $itemNumber = str_pad((string) $itemId, 11, '0', STR_PAD_LEFT);
                                $nomorBarcode = $manualBarcode !== '' ? $manualBarcode
                                    : (($barcodeSource === 'Item ID') ? $itemNumber : $noInduk);
                                $rfid = $manualRfid !== '' ? $manualRfid
                                    : (($rfidSource === 'Item ID') ? $itemNumber : $noInduk);

                                if (!$this->db->table('collections')->where('ID', $itemId)->update([
                                    'NomorBarcode' => $nomorBarcode,
                                    'RFID' => $rfid,
                                ])) {
                                    $error = $this->db->error();
                                    throw new \RuntimeException($error['message'] ?: 'Gagal menyimpan nomor barcode dan RFID.', (int) $error['code']);
                                }
                            }

                            if (!$this->db->transStatus() || !$this->db->transCommit()) {
                                throw new \RuntimeException('Transaksi penambahan eksemplar gagal.');
                            }
                            break;
                        } catch (\Throwable $e) {
                            $this->db->transRollback();
                            if ($NomorInduk === 'Manual' || $attempt === 3
                                || ((int) $e->getCode() !== 1062 && !str_contains($e->getMessage(), 'Duplicate entry'))) {
                                throw $e;
                            }
                            $this->db->resetTransStatus();
                        }
                    }

                    $this->session->setFlashdata('swal_icon', 'success');
                    $this->session->setFlashdata('swal_title', 'Berhasil');
                    $this->session->setFlashdata('swal_text', 'Eksemplar berhasil ditambah');

                    if ($this->request->getPost('IsRedirect') == 1) {
                        return !empty($redirect)
                            ? redirect()->to($redirect)
                            : redirect()->to('eksemplar');
                    }
                    return redirect()->back();
                } catch (\Throwable $e) {
                    $errorMessage = $e->getMessage();

                    if (str_contains($errorMessage, 'Duplicate entry')) {
                        preg_match("/Duplicate entry '(.+?)' for key/", $errorMessage, $m);
                        $dupValue = isset($m[1]) ? $m[1] : '';
                        $friendlyMsg = 'Nomor Barcode <strong>' . esc($dupValue) . '</strong> sudah terdaftar di sistem. Gunakan nomor barcode yang berbeda.';
                    } elseif (str_contains($errorMessage, 'Penomoran koleksi sedang digunakan')) {
                        $friendlyMsg = $errorMessage;
                    } else {
                        $friendlyMsg = 'Eksemplar gagal ditambah. Silakan coba lagi atau hubungi administrator.';
                    }

                    $this->session->setFlashdata('swal_icon', 'error');
                    $this->session->setFlashdata('swal_title', 'Gagal Menyimpan');
                    $this->session->setFlashdata('swal_html', $friendlyMsg);

                    log_message('error', '[Eksemplar Create DB Error] ' . $errorMessage);
                    return redirect()->back()->withInput();
                } finally {
                    if ($lockAcquired) {
                        $this->db->query('SELECT RELEASE_LOCK(?)', [$lockName]);
                    }
                }

            } else {
                $error_msg = '<ul>';
                foreach ($this->validation->getErrors() as $error) {
                    $error_msg .= '<li>' . esc($error) . '</li>';
                }
                $error_msg .= '</ul>';

                $this->session->setFlashdata('swal_icon',  'error');
                $this->session->setFlashdata('swal_title', 'Validasi Gagal');
                $this->session->setFlashdata('swal_html',  $error_msg);

                return redirect()->back()->withInput();
            }
        }

        $this->data['redirect'] = base_url('eksemplar/create');
        echo view('Eksemplar\Views\add', $this->data);
    }

    // ----------------------------------------------------------------
    // EDIT
    // ----------------------------------------------------------------

    public function edit($id)
    {
        $this->data['title'] = 'Ubah Eksemplar';
        $NomorInduk = $this->db->table('settingparameters')->where('Name', 'NomorInduk')->get()->getRow()->Value ?? 'Otomatis';
        $this->data['nomorIndukManual'] = $NomorInduk === 'Manual';
        $this->data['barcodeUsesItemId'] = $this->getNumberSource('FormatNomorBarcode') === 'Item ID';
        $this->data['rfidUsesItemId'] = $this->getNumberSource('FormatNomorRFID') === 'Item ID';

        $eksemplar = $this->eksemplarModel->find($id);
        $this->data['eksemplar'] = $eksemplar;

        if (!empty($eksemplar)) {
            $katalog = $this->katalogModel->find($eksemplar->Catalog_id);
            $this->data['katalog'] = $katalog;
        } else {
            $this->session->setFlashdata('swal_icon', 'error');
            $this->session->setFlashdata('swal_title', 'Tidak Ditemukan');
            $this->session->setFlashdata('swal_text', 'Data eksemplar tidak ditemukan');
            return redirect()->to('/eksemplar');
        }

        $this->data['CreateBy'] = get_username(isset($eksemplar->CreateBy) ? $eksemplar->CreateBy : 0);
        $this->data['UpdateBy'] = get_username(isset($eksemplar->UpdateBy) ? $eksemplar->UpdateBy : 0);

        $this->validation->setRules([
            'Catalog_id'          => ['label' => 'Judul Katalog',       'rules' => 'required'],
            'ISDRM'               => ['label' => 'Jenis DRM',             'rules' => 'required|in_list[0,1]'],
            'Location_Library_id' => ['label' => 'Lokasi Perpustakaan', 'rules' => 'required'],
            'Location_id'         => ['label' => 'Lokasi Ruang',        'rules' => 'required'],
            'Source_id'           => ['label' => 'Sumber Pengadaan',    'rules' => 'required'],
            'Partner_id'          => ['label' => 'Nama Sumber',         'rules' => 'required'],
            'Media_id'            => ['label' => 'Bentuk Fisik',        'rules' => 'required'],
            'Category_id'         => ['label' => 'Kategori Koleksi',    'rules' => 'required'],
            'TanggalPengadaan'    => ['label' => 'Tanggal Pengadaan',   'rules' => 'required'],
        ]);

        if ($this->request->getPost()) {
            if ($this->validation->withRequest($this->request)->run()) {
                helper('form');
                $post     = $this->request->getPost();
                $redirect = isset($post['redirect']) ? $post['redirect'] : '';

                $noInduk = isset($post['NoInduk0']) ? $post['NoInduk0'] : (isset($post['NoInduk']) ? $post['NoInduk'] : $eksemplar->NoInduk);
                $itemId = str_pad((string) $eksemplar->ID, 11, '0', STR_PAD_LEFT);
                // Barcode/RFID boleh diisi manual; kosong = dibuat ulang dari Item ID / No. Induk
                $manualBarcode = trim((string) ($post['NomorBarcode0'] ?? ''));
                $manualRfid    = trim((string) ($post['RFID0'] ?? ''));
                $nomorBarcode = $manualBarcode !== '' ? $manualBarcode : ($this->data['barcodeUsesItemId'] ? $itemId : $noInduk);
                $rfid = $manualRfid !== '' ? $manualRfid : ($this->data['rfidUsesItemId'] ? $itemId : $noInduk);

                $update = [
                    'Location_Library_id' => $post['Location_Library_id'],
                    'Location_id'         => $post['Location_id'],
                    'ISDRM'               => $post['ISDRM'],
                    'NomorBarcode'        => $nomorBarcode,
                    'NoInduk'             => $noInduk,
                    'RFID'                => $rfid,
                    'UpdateBy'            => user_id(),
                    'UpdateDate'          => date("Y-m-d H:i:s"),
                ];

                if (!empty($post['TanggalPengadaan'])) $update['TanggalPengadaan'] = $post['TanggalPengadaan'];
                if (!empty($post['Rule_id']))          $update['Rule_id']           = $post['Rule_id'];
                if (!empty($post['Category_id']))      $update['Category_id']       = $post['Category_id'];
                if (!empty($post['Currency']))         $update['Currency']          = $post['Currency'];
                if (!empty($post['Media_id']))         $update['Media_id']          = $post['Media_id'];
                if (!empty($post['Source_id']))        $update['Source_id']         = $post['Source_id'];
                if (!empty($post['Status_id']))        $update['Status_id']         = $post['Status_id'];
                if (!empty($post['Partner_id']))       $update['Partner_id']        = $post['Partner_id'];
                if (!empty($post['Price']))            $update['Price']             = $post['Price'];
                if (!empty($post['PriceType']))        $update['PriceType']         = $post['PriceType'];

                // Ganti katalog: Catalog_id dipilih lewat modal katalog
                $newCatalogId   = (int) ($post['Catalog_id'] ?? 0);
                $catalogChanged = $newCatalogId > 0 && $newCatalogId !== (int) $eksemplar->Catalog_id;
                if ($catalogChanged) {
                    $katalogBaru = $this->db->table('catalogs')->select('ID, IsQUARANTINE')
                        ->where('ID', $newCatalogId)->get()->getRow();
                    if (!$katalogBaru || (int) $katalogBaru->IsQUARANTINE === 1) {
                        $this->session->setFlashdata('swal_icon', 'error');
                        $this->session->setFlashdata('swal_title', 'Gagal Ganti Katalog');
                        $this->session->setFlashdata('swal_text', !$katalogBaru
                            ? 'Katalog tujuan tidak ditemukan.'
                            : 'Katalog tujuan sedang dikarantina.');
                        return redirect()->back()->withInput();
                    }
                    $update['Catalog_id'] = $newCatalogId;
                    // Edisi serial milik katalog lama, jadi dikosongkan
                    $update['EDISISERIAL'] = null;
                    $update['TANGGAL_TERBIT_EDISI_SERIAL'] = null;
                } else {
                    // Khusus terbitan berkala (Worksheet_id == 4)
                    if (!empty($post['EDISISERIAL']))                 $update['EDISISERIAL']                 = $post['EDISISERIAL'];
                    if (!empty($post['TANGGAL_TERBIT_EDISI_SERIAL'])) $update['TANGGAL_TERBIT_EDISI_SERIAL'] = $post['TANGGAL_TERBIT_EDISI_SERIAL'];
                }

                try {
                    $this->eksemplarModel->update($id, $update);

                    $this->session->setFlashdata('swal_icon', 'success');
                    $this->session->setFlashdata('swal_title', 'Berhasil');
                    $this->session->setFlashdata('swal_text', $catalogChanged
                        ? 'Eksemplar berhasil diubah dan dipindahkan ke katalog ID ' . $newCatalogId
                        : 'Eksemplar berhasil diubah');

                    // Kembali ke halaman katalog: arahkan ke katalog yang baru
                    if ($catalogChanged && str_starts_with($redirect, 'katalog/edit/')) {
                        $redirect = 'katalog/edit/' . $newCatalogId . '?slug=eksemplar';
                    }

                    $IsRedirect = $this->request->getPost('IsRedirect');
                    if ($IsRedirect == 1) {
                        return !empty($redirect)
                            ? redirect()->to($redirect)
                            : redirect()->to('eksemplar');
                    } else {
                        return redirect()->back();
                    }

                } catch (\Throwable $e) {
                    $this->session->setFlashdata('swal_icon', 'error');
                    $this->session->setFlashdata('swal_title', 'Terjadi Kesalahan');
                    $this->session->setFlashdata('swal_text', 'Eksemplar gagal diubah. Error DB: ' . $e->getMessage());
                    return redirect()->back()->withInput();
                }

            } else {
                $error_msg = '<ul>';
                foreach ($this->validation->getErrors() as $error) {
                    $error_msg .= '<li>' . esc($error) . '</li>';
                }
                $error_msg .= '</ul>';

                $this->session->setFlashdata('swal_icon', 'error');
                $this->session->setFlashdata('swal_title', 'Validasi Gagal');
                $this->session->setFlashdata('swal_html', $error_msg);

                return redirect()->back()->withInput();
            }
        }

        echo view('Eksemplar\Views\update', $this->data);
    }

    // ----------------------------------------------------------------
    // PRIVATE HELPERS
    // ----------------------------------------------------------------

    private function getNumberSource($settingName)
    {
        $setting = $this->db->table('settingparameters')
            ->select('Value')->where('Name', $settingName)->get()->getRow();

        return ($setting && $setting->Value === 'Item ID') ? 'Item ID' : 'No. Induk';
    }

    /**
     * Generate nomor barcode otomatis.
     * Array index genap = formatOptions, ganjil = separatorOptions.
     */
    private function generateNomorBarcode($collectionData = [], $increment = 1)
    {
        $db = $this->db;

        $formatResult = $db->table('settingparameters')
            ->select('Value')
            ->where('Name', 'FormatNomorInduk')
            ->get()
            ->getRow();

        $formatString = ($formatResult && !empty($formatResult->Value))
            ? $formatResult->Value
            : get_parameter('nomor-barcode', '{yyyy}/PN/{99999}');

        if (strpos($formatString, '|') === false) {
            $format2 = str_replace('{yyyy}', date('Y'), $formatString);
            return $this->nextBarcodeNumber($format2, $increment);
        }

        $formatArray = explode('|', $formatString);
        $result      = '';

        $separatorOptions = [
            '2' => '',
            '3' => '/',
            '4' => '-',
            '5' => '.',
        ];

        for ($i = 0; $i < count($formatArray); $i++) {
            $value = trim($formatArray[$i]);

            if ($i % 2 === 0) {
                if ($value !== '0') {
                    if (preg_match('/\{([^}]+)\}/', $value, $matches)) {
                        $result .= ($matches[1] === '99999') ? '{99999}' : $matches[1];
                    } elseif (is_numeric($value)) {
                        switch ($value) {
                            case '2':
                                if (!empty($collectionData['worksheet_id'])) {
                                    $r = $db->table('worksheets')->select('Code')->where('ID', $collectionData['worksheet_id'])->get()->getRow();
                                    $result .= $r ? $r->Code : '';
                                }
                                break;
                            case '3':
                                if (!empty($collectionData['category_id'])) {
                                    $r = $db->table('collectioncategorys')->select('Code')->where('ID', $collectionData['category_id'])->get()->getRow();
                                    $result .= $r ? $r->Code : '';
                                }
                                break;
                            case '4':
                                if (!empty($collectionData['media_id'])) {
                                    $r = $db->table('collectionmedias')->select('Code')->where('ID', $collectionData['media_id'])->get()->getRow();
                                    $result .= $r ? $r->Code : '';
                                }
                                break;
                            case '5':
                                if (!empty($collectionData['partner_id'])) {
                                    $r = $db->table('partners')->select('Name')->where('ID', $collectionData['partner_id'])->get()->getRow();
                                    $result .= $r ? $r->Name : '';
                                }
                                break;
                            case '6':
                                $result .= '{99999}';
                                break;
                            case '7':
                                $result .= date('Y');
                                break;
                        }
                    }
                }
            } else {
                if ($value !== '2' && isset($separatorOptions[$value])) {
                    $result .= $separatorOptions[$value];
                }
            }
        }

        return $this->nextBarcodeNumber($result, $increment);
    }

    private function nextBarcodeNumber($format, $increment)
    {
        $parts = explode('{99999}', $format, 2);
        $prefix = $parts[0];
        $suffix = $parts[1] ?? '';

        // Only compare numeric sequences within the same No. Induk format.
        // Legacy alphanumeric numbers must not reset the sequence to zero.
        $sequence = 'SUBSTRING(NoInduk, CHAR_LENGTH(' . $this->db->escape($prefix)
            . ') + 1, CHAR_LENGTH(NoInduk) - CHAR_LENGTH('
            . $this->db->escape($prefix) . ') - CHAR_LENGTH('
            . $this->db->escape($suffix) . '))';
        $builder = $this->db->table('collections')
            ->select('MAX(CAST(' . $sequence . ' AS UNSIGNED)) AS no', false)
            ->like('NoInduk', $prefix, 'after')
            ->where($sequence . " REGEXP '^[0-9]+$'", null, false);
        if ($suffix !== '') {
            $builder->like('NoInduk', $suffix, 'before');
        }
        $lastNumber = (int) ($builder->get()->getRow()->no ?? 0);

        return $prefix . str_pad($lastNumber + $increment, 5, '0', STR_PAD_LEFT) . $suffix;
    }
}
