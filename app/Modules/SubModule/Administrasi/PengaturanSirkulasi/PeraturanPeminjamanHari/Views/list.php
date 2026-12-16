<?php
$request = service('request');
$slug = $request->getGet('slug') ?? '';
?>

<?= $this->extend('App\Views\layout\main'); ?>
<?= $this->section('style'); ?>
<link rel="stylesheet" href="<?= base_url('assets/css/ina-skin.css') . '?v=' . filemtime(FCPATH . 'assets/css/ina-skin.css') ?>">
<?= $this->endSection('style'); ?>

<?= $this->section('page'); ?>
<div class="app-main__inner">
    <div class="app-page-title">
        <div class="page-title-wrapper">
            <div class="page-title-heading">
                <div class="page-title-icon">
                    <i class="pe-7s-server icon-gradient bg-strong-bliss"></i>
                </div>
                <div>Peraturan Peminjaman Hari
                    <div class="page-title-subheading">Daftar semua Peraturan Peminjaman Hari</div>
                </div>
            </div>
            <div class="page-title-actions">
                <nav class="" aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?= base_url('jenisbahan') ?>"><i class="fa fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item" aria-current="page">Pengaturan Sirkulasi</li>
                        <li class="breadcrumb-item" aria-current="page">Peraturan Peminjaman Hari</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    <div class="main-card mb-3 card">
        <div class="card-header"><i class="header-icon lnr-list icon-gradient bg-plum-plate"> </i>Tabel Peraturan Peminjaman Hari
            <div class="btn-actions-pane-right actions-icon-btn">
                      <a data-bs-toggle="modal" data-bs-target="#modal_create" data-toggle="modal" data-target="#modal_create" href="javascript:void(0);" class="btn btn-catalog-add" title="Tambah"><i class="fa fa-plus"></i> Peraturan Hari</a>
            </div>
        </div>
        <div class="card-body">
            <?= get_message('message'); ?>
            <table style="width: 100%;" id="tbl_data" class="table table-hover table-striped table-bordered">
                <thead>
                    <tr>
                        <th class="text-center" width="35">No</th>
                        <th class="text-center">Hari</th>
                        <th class="text-center">Maks Pinjam koleksi</th>
                        <th class="text-center">Maks Lama Pinjam(Hari)</th>
                        <th class="text-center">Satuan Tenor Denda</th>
                        <th class="text-center">Lama Skorsing</th>
                        <th class="text-center">Maks.Lama Perpanjangan(Hari)</th>
                        <th class="text-center">Maks.Banyaknya Perpanjangan</th>
                        <th class="text-center" width="80">Status</th>
                        <th class="text-center" style="min-width: 200px;">Aksi</th>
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
<?= $this->include('PeraturanPeminjamanHari\Views\add_modal'); ?>
<?= $this->include('PeraturanPeminjamanHari\Views\update_modal'); ?>
<script>
    var t;
    var dayNames = ["Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu", "Minggu"];

    $(document).ready(function() {
        t = $('#tbl_data').DataTable({
            "searching": false,
            "processing": true,
            "serverSide": true,
             scrollX    : true,
             scrollCollapse: true,
            "ajax": {
                "url": '<?php echo site_url('api/peraturan-peminjaman-hari/datatable/' . $slug) ?>',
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
                    data: 'Hari',
                    className: 'text-center',
                    render: function(data) {
                        // Map the numerical value to the corresponding day name
                        return dayNames[data - 1] || '';
                    }
                },
                {
                    data: 'MaxPinjamKoleksi',
                    className: 'text-center'
                },
                {
                    data: 'MaxLoanDays',
                    className: 'text-center'
                },
                {
                    data: 'DendaTenorJumlah',
                    className: 'text-center'
                },
                {
                    data: 'DaySuspend',
                    className: 'text-center'
                },
                {
                    data: 'DayPerpanjang',
                    className: 'text-center'
                },
                {
                    data: 'CountPerpanjang',
                    className: 'text-center'
                },
                {
                    data: 'active',
                    className: 'text-center'
                },
                {
                    data: 'action',
                    className: 'text-center',
                    orderable: false
                },
            ],
            // "columnDefs": [
            // 	{ targets: [0,3,4], searchable: false},
            // 	{ targets: [0,4], orderable: false},
            // ],
            "order": [
                [1, "asc"]
            ],
            "drawCallback": function(data, type, full, meta) {
                var api = this.api();
                var data = api.rows().data();
                $('[data-toggle="tooltip"]').tooltip();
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