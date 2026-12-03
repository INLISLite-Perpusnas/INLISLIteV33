<?php
/**
 * Nomor panggil untuk sel label TCPDF, ditengahkan secara vertikal.
 *
 * TCPDF mengabaikan vertical-align pada <td>, jadi isi sel selalu menempel di atas.
 * Helper ini menambahkan spacer di atas nomor panggil setinggi setengah sisa ruang:
 * $boxLines = tinggi sel dalam satuan baris teks (pada ukuran font sel), lalu
 * spacer = ($boxLines - jumlah baris nomor panggil) / 2 baris.
 */
if (!function_exists('label_callnumber_parts')) {
    function label_callnumber_parts($callNumber): array
    {
        return array_values(array_filter(preg_split('/[\s\/]+/', trim((string) $callNumber)), 'strlen'));
    }
}

if (!function_exists('label_callnumber_html')) {
    /**
     * @param mixed $callNumber Nomor panggil, dipecah per spasi atau "/" menjadi baris
     * @param float $boxLines   Tinggi sel dalam baris teks
     * @param float $fontPt     Ukuran font sel (pt) untuk menghitung tinggi spacer
     */
    function label_callnumber_html($callNumber, float $boxLines, float $fontPt = 12): string
    {
        $parts  = label_callnumber_parts($callNumber);
        $spacer = ($boxLines - count($parts)) / 2;
        $top    = $spacer > 0.1
            ? '<span style="font-size:' . round($spacer * $fontPt, 1) . 'pt;">&nbsp;</span><br>'
            : '';

        return $top . implode('<br>', array_map('htmlspecialchars', $parts));
    }
}
