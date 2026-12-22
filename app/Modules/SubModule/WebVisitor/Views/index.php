<?= $this->extend('App\Views\layout\main'); ?>
<?= $this->section('style') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/ina-skin.css') . '?v=' . filemtime(FCPATH . 'assets/css/ina-skin.css') ?>">
<?= $this->endSection('style') ?>

<?= $this->section('page') ?>
<div class="app-main__inner">
	<div class="app-page-title">
		<div class="page-title-wrapper">
			<div class="page-title-heading">
				<div class="page-title-icon"><i class="pe-7s-graph2 icon-gradient bg-strong-bliss"></i></div>
				<div>Pengunjung Web
					<div class="page-title-subheading">Rekap kunjungan halaman publik. Satu IP dihitung sekali per halaman per hari.</div>
				</div>
			</div>
		</div>
	</div>

	<div class="main-card mb-3 card"><div class="card-body">
		<?= get_message('message') ?>
		<form method="post" action="<?= base_url('web-visitor') ?>">
			<?= csrf_field() ?>
			<fieldset class="d-flex flex-wrap align-items-center m-0" style="gap:12px 28px">
				<legend class="sr-only">Pencatatan Pengunjung</legend>
				<span class="font-weight-bold" aria-hidden="true">Pencatatan Pengunjung</span>
				<?php foreach (['1' => 'Aktif', '0' => 'Nonaktif'] as $value => $label) : ?>
					<label class="d-inline-flex align-items-center m-0" style="gap:8px;cursor:pointer">
						<input type="radio" name="is_web_visitor" value="<?= $value ?>" <?= $is_active === ((string) $value === '1') ? 'checked' : '' ?> style="position:static;margin:0;width:18px;height:18px">
						<span><?= $label ?></span>
					</label>
				<?php endforeach; ?>
				<?php if (is_allowed('web-visitor/edit')) : ?>
					<button type="submit" class="btn btn-catalog-add">Simpan</button>
				<?php endif; ?>
			</fieldset>
		</form>
	</div></div>

	<div class="row">
		<?php foreach (['Hari Ini' => $today, 'Bulan Ini' => $month, 'Total' => $total] as $label => $stat) : ?>
			<div class="col-md-4">
				<div class="main-card mb-3 card"><div class="card-body">
					<div class="text-muted"><?= $label ?></div>
					<h3 class="mb-0"><?= number_format((int) $stat->visitors, 0, ',', '.') ?> <small>pengunjung</small></h3>
					<div><?= number_format((int) $stat->views, 0, ',', '.') ?> tayangan halaman</div>
				</div></div>
			</div>
		<?php endforeach; ?>
	</div>

	<div class="main-card mb-3 card"><div class="card-body">
		<form method="get" action="<?= base_url('web-visitor') ?>" class="form-inline">
			<label class="mr-2" for="from">Dari</label>
			<input type="date" class="form-control mr-3" name="from" id="from" value="<?= esc($from) ?>">
			<label class="mr-2" for="to">Sampai</label>
			<input type="date" class="form-control mr-3" name="to" id="to" value="<?= esc($to) ?>">
			<button type="submit" class="btn btn-catalog-add mr-2">Tampilkan</button>
			<button type="submit" class="btn btn-success mr-2" name="export" value="excel">Export Excel</button>
			<button type="submit" class="btn btn-danger" name="export" value="pdf">Export PDF</button>
		</form>
	</div></div>

	<div class="row">
		<div class="col-md-5">
			<div class="main-card mb-3 card">
				<div class="card-header">Kunjungan Harian</div>
				<div class="card-body table-responsive" style="max-height:420px;overflow:auto">
					<table class="table table-sm table-bordered">
						<thead><tr><th>Tanggal</th><th>Pengunjung</th><th>Tayangan</th></tr></thead>
						<tbody>
							<?php if (empty($daily)) : ?><tr><td colspan="3" class="text-center text-muted">Belum ada data.</td></tr><?php endif; ?>
							<?php foreach ($daily as $row) : ?>
								<tr><td><?= esc(date('d-m-Y', strtotime($row->tanggal))) ?></td><td><?= (int) $row->visitors ?></td><td><?= (int) $row->views ?></td></tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
		<div class="col-md-7">
			<div class="main-card mb-3 card">
				<div class="card-header">10 Halaman Terpopuler</div>
				<div class="card-body table-responsive">
					<table class="table table-sm table-bordered">
						<thead><tr><th>Halaman</th><th>Tayangan</th></tr></thead>
						<tbody>
							<?php if (empty($pages)) : ?><tr><td colspan="2" class="text-center text-muted">Belum ada data.</td></tr><?php endif; ?>
							<?php foreach ($pages as $row) : ?>
								<tr><td style="word-break:break-all"><?= esc($row->slug) ?></td><td><?= (int) $row->views ?></td></tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>

	<div class="main-card mb-3 card">
		<div class="card-header">100 Kunjungan Terakhir</div>
		<div class="card-body table-responsive">
			<table class="table table-sm table-hover table-bordered">
				<thead><tr><th>Waktu</th><th>Alamat IP</th><th>Halaman</th><th>Tayangan</th></tr></thead>
				<tbody>
					<?php if (empty($latest)) : ?><tr><td colspan="4" class="text-center text-muted">Belum ada data.</td></tr><?php endif; ?>
					<?php foreach ($latest as $row) : ?>
						<tr>
							<td class="text-nowrap"><?= esc(date('d-m-Y H:i', strtotime($row->updated_at))) ?></td>
							<td><?= esc($row->ip_address) ?></td>
							<td style="word-break:break-all"><?= esc($row->slug) ?></td>
							<td><?= (int) $row->hits ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
<?= $this->endSection('page') ?>
