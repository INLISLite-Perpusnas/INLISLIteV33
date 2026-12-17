<?php
if (!function_exists('get_member')) {
    function get_member($member_id = null)
    {
        $model = new \Anggota\Models\AnggotaModel();

        $data = $model->where('MemberNo', $member_id)->get()->getRow();
        return $data;
    }
}
if (!function_exists('get_member_type')) {
    function get_member_type($jenisanggota_id = null)
    {
        $jenisanggotaModel = new \JenisAnggota\Models\JenisAnggotaModel();
        $data = $jenisanggotaModel->where('id', $jenisanggota_id)->first();
        return $data;
    }
}

if (!function_exists('get_MemberNo')) {
    function get_MemberNo()
    {
        $baseModel = new \hamkamannan\adminigniter\Models\BaseModel();
        $baseModel->setTable('t_anggota');
        $kode = $baseModel
            ->select('RIGHT(MemberNo,4) as MemberNo', false)
            ->orderBy('MemberNo', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if (empty($kode['MemberNo'])) {
            $no = 1;
        } else {
            $no = intval($kode['MemberNo']) + 1;
        }
        $tgl = date('Ymd');
        $batas = str_pad($no, 4, '0', STR_PAD_LEFT);
        $MemberNo = $tgl . $batas;
        return $MemberNo;
    }
}

if (!function_exists('get_member_no')) {
    function get_member_no()
    {
        $no = 1;
        $anggotaModel = new \Anggota\Models\AnggotaModel();
        $query = $anggotaModel
            ->where('LENGTH(MemberNo) >=', 12, FALSE)
            ->orderBy('id', 'desc')
            ->limit(1);

        $data = $query->get()->getRow();

        if (!empty($data)) {
            $no = intval(substr($data->MemberNo, -4, 4)) + 1;
        }

        $today = date('Ymd');
        $increment = str_pad($no, 4, '0', STR_PAD_LEFT);
        $member_no = $today . $increment;

        return $member_no;
    }
}

if (!function_exists('get_sumbangan')) {
    function get_sumbangan($member_id = null)
    {
        $model = new \Sumbangan\Models\SumbanganModel();
        $query = $model
            ->select('sumbangan.*');

        if (!empty($member_id)) {
            $query->where('Member_id', $member_id);
        }

        $data = $query->get()->getResult();
        return $data;
    }
}

if (!function_exists('get_perpanjangan')) {
    function get_perpanjangan($member_id = null)
    {
        $model = new \PerpanjanganAnggota\Models\PerpanjanganAnggotaModel();
        $query = $model
            ->select('member_perpanjangan.*');

        if (!empty($member_id)) {
            $query->where('Member_id', $member_id);
        }

        $data = $query->get()->getResult();
        //   dd($data);
        return $data;
    }
}

if (!function_exists('get_peminjaman')) {
    function get_peminjaman($member_id = null, $DBGroup = 'data')
    {
        $model = new \Peminjaman\Models\CollectionLoanItemModel();

        $query = $model
            ->select('
                collectionloanitems.*,
                collections.NomorBarcode AS barcode_no,
                collections.ISDRM AS is_digital,
                collections.Catalog_id AS catalog_id,
                catalogs.Title AS title,
                catalogs.Publisher AS publisher
            ')
            ->join('collections', 'collections.ID = collectionloanitems.Collection_id', 'left')
            ->join('catalogs', 'catalogs.ID = collections.Catalog_id', 'left');

        if (!empty($member_id)) {
            $query->where('collectionloanitems.member_id', $member_id);
        }

        $data = $query->findAll();

        foreach ($data as &$row) {
            if ($row->LoanStatus === 'Return') {
                // Sudah dikembalikan: gunakan tanggal pengembalian aktual
                $late = hari_terlambat($row->DueDate, $row->ActualReturn);

                $row->LateDays = '+' . $late;
            } else {
                // Masih dipinjam: gunakan tanggal hari ini
                $status = status_jatuh_tempo($row->DueDate);

                $row->LateDays = $status['text'];
            }
        }

        unset($row);

        return $data;
    }
}

if (!function_exists('get_pelanggaran')) {
    function get_pelanggaran($member_id = null, $DBGroup = 'data')
    {
        $model = new \Anggota\Models\PelanggaranModel();

        $query = $model
            ->select('
                pelanggaran.*,
                collections.NomorBarcode AS barcode_no,
                catalogs.Title AS title,
                catalogs.Publisher AS publisher,
                collectionloanitems.LoanDate AS loan_date,
                collectionloanitems.DueDate AS due_date,
                jenis_pelanggaran.JenisPelanggaran AS jenis_pelanggaran,
                jenis_denda.Name as jenis_denda
            ')
            ->join('collectionloanitems', 'collectionloanitems.ID = pelanggaran.CollectionLoanItem_id', 'left')
            ->join('collections', 'collections.ID = pelanggaran.Collection_id', 'left')
            ->join('catalogs', 'catalogs.ID = collections.Catalog_id', 'left')
            ->join('jenis_denda', 'jenis_denda.ID = pelanggaran.JenisDenda_id', 'left')
            ->join('jenis_pelanggaran', 'jenis_pelanggaran.ID = pelanggaran.JenisPelanggaran_id', 'left');

        if (!empty($member_id)) {
            $query->where('pelanggaran.Member_id', $member_id);
        }

        return $query->findAll();
    }
}

if (!function_exists('tgl_indonesia')) {
    function tgl_indonesia($tgl)
    {
        $tanggal = substr($tgl, 8, 2);
        $nama_bulan = array(
            'Januari',
            'Februari',
            'Maret',
            'April',
            'Mei',
            'Juni',
            'Juli',
            'Agustus',
            'September',
            'Oktober',
            'November',
            'Desember'
        );
        $bulan = $nama_bulan[substr($tgl, 5, 2) - 1];
        $tahun = substr($tgl, 0, 4);
        return $tanggal . ' ' . $bulan . ' ' . $tahun;
    }
}

if (!function_exists('date_indo')) {
    function date_indo($tgl)
    {
        $ubah = gmdate($tgl, time() + 60 * 60 * 8);
        $pecah = explode('-', $ubah);
        $tanggal = $pecah[2];
        $bulan = bulan($pecah[1]);
        $tahun = $pecah[0];
        return $tanggal . ' ' . $bulan . ' ' . $tahun;
    }
}

if (!function_exists('bulan')) {
    function bulan($bln)
    {
        switch ($bln) {
            case 1:
                return 'Januari';
                break;
            case 2:
                return 'Februari';
                break;
            case 3:
                return 'Maret';
                break;
            case 4:
                return 'April';
                break;
            case 5:
                return 'Mei';
                break;
            case 6:
                return 'Juni';
                break;
            case 7:
                return 'Juli';
                break;
            case 8:
                return 'Agustus';
                break;
            case 9:
                return 'September';
                break;
            case 10:
                return 'Oktober';
                break;
            case 11:
                return 'November';
                break;
            case 12:
                return 'Desember';
                break;
        }
    }
}

// Tambahkan function helper untuk generate member number
if (!function_exists('generateMemberNumber')) {
    function generateMemberNumber($identityNo = null)
    {
        $db = db_connect();

        // Ambil setting dari tabel settingparameters
        $setting = $db
            ->table('settingparameters')
            ->where('Name', 'TipePenomoranAnggota')
            ->get()
            ->getRow();

        if (!$setting) {
            // Default jika setting tidak ditemukan
            return $identityNo ?? date('YmdHis');
        }

        $tipeNomor = $setting->Value ?? '4';  // Default NIK jika Value kosong
        $memberNo = '';

        switch ($tipeNomor) {
            case '1':  // YYMMDD99999
                $memberNo = generateFormat1();
                break;
            case '2':  // YYYYMM99
                $memberNo = generateFormat2();
                break;
            case '3':  // 99999L2015
                $memberNo = generateFormat3();
                break;
            case '4':  // NIK
            default:
                $memberNo = $identityNo ?? generateAutoNumber();
                break;
        }

        return $memberNo;
    }
}

if (!function_exists('generateFormat1')) {
    function generateFormat1()
    {
        // Format: YYMMDD99999
        $db = db_connect();
        $today = date('ymd');  // YY-MM-DD format

        // Cari nomor terakhir dengan prefix hari ini
        $lastMember = $db
            ->table('members')
            ->select('MemberNo')
            ->like('MemberNo', $today, 'after')
            ->where('LENGTH(MemberNo)', 11)  // YYMMDD99999 = 11 karakter
            ->orderBy('MemberNo', 'DESC')
            ->limit(1)
            ->get()
            ->getRow();

        if ($lastMember) {
            // Ambil 5 digit terakhir dan tambah 1
            $lastNumber = (int) substr($lastMember->MemberNo, -5);
            $newNumber = str_pad($lastNumber + 1, 5, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '00001';
        }

        return $today . $newNumber;
    }
}

if (!function_exists('generateFormat2')) {
    function generateFormat2()
    {
        // Format: YYYYMM99
        $db = db_connect();
        $yearMonth = date('Ym');  // YYYY-MM format

        // Cari nomor terakhir dengan prefix bulan ini
        $lastMember = $db
            ->table('members')
            ->select('MemberNo')
            ->like('MemberNo', $yearMonth, 'after')
            ->where('LENGTH(MemberNo)', 8)  // YYYYMM99 = 8 karakter
            ->orderBy('MemberNo', 'DESC')
            ->limit(1)
            ->get()
            ->getRow();

        if ($lastMember) {
            // Ambil 2 digit terakhir dan tambah 1
            $lastNumber = (int) substr($lastMember->MemberNo, -2);
            $newNumber = str_pad($lastNumber + 1, 2, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '01';
        }

        return $yearMonth . $newNumber;
    }
}

if (!function_exists('generateFormat3')) {
    function generateFormat3()
    {
        // Format: 99999L2015
        $db = db_connect();
        $year = date('Y');  // Current year
        $suffix = 'L' . $year;

        // Cari nomor terakhir dengan suffix tahun ini
        $lastMember = $db
            ->table('members')
            ->select('MemberNo')
            ->like('MemberNo', $suffix, 'before')
            ->where('LENGTH(MemberNo)', 10)  // 99999L2015 = 10 karakter
            ->orderBy('MemberNo', 'DESC')
            ->limit(1)
            ->get()
            ->getRow();

        if ($lastMember) {
            // Ambil 5 digit pertama dan tambah 1
            $lastNumber = (int) substr($lastMember->MemberNo, 0, 5);
            $newNumber = str_pad($lastNumber + 1, 5, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '00001';
        }

        return $newNumber . $suffix;
    }
}

if (!function_exists('generateAutoNumber')) {
    function generateAutoNumber()
    {
        // Auto increment number
        $db = db_connect();
        $lastMember = $db
            ->table('members')
            ->select('MemberNo')
            // PERBAIKAN: Gabungkan kondisi REGEXP menjadi satu string
            ->where("MemberNo REGEXP '^[0-9]+\$'")
            ->orderBy('CAST(MemberNo AS UNSIGNED)', 'DESC')
            ->limit(1)
            ->get()
            ->getRow();
        if ($lastMember) {
            $newNumber = (int) $lastMember->MemberNo + 1;
        } else {
            $newNumber = 1;
        }
        return str_pad($newNumber, 6, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('is_form_field_active')) {
    /**
     * Memeriksa apakah sebuah field pada form pendaftaran anggota aktif
     * berdasarkan jenis perpustakaan.
     *
     * @param string $field_name Nama field yang ingin diperiksa (e.g., 'Jenis Identitas').
     * @param int $jenis_perpustakaan_id ID dari jenis perpustakaan.
     * @return bool Mengembalikan true jika aktif, false jika tidak.
     */
    function is_form_field_active(string $field_id, int $jenis_perpustakaan_id): bool
    {
        $db = db_connect();
        $field_setting = $db
            ->table('members_form as a')
            ->select('a.active')
            ->join('member_fields as b', 'b.id = a.Member_Field_id')
            ->where('a.Jenis_Perpustakaan_id', $jenis_perpustakaan_id)
            ->where('a.Member_Field_id', $field_id)
            ->get()
            ->getRow();

        // Kembalikan true jika data ditemukan DAN statusnya aktif (1)
        if ($field_setting && $field_setting->active == 1) {
            return true;
        }

        return false;
    }
}

?>