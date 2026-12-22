<?= $this->extend('App\Views\layout\main'); ?>
<?= $this->section('style') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/ina-skin.css') . '?v=' . filemtime(FCPATH . 'assets/css/ina-skin.css') ?>">
<?= $this->endSection('style') ?>

<?= $this->section('page') ?>
<div class="app-main__inner">
	<div class="app-page-title">
		<div class="page-title-wrapper">
			<div class="page-title-heading">
				<div class="page-title-icon"><i class="pe-7s-link icon-gradient bg-strong-bliss"></i></div>
				<div><?= esc($title) ?>
					<div class="page-title-subheading">Tautan layanan di luar aplikasi yang tampil di beranda.</div>
				</div>
			</div>
		</div>
	</div>
	<div class="main-card mb-3 card">
		<div class="card-header justify-content-between">
			<span>Daftar Layanan Eksternal</span>
			<?php if (is_allowed('layanan-eksternal/create')) : ?>
				<a href="<?= base_url('layanan-eksternal/create') ?>" class="btn btn-catalog-add">Tambah</a>
			<?php endif; ?>
		</div>
		<div class="card-body">
			<?= get_message('message') ?>
			<div class="table-responsive">
				<table class="table table-hover table-bordered">
					<thead>
						<tr><th>Urutan</th><th>Logo</th><th>Nama Layanan</th><th>Link Eksternal</th><th>Status</th><th>Aksi</th></tr>
					</thead>
					<tbody>
						<?php if (empty($rows)) : ?>
							<tr><td colspan="6" class="text-center text-muted">Belum ada data.</td></tr>
						<?php endif; ?>
						<?php foreach ($rows as $row) : ?>
							<tr>
								<td><?= (int) $row->sort ?></td>
								<td><img src="<?= base_url('uploads/layanan-eksternal/' . $row->logo) ?>" alt="" style="height:40px;max-width:80px;object-fit:contain"></td>
								<td><?= esc($row->nama) ?></td>
								<td><a href="<?= esc($row->link) ?>" target="_blank" rel="noopener noreferrer"><?= esc($row->link) ?></a></td>
								<td><?= $row->active ? 'Aktif' : 'Nonaktif' ?></td>
								<td class="text-nowrap">
									<?php if (is_allowed('layanan-eksternal/edit')) : ?>
										<a href="<?= base_url('layanan-eksternal/edit/' . $row->id) ?>" class="btn btn-sm btn-warning">Ubah</a>
									<?php endif; ?>
									<?php if (is_allowed('layanan-eksternal/delete')) : ?>
										<form method="post" action="<?= base_url('layanan-eksternal/delete/' . $row->id) ?>" class="d-inline" onsubmit="return confirm('Hapus layanan ini?')">
											<?= csrf_field() ?>
											<button type="submit" class="btn btn-sm btn-danger">Hapus</button>
										</form>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>
<?= $this->endSection('page') ?>
