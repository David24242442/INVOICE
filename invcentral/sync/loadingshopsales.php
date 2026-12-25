<?php
include(__DIR__ . '/../postfolder/connection.php');
require_once __DIR__ . '/../vendor/Spout/Autoloader/autoload.php';


$date=date_create(date('Y-m-d'));
date_sub($date,date_interval_create_from_date_string("1 day"));
  
$invdate = date_format($date,"Ymd");

use Box\Spout\Reader\Common\Creator\ReaderEntityFactory;

$orderListfile = 'F:\Leafio\RAW\shopSales_'.$invdate.'.csv';

$reader = ReaderEntityFactory::createReaderFromFile('.csv');
$reader->open($orderListfile);

$reqdelete = $bdd->prepare('DELETE FROM erpdata WHERE invdate = ?');
$reqdelete->execute(array($invdate));


foreach ($reader->getSheetIterator() as $sheet) {
    foreach ($sheet->getRowIterator() as $row) {

    	$cells = $row->getCells();

    	if($cells[0]->getValue() != 'InvoiceNo') {
    		$rinvoice = $bdd->prepare('INSERT INTO erpdata(
					invno,
					store_code,
					amt,
					invdate,
					invtime,
					tillno,
					cashier,
					entry_time
					
				)
				VALUES (?,?,?,?,?,?,?,NOW()) ');
			$rinvoice->execute(array(
				$cells[0]->getValue(),
				$cells[1]->getValue(),
				$cells[2]->getValue(),
				$cells[3]->getValue(),
				$cells[4]->getValue(),
				$cells[5]->getValue(),
				$cells[6]->getValue()
				
			));
    	}
    }
}


