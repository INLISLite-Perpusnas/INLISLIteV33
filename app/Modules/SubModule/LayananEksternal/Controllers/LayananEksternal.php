<?php

namespace LayananEksternal\Controllers;

class LayananEksternal extends \Base\Controllers\BaseController
{
	private const TABLE = 'layanan_eksternal';
	private const UPLOAD_DIR = 'uploads/layanan-eksternal/';

	public function index()
	{
		if (!is_allowed('layanan-eksternal/access', null, false)) {
			return $this->denied('/dashboard');
		}

		$this->data['title'] = 'Layanan Eksternal';
		$this->data['rows'] = db_connect()->table(self::TABLE)->orderBy('sort', 'ASC')->orderBy('id', 'ASC')->get()->getResult();
		return view('LayananEksternal\Views\index', $this->data);
	}

	/** Tambah ($id null) atau ubah layanan. */
	public function form(?int $id = null)
	{
		if (!is_allowed('layanan-eksternal/' . ($id ? 'edit' : 'create'), null, false)) {
			return $this->denied('/layanan-eksternal');
		}

		$table = db_connect()->table(self::TABLE);
		$row = $id ? $table->where('id', $id)->get()->getRow() : null;
		if ($id && !$row) {
			throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
		}

		$errors = [];
		if ($this->request->getMethod() === 'POST') {
			$file = $this->request->getFile('logo');
			$hasFile = $file && $file->getError() !== UPLOAD_ERR_NO_FILE;

			$rules = [
				'nama' => ['label' => 'Nama Layanan', 'rules' => 'required|max_length[100]'],
				'link' => ['label' => 'Link Eksternal', 'rules' => 'required|max_length[500]|valid_url_strict[http,https]'],
				'sort' => ['label' => 'Urutan', 'rules' => 'required|is_natural'],
			];
			// Logo wajib saat tambah. SVG sengaja tidak diizinkan karena bisa memuat script.
			if (!$id || $hasFile) {
				$rules['logo'] = ['label' => 'Logo Layanan', 'rules' => 'uploaded[logo]|is_image[logo]|mime_in[logo,image/png,image/jpg,image/jpeg,image/webp]|ext_in[logo,png,jpg,jpeg,webp]|max_size[logo,2048]'];
			}
			$this->validation->setRules($rules);

			if ($this->validation->withRequest($this->request)->run()) {
				$save = [
					'nama' => trim((string) $this->request->getPost('nama')),
					'link' => trim((string) $this->request->getPost('link')),
					'sort' => (int) $this->request->getPost('sort'),
					'active' => $this->request->getPost('active') ? 1 : 0,
					'updated_at' => date('Y-m-d H:i:s'),
				];

				if ($hasFile) {
					$name = $file->getRandomName();
					$file->move(FCPATH . self::UPLOAD_DIR, $name);
					$save['logo'] = $name;
					$this->removeLogo($row->logo ?? null);
				}

				if ($id) {
					$table->where('id', $id)->update($save);
				} else {
					$save['created_at'] = $save['updated_at'];
					$table->insert($save);
				}

				// Beranda menyimpan cache data (is_home_cache); buang agar perubahan langsung tampil
				cache()->delete('home_index_data');
				set_message('toastr_msg', 'Layanan eksternal berhasil disimpan');
				set_message('toastr_type', 'success');
				return redirect()->to('/layanan-eksternal');
			}

			$errors = $this->validation->getErrors();
		}

		$this->data['title'] = ($id ? 'Ubah' : 'Tambah') . ' Layanan Eksternal';
		$this->data['row'] = $row;
		$this->data['errors'] = $errors;
		return view('LayananEksternal\Views\form', $this->data);
	}

	public function delete(int $id)
	{
		if (!is_allowed('layanan-eksternal/delete', null, false)) {
			return $this->denied('/layanan-eksternal');
		}

		$table = db_connect()->table(self::TABLE);
		$row = $table->where('id', $id)->get()->getRow();
		if ($row) {
			$table->where('id', $id)->delete();
			$this->removeLogo($row->logo);
			cache()->delete('home_index_data');
			set_message('toastr_msg', 'Layanan eksternal berhasil dihapus');
			set_message('toastr_type', 'success');
		}
		return redirect()->to('/layanan-eksternal');
	}

	private function removeLogo(?string $logo): void
	{
		if ($logo && is_file($path = FCPATH . self::UPLOAD_DIR . basename($logo))) {
			unlink($path);
		}
	}

	private function denied(string $to)
	{
		set_message('swal_icon', 'error');
		set_message('swal_title', 'Akses Ditolak');
		set_message('swal_text', lang('App.permission.not.have'));
		return redirect()->to($to);
	}
}
