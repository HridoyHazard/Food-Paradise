<?php
/**
 * Services purchase receipt — PDF export (TCPDF).
 * Admin-only; prepared statements; values are HTML-escaped before rendering.
 */
require __DIR__ . '/includes/bootstrap.php';
require_admin();
require_upgraded();

$rows = db_all('SELECT id, title, provider, price, payment_method, is_active FROM services ORDER BY id');

require_once __DIR__ . '/tcpdf/tcpdf.php';

$pdf = new TCPDF('P', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetTitle(APP_NAME . ' — Purchase Receipt');
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->SetMargins(PDF_MARGIN_LEFT, '10', PDF_MARGIN_RIGHT);
$pdf->SetAutoPageBreak(true, 10);
$pdf->SetFont('helvetica', '', 11);
$pdf->AddPage();

$html = '
  <h1 align="center">' . e(APP_NAME) . '</h1>
  <h4>Services List &amp; Price Receipt</h4>
  <table border="1" cellspacing="0" cellpadding="4">
    <tr style="background-color:#EFEFEF;">
      <th width="10%"><b>Serial</b></th>
      <th width="32%"><b>Service Name</b></th>
      <th width="24%"><b>Provider</b></th>
      <th width="18%"><b>Price</b></th>
      <th width="16%"><b>Payment Method</b></th>
    </tr>';

foreach ($rows as $row) {
    // The core helvetica font has no glyph for the Bangla taka sign (U+09F3),
    // so the receipt prints the currency as "BDT" instead.
    $price = str_replace('৳', 'BDT ', (string) format_price($row['price']));
    $html .= '
    <tr>
      <td width="10%">' . (int) $row['id'] . '</td>
      <td width="32%">' . e($row['title']) . '</td>
      <td width="24%">' . e($row['provider']) . '</td>
      <td width="18%">' . e($price) . '</td>
      <td width="16%">' . e($row['payment_method']) . '</td>
    </tr>';
}

$html .= '</table>';

$pdf->writeHTML($html, true, false, true, false, '');
$pdf->Output('food-paradise-receipt.pdf', 'I');
