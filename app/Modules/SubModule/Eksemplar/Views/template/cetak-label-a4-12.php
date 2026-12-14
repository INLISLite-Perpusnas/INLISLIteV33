<?php
/**
 * Template Kertas A4 - Model A4-12 (Judul + Barcode, 24 Label/Halaman)
 * Layout  : Judul (maks. 2 baris) | Barcode Code 128 | *nomor barcode*
 * Kertas  : A4 (210mm × 297mm) | Grid: 3 kolom × 8 baris = 24 label/hal
 * Ukuran label : 60mm × 32mm
 * Margin atas  : 10mm | kiri: 10mm | gap kolom: 5mm | gap baris: 2.5mm
 *
 * Setiap label digambar di posisi tetap (bukan tabel HTML), jadi judul panjang
 * tidak menggeser label lain; judul yang tidak muat 2 baris diperkecil hurufnya.
 *
 * Variabel: $LabelData (array), $outputFormat (opsional, 'word')
 */

// ── Konfigurasi grid ────────────────────────────────────────────────────
$cols       = 3;
$rows       = 8;
$labelW     = 60.0;
$labelH     = 32.0;
$marginLeft = 10.0;
$marginTop  = 10.0;
$gapCol     = 5.0;
$gapRow     = 2.5;
$padding    = 2.0;

// ── Format Word: tabel HTML 3 kolom dengan ukuran sel tetap ─────────────
if (isset($outputFormat) && $outputFormat == 'word') {
    $html = '<table cellpadding="0" cellspacing="6" style="border-collapse:separate; table-layout:fixed;">';
    foreach (array_chunk($LabelData, $cols) as $chunk) {
        $html .= '<tr>';
        foreach ($chunk as $data) {
            $html .= '<td style="width:' . $labelW . 'mm; height:' . $labelH . 'mm; text-align:center; vertical-align:middle; border:solid 1px #CCC; font-size:8pt;">'
                . htmlspecialchars((string) $data['Title']) . '<br>'
                . '<img src="' . $data['BarcodePNG'] . '" style="width:' . ($labelW - 12) . 'mm; height:11mm;"><br>'
                . '*' . htmlspecialchars((string) $data['Barcode']) . '*'
                . '</td>';
        }
        $html .= str_repeat('<td style="width:' . $labelW . 'mm;"></td>', $cols - count($chunk)) . '</tr>';
    }
    echo $html . '</table>';
    return;
}

$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetPrintHeader(false);
$pdf->SetPrintFooter(false);
$pdf->SetMargins(0, 0, 0, true);
$pdf->SetAutoPageBreak(false, 0);
$pdf->SetCellPadding(0);
$pdf->SetDrawColor(204, 204, 204);
$pdf->SetLineWidth(0.2);

$barcodeStyle = [
    'align'    => 'C',
    'stretch'  => false,
    'fitwidth' => false,
    'border'   => false,
    'hpadding' => 0,
    'vpadding' => 0,
    'fgcolor'  => [0, 0, 0],
    'bgcolor'  => false,
    'text'     => false,
];

$innerW = $labelW - 2 * $padding;
$col = 0;
$row = 0;
$total = count($LabelData);
$idx = 0;

$pdf->AddPage();

foreach ($LabelData as $data) {
    $idx++;

    $x = $marginLeft + $col * ($labelW + $gapCol);
    $y = $marginTop  + $row * ($labelH + $gapRow);

    // Bingkai label
    $pdf->Rect($x, $y, $labelW, $labelH);

    // Judul: maks. 2 baris (tinggi 8mm), huruf diperkecil otomatis bila tidak muat
    $pdf->SetFont('helvetica', '', 8);
    $pdf->MultiCell($innerW, 8, (string) $data['Title'], 0, 'C', false, 1,
        $x + $padding, $y + $padding, true, 0, false, true, 8, 'M', true);

    // Barcode di tengah label
    $pdf->write1DBarcode((string) $data['Barcode'], 'C128',
        $x + $padding + 2, $y + 11, $innerW - 4, 13, 0.4, $barcodeStyle, 'N');

    // Nomor barcode
    $pdf->SetFont('helvetica', '', 8);
    $pdf->SetXY($x + $padding, $y + $labelH - $padding - 4.5);
    $pdf->Cell($innerW, 4.5, '*' . $data['Barcode'] . '*', 0, 0, 'C', false, '', 1);

    // ── Navigasi grid ──────────────────────────────────────────────────
    $col++;
    if ($col >= $cols) {
        $col = 0;
        $row++;
    }
    if ($row >= $rows) {
        $row = 0;
        $col = 0;
        if ($idx < $total) {
            $pdf->AddPage();
        }
    }
}

$pdf->Output('label-a4-12.pdf', 'D');
die;
