<?php

namespace WebVisitor\Controllers;

class WebVisitor extends \Base\Controllers\BaseController
{
	public function index()
	{
		if (!is_allowed('web-visitor/access', null, false)) {
			set_message('swal_icon', 'error');
			set_message('swal_title', 'Akses Ditolak');
			set_message('swal_text', lang('App.permission.not.have'));
			return redirect()->to('/dashboard');
		}

		if ($this->request->getMethod() === 'POST') {
			if (!is_allowed('web-visitor/edit', null, false)) {
				set_message('swal_icon', 'error');
				set_message('swal_title', 'Akses Ditolak');
				set_message('swal_text', lang('App.permission.not.have'));
			} else {
				set_setting_parameter('is_web_visitor', $this->request->getPost('is_web_visitor') === '1' ? '1' : '0');
				set_message('toastr_msg', 'Pengaturan pencatatan pengunjung berhasil disimpan');
				set_message('toastr_type', 'success');
			}
			return redirect()->to('/web-visitor');
		}

		$from = $this->validDate($this->request->getGet('from'), date('Y-m-d', strtotime('-29 days')));
		$to = $this->validDate($this->request->getGet('to'), date('Y-m-d'));
		$db = db_connect();

		// Pengunjung = IP unik per hari; tayangan = total hits
		$summary = static function (?string $start, ?string $end) use ($db) {
			$builder = $db->table('c_visitors')
				->select('COUNT(DISTINCT ip_address, DATE(`timestamp`)) AS visitors, COALESCE(SUM(hits), 0) AS views', false);
			if ($start !== null) {
				$builder->where('timestamp >=', $start . ' 00:00:00')->where('timestamp <=', $end . ' 23:59:59');
			}
			return $builder->get()->getRow();
		};
		$range = static fn () => $db->table('c_visitors')
			->where('timestamp >=', $from . ' 00:00:00')
			->where('timestamp <=', $to . ' 23:59:59');

		$this->data['title'] = 'Pengunjung Web';
		$this->data['is_active'] = setting_enabled('is_web_visitor', true);
		$this->data['from'] = $from;
		$this->data['to'] = $to;
		$this->data['today'] = $summary(date('Y-m-d'), date('Y-m-d'));
		$this->data['month'] = $summary(date('Y-m-01'), date('Y-m-d'));
		$this->data['total'] = $summary(null, null);
		$this->data['daily'] = $range()
			->select('DATE(`timestamp`) AS tanggal, COUNT(DISTINCT ip_address) AS visitors, SUM(hits) AS views', false)
			->groupBy('tanggal')->orderBy('tanggal', 'DESC')->get()->getResult();
		$this->data['pages'] = $range()
			->select('slug, SUM(hits) AS views', false)
			->groupBy('slug')->orderBy('views', 'DESC')->limit(10)->get()->getResult();
		$this->data['latest'] = $range()
			->select('ip_address, slug, hits, updated_at')
			->orderBy('updated_at', 'DESC')->limit(100)->get()->getResult();

		// Export memakai ?export= pada rute yang sama, jadi tidak perlu izin baru
		$export = $this->request->getGet('export');
		if ($export === 'excel') {
			return $this->exportExcel($range, $this->data['daily'], $from, $to);
		}
		if ($export === 'pdf') {
			return $this->exportPdf($from, $to);
		}

		return view('WebVisitor\Views\index', $this->data);
	}

	private function exportExcel(\Closure $range, array $daily, string $from, string $to)
	{
		$pages = $range()->select('slug, SUM(hits) AS views', false)
			->groupBy('slug')->orderBy('views', 'DESC')->get()->getResult();
		$visits = $range()->select('updated_at, ip_address, slug, hits')
			->orderBy('updated_at', 'DESC')->get()->getResult();

		$sheets = [
			'Harian' => [['Tanggal', 'Pengunjung', 'Tayangan'], array_map(
				static fn ($r) => [$r->tanggal, (int) $r->visitors, (int) $r->views], $daily)],
			'Halaman' => [['Halaman', 'Tayangan'], array_map(
				static fn ($r) => [(string) $r->slug, (int) $r->views], $pages)],
			'Kunjungan' => [['Waktu', 'Alamat IP', 'Halaman', 'Tayangan'], array_map(
				static fn ($r) => [(string) $r->updated_at, (string) $r->ip_address, (string) $r->slug, (int) $r->hits], $visits)],
		];

		$spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
		$spreadsheet->removeSheetByIndex(0);
		foreach ($sheets as $title => [$header, $rows]) {
			$sheet = $spreadsheet->createSheet();
			$sheet->setTitle($title);
			foreach (array_merge([$header], $rows) as $i => $row) {
				foreach ($row as $j => $value) {
					// Teks ditulis eksplisit agar isi URL tidak pernah dibaca sebagai rumus
					$sheet->setCellValueExplicit(
						\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($j + 1) . ($i + 1),
						$value,
						is_int($value) ? 'n' : 's'
					);
				}
			}
			$last = $sheet->getHighestColumn();
			$sheet->getStyle('A1:' . $last . '1')->getFont()->setBold(true);
			foreach (range('A', $last) as $column) {
				$sheet->getColumnDimension($column)->setAutoSize(true);
			}
		}
		$spreadsheet->setActiveSheetIndex(0);

		ob_start();
		(new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
		return $this->response->download("pengunjung-web_{$from}_{$to}.xlsx", ob_get_clean());
	}

	private function exportPdf(string $from, string $to)
	{
		$dompdf = new \Dompdf\Dompdf();
		$dompdf->loadHtml(view('WebVisitor\Views\pdf', $this->data));
		$dompdf->setPaper('A4', 'portrait');
		$dompdf->render();
		return $this->response->download("pengunjung-web_{$from}_{$to}.pdf", $dompdf->output());
	}

	private function validDate($value, string $default): string
	{
		$date = \DateTime::createFromFormat('Y-m-d', (string) $value);
		return $date && $date->format('Y-m-d') === $value ? $value : $default;
	}
}
