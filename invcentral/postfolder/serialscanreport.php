<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require '../vendor/autoload.php';
require_once '../vendor/Spout/Autoloader/autoload.php';

include('connection.php');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;


use Box\Spout\Reader\Common\Creator\ReaderEntityFactory;

$startDate = htmlspecialchars($_GET['startDate']);
$endDate = htmlspecialchars($_GET['endDate']);

$sql = "SELECT 
    shop_code AS ShopCode,
    bill_date As BillDate,
    COUNT(*) AS Qty,
    SUM(CASE WHEN serial_check = 'Y' THEN 1 ELSE 0 END) AS `MatchedQty`,
    SUM(CASE WHEN serial_check = 'N' THEN 1 ELSE 0 END) AS `NotMatchedQty`,
    (SUM(CASE WHEN serial_check = 'N' THEN 1 ELSE 0 END)) AS `Difference`,
    CONCAT(ROUND((SUM(CASE WHEN serial_check = 'N' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 0), ' %') AS `Diff`
FROM serial_scans
WHERE 
	bill_date >= ?
	AND bill_date <= ?
GROUP BY shop_code, bill_date
ORDER BY shop_code";

$req = $bdd->prepare($sql);
$req->execute(array(htmlspecialchars($startDate), htmlspecialchars($endDate)));
$results = $req->fetchAll(PDO::FETCH_ASSOC);


$spreadsheet = new Spreadsheet();
$summarysheet = $spreadsheet->getActiveSheet(0);
$summarysheet->setTitle('Summary');

$summarysheet->setCellValue('B2', 'Serial Number Scanner Analysis');
$summarysheet->getStyle('B2:H2')->getFont()->setColor(
    new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_WHITE)
);

$summarysheet->mergeCells('B2:H2');
$summarysheet->getStyle('B2:H2')->applyFromArray([
    'alignment' => [
        'wrapText' => true,
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '0070c0'] //ffc000
    ],
    'font' => [
        'bold' => true,
        'size' => 20
    ]
]);


$summarysheet->getStyle('B5:H5')
	->applyFromArray([
	    'font' => [
	        'bold' => true,
	        'size' => 13,
	    ],
	    'fill' => [
	        'fillType' => Fill::FILL_SOLID,
	        'startColor' => ['rgb' => '305496'] //ffc000
	    ],
	]);

$summarysheet->getStyle('A5:H5')->getFont()->setColor(
    new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_WHITE)
);
		

$summarysheet->getStyle('G5')->applyFromArray([
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'ff0000'] 
    ]
]);

$summarysheet->getStyle('H5')->applyFromArray([
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'ffc7ce'] 
    ]
]);
$summarysheet->getStyle('H5')->getFont()->setColor(
    new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_RED)
);


if($startDate != $endDate) {
	$summarysheet->setCellValue('A5', 'Bill Date');
	$summarysheet->getStyle('A5')->applyFromArray([
	    'fill' => [
	        'fillType' => Fill::FILL_SOLID,
	        'startColor' => ['rgb' => '305496'] 
	    ],'font' => [
	        'bold' => true,
	        'size' => 12
	    ]
	]);
}

$summarysheet->setCellValue('B5', 'ShopCode');
$summarysheet->setCellValue('C5', 'Shop Name');
$summarysheet->setCellValue('D5', 'Total Serial Item Sale Qty');
$summarysheet->setCellValue('E5', 'Matched Serial Number Qty');
$summarysheet->setCellValue('F5', 'Not Matched Serial Number Qty');
$summarysheet->setCellValue('G5', 'Difference');
$summarysheet->setCellValue('H5', 'Diff %');


$extensiondate = $startDate != $endDate ? ' / '.aDate($endDate) : "";
$summarysheet->setCellValue('B3', 'Date');
$summarysheet->setCellValue('C3', aDate($startDate).$extensiondate);

$currentRow = 6;


foreach ($results as $row) {
    $diffPercent = (int)str_replace('%', '', $row['Diff']);
 
    if($startDate != $endDate) $summarysheet->setCellValue('A'.$currentRow, aDate($row['BillDate']));
    $summarysheet->setCellValue('B'.$currentRow, $row['ShopCode']);
	$summarysheet->setCellValue('C'.$currentRow, isset($shops[$row['ShopCode']]) ? $shops[$row['ShopCode']] : $row['ShopCode']);
	$summarysheet->setCellValue('D'.$currentRow, $row['Qty']);
	$summarysheet->setCellValue('E'.$currentRow, $row['MatchedQty']);
	$summarysheet->setCellValue('F'.$currentRow, $row['NotMatchedQty']);
	$summarysheet->setCellValue('G'.$currentRow, $row['Difference']);
	$summarysheet->setCellValue('H'.$currentRow, $row['Diff']);

	if($diffPercent >= 50){
		$summarysheet->getStyle('H'.$currentRow)->applyFromArray([
		    'fill' => [
		        'fillType' => Fill::FILL_SOLID,
		        'startColor' => ['rgb' => 'ffc7ce'] 
		    ]
		]);
	}

	$currentRow++;

}

$summarysheet->getColumnDimension('A')->setWidth(15);
$summarysheet->getColumnDimension('B')->setWidth(15);
$summarysheet->getColumnDimension('C')->setWidth(30);
$summarysheet->getColumnDimension('D')->setWidth(30);
$summarysheet->getColumnDimension('E')->setWidth(30);
$summarysheet->getColumnDimension('F')->setWidth(30);
$summarysheet->getColumnDimension('G')->setWidth(30);
$summarysheet->getColumnDimension('H')->setWidth(15);


$summarysheet->getStyle('B5:H'.($currentRow-1))->applyFromArray([
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN
        ]
    ]
]);
if($startDate != $endDate) {
	$summarysheet->getStyle('A5:A'.($currentRow-1))->applyFromArray([
	    'borders' => [
	        'allBorders' => [
	            'borderStyle' => Border::BORDER_THIN
	        ]
	    ]
	]);
}


$filename = 'Serial Scan Summary.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
return $filename;
?>