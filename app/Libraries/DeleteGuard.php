<?php

namespace App\Libraries;

/**
 * Cek apakah sebuah data master masih dipakai tabel lain sebelum dihapus.
 *
 * Sebagian rujukan tidak punya foreign key (mis. collections.Location_id) atau ber-FK
 * ON DELETE SET NULL, sehingga menghapus master akan diam-diam mengosongkan data
 * transaksi. Data yang masih dipakai ditolak dihapus, dengan alasan yang jelas.
 */
class DeleteGuard
{
    /** Rujukan ke location_library.ID: tabel => [kolom, keterangan] */
    public const LOKASI_PERPUSTAKAAN = [
        'locations'         => ['LocationLibrary_id', 'lokasi ruang'],
        'collections'       => ['Location_Library_id', 'eksemplar'],
        'collectionloans'   => ['LocationLibrary_id', 'transaksi peminjaman'],
        'colloclib'         => ['LocLib_id', 'data lokasi koleksi'],
        'memberguesses'     => ['LOCATIONLOANS_ID', 'kunjungan buku tamu anggota'],
        'groupguesses'      => ['LocationLoans_ID', 'kunjungan buku tamu rombongan'],
    ];

    /** Rujukan ke locations.ID: tabel => [kolom, keterangan] */
    public const LOKASI_RUANG = [
        'collections'            => ['Location_id', 'eksemplar'],
        'catalogs'               => ['Location_id', 'katalog'],
        'bacaditempat'           => ['Location_Id', 'riwayat baca di tempat'],
        'bacaditempat_locations' => ['Location_ID', 'pengaturan baca di tempat'],
        'readinlocation'         => ['LocationId', 'riwayat baca di lokasi'],
        'memberguesses'          => ['Location_Id', 'kunjungan buku tamu anggota'],
        'groupguesses'           => ['Location_ID', 'kunjungan buku tamu rombongan'],
        'stockopnamedetail'      => ['CurrentLocationID', 'data stock opname'],
        'guestbook_kiosks'       => ['Location_id', 'kios buku tamu'],
        'layanan_perpustakaan'   => ['location_id', 'layanan perpustakaan'],
        'master_loker'           => ['locations_id', 'loker'],
    ];

    /**
     * @param array $references Salah satu konstanta di atas
     * @return string[] Daftar pemakaian, mis. ["12 eksemplar", "3 lokasi ruang"]; kosong = aman dihapus
     */
    public static function usages(array $references, int $id): array
    {
        $db = db_connect();
        $usages = [];

        foreach ($references as $table => [$column, $label]) {
            if (!$db->tableExists($table) || !$db->fieldExists($column, $table)) {
                continue;
            }
            $count = $db->table($table)->where($column, $id)->countAllResults();
            if ($count > 0) {
                $usages[] = number_format($count, 0, ',', '.') . ' ' . $label;
            }
        }

        return $usages;
    }

    /** Kalimat penolakan siap tampil, mis. "... masih dipakai oleh 12 eksemplar dan 3 lokasi ruang." */
    public static function message(string $subject, array $usages): string
    {
        $last = array_pop($usages);
        $list = $usages ? implode(', ', $usages) . ' dan ' . $last : $last;

        return $subject . ' tidak dapat dihapus karena masih dipakai oleh ' . $list
            . '. Pindahkan atau hapus data tersebut terlebih dahulu, atau nonaktifkan saja.';
    }
}
