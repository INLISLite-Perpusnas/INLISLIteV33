<script>
	// Muat wilayah (provinsi s.d. kelurahan). DB menyimpan nama, option memakai kode.
	$(document).ready(function () {
		// Info Anggota hanya untuk dilihat.
		$('#wrap_info_anggota').find('input, select, textarea').prop('disabled', true);

		$('#Province, #City, #District, #SubDistrict, #ProvinceNow, #CityNow, #DistrictNow, #SubDistrictNow').select2({
			placeholder: 'Pilih...',
			width: '100%'
		});

		loadRegionDataByName('Province', 'City', 'District', 'SubDistrict',
			<?= json_encode($member->Province ?? '') ?>,
			<?= json_encode($member->City ?? '') ?>,
			<?= json_encode($member->Kecamatan ?? '') ?>,
			<?= json_encode($member->Kelurahan ?? '') ?>
		);
		loadRegionDataByName('ProvinceNow', 'CityNow', 'DistrictNow', 'SubDistrictNow',
			<?= json_encode($member->ProvinceNow ?? '') ?>,
			<?= json_encode($member->CityNow ?? '') ?>,
			<?= json_encode($member->KecamatanNow ?? '') ?>,
			<?= json_encode($member->KelurahanNow ?? '') ?>
		);

		setupRegionHandlers('Province', 'City', 'District', 'SubDistrict');
		setupRegionHandlers('ProvinceNow', 'CityNow', 'DistrictNow', 'SubDistrictNow');
	});

	async function loadRegionDataByName(provinceId, cityId, districtId, subdistrictId, provName, cityName, distName, subdistName) {
		try {
			// --- PROVINSI ---
			const provResp = await axios.get(`<?= base_url('api/region/province') ?>`);
			var provCode = '';
			var provOutput = '<option value="">Pilih Provinsi</option>';
			provResp.data.forEach(function (item) {
				var sel = (provName && item.name.toUpperCase() === provName.toUpperCase());
				if (sel) provCode = item.code;
				provOutput += $('<option>', { value: item.code, text: item.name.toUpperCase(), selected: sel }).prop('outerHTML');
			});
			$('#' + provinceId).html(provOutput).trigger('change.select2');

			if (!provCode || !cityName) return;

			// --- KOTA ---
			const cityResp = await axios.get(`<?= base_url('api/region/city') ?>/` + provCode);
			var cityCode = '';
			var cityOutput = '<option value="">Pilih Kota</option>';
			cityResp.data.forEach(function (item) {
				var sel = (item.name.toUpperCase() === cityName.toUpperCase());
				if (sel) cityCode = item.code;
				cityOutput += $('<option>', { value: item.code, text: item.name.toUpperCase(), selected: sel }).prop('outerHTML');
			});
			$('#' + cityId).html(cityOutput).trigger('change.select2');

			if (!cityCode || !distName) return;

			// --- KECAMATAN ---
			const distResp = await axios.get(`<?= base_url('api/region/district') ?>/` + cityCode);
			var distCode = '';
			var distOutput = '<option value="">Pilih Kecamatan</option>';
			distResp.data.forEach(function (item) {
				var sel = (item.name.toUpperCase() === distName.toUpperCase());
				if (sel) distCode = item.code;
				distOutput += $('<option>', { value: item.code, text: item.name.toUpperCase(), selected: sel }).prop('outerHTML');
			});
			$('#' + districtId).html(distOutput).trigger('change.select2');

			if (!distCode || !subdistName) return;

			// --- KELURAHAN ---
			const subdistResp = await axios.get(`<?= base_url('api/region/sub_district') ?>/` + distCode);
			var subdistOutput = '<option value="">Pilih Kelurahan</option>';
			subdistResp.data.forEach(function (item) {
				var sel = (item.name.toUpperCase() === subdistName.toUpperCase());
				subdistOutput += $('<option>', { value: item.code, text: item.name.toUpperCase(), selected: sel }).prop('outerHTML');
			});
			$('#' + subdistrictId).html(subdistOutput).trigger('change.select2');
		} catch (err) {
			console.error('Error loading region data:', err);
		}
	}

	function setupRegionHandlers(provinceId, cityId, districtId, subdistrictId) {
		$(`#${provinceId}`).on('change', function () {
			var code = $(this).val();
			$(`#${cityId}, #${districtId}, #${subdistrictId}`).empty().trigger('change');
			if (code) {
				getData(`<?= base_url('api/region/city') ?>/${code}`, `#${cityId}`, '');
			}
		});

		$(`#${cityId}`).on('change', function () {
			var code = $(this).val();
			$(`#${districtId}, #${subdistrictId}`).empty().trigger('change');
			if (code) {
				getData(`<?= base_url('api/region/district') ?>/${code}`, `#${districtId}`, '');
			}
		});

		$(`#${districtId}`).on('change', function () {
			var code = $(this).val();
			$(`#${subdistrictId}`).empty().trigger('change');
			if (code) {
				getData(`<?= base_url('api/region/sub_district') ?>/${code}`, `#${subdistrictId}`, '');
			}
		});
	}

	// ========================================
	// ALAMAT SAMA CHECKBOX
	// ========================================

	$(document).ready(function () {
		$("#is_similar").on('change', function () {
			if ($(this).is(":checked")) {
				// Copy values
				$('#AddressNow').val($('#Address').val());
				$('#RTNow').val($('#RT').val());
				$('#RWNow').val($('#RW').val());

				// Clone region selects
				cloneSelect2('#Province', '#ProvinceNow');
				cloneSelect2('#City', '#CityNow');
				cloneSelect2('#District', '#DistrictNow');
				cloneSelect2('#SubDistrict', '#SubDistrictNow');

				// Hapus required dari alamat domisili karena sudah sama dengan KTP
				$('#ProvinceNow, #CityNow, #DistrictNow, #SubDistrictNow').removeAttr('required');
			} else {
				// Clear domisili fields
				$('#AddressNow, #RTNow, #RWNow').val('');
				$('#ProvinceNow, #CityNow, #DistrictNow, #SubDistrictNow').val(null).trigger('change');

				// Tambahkan kembali required
				$('#ProvinceNow, #CityNow, #DistrictNow, #SubDistrictNow').attr('required', 'required');
			}
		});
	});

	function cloneSelect2(sourceId, targetId) {
		var sourceVal = $(sourceId).val();
		var sourceText = $(sourceId).find('option:selected').text();

		// Clone all options
		var options = $(sourceId + ' option').clone();
		$(targetId).empty().append(options);
		$(targetId).val(sourceVal).trigger('change');
	}
</script>
