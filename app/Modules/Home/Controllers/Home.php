<?php

namespace Home\Controllers;

use \CodeIgniter\Files\File;
use PhpOffice\PhpSpreadsheet\Helper\Sample;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Home extends \Base\Controllers\BaseController
{
    public $auth;
    public $authorize;
    public $katalogModel;
    public $visitorModel;
    public $eksemplarModel;
    public $beritaModel;
    public $settingModel;
    public $db;
    public $bannerModel;

    function __construct()
    {
        $this->visitorModel = new \Opac\Models\VisitorModel();
        $this->bannerModel = new \Banner\Models\BannerModel();
        $this->katalogModel = new \Katalog\Models\KatalogModel();
        $this->eksemplarModel = new \Eksemplar\Models\EksemplarModel();
        $this->settingModel = new \PenomoranKoleksi\Models\PenomoranKoleksiModel();
        $this->beritaModel = new \Berita\Models\BeritaModel();
        $this->db = \Config\Database::connect('data');
        helper('reference');
    }

    public function index()
    {
        $this->data['title'] = 'Beranda - Perpustakaan Digital';
        $this->data['meta_description'] = 'Cari koleksi perpustakaan, lihat koleksi unggulan dan terbaru, serta baca berita dan informasi layanan perpustakaan.';
        $this->data['is_home_page'] = true;

        $useCache = setting_enabled('is_home_cache');
        $cacheKey = 'home_index_data';

        if ($useCache && $cached = cache($cacheKey)) {
            $this->data = array_merge($this->data, $cached);
        } else {
            $pageData = [
                'featured_books'       => $this->getFeaturedBooks(),
                'koleksi_digital_books' => $this->getKoleksiDigitalBooks(),
                'koleksi_unggulan_books' => $this->getKoleksiUnggulanBooks(),
                'sering_dipinjam_books' => $this->getSeringDipinjamBooks(),
                'sering_dibaca_books'   => $this->getSeringDibacaBooks(),
                'statistics'           => $this->getLibraryStatistics(),
                'news'                 => $this->getNews(),
                'banners'              => $this->getBannersData(),
                'modules'              => $this->getLibraryModules(),
                'layanan_eksternal'    => $this->getLayananEksternal(),
            ];

            if ($useCache) {
                cache()->save($cacheKey, $pageData, setting_cache_ttl('home_cache_ttl', 5));
            }

            $this->data = array_merge($this->data, $pageData);
        }

        return view('Home\Views\index', $this->data);
    }

    /**
     * Get koleksi terbaru (katalog terakhir ditambahkan).
     * Tampil/tidak dan jumlah maksimal diatur di master-opac-koleksi-terbaru
     * (settingparameters ShowKoleksiTerbaru & KoleksiTerbaruShow).
     */
    private function getFeaturedBooks()
    {
        if (strtoupper((string) get_setting_parameter('ShowKoleksiTerbaru')) !== 'TRUE') {
            return [];
        }

        $limit = (int) get_setting_parameter('KoleksiTerbaruShow');
        if ($limit < 1) {
            $limit = 8;
        }

        try {
            return $this->db->table('catalogs cat')
                ->select('cat.ID, cat.Title, cat.Author, cat.PublishYear, cat.CoverURL')
                // Status_id 1 = "Tersedia" (collectionstatus)
                ->select('(SELECT COUNT(*) FROM collections c2 WHERE c2.Catalog_id = cat.ID) AS TotalItem', false)
                ->select('(SELECT COUNT(*) FROM collections c3 WHERE c3.Catalog_id = cat.ID AND c3.Status_id = 1) AS TersediaItem', false)
                ->where('cat.IsOPAC', 1)
                ->orderBy('cat.CreateDate', 'DESC')
                ->limit($limit)
                ->get()
                ->getResult();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get koleksi digital (jenis bahan "Koleksi Digital", catalogs.Worksheet_id = 2).
     * Tampil/tidak dan jumlah maksimal diatur di master-opac-koleksi-digital
     * (settingparameters ShowKoleksiDigital & KoleksiDigitalShow).
     */
    private function getKoleksiDigitalBooks()
    {
        if (strtoupper((string) get_setting_parameter('ShowKoleksiDigital')) !== 'TRUE') {
            return [];
        }

        $limit = (int) get_setting_parameter('KoleksiDigitalShow');
        if ($limit < 1) {
            $limit = 8;
        }

        try {
            return $this->db->table('catalogs cat')
                ->select('cat.ID, cat.Title, cat.Author, cat.PublishYear, cat.CoverURL')
                ->select('(SELECT COUNT(*) FROM collections c2 WHERE c2.Catalog_id = cat.ID) AS TotalItem', false)
                ->select('(SELECT COUNT(*) FROM collections c3 WHERE c3.Catalog_id = cat.ID AND c3.Status_id = 1) AS TersediaItem', false)
                ->where('cat.IsOPAC', 1)
                ->where('cat.Worksheet_id', 2)
                ->orderBy('cat.CreateDate', 'DESC')
                ->limit($limit)
                ->get()
                ->getResult();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get koleksi unggulan (catalogs.IsPopuler = 1).
     * Tampil/tidak dan jumlah maksimal diatur di master-opac-koleksi-unggulan
     * (settingparameters ShowKoleksiUnggulan & KoleksiUnggulanShow).
     */
    private function getKoleksiUnggulanBooks()
    {
        if (strtoupper((string) get_setting_parameter('ShowKoleksiUnggulan')) !== 'TRUE') {
            return [];
        }

        $limit = (int) get_setting_parameter('KoleksiUnggulanShow');
        if ($limit < 1) {
            $limit = 8;
        }

        try {
            return $this->db->table('catalogs cat')
                ->select('cat.ID, cat.Title, cat.Author, cat.Publisher, cat.PublishYear, cat.CoverURL')
                ->select('(SELECT COUNT(*) FROM collections c2 WHERE c2.Catalog_id = cat.ID) AS TotalItem', false)
                ->select('(SELECT COUNT(*) FROM collections c3 WHERE c3.Catalog_id = cat.ID AND c3.Status_id = 1) AS TersediaItem', false)
                ->select('(SELECT COUNT(*) FROM collectionloanitems cli JOIN collections col ON col.ID = cli.Collection_id WHERE col.Catalog_id = cat.ID) AS LoanCount', false)
                ->where('cat.IsOPAC', 1)
                ->where('cat.IsPopuler', 1)
                ->orderBy('cat.ID', 'DESC')
                ->limit($limit)
                ->get()
                ->getResult();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get buku yang paling sering DIPINJAM, dihitung dari riwayat peminjaman
     * (collectionloanitems -> collections -> catalogs), bukan dari flag manual.
     * Tampil/tidak dan jumlah maksimal diatur di master-opac-koleksi-sering-dipinjam
     * (settingparameters ShowKoleksiSeringDipinjam & KoleksiSeringDipinjamShow).
     * Lihat juga: Peminjaman\Controllers\Peminjaman untuk struktur tabel yang sama.
     */
    private function getSeringDipinjamBooks()
    {
        if (strtoupper((string) get_setting_parameter('ShowKoleksiSeringDipinjam')) !== 'TRUE') {
            return [];
        }

        $limit = (int) get_setting_parameter('KoleksiSeringDipinjamShow');
        if ($limit < 1) {
            $limit = 8;
        }

        try {
            return $this->db->table('collectionloanitems cli')
                ->select('cat.ID, cat.Title, cat.Author, cat.PublishYear, cat.CoverURL, COUNT(cli.ID) as LoanCount')
                // Status_id 1 = "Tersedia" (collectionstatus)
                ->select('(SELECT COUNT(*) FROM collections c2 WHERE c2.Catalog_id = cat.ID) AS TotalItem', false)
                ->select('(SELECT COUNT(*) FROM collections c3 WHERE c3.Catalog_id = cat.ID AND c3.Status_id = 1) AS TersediaItem', false)
                ->join('collections col', 'col.ID = cli.Collection_id')
                ->join('catalogs cat', 'cat.ID = col.Catalog_id')
                ->where('cat.IsOPAC', 1)
                ->groupBy('cat.ID, cat.Title, cat.Author, cat.PublishYear, cat.CoverURL')
                ->orderBy('LoanCount', 'DESC')
                ->limit($limit)
                ->get()
                ->getResult();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Buku yang paling sering dibaca di tempat, berdasarkan bacaditempat.
     */
    private function getSeringDibacaBooks()
    {
        $show = get_setting_parameter('show_sering_dibaca');
        if (!setting_enabled('is_sering_dibaca') || ($show !== null && !in_array(strtoupper(trim((string) $show)), ['1', 'TRUE'], true))) {
            return [];
        }

        $limit = (int) get_setting_parameter('sering_dibaca_show');
        if ($limit < 1) {
            $limit = 6;
        }

        try {
            if (!$this->db->tableExists('bacaditempat')) {
                return [];
            }

            return $this->db->table('bacaditempat bt')
                ->select('cat.ID, cat.Title, cat.Author, cat.CoverURL, COUNT(bt.ID) as ReadCount')
                ->join('collections col', 'col.ID = bt.collection_id')
                ->join('catalogs cat', 'cat.ID = col.Catalog_id')
                ->where('cat.IsOPAC', 1)
                ->where('bt.collection_id IS NOT NULL')
                ->groupBy('cat.ID, cat.Title, cat.Author, cat.CoverURL')
                ->orderBy('ReadCount', 'DESC')
                ->limit($limit)
                ->get()
                ->getResult();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get library statistics
     */
    private function getLibraryStatistics()
    {
        try {
            $totalBooks = $this->eksemplarModel->countAllResults();

            // You can add more statistics from other tables
            return [
                'total_books' => $totalBooks,
                'total_members' => $this->getTotalMembers(),
                'books_borrowed' => $this->getBorrowedBooks(),
                'visitors_today' => $this->getTodayVisitors()
            ];
        } catch (\Exception $e) {
            return [
                'total_books' => 0,
                'total_members' => 0,
                'books_borrowed' => 0,
                'visitors_today' => 0
            ];
        }
    }

    /**
     * Get total members (if members table exists)
     */
    private function getTotalMembers()
    {
        try {
            if ($this->db->tableExists('members')) {
                return $this->db->table('members')->countAllResults();
            }
            return 1250; // Dummy data
        } catch (\Exception $e) {
            return 1250; // Dummy data
        }
    }

    /**
     * Get borrowed books count
     */
    private function getBorrowedBooks()
    {
        try {
            if ($this->db->tableExists('collectionloanitems')) {
                return $this->db->table('collectionloanitems')
                    ->where('LoanStatus', 'Loan')
                    ->countAllResults();
            }
            return 0; // Dummy data
        } catch (\Exception $e) {
            return 0; // Dummy data
        }
    }

    /**
     * Get today's visitors count
     */
    private function getTodayVisitors()
    {
        try {
        $today = date('Y-m-d');
        $builderAnggota = $this->db->table('memberguesses');
        $builderAnggota->where('DATE(CreateDate)', $today);
		 $totalAnggota = $builderAnggota->countAllResults();
		$builderRombongan = $this->db->table('groupguesses');
        $builderRombongan->selectSum('CountPersonel', 'total_personel');
        $builderRombongan->where('DATE(CreateDate)', $today);
		$resultRombongan = $builderRombongan->get()->getRow();
        $totalRombongan = (int)($resultRombongan->total_personel ?? 0);
		$totalKunjungan = $totalAnggota + $totalRombongan;
            return $totalKunjungan;
        } catch (\Exception $e) {
            return 23; // Dummy data
        }
    }

    /**
     * Get news/announcements (dummy data)
     */
  private function getNews()
{
    // Toggle di master-pengaturan-frontend (default aktif)
    if (!setting_enabled('is_berita', true)) {
        return [];
    }

    try {
        return $this->beritaModel
            ->asArray()
            ->select('t_berita.*, users.username')         
            ->join('users', 'users.id = t_berita.created_by', 'left')          
            ->where('t_berita.active', 1)
            ->orderBy('t_berita.created_at', 'DESC')
            ->findAll(4);
            
    } catch (\Exception $e) {
        return []; 
    }
}

    /**
     * Get banner data (dummy data)
     */


    private function getBannersData()
    {
        try {
            return $this->bannerModel->where('active', 1)->where('category', 'Beranda')->orderBy('sort', 'ASC')->findAll();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Layanan eksternal aktif, diatur di backoffice layanan-eksternal.
     */
    private function getLayananEksternal()
    {
        try {
            return db_connect()->table('layanan_eksternal')
                ->where('active', 1)
                ->orderBy('sort', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResult();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get library modules
     */
    private function getLibraryModules()
    {
        return [
            [
                'name' => 'OPAC',
                'description' => 'Cari dan jelajahi koleksi perpustakaan',
                'icon' => 'fas fa-search',
                'img' => base_url('assets/img/opac1.png'),
                'link' => base_url('opac'),
                'color' => 'primary'
            ],
            [
                'name' => 'Buku Tamu',
                'description' => 'Registrasi kunjungan perpustakaan',
                'img' => base_url('assets/img/bukutamu.png'),
                'icon' => 'fas fa-book-open',
                'link' => base_url('buku-tamu'),
                'color' => 'success'
            ],
            [
                'name' => 'Baca di Tempat',
                'description' => 'Layanan membaca di perpustakaan',
                'img' => base_url('assets/img/bacaditempat.png'),
                'icon' => 'fas fa-chair',
                'link' => base_url('baca-ditempat'),
                'color' => 'info'
            ],
            ...(setting_enabled('is_keanggotaan_online') ? [[
                'name' => 'Keanggotaan Online',
                'description' => 'Daftar menjadi anggota perpustakaan',
                'img' => base_url('assets/img/anggota.png'),
                'icon' => 'fas fa-user-plus',
                'link' => base_url('home/pendaftaran_online'),
                'color' => 'warning'
            ]] : []),
            ...(setting_enabled('is_peminjaman_mandiri', true) ? [[
                'name' => 'Peminjaman Mandiri',
                'description' => 'Pinjam buku secara mandiri',
                'img' => base_url('assets/img/peminjaman.png'),
                'icon' => 'fas fa-hand-holding-heart',
                'link' => base_url('peminjaman-mandiri'),
                'color' => 'danger'
            ]] : []),
            ...(setting_enabled('is_pengembalian_mandiri', true) ? [[
                'name' => 'Pengembalian Mandiri',
                'description' => 'Kembalikan buku secara mandiri',
                'img' => base_url('assets/img/pengembalian.png'),
                'icon' => 'fas fa-undo',
                'link' => base_url('pengembalian-mandiri'),
                'color' => 'secondary'
            ]] : [])
        ];
    }

    /**
     * Search books (for AJAX)
     */
    public function searchBooks()
    {
        $keyword = $this->request->getGet('q');

        if (!$keyword) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Keyword tidak boleh kosong'
            ]);
        }

        try {
            $books = $this->katalogModel
                ->select('ID, Title, Author, Publisher, ControlNumber')
                ->groupStart()
                ->like('Title', $keyword)
                ->orLike('Author', $keyword)
                ->orLike('Publisher', $keyword)
                ->groupEnd()
                ->limit(10)
                ->findAll();

            return $this->response->setJSON([
                'status' => 'success',
                'data' => $books
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Terjadi kesalahan saat mencari buku'
            ]);
        }
    }

    private function surveyMemberNo(): ?string
    {
        if (!logged_in()) {
            return null;
        }
        $username = (string) (user()->username ?? '');
        if ($username === '') {
            return null;
        }
        $member = $this->db->table('members')->select('MemberNo')
            ->where('MemberNo', $username)->get()->getRowArray();
        return $member['MemberNo'] ?? null;
    }

    public function survey()
    {
        return view('Home\Views\survey', [
            'title' => 'Survei Pemustaka',
            'meta_description' => 'Isi survei aktif untuk membantu meningkatkan layanan perpustakaan.',
            'surveys' => (new \SurveiPemustaka\Models\SurveyFormService())
                ->activeSurveys($this->surveyMemberNo() !== null),
        ]);
    }

    public function simpanSurvey(int $id)
    {
        $session = session();
        $sessionId = $session->get('public_survey_session');
        if (!is_string($sessionId) || $sessionId === '') {
            $sessionId = bin2hex(random_bytes(16));
            $session->set('public_survey_session', $sessionId);
        }
        if ($session->get('survey_done_' . $id)) {
            return redirect()->to('home/survey#survei')->with('survey_error', 'Survei ini sudah Anda isi.');
        }
        try {
            $error = (new \SurveiPemustaka\Models\SurveyFormService())->submit(
                $id, $this->request->getPost('jawaban'), $sessionId, $this->surveyMemberNo()
            );
        } catch (\Throwable $exception) {
            log_message('error', 'Gagal menyimpan survei: ' . $exception->getMessage());
            $error = 'Jawaban belum tersimpan. Silakan coba lagi.';
        }
        if ($error !== null) {
            return redirect()->to('home/survey#survei')->withInput()->with('survey_error', $error);
        }
        $session->set('survey_done_' . $id, true);
        return redirect()->to('home/survey#survei')->with('survey_success', 'Terima kasih, jawaban survei berhasil dikirim.');
    }

    public function usulanKoleksi()
    {
        $this->assertUsulanKoleksiActive();

        return view('Home\Views\usulan-koleksi', [
            'title' => 'Usulan Koleksi',
            'meta_description' => 'Usulkan koleksi baru untuk perpustakaan.',
        ]);
    }

    public function simpanUsulanKoleksi()
    {
        $this->assertUsulanKoleksiActive();

        $this->validation->setRules([
            'Title' => 'required|max_length[255]',
            'Type' => 'permit_empty|max_length[50]',
            'Subject' => 'permit_empty|max_length[255]',
            'Author' => 'permit_empty|max_length[255]',
            'PublishLocation' => 'permit_empty|max_length[255]',
            'PublishYear' => 'permit_empty|max_length[50]',
            'Publisher' => 'permit_empty|max_length[50]',
            'Comments' => 'permit_empty|max_length[2000]',
        ]);

        if (!$this->validation->withRequest($this->request)->run()) {
            return redirect()->to('home/usulan-koleksi')->withInput()
                ->with('errors', $this->validation->getErrors());
        }

        $fields = ['Title', 'Type', 'Subject', 'Author', 'PublishLocation', 'PublishYear', 'Publisher', 'Comments'];
        $payload = [];
        foreach ($fields as $field) {
            $value = trim((string) $this->request->getPost($field));
            $payload[$field] = $value === '' ? null : $value;
        }

        if ($payload['Title'] === null) {
            return redirect()->to('home/usulan-koleksi')->withInput()
                ->with('errors', ['Title' => 'Judul koleksi wajib diisi.']);
        }

        $payload['Status'] = 'Usulan';
        $payload['DateRequest'] = date('Y-m-d H:i:s');
        $payload['CreateDate'] = $payload['DateRequest'];

        try {
            $branchValue = $this->settingModel->where('Name', 'Branch_id')->first()->Value ?? null;
            $payload['Branch_id'] = ctype_digit((string) $branchValue) ? (int) $branchValue : null;
            if (!$this->db->table('requestcatalog')->insert($payload)) {
                throw new \RuntimeException('Insert requestcatalog failed');
            }
        } catch (\Throwable $exception) {
            log_message('error', 'Gagal menyimpan usulan koleksi: ' . $exception->getMessage());
            return redirect()->to('home/usulan-koleksi')->withInput()
                ->with('error', 'Usulan belum tersimpan. Silakan coba lagi.');
        }

        return redirect()->to('home/usulan-koleksi')->with('success', 'Usulan koleksi berhasil dikirim.');
    }

    private function assertUsulanKoleksiActive(): void
    {
        $setting = $this->settingModel->where('Name', 'UsulanKoleksiLKD')->first();
        if (strtoupper(trim((string) ($setting->Value ?? ''))) !== 'TRUE') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }
    public function pendaftaran_online()
    {
        if (!setting_enabled('is_keanggotaan_online')) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->data['title'] = 'Pendaftaran Online';
        $this->data['member_rules'] = $this->getMemberRules();
        return view('Home\Views\pendaftaran-online', $this->data);
    }

    /**
     * Persyaratan dan tata tertib dari Redaksi Keanggotaan untuk halaman publik.
     * Isinya HTML dari editor admin, jadi hanya tag teks yang dipertahankan, tanpa atribut.
     */
    private function getMemberRules(): array
    {
        $rules = db_connect()->table('memberrules')
            ->select('NameCategory, Contents')
            ->where('isPublish', 1)
            ->where('active', 1)
            ->orderBy('SortNum')
            ->get()
            ->getResult();

        foreach ($rules as $rule) {
            $text = strip_tags((string) $rule->Contents, '<p><br><ul><ol><li><strong><b><em><i><u>');
            $rule->Contents = preg_replace('/<(\/?[a-z]+)[^>]*>/i', '<$1>', $text);
        }

        return $rules;
    }
}
