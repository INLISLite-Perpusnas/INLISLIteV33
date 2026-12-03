<?php

namespace LokasiRuang\Controllers\Api;

use CodeIgniter\API\ResponseTrait;
use App\Libraries\DataTable;
//use Hermawan\DataTables\DataTable;

class LokasiRuang extends \Base\Controllers\BaseResourceController
{
	use ResponseTrait;
	protected $lokasiruangModel;
	protected $validation;
	protected $session;
	protected $modulePath;
	protected $uploadPath;

	function __construct()
	{
		$this->lokasiruangModel = new \LokasiRuang\Models\LokasiRuangModel();
		$this->validation = \Config\Services::validation();
		$this->session = session();
		$this->modulePath = ROOTPATH . 'public/uploads/lokasiruang/';
		$this->uploadPath = WRITEPATH . 'uploads/';

		

		helper('reference');
	}

	public function datatable($slug = null)
{
    $db = db_connect();
    $builder = $db->table('locations as a')
        ->select('a.ID, a.ID as action, a.Code, a.Name, a.active');

    $builder->select('b.Name as location_library_name, b.Code as location_library_code')
        ->join('location_library as b', 'b.ID = a.LocationLibrary_id', 'left');

    $builder->select('(SELECT COUNT(*) FROM collections WHERE Location_id = a.ID) as exemplar');

   

    $dataTable = DataTable::of($builder)
        ->addNumbering('no') // This adds the numbering column
        ->edit('Code', function ($row) {
            return '<b>' . $row->Code . '</b>';
        })
        ->edit('location_library_name', function ($row) {
            return isset($row->location_library_name) ? $row->location_library_name : '';
        })
        ->edit('exemplar', function ($row) {
            return isset($row->exemplar) ? $row->exemplar : 0;
        })
		->edit('active', function ($row) {
				$status = $row->active == 1 ? 'Aktif' : 'Non Aktif';
				$class = $row->active == 1 ? 'success' : 'danger';
				$html = '<span class="badge badge-' . $class . '  badge-pill">' . $status . '</span>';
				return $html;
			})
        ->edit('action', function ($row) {
            $edit = '<a href="javascript:void(0);" data-href="' . base_url('api-lokasi-ruang/detail/' . $row->ID) . '" data-toggle="tooltip" data-placement="top" title="Ubah" aria-label="Ubah" class="ina-action show-data"><i class="fas fa-pen" aria-hidden="true"></i></a>';
            $active = '<a href="' . base_url('master-lokasi-ruang/apply_status/' . $row->ID . '?field=active&value=1') . '"  data-id="' . $row->ID . '" data-toggle="tooltip" data-placement="top" title="Aktifkan" aria-label="Aktifkan" class="ina-action active-data"><i class="fas fa-eye" aria-hidden="true"></i></a>';
            $inactive = '<a href="' . base_url('master-lokasi-ruang/apply_status/' . $row->ID . '?field=active&value=0') . '" data-id="' . $row->ID . '" data-toggle="tooltip" data-placement="top" title="Nonaktifkan" aria-label="Nonaktifkan" class="ina-action draft-data"><i class="fas fa-eye-slash" aria-hidden="true"></i></a>';
            $delete = '<a href="javascript:void(0);" data-href="' . base_url('master-lokasi-ruang/delete/' . $row->ID) . '" data-toggle="tooltip" data-placement="top" title="Hapus" aria-label="Hapus" class="ina-action ina-action-danger remove-data"><i class="fas fa-trash-alt" aria-hidden="true"></i></a>';
            return $edit . ' ' . $active . ' ' . $inactive . ' ' . $delete;
        })
        ->toJson();
    
    return $dataTable;
}

	public function index()
	{
		$data = $this->lokasiruangModel->findAll();
		return $this->respond($data, 200);
	}


	public function location($LocationLibrary_id = '')
	{
		$response = $this->lokasiruangModel
			->select('Code,Name,ID')
			->where('LocationLibrary_id', $LocationLibrary_id)
			->findAll();
		return $this->simpleResponse($response);
	}


	public function detail($id = null)
	{
		$data = $this->lokasiruangModel->find($id);
		if ($data) {
			return $this->respond($data);
		} else {
			return $this->failNotFound('No Data Found with id ' . $id);
		}
	}

	public function create()
	{
		$save_data = array(
			'Code' => $this->request->getPost('Code'),
			'Name' => $this->request->getPost('name'),
			'LocationLibrary_id' => $this->request->getPost('LocationLibrary_id'),
			'Branch_id' => branch_id(),
		);
		// dd($save_data);

		$save_data_id = $this->lokasiruangModel->insert($save_data);
		if ($save_data_id) {
		
			$response = [
				'error' => false,
				'message' => 'Lokasi Ruang berhasil disimpan',
			];
		} else {
			$response = [
				'error' => true,
				'message' => 'Lokasi Ruang gagal disimpan. Silakan coba lagi',
			];
		}

		return $this->simpleResponse($response);
	}

	public function edit($id = null)
	{
		$update_data = array(
			'Code' => $this->request->getPost('Code'),
			'Name' => $this->request->getPost('Name'),
			'LocationLibrary_id' => $this->request->getPost('LocationLibrary_id'),
		);

		$update_data_id = $this->lokasiruangModel->update($id, $update_data);
		if ($update_data_id) {
	
			
			$response = [				
				'error' => false,
				'message' => 'Lokasi Ruang berhasil disimpan',
			];
		} else {
			$response = [
				'error' => true,
				'message' => 'Lokasi Ruang gagal disimpan. Silakan coba lagi',
			];
		}

		return $this->simpleResponse($response);
	}

	public function delete($id = null)
	{
		$data = $this->lokasiruangModel->find($id);
		if ($data) {
			$usages = \App\Libraries\DeleteGuard::usages(\App\Libraries\DeleteGuard::LOKASI_RUANG, (int) $id);
			if ($usages) {
				return $this->fail(\App\Libraries\DeleteGuard::message('Lokasi Ruang', $usages), 409);
			}
			$this->lokasiruangModel->delete($id);
			$response = [
				'status'   => 200,
				'error'    => null,
				'messages' => [
					'success' => 'Lokasi Ruang berhasil dihapus'
				]
			];
			return $this->respondDeleted($response);
		} else {
			return $this->failNotFound(lang('LokasiRuang.info.not_found') . ' ID:' . $id);
		}
	}

	public function check($code = null)
{
    $throttler = service('throttler');
    $throttleKey = hash('sha256', 'location-check:' . $this->request->getIPAddress());
    if (!$throttler->check($throttleKey, 20, MINUTE)) {
		return $this->fail('Terlalu banyak permintaan. Silakan tunggu satu menit.', 429);
    }

    $code = strtoupper(trim((string) $code));
    if (!preg_match('/^[A-Z0-9-]{3,24}$/', $code)) {
		return $this->fail('Format kode lokasi tidak valid.', 400);
    }

    $db = db_connect();

    $builder = $db->table('locations as a')
        ->select('a.ID, a.Code, a.Name')
        ->select('b.ID as LocationLibrary_id, b.Name as LocationLibrary_name, b.Code as LocationLibrary_code')
        ->join('location_library as b', 'b.ID = a.LocationLibrary_id', 'left')
        ->where('a.Code', $code)
        ->where('a.active', 1);

    $data = $builder->get()->getRow();

    if (!$data) {
		return $this->failNotFound('Kode lokasi tidak ditemukan atau sudah tidak aktif.');
    }

    return $this->respond($data);
}

}
