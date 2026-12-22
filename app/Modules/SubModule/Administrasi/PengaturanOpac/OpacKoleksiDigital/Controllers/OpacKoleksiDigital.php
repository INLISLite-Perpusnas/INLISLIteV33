<?php

namespace OpacKoleksiDigital\Controllers;

class OpacKoleksiDigital extends \Base\Controllers\BaseController
{
	public function index()
	{
		$this->data['title'] = 'Koleksi Digital';

		if ($this->request->getMethod() === 'POST') {
			if (!is_allowed('master-opac-koleksi-digital/edit', null, false)) {
				set_message('swal_icon', 'error');
				set_message('swal_title', 'Akses Ditolak');
				set_message('swal_text', lang('App.permission.not.have'));
				return redirect()->to('/master-opac-koleksi-digital');
			}

			$this->validation->setRules([
				'ShowKoleksiDigital' => ['label' => 'Tampilkan Koleksi Digital', 'rules' => 'required|in_list[TRUE,FALSE]'],
				'KoleksiDigitalShow' => ['label' => 'Maksimal Jumlah Koleksi', 'rules' => 'required|is_natural_no_zero'],
			]);

			if ($this->validation->withRequest($this->request)->run()) {
				set_setting_parameter('ShowKoleksiDigital', $this->request->getPost('ShowKoleksiDigital'));
				set_setting_parameter('KoleksiDigitalShow', $this->request->getPost('KoleksiDigitalShow'));
				// Beranda menyimpan cache data (is_home_cache); buang agar perubahan langsung tampil
				cache()->delete('home_index_data');
				set_message('toastr_msg', 'Pengaturan Koleksi Digital berhasil disimpan');
				set_message('toastr_type', 'success');
			} else {
				set_message('toastr_msg', implode('<br>', $this->validation->getErrors()));
				set_message('toastr_type', 'error');
			}
			return redirect()->to('/master-opac-koleksi-digital');
		}

		$this->data['setting'] = [
			'ShowKoleksiDigital' => get_setting_parameter('ShowKoleksiDigital'),
			'KoleksiDigitalShow' => get_setting_parameter('KoleksiDigitalShow'),
		];
		echo view('OpacKoleksiDigital\Views\index', $this->data);
	}
}
