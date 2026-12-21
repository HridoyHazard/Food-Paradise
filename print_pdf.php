<?php
/**
 * Services purchase receipt — PDF export (TCPDF).
 * Admin-only; prepared statements; values are HTML-escaped before rendering.
 */
require __DIR__ . '/includes/bootstrap.php';
require_admin();

$rows = db_all('SELECT id, servicename, orgname, payment FROM members ORDER BY id');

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
  <h4>Purchase Receipt — Services</h4>
  <table border="1" cellspacing="0" cellpadding="4">
    <tr style="background-color:#EFEFEF;">
      <th width="12%"><b>Serial</b></th>
      <th width="34%"><b>Service Name</b></th>
      <th width="30%"><b>Organization</b></th>
      <th width="24%"><b>Payment Method</b></th>
    </tr>';

foreach ($rows as $row) {
    $html .= '
    <tr>
      <td width="12%">' . (int) $row['id'] . '</td>
      <td width="34%">' . e($row['servicename']) . '</td>
      <td width="30%">' . e($row['orgname']) . '</td>
      <td width="24%">' . e($row['payment']) . '</td>
    </tr>';
}

$html .= '</table>';

$pdf->writeHTML($html, true, false, true, false, '');
$pdf->Output('food-paradise-receipt.pdf', 'I');
