<?php
$request = service('request');
$slug = $request->getGet('slug') ?? '';
?>

<?= $this->extend('App\Views\layout\main'); ?>
<?= $this->section('style'); ?>
<style>
	tr.group,
	tr.group:hover {
		background-color: #F0F3F5 !important;
	}

	dl {
		display: grid;
		grid-template-columns: max-content auto;
	}

	dt {
		grid-column-start: 1;
		width: 100px;
		font-weight: normal;
	}

	dd {
		grid-column-start: 2;
	}
</style>
<link rel="stylesheet" href="<?= base_url('assets/css/ina-skin.css') . '?v=' . filemtime(FCPATH . 'assets/css/ina-skin.css') ?>">
<?= $this->endSection('style'); ?>

<?= $this->section('page'); ?>
<div class="app-main__inner">
	<div class="app-page-title">
		<div class="page-title-wrapper">
			<div class="page-title-heading">
				<div class="page-title-icon">
					<i class="pe-7s-refresh-2 icon-gradient bg-strong-bliss"></i>
				</div>
				<div>Pelanggaran
					<div class="page-title-subheading">Daftar semua Pelanggaran</div>
				</div>
			</div>
			<div class="page-title-actions">
				<nav class="" aria-label="breadcrumb">
					<ol class="breadcrumb">
						<li class="breadcrumb-item"><a href="<?= base_url('pelanggaran') ?>"><i class="fa fa-home"></i> Home</a></li>
						<li class="breadcrumb-item" aria-current="page">Pelanggaran</li>
					</ol>
				</nav>
			</div>
		</div>
	</div>

	<div class="main-card mb-3 card">
		<div class="card-header"><i class="header-icon lnr-list icon-gradient bg-plum-plate"> </i>Tabel Pelanggaran

		</div>
		<div class="card-body">
			<?= get_message('message'); ?>
			<table style="width: 100%;" id="tbl_data" class="table table-hover table-bordered">
				<thead class="bg-night-sky text-light">
					<tr>
						<th class="text-center" width="35">No</th>
						<th class="text-center" width="100">No. Barcode</th>
						<th class="text-center">Penerbit / Judul</th>
						<th class="text-center" width="150">Jenis Pelanggaran/ <br> Jenis Denda</th>
						<th class="text-center">Jumlah Pelanggaran</th>
						<th class="text-center" width="120">Jumlah Suspend</th>
						<th class="text-center" width="100">Tanggal Dicatat</th>
					</tr>
				</thead>
				<tbody>
				</tbody>
			</table>
		</div>
	</div>
</div>
<?= $this->endSection('page'); ?>

<?= $this->section('script'); ?>
<?= $this->include('Pelanggaran\Views\add_modal'); ?>
<?= $this->include('Pelanggaran\Views\update_modal'); ?>
<script>
	var groupColumn = 7;
	var t;
	$(document).ready(function() {
		t = $('#tbl_data').DataTable({
			"processing": true,
			"serverSide": true,
			"ajax": {
				"url": '<?php echo site_url('api/sirkulasi-pelanggaran/datatable/' . $slug) ?>',
			},
			"dom": "<'row mb-2'<'col-md-6 col-sm-12 text-left'l><'col-md-6 col-sm-12 text-right'f>>" +
				"<'row'<'col-md-12'tr>>" +
				"<'row mt-2'<'col-md-5 col-sm-12 text-left'i><'col-md-7 col-sm-12 d-flex justify-content-end'p>>",

			"pagingType": "full_numbers",
			"oLanguage": {
				"sSearch": "<i class='fa fa-search'></i> _INPUT_",
				"sLengthMenu": "_MENU_",
				"oPaginate": {
					"sNext": "<i class='fa fa-chevron-right'></i>",
					"sPrevious": "<i class='fa fa-chevron-left'></i>",
					"sLast": "<i class='fa fa-chevron-double-right'></i>",
					"sFirst": "<i class='fa fa-chevron-double-left'></i>",
				}
			},
			"columns": [{
					data: 'no',
					className: 'text-center',
					orderable: false
				},
				{
					data: 'NomorBarcode',
					className: 'text-nowrap',
					render: function(data, type, row) {
						if (!data) {
							return '-';
						}

						// Ambil text barcode dari HTML
						var barcode = $('<div>').html(data).text().trim();

						// Escape
						var barcodeAttr = $('<div>').text(barcode).html();

						return '<span class="barcode-copy"' +
							' data-barcode="' + barcodeAttr + '"' +
							' title="Klik untuk menyalin barcode"' +
							' style="' +
							'display:inline-flex;' +
							'align-items:center;' +
							'gap:5px;' +
							'padding:3px 5px;' +
							'border:1px solid transparent;' +
							'border-radius:4px;' +
							'background:transparent;' +
							'box-shadow:none;' +
							'cursor:pointer;' +
							'user-select:none;' +
							'transition:all .15s ease;' +
							'"' +
							' onmouseover="' +
							'this.style.background=\'#f8f9fa\';' +
							'this.style.borderColor=\'#dee2e6\';' +
							'this.style.boxShadow=\'0 2px 5px rgba(0,0,0,.12)\';' +
							'this.style.transform=\'translateY(-1px)\';' +
							'"' +
							' onmouseout="' +
							'this.style.background=\'transparent\';' +
							'this.style.borderColor=\'transparent\';' +
							'this.style.boxShadow=\'none\';' +
							'this.style.transform=\'translateY(0)\';' +
							'"' +
							'>' +
							'<span>' + barcodeAttr + '</span>' + '<i class="fa fa-copy text-primary barcode-copy-icon" style="opacity:.65;"></i>' +
							'</span>';
					}
				},
				{
					data: 'Title'
				},
				{
					data: 'JenisPelanggaran'
				},
				{
					data: 'JumlahDenda',
					className: 'text-right'
				},
				{
					data: 'JumlahSuspend',
					className: 'text-right'
				},
				{
					data: 'CreateDate'
				},
				{
					data: 'CollectionLoan_id',
					visible: false
				},
				{
					data: 'ID',
					visible: false
				},
				{
					data: 'Fullname',
					visible: false
				},
				{
					data: 'DueDate',
					visible: false
				},
				{
					data: 'Publisher',
					visible: false
				},
			],
			"columnDefs": [{
					targets: [0],
					searchable: false
				},
				{
					targets: [0, 2, 3, 4, 5],
					orderable: false
				},
				{
					targets: groupColumn,
					visible: false
				},
			],
			"order": [
				[6, "desc"]
			],
			"drawCallback": function(data, type, full, meta) {
				var api = this.api();
				var data = api.rows().data();
				var rows = api.rows({
					page: 'current'
				}).nodes();
				var last = null;

				api
					.column(groupColumn, {
						page: 'current'
					})
					.data()
					.each(function(group, i) {
						if (last !== group) {
							$(rows)
								.eq(i)
								.before('<tr class="group"><td colspan="7">' + group + '</td></tr>');
							last = group;
						}
					});

				$('.apply-status').bootstrapToggle();

				$(".apply-status").on('change', function() {
					var url = $(this).attr('data-href');
					var field = $(this).attr('data-field');
					var value = $(this).is(':checked');
					var data_post = 'field=' + field + '&value=' + value;

					$.ajax({
							url: url,
							type: 'POST',
							data: data_post,
						})
						.done(function(res) {
							console.log(res)

							if (res.error == false) {
								Swal.fire({
									title: 'Berhasil',
									html: res.message,
									type: 'success',
									showConfirmButton: false,
									timer: 5000,
								}).then(() => {});
							} else {
								Swal.fire({
									title: 'Gagal',
									text: res.message,
									type: 'error',
									showConfirmButton: false,
									timer: 5000
								}).then(() => {});
							}
						})
						.fail(function(res) {
							console.log(res);

							Swal.fire({
								title: 'Oups',
								text: 'Maaf, terjadi kesalahan. Coba beberapa saat lagi atau hubungi Admin',
								type: 'error',
								showConfirmButton: false,
								timer: 5000
							}).then(() => {});
						});
				});
			},
			"initComplete": function(settings, json) {
				var $searchInput = $('div.dataTables_filter input');
				$searchInput.unbind();
				$searchInput.bind('keyup', function(e) {
					if (e.keyCode == 13) {
						if (this.value.length == 0) {
							t.search('').draw();
						}

						if (this.value.length >= 3) {
							t.search(this.value).draw();
						}
					}
				});
			}
		});
	});

	$(document).on('click', '.barcode-copy', function() {
		var $element = $(this);
		var barcode = $element.attr('data-barcode');
		var $icon = $element.find('.barcode-copy-icon');

		navigator.clipboard.writeText(barcode).then(function() {

			// Ubah icon copy -> check
			$icon
				.removeClass('fa-copy text-primary')
				.addClass('fa-check text-success');

			// Kembalikan setelah 1 detik
			setTimeout(function() {
				$icon
					.removeClass('fa-check text-success')
					.addClass('fa-copy text-primary');
			}, 1000);

		}).catch(function(err) {
			console.error('Gagal menyalin barcode:', err);
		});
	});

	// ===== Edit langsung Jumlah Pelanggaran (denda) & Jumlah Suspend =====
	// Klik sel -> input angka; Enter / klik di luar = simpan, Esc = batal
	$(document).on('click', '#tbl_data .inline-edit:not(.editing)', function() {
		var $cell = $(this);
		var field = $cell.data('field');
		var isSuspend = field === 'JumlahSuspend';
		var original = String($cell.data('value'));
		var $display = $cell.children().detach();

		var $input = $('<input type="number" min="0" class="form-control form-control-sm text-right">')
			.attr('step', isSuspend ? '1' : 'any')
			.css({ width: isSuspend ? '90px' : '130px', display: 'inline-block' })
			.val(original);
		$cell.addClass('editing').append($input);
		$input.trigger('focus').trigger('select');

		var done = false;

		function restore() {
			$input.remove();
			$cell.removeClass('editing').append($display);
		}

		function save() {
			if (done) return;
			done = true;
			var value = $.trim($input.val());
			if (value === original) {
				restore();
				return;
			}
			$input.prop('disabled', true);
			$.post('<?= site_url('api/sirkulasi-pelanggaran/update_field') ?>/' + $cell.data('id'), {
					field: field,
					value: value
				})
				.done(function(res) {
					if (res.error === false) {
						$cell.data('value', String(res.value));
						$display.filter('.inline-display').text(res.display);
						restore();
						Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, showConfirmButton: false, timer: 1500 });
					} else {
						restore();
						Swal.fire({ icon: 'error', title: 'Gagal', text: res.message });
					}
				})
				.fail(function() {
					restore();
					Swal.fire({ icon: 'error', title: 'Oups', text: 'Maaf, terjadi kesalahan. Coba beberapa saat lagi atau hubungi Admin' });
				});
		}

		$input.on('keydown', function(e) {
			if (e.key === 'Enter') {
				e.preventDefault();
				save();
			} else if (e.key === 'Escape') {
				done = true;
				restore();
			}
		}).on('blur', save).on('click', function(e) {
			e.stopPropagation();
		});
	});

	$('#tbl_data tbody').on('click', 'tr.group', function() {
		var currentOrder = table.order()[0];
		if (currentOrder[0] === groupColumn && currentOrder[1] === 'asc') {
			table.order([groupColumn, 'desc']).draw();
		} else {
			table.order([groupColumn, 'asc']).draw();
		}
	});

	$("body").on("click", ".remove-data", function() {
		var url = $(this).attr('data-href');
		console.log(url);
		Swal.fire({
			title: '<?= lang('App.swal.are_you_sure') ?>',
			text: "<?= lang('App.swal.can_not_be_restored') ?>",
			type: 'warning',
			showCancelButton: true,
			confirmButtonColor: '#3085d6',
			cancelButtonColor: '#dd6b55',
			confirmButtonText: '<?= lang('App.btn.yes') ?>',
			cancelButtonText: '<?= lang('App.btn.no') ?>'
		}).then((result) => {
			if (result.value) {
				window.location.href = url;
			}
		});
		return false;
	});
</script>
<?= $this->endSection('script'); ?>