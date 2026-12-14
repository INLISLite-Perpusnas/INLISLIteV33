<?php
/**
 * Template Kertas Label Tom & Jerry 107 - Model TJ107-1 (Hanya Barcode)
 * Layout  : Barcode Code 128 + nomor barcode di bawahnya
 * Kertas  : lembar T&J 107 (160mm × 210mm) | Grid: 3 kolom × 10 baris = 30 label/hal
 * Ukuran label : 50mm × 18mm
 * Margin atas  : 15mm | kiri: 5mm | gap kolom: 0mm | gap baris: 0mm
 * Jika hasil cetak bergeser, sesuaikan konfigurasi grid di bawah.
 *
 * Variabel: $LabelData (array), $outputFormat (opsional, 'word')
 */

// ── Konfigurasi grid ────────────────────────────────────────────────────
$pageW      = 160.0;
$pageH      = 210.0;
$cols       = 3;
$rows       = 10;
$labelW     = 50.0;
$labelH     = 18.0;
$marginLeft = 5.0;
$marginTop  = 15.0;
$gapCol     = 0.0;
$gapRow     = 0.0;
$padding    = 2.0;   // jarak barcode dari tepi label (mm)

// ── Format Word: tabel HTML 3 kolom berisi gambar barcode ───────────────
if (isset($outputFormat) && $outputFormat == 'word') {
    $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();
    $html = '<table cellpadding="4" cellspacing="0" style="border-collapse:collapse;">';
    foreach (array_chunk($LabelData, $cols) as $chunk) {
        $html .= '<tr>';
        foreach ($chunk as $data) {
            $src = 'data:image/png;base64,' . base64_encode(
                $generator->getBarcode((string) $data['Barcode'], $generator::TYPE_CODE_128, 1, 30)
            );
            $html .= '<td style="width:' . $labelW . 'mm; height:' . $labelH . 'mm; text-align:center; vertical-align:middle; border:solid 1px #CCC; font-size:7pt;">'
                . '<img src="' . $src . '" style="width:' . ($labelW - 2 * $padding) . 'mm; height:9mm;"><br>'
                . htmlspecialchars((string) $data['Barcode'])
                . '</td>';
        }
        $html .= str_repeat('<td></td>', $cols - count($chunk)) . '</tr>';
    }
    echo $html . '</table>';
    return;
}

$pdf = new TCPDF('P', 'mm', [$pageW, $pageH], true, 'UTF-8', false);
$pdf->SetPrintHeader(false);
$pdf->SetPrintFooter(false);
$pdf->SetMargins(0, 0, 0, true);
$pdf->SetAutoPageBreak(false, 0);
$pdf->SetCellPadding(0);

$barcodeStyle = [
    'position'     => '',
    'align'        => 'C',
    'stretch'      => false,
    'fitwidth'     => true,
    'border'       => false,
    'hpadding'     => 0,
    'vpadding'     => 0,
    'fgcolor'      => [0, 0, 0],
    'bgcolor'      => false,
    'text'         => true,   // nomor barcode dicetak di bawah garis barcode
    'font'         => 'helvetica',
    'fontsize'     => 7,
    'stretchtext'  => 0,
];

$col = 0;
$row = 0;
$total = count($LabelData);
$idx = 0;

$pdf->AddPage();

foreach ($LabelData as $data) {
    $idx++;

    $x = $marginLeft + $col * ($labelW + $gapCol);
    $y = $marginTop  + $row * ($labelH + $gapRow);

    $pdf->write1DBarcode(
        (string) $data['Barcode'],
        'C128',
        $x + $padding,
        $y + $padding,
        $labelW - 2 * $padding,
        $labelH - 2 * $padding,
        0.4,
        $barcodeStyle,
        'N'
    );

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

$pdf->Output('label-tj107-1.pdf', 'D');
die;
