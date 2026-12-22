<form id="frm" method="post" action="<?= base_url(empty($mandiri) ? 'anggota/edit/' . $anggota->ID : 'anggota/online/simpan') ?>">
  <?= csrf_field() ?>
  <div class="form-group mt-1">
    <?php if (!$is_anggota) : ?>
      <div class="mb-3">
        <a target="_blank" href="<?= base_url('anggota/printanggota/' . $anggota->ID . '?slug=template-1'); ?>" data-toggle="tooltip" data-placement="top" title="Cetak Kartu (orientasi sesuai pengaturan tersimpan)" class="btn btn-lg btn-primary"><i class="fa fa-print"></i> Cetak Kartu Anggota
        </a>
        <a href="javascript:void(0);" data-href="<?= base_url('anggota/printkartubelakang/' . $anggota->ID . '?slug=template-2'); ?>" data-toggle="tooltip" data-placement="top" title="Cetak Kartu Belakang (orientasi sesuai pengaturan tersimpan)" class="btn btn-lg btn-primary remove-data"><i class="fa fa-print"></i> Cetak Kartu Belakang
        </a>
      </div>

      <a href="javascript:void(0);" data-href="<?= base_url('anggota/bebaspustaka/' . $anggota->ID); ?>" data-toggle="tooltip" data-placement="top" title="Cetak Kartu" class="btn btn-lg btn-primary cetak-kartu"><i class="fa fa-print"></i> Cetak Bebas pustaka
      </a>
    <?php endif; ?>
  </div>
  <!-- info personal -->
  <?= $this->include("Anggota\Views\section\component_update\info_personal"); ?>
  <!-- info anggota -->
  <div id="wrap_info_anggota">
    <?= $this->include("Anggota\Views\section\component_update\info_anggota"); ?>
  </div>
  <!-- info alamat -->
  <?= $this->include("Anggota\Views\section\component_update\info_alamat"); ?>
  <!-- info tambahan -->
  <?= $this->include("Anggota\Views\section\component_update\info_tambahan"); ?>
  <!-- upload foto -->
  <?php if (empty($mandiri)) : ?>
    <?= $this->include("Anggota\Views\section\component_update\upload_foto"); ?>
  <?php endif; ?>

  <div class="table-responsive my-4">
    <table class="table table-bordered table-striped mb-0">
      <tbody>
        <tr>
          <th scope="row">Dibuat Oleh</th>
          <td><?= $CreateBy ?></td>
        </tr>
        <tr>
          <th scope="row">Diperbarui Oleh</th>
          <td><?= $UpdateBy ?></td>
        </tr>
        <tr>
          <th scope="row">Dibuat Pada</th>
          <td><?= $anggota->CreateDate ?></td>
        </tr>
        <tr>
          <th scope="row">Diperbarui Pada</th>
          <td><?= $anggota->UpdateDate ?></td>
        </tr>
      </tbody>
    </table>
  </div>

  <div class="form-group mt-1">
    <button type="submit" class="btn btn-lg btn-primary" id="btn-submit" name="submit">
      <i class="fa fa-save"></i> Simpan
    </button>
  </div>

</form>