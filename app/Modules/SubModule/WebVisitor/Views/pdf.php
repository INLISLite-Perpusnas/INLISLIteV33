<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<style>
		body { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
		h2 { margin: 0; }
		h3 { margin: 16px 0 6px; }
		table { width: 100%; border-collapse: collapse; }
		th, td { border: 1px solid #999; padding: 4px; text-align: left; word-wrap: break-word; }
		th { background: #eee; }
	</style>
</head>
<body>
	<h2>Laporan Pengunjung Web</h2>
	<div>Periode <?= esc(date('d-m-Y', strtotime($from))) ?> s.d. <?= esc(date('d-m-Y', strtotime($to))) ?></div>

	<h3>Kunjungan Harian</h3>
	<table>
		<tr><th>Tanggal</th><th>Pengunjung</th><th>Tayangan</th></tr>
		<?php foreach ($daily as $row) : ?>
			<tr><td><?= esc(date('d-m-Y', strtotime($row->tanggal))) ?></td><td><?= (int) $row->visitors ?></td><td><?= (int) $row->views ?></td></tr>
		<?php endforeach; ?>
		<?php if (empty($daily)) : ?><tr><td colspan="3">Belum ada data.</td></tr><?php endif; ?>
	</table>

	<h3>10 Halaman Terpopuler</h3>
	<table>
		<tr><th>Halaman</th><th>Tayangan</th></tr>
		<?php foreach ($pages as $row) : ?>
			<tr><td><?= esc($row->slug) ?></td><td><?= (int) $row->views ?></td></tr>
		<?php endforeach; ?>
		<?php if (empty($pages)) : ?><tr><td colspan="2">Belum ada data.</td></tr><?php endif; ?>
	</table>

	<h3>100 Kunjungan Terakhir</h3>
	<table>
		<tr><th>Waktu</th><th>Alamat IP</th><th>Halaman</th><th>Tayangan</th></tr>
		<?php foreach ($latest as $row) : ?>
			<tr><td><?= esc(date('d-m-Y H:i', strtotime($row->updated_at))) ?></td><td><?= esc($row->ip_address) ?></td><td><?= esc($row->slug) ?></td><td><?= (int) $row->hits ?></td></tr>
		<?php endforeach; ?>
		<?php if (empty($latest)) : ?><tr><td colspan="4">Belum ada data.</td></tr><?php endif; ?>
	</table>
</body>
</html>
