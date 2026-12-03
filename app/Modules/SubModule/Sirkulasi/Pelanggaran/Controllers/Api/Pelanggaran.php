<?php

namespace Pelanggaran\Controllers\Api;

use CodeIgniter\API\ResponseTrait;
use App\Libraries\DataTable;
//use Hermawan\DataTables\DataTable;

class Pelanggaran extends \Base\Controllers\BaseResourceController
{
	use ResponseTrait;
	protected $pelanggaranModel;
	protected $validation;
	protected $session;
	protected $modulePath;
	protected $uploadPath;

	function __construct()
	{
		$this->pelanggaranModel = new \Pelanggaran\Models\PelanggaranModel();
		$this->validation = \Config\Services::validation();
		$this->session = session();
		$this->modulePath = ROOTPATH . 'public/uploads/pelanggaran/';
		$this->uploadPath = WRITEPATH . 'uploads/';

		if (!file_exists($this->modulePath)) {
			mkdir($this->modulePath);
		}

		helper('reference');
		helper('pelanggaran');
	}

	public function datatable($slug = null)
	{
		$db = db_connect();
		$builder = $db->table('pelanggaran p')
			->select('cli.ID, p.ID as action')
			->select('cli.CollectionLoan_id, cli.LoanDate, cli.DueDate, cli.ActualReturn, cli.LateDays')
			->select('p.ID as PelanggaranID, p.CreateDate, p.JumlahDenda, p.JumlahSuspend, p.Paid')
			->select('jp.JenisPelanggaran')
			->select('jd.Name as JenisDenda')
			->select('col.NomorBarcode')
			->select('a.Title, a.PublishLocation, a.Publisher, a.PublishYear')
			->select('m.Fullname, m.MemberNo')
			->select('loc.Name as LocationLibrary')
			->join('jenis_pelanggaran jp', 'jp.ID = p.JenisPelanggaran_id')
			->join('jenis_denda jd', 'jd.ID = p.JenisDenda_id')
			->join('collectionloans cl', 'cl.ID = p.CollectionLoan_id')
			// Satu baris per pelanggaran: item pinjaman diambil dari CollectionLoanItem_id,
			// bukan semua item dalam transaksi yang sama
			->join('collectionloanitems cli', 'cli.ID = p.CollectionLoanItem_id')
			->join('collections col', 'col.ID = cli.Collection_id', 'left')
			->join('catalogs a', 'a.ID = col.Catalog_id','left')
			->join('branchs b', 'b.ID = a.Branch_id', 'left')
			->join('members m', 'm.ID = cli.member_id')
			->join('location_library loc', 'loc.ID = col.Location_Library_id','left');
			
		
		$dataTable = DataTable::of($builder)
			->addNumbering('no')
			->edit('CollectionLoan_id', function ($row) {
				$html =
					'<div class="widget-content p-0">
					<div class="widget-content-wrapper">
						<div class="widget-content-left mr-3">
							<i class="far fa-id-card fa-3x text-secondary"></i>
						</div>
						<div class="widget-content-left text-secondary">
							<dl class="dl-horizontal mb-0">
								<dt class="font-weight-bold mb-0"><i class="fa fa-user text-secondary"></i> No. Anggota</dt>
								<dd class="font-weight-bold mb-0 mr-1">&nbsp;: <a href="#">' . $row->MemberNo . '  <span class="text-secondary">(' . $row->Fullname . ')</span></a></dd>
								<dt class="font-weight-bold mb-0"><i class="fa fa-hashtag text-secondary"></i> No. Transaksi</dt>
								<dd class="font-weight-bold mb-0 mr-1">&nbsp;: <a href="#">' . $row->CollectionLoan_id . '</a></dd>
							</dl>
						</div>
					</div>
				</div>';
				return $html;
			})
			->edit('NomorBarcode', function ($row) {
				$html =
					'<div class="widget-content p-0">
					<div class="widget-content-wrapper">
						<div class="widget-content-left mr-3">
							<i class="far fa-qrcode fa-2x text-info"></i>
						</div>
						<div class="widget-content-left">
							<div class="widget-heading">' . $row->NomorBarcode . '</div>
						</div>
					</div>
				</div>';
				return $html;
			})
			->edit('Title', function ($row) {
				$html =
					'<div class="widget-content p-0">
					<div class="widget-content-wrapper">
						<div class="widget-content-left mr-3">
							<i class="far fa-book fa-2x text-info"></i>
						</div>
						<div class="widget-content-left">
							<div class="widget-heading text-primary">' . $row->Publisher . '</div>
							<div class="widget-heading">' . $row->Title . '</div>
						</div>
					</div>
				</div>';
				return $html;
			})
			->edit('JenisPelanggaran', function ($row) {
				$html  =  '<badge class="badge badge-warning badge-pill">' . $row->JenisPelanggaran . '</badge><br>';
				$html .=  '<b>' . $row->JenisDenda . '</b>';
				return $html;
			})
			// Sel bisa diedit langsung di list (klik -> input, Enter/blur simpan, Esc batal)
			->edit('JumlahDenda', function ($row) {
				return $this->inlineCell($row->PelanggaranID, 'JumlahDenda', $row->JumlahDenda, formatRupiah($row->JumlahDenda));
			})
			->edit('JumlahSuspend', function ($row) {
				return $this->inlineCell($row->PelanggaranID, 'JumlahSuspend', $row->JumlahSuspend, formatRupiah($row->JumlahSuspend, '') . ' hari');
			})
			->edit('CreateDate', function ($row) {
				$html  =  '<badge class="badge badge-info badge-pill">' . ($row->CreateDate ? date('d/m/Y H:i', strtotime($row->CreateDate)) : '-') . '</badge>';
				return $html;
			})
			->edit('action', function ($row) {
				$edit = '<a href="javascript:void(0);" data-href="' . base_url('api/sirkulasi-pelanggaran/detail/' . $row->action) . '" data-toggle="tooltip" data-placement="top" title="Ubah" class="btn btn-primary show-data"><i class="pe-7s-note font-weight-bold"> </i></a>';
				$delete = '<a href="javascript:void(0);" data-href="' . base_url('pelanggaran/delete/' . $row->action) . '" data-toggle="tooltip" data-placement="top" title="Hapus " class="btn btn-danger remove-data"><i class="pe-7s-trash font-weight-bold"> </i></a>';
				return $edit . ' ' . $delete;
			})
			->toJson();
		return $dataTable;
	}

	public function index()
	{
		$data = $this->pelanggaranModel->findAll();
		return $this->respond($data, 200);
	}

	public function detail($id = null)
	{
		$db = db_connect();
		$data = $db->table('pelanggaran p')
			->select('p.ID, p.CollectionLoan_id, p.CollectionLoanItem_id, p.JenisPelanggaran_id, p.JenisDenda_id, p.JumlahDenda, p.JumlahSuspend, p.Paid, p.CreateDate, p.UpdateDate')
			->select('col.NomorBarcode')
			->select('a.Title, a.Publisher')
			->select('m.Fullname, m.MemberNo')
			->select('cli.LateDays')
			->join('collectionloanitems cli', 'cli.ID = p.CollectionLoanItem_id', 'left')
			->join('collections col', 'col.ID = p.Collection_id', 'left')
			->join('catalogs a', 'a.ID = col.Catalog_id', 'left')
			->join('members m', 'm.ID = p.Member_id', 'left')
			->where('p.ID', $id)
			->get()
			->getRowArray();

		if ($data) {
			return $this->respond($data);
		} else {
			return $this->failNotFound('No Data Found with id ' . $id);
		}
	}

	public function create()
	{
		$save_data = array(
			'LoanDate' => $this->request->getPost('LoanDate'),
			'DueDate' => $this->request->getPost('DueDate'),
			'LateDays' => $this->request->getPost('LateDays'),
			'ActualReturn' => $this->request->getPost('ActualReturn'),
		);

		$save_data_id = $this->pelanggaranModel->insert($save_data);
		if ($save_data_id) {
			$this->session->setFlashdata('toastr_msg', 'Pelanggaran berhasil disimpan');
			$this->session->setFlashdata('toastr_type', 'success');
			$response = [
				'error' => false,
				'message' => 'Pelanggaran berhasil disimpan',
			];
		} else {
			$response = [
				'error' => true,
				'message' => 'Pelanggaran gagal disimpan. Silakan coba lagi',
			];
		}

		return $this->simpleResponse($response);
	}

	public function edit($id = null)
	{
		$jenisPelanggaranId = $this->request->getPost('JenisPelanggaran_id');
		$jenisDendaId       = $this->request->getPost('JenisDenda_id');
		$jumlahDenda        = $this->request->getPost('JumlahDenda');
		$jumlahSuspend      = $this->request->getPost('JumlahSuspend');

		$update_data = [
			'JenisPelanggaran_id' => $jenisPelanggaranId,
			'JenisDenda_id'       => $jenisDendaId,
			'JumlahDenda'         => (float)$jumlahDenda,
			'JumlahSuspend'       => (float)$jumlahSuspend,
			'UpdateBy'            => user_id(),
			'UpdateDate'          => date('Y-m-d H:i:s'),
			'UpdateTerminal'      => $this->request->getIPAddress(),
		];

		$update_data_id = $this->pelanggaranModel->update($id, $update_data);
		if ($update_data_id) {
			$this->session->setFlashdata('toastr_msg', 'Pelanggaran berhasil diperbarui');
			$this->session->setFlashdata('toastr_type', 'success');
			$response = [
				'error' => false,
				'message' => 'Pelanggaran berhasil diperbarui',
			];
		} else {
			$response = [
				'error' => true,
				'message' => 'Pelanggaran gagal diperbarui. Silakan coba lagi',
			];
		}

		return $this->simpleResponse($response);
	}

	public function delete($id = null)
	{
		$data = $this->pelanggaranModel->find($id);
		if ($data) {
			$this->pelanggaranModel->delete($id);
			$response = [
				'error' => false,
				'message' => 'Pelanggaran berhasil dihapus',
			];
		} else {
			$response = [
				'error' => true,
				'message' => 'Pelanggaran gagal dihapus. Silakan coba lagi',
			];
		}
		return $this->simpleResponse($response);
	}

	/** Kolom yang boleh diedit langsung dari list: field => [label, satuan tampilan] */
	private const INLINE_FIELDS = [
		'JumlahDenda'   => 'Jumlah pelanggaran (denda)',
		'JumlahSuspend' => 'Jumlah suspend',
	];

	private function inlineCell($id, string $field, $value, string $display): string
	{
		return '<span class="inline-edit" data-id="' . (int) $id . '" data-field="' . $field . '"'
			. ' data-value="' . esc((string) (float) $value, 'attr') . '" title="Klik untuk mengubah" style="cursor:pointer;">'
			. '<span class="inline-display">' . esc($display) . '</span>'
			. ' <i class="fa fa-pencil-alt text-primary" style="opacity:.5; font-size:.85em;"></i></span>';
	}

	/**
	 * Simpan satu kolom angka dari edit langsung di list.
	 * POST: field (JumlahDenda|JumlahSuspend), value (angka >= 0; suspend bilangan bulat hari)
	 */
	public function updateField($id = null)
	{
		$field = (string) $this->request->getPost('field');
		// Nilai dari <input type="number">: titik sebagai desimal; koma diterima sebagai desimal juga
		$raw   = str_replace(',', '.', trim((string) $this->request->getPost('value')));

		if (!isset(self::INLINE_FIELDS[$field])) {
			return $this->simpleResponse(['error' => true, 'message' => 'Kolom tidak dapat diubah.']);
		}
		if ($raw === '' || !is_numeric($raw) || (float) $raw < 0) {
			return $this->simpleResponse(['error' => true, 'message' => self::INLINE_FIELDS[$field] . ' harus berupa angka 0 atau lebih.']);
		}
		if ($field === 'JumlahSuspend' && floor((float) $raw) != (float) $raw) {
			return $this->simpleResponse(['error' => true, 'message' => 'Jumlah suspend harus bilangan bulat (hari).']);
		}

		$data = $this->pelanggaranModel->find($id);
		if (!$data) {
			return $this->simpleResponse(['error' => true, 'message' => 'Data pelanggaran tidak ditemukan.']);
		}

		$value = $field === 'JumlahSuspend' ? (int) $raw : (float) $raw;
		$this->pelanggaranModel->update($id, [
			$field           => $value,
			'UpdateBy'       => user_id(),
			'UpdateDate'     => date('Y-m-d H:i:s'),
			'UpdateTerminal' => $this->request->getIPAddress(),
		]);

		return $this->simpleResponse([
			'error'   => false,
			'message' => self::INLINE_FIELDS[$field] . ' berhasil diperbarui',
			'value'   => $value,
			'display' => $field === 'JumlahSuspend' ? formatRupiah($value, '') . ' hari' : formatRupiah($value),
		]);
	}

	public function switch($id = null)
	{
		$field = $this->request->getGet('field');
		$value = $this->request->getGet('value');

		$update_data_id = $this->pelanggaranModel->update($id, array($field => ($value == 'true') ? 1 : 0));

		if ($update_data_id) {
			$response = [
				'error' => false,
				'message' => 'Field Upload Dokumen Keanggotaan berhasil disimpan',
			];
		} else {
			$response = [
				'error' => true,
				'message' => 'Field Upload Dokumen Keanggotaan gagal disimpan. Silakan coba lagi',
			];
		}
		return $this->simpleResponse($response);
	}
}
