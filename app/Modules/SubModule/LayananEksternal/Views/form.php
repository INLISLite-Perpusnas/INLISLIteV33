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
	<div class="row">
		<div class="col-md-8">
			<div class="main-card mb-3 card">
				<div class="card-body">
					<?php if (!empty($errors)) : ?>
						<div class="alert alert-danger"><?= implode('<br>', array_map('esc', $errors)) ?></div>
					<?php endif; ?>
					<form method="post" action="<?= current_url() ?>" enctype="multipart/form-data">
						<?= csrf_field() ?>
						<div class="form-group">
							<label for="nama">Nama Layanan *</label>
							<input type="text" class="form-control" name="nama" id="nama" maxlength="100" required value="<?= esc(old('nama', $row->nama ?? '')) ?>">
						</div>
						<div class="form-group">
							<label for="link">Link Eksternal *</label>
							<input type="url" class="form-control" name="link" id="link" maxlength="500" required placeholder="https://" value="<?= esc(old('link', $row->link ?? '')) ?>">
						</div>
						<div class="form-group">
							<label for="logo">Logo Layanan <?= $row ? '(kosongkan jika tidak diganti)' : '*' ?></label>
							<?php if (!empty($row->logo)) : ?>
								<div class="mb-2"><img src="<?= base_url('uploads/layanan-eksternal/' . $row->logo) ?>" alt="" style="height:60px"></div>
							<?php endif; ?>
							<input type="file" class="form-control-file" name="logo" id="logo" accept=".png,.jpg,.jpeg,.webp" <?= $row ? '' : 'required' ?>>
							<small class="form-text text-muted">PNG, JPG, atau WEBP. Maksimal 2 MB.</small>
						</div>
						<div class="form-group">
							<label for="sort">Urutan *</label>
							<input type="number" min="0" class="form-control" name="sort" id="sort" required value="<?= esc(old('sort', $row->sort ?? 1)) ?>">
						</div>
						<div class="form-check mb-3">
							<input type="checkbox" class="form-check-input" name="active" id="active" value="1" <?= ($row->active ?? 1) ? 'checked' : '' ?>>
							<label class="form-check-label" for="active">Tampilkan di beranda</label>
						</div>
						<button type="submit" class="btn btn-catalog-add">Simpan</button>
						<a href="<?= base_url('layanan-eksternal') ?>" class="btn btn-light">Batal</a>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>
<?= $this->endSection('page') ?>
