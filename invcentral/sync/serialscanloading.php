<?php
include(__DIR__ . '/../postfolder/connection.php');
require_once __DIR__ . '/../vendor/Spout/Autoloader/autoload.php';

$date=date_create(date('Y-m-d'));
date_sub($date,date_interval_create_from_date_string("0 day"));

  
$billdate = date_format($date,"d-M-y");

$scansfile = 'F:\Leafio\RAW\shop_serial_no - '.strtoupper($billdate).'.csv';

use Box\Spout\Reader\Common\Creator\ReaderEntityFactory;

$reader = ReaderEntityFactory::createReaderFromFile('.csv');
$reader->open($scansfile);


function convertDateFormat($dateStr) {
    $months = [
	    'JAN' => '01', 'FEB' => '02', 'MAR' => '03', 'APR' => '04',
	    'MAY' => '05', 'JUN' => '06', 'JUL' => '07', 'AUG' => '08',
	    'SEP' => '09', 'OCT' => '10', 'NOV' => '11', 'DEC' => '12'
	];

	list($day, $mon, $year) = explode('-', $dateStr);
	$monthNum = $months[strtoupper($mon)];
	$yearFull = '20' . $year;
	$formattedDate = sprintf('%04d-%02d-%02d', $yearFull, $monthNum, $day);

	return $formattedDate; 
}

$sql = "INSERT INTO serial_scans 
    (item_code, item_name, serial_number, shop_code, bill_no, bill_date, till_number, cashier_name, serial_check) 
    VALUES 
    (:item_code, :item_name, :serial_number, :shop_code, :bill_no, :bill_date, :till_number, :cashier_name, :serial_check)";

$stmt = $bdd->prepare($sql);

$bdd->beginTransaction();
    
$successCount = 0;
$errorCount = 0;

$currentRow = 0;

foreach ($reader->getSheetIterator() as $sheet) {
    foreach ($sheet->getRowIterator() as $row) {

    	if($currentRow > 5){

	    	$cells = $row->getCells();

	    	if($cells[1]->getValue() && $cells[0]->getValue() != 'Item coode') {
	    		$status = trim($cells[8]->getValue());
	    		
	    		try {
	    			$convertedDate = convertDateFormat($cells[5]->getValue());
		            $stmt->execute([
		                ':item_code' => $cells[0]->getValue(),
		                ':item_name' => $cells[1]->getValue(),
		                ':serial_number' => $cells[2]->getValue(),
		                ':shop_code' => $cells[3]->getValue(),
		                ':bill_no' => $cells[4]->getValue(),
		                ':bill_date' => $convertedDate,
		                ':till_number' => $cells[6]->getValue(),
		                ':cashier_name' => $cells[7]->getValue(),
		                ':serial_check' => $status
		            ]);
		            $successCount++;
		        } catch (PDOException $e) {
		            echo "Error inserting record: " . $e->getMessage() . "\n";
		            $errorCount++;
		        }
	    	}
	    }
	    $currentRow++;
    }
}

$bdd->commit();
    
echo "Successfully inserted $successCount records.\n";
if ($errorCount > 0) {
    echo "Failed to insert $errorCount records.\n";
}
