<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include('postfolder/topimport.php');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;


use Box\Spout\Reader\Common\Creator\ReaderEntityFactory;


$date=date_create(date('Y-m-d'));
date_sub($date,date_interval_create_from_date_string("1 day"));

$store = '';
$storeQuery = '';

if(isset($_GET['export'])){
	$date = date_create(htmlspecialchars($_GET['startDate']));

	if($_GET['store']){
		$store = htmlspecialchars($_GET['store']);
		$storeQuery = "AND store_code = '".$store."'";
	}
}
  
$invdate = date_format($date,"Ymd");

$invdatewithdash = date_format($date,"d-m-Y");
$sqldate = date_format($date,"Y-m-d");


$formatted = substr($invdate, 0, 4) . "-" . substr($invdate, 4, 2) . "-" . substr($invdate, 6, 2);
$formatted =  date("jS M Y", strtotime($formatted));


// $orderListfile = 'shopSales_'.$invdate.'.csv';

// $reader = ReaderEntityFactory::createReaderFromFile('.csv');
// $reader->open($orderListfile);


//Erp file processing start
	$salesrecords = [];
	$reqERP = $bdd->prepare("
		SELECT
			*
		FROM erpdata
		WHERE invdate = :invdate
			$storeQuery
	");
	// $reqInvoices->bindParam(':store_code', $store, PDO::PARAM_STR, 12);
	$reqERP->bindParam(':invdate', $invdate, PDO::PARAM_STR, 12);
	$reqERP->execute();
	$reqqERP = $reqERP->fetchAll();


	foreach ($reqqERP as $data) {
		

		if(array_key_exists($data[2], $salesrecords)){

        	array_push($salesrecords[$data[2]], [$data[1], $data[2], $data[3], $data[4], $data[5], $data[6], $data[7]]);
        }else{
        	$salesrecords[$data[2]] = [];

        	array_push($salesrecords[$data[2]], [$data[1], $data[2], $data[3], $data[4], $data[5], $data[6], $data[7]]);
        }

	}

//Erp file processing end 

$sheetCount = 1;
$spreadsheet = new Spreadsheet();

$otherdatastart = 25;

$summarycurrent = 5;

// $summarycurrentest = 
$summarycurrentesth1 = 5 + count($links) + 2;
$summarycurrentesth2 = $summarycurrentesth1 + 2;
$summarycurrentesth3 = $summarycurrentesth2 + 1;
$summarycurrentest = $summarycurrentesth3 + 1;


//Summary sheet start
	$summarysheet = $spreadsheet->getActiveSheet(0);
	$summarysheet->setTitle('Summary');

	$summarysheet->setCellValue('A2', 'Shop wise ERP Invoice and Scan Comparison');

	$summarysheet->mergeCells('A2:S2');
	$summarysheet->getStyle('A2:S2')->applyFromArray([
	    'alignment' => [
	        'wrapText' => true,
	        'horizontal' => Alignment::HORIZONTAL_CENTER,
	        'vertical' => Alignment::VERTICAL_CENTER
	    ],
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'dcbff7'] //ffc000
        ],
	    'font' => [
	        'bold' => true,
	        'size' => 20
	    ]
	]);


	$summarysheet->setCellValue('C3', 'Count');

	$summarysheet->mergeCells('C3:H3');
	$summarysheet->getStyle('C3:H3')->applyFromArray([
	    'alignment' => [
	        'wrapText' => true,
	        'horizontal' => Alignment::HORIZONTAL_CENTER,
	        'vertical' => Alignment::VERTICAL_CENTER
	    ],
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'fce4d6'] //ffc000
        ],
	    'font' => [
	        'bold' => true,
	        'size' => 16
	    ]
	]);

	$summarysheet->setCellValue('J3', 'Value');

	$summarysheet->mergeCells('J3:M3');
	$summarysheet->getStyle('J3:M3')->applyFromArray([
	    'alignment' => [
	        'wrapText' => true,
	        'horizontal' => Alignment::HORIZONTAL_CENTER,
	        'vertical' => Alignment::VERTICAL_CENTER
	    ],
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '44546a'] //ffc000
        ],
	    'font' => [
	        'bold' => true,
	        'size' => 16
	    ]
	]);

	$summarysheet->setCellValue('O3', 'Alert Count');

	$summarysheet->mergeCells('O3:S3');
	$summarysheet->getStyle('O3:S3')->applyFromArray([
	    'alignment' => [
	        'wrapText' => true,
	        'horizontal' => Alignment::HORIZONTAL_CENTER,
	        'vertical' => Alignment::VERTICAL_CENTER
	    ],
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '4472c4'] //ffc000
        ],
	    'font' => [
	        'bold' => true,
	        'size' => 16
	    ]
	]);



	$summarysheet->setCellValue('A4', 'Shop Code');
	$summarysheet->setCellValue('B4', 'Shop Name');
	$summarysheet->setCellValue('C4', 'ERP NOB');
	$summarysheet->setCellValue('D4', 'Scan NOB');
	$summarysheet->setCellValue('E4', 'Consumable Till NOB');
	$summarysheet->setCellValue('F4', 'Test Bills');
	$summarysheet->setCellValue('G4', 'Total Accounted Bills');
	$summarysheet->setCellValue('H4', 'Bills not scanned');
	$summarysheet->setCellValue('I4', 'Bill %');
	$summarysheet->setCellValue('J4', 'ERP ERP NOB (GHS)');
	$summarysheet->setCellValue('K4', 'Scanned NOB (GHS)');
	$summarysheet->setCellValue('L4', 'Consumable NOB (GHS)');
	$summarysheet->setCellValue('M4', 'Diff (GHS)');
	$summarysheet->setCellValue('N4', 'Diff in %');
	$summarysheet->setCellValue('O4', 'Test Bill Scanned');
	$summarysheet->setCellValue('P4', 'Bill Date Mismatched');
	$summarysheet->setCellValue('Q4', 'Duplicate');
	$summarysheet->setCellValue('R4', 'Wrong Shop');
	$summarysheet->setCellValue('S4', 'High Value Bill');

	$summarysheet->getStyle('A4:S4')->applyFromArray([
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'ffd966'] //ffc000
        ],
        'font' => [
	        'bold' => true,
	    ],
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN
            ]
        ]
    ]);

    foreach (range('C', 'S') as $col) {
	    $summarysheet->getColumnDimension($col)->setWidth(12);
	}


	$summarysheet->getStyle('A4:S4')->getAlignment()
		->setWrapText(true)
		->setVertical(Alignment::VERTICAL_CENTER);

	$summarysheet->getStyle('D4')->applyFromArray([
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '00b050'] //ffc000
        ],
    ]);

    $summarysheet->getStyle('K4')->applyFromArray([
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '00b050'] //ffc000
        ],
    ]);

    $summarysheet->getStyle('J4')->applyFromArray([
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'ffc000'] //ffc000
        ],
    ]);

    $summarysheet->getStyle('L4')->applyFromArray([
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'ffc000'] //ffc000
        ],
    ]);

    $summarysheet->getStyle('H4:I4')->applyFromArray([
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'ff0000'] //ffc000
        ],
    ]);

    $summarysheet->getStyle('M4:N4')->applyFromArray([
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'ff0000'] //ffc000
        ],
    ]);



	


	$summarysheet->setCellValue('A'.$summarycurrentesth1, 'Shop wise Test Bill analysis');

	$summarysheet->mergeCells('A'.$summarycurrentesth1.':K'.$summarycurrentesth1);
	$summarysheet->getStyle('A'.$summarycurrentesth1.':K'.$summarycurrentesth1)->applyFromArray([
	    'alignment' => [
	        'wrapText' => true,
	        'horizontal' => Alignment::HORIZONTAL_CENTER,
	        'vertical' => Alignment::VERTICAL_CENTER
	    ],
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '44546a'] //ffc000
        ],
	    'font' => [
	        'bold' => true,
	        'size' => 20,
	        'color' => ['rgb' => 'FFFFFF']
	    ]
	]);


	$summarysheet->setCellValue('M'.$summarycurrentesth1, 'Customer Walkin Analysis');

	$summarysheet->mergeCells('M'.$summarycurrentesth1.':Q'.$summarycurrentesth1);
	$summarysheet->getStyle('M'.$summarycurrentesth1.':Q'.$summarycurrentesth1)->applyFromArray([
	    'alignment' => [
	        'wrapText' => true,
	        'horizontal' => Alignment::HORIZONTAL_CENTER,
	        'vertical' => Alignment::VERTICAL_CENTER
	    ],
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '44546a'] //ffc000
        ],
	    'font' => [
	        'bold' => true,
	        'size' => 20,
	        'color' => ['rgb' => 'FFFFFF']
	    ]
	]);

	$summarysheet->setCellValue('C'.$summarycurrentesth2, 'Cashier wise Test Bill');

	$summarysheet->mergeCells('C'.$summarycurrentesth2.':E'.$summarycurrentesth2);
	$summarysheet->getStyle('C'.$summarycurrentesth2.':E'.$summarycurrentesth2)->applyFromArray([
	    'alignment' => [
	        'wrapText' => true,
	        'horizontal' => Alignment::HORIZONTAL_CENTER,
	        'vertical' => Alignment::VERTICAL_CENTER
	    ],
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'ffd966'] //ffc000
        ],
	    'font' => [
	        'bold' => true,
	        'size' => 16
	    ]
	]);

	$summarysheet->setCellValue('F'.$summarycurrentesth2, 'Test Bill Hand Over to Manager');

	$summarysheet->mergeCells('F'.$summarycurrentesth2.':K'.$summarycurrentesth2);
	$summarysheet->getStyle('F'.$summarycurrentesth2.':K'.$summarycurrentesth2)->applyFromArray([
	    'alignment' => [
	        'wrapText' => true,
	        'horizontal' => Alignment::HORIZONTAL_CENTER,
	        'vertical' => Alignment::VERTICAL_CENTER
	    ],
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'ffc000'] //ffc000
        ],
	    'font' => [
	        'bold' => true,
	        'size' => 16
	    ]
	]);


	$summarysheet->setCellValue('A'.$summarycurrentesth3, 'Shop Code');
	$summarysheet->setCellValue('B'.$summarycurrentesth3, 'Shop Name');
	$summarysheet->setCellValue('C'.$summarycurrentesth3, 'Cashier Login');
	$summarysheet->setCellValue('D'.$summarycurrentesth3, 'Not Gen Test Bill');
	$summarysheet->setCellValue('E'.$summarycurrentesth3, 'Diff %');
	$summarysheet->setCellValue('F'.$summarycurrentesth3, 'Test Bill Generated');
	
	$summarysheet->setCellValue('G'.$summarycurrentesth3, 'Hand Over test Bill to Manager');
	$summarysheet->setCellValue('H'.$summarycurrentesth3, 'Missing Test Bill');
	$summarysheet->setCellValue('I'.$summarycurrentesth3, 'Achieved %');
	$summarysheet->setCellValue('J'.$summarycurrentesth3, 'Daily Test Form Submitted');
	$summarysheet->setCellValue('K'.$summarycurrentesth3, 'Daily Test Form Submitted Date & Time');
	// $summarysheet->setCellValue('L'.$summarycurrentesth3, '');

	$summarysheet->getStyle('A'.$summarycurrentesth3.':B'.$summarycurrentesth3)->applyFromArray([
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'ffd966'] //ffc000
        ]
	]);
	$summarysheet->getStyle('C'.$summarycurrentesth3.':K'.$summarycurrentesth3)->applyFromArray([
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'ffff00'] //ffc000
        ]
	]);

	$summarysheet->getStyle('D'.$summarycurrentesth3.':G'.$summarycurrentesth3)->applyFromArray([
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'ffff00'] //ffc000
        ]
	]);

	$summarysheet->getStyle('E'.$summarycurrentesth3)->applyFromArray([
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '548235'] //ffc000
        ]
	]);
	$summarysheet->getStyle('F'.$summarycurrentesth3)->applyFromArray([
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '00b050'] //ffc000
        ]
	]);

	$summarysheet->getStyle('G'.$summarycurrentesth3)->applyFromArray([
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '00b050'] //ffc000
        ]
	]);
	$summarysheet->getStyle('H'.$summarycurrentesth3)->applyFromArray([
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'ff0000'] //ffc000
        ]
	]);
	$summarysheet->getStyle('I'.$summarycurrentesth3)->applyFromArray([
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '548235'] //ffc000
        ]
	]);

	$summarysheet->getStyle('A'.$summarycurrentesth3.':K'.$summarycurrentesth3)
		->applyFromArray([
		    'font' => [
		        'bold' => true,
		        'size' => 11
		    ],
		    'borders' => [
	            'allBorders' => [
	                'borderStyle' => Border::BORDER_THIN
	            ]
	        ]
		])
		->getAlignment()
		->setWrapText(true)
		->setVertical(Alignment::VERTICAL_CENTER);


	$summarysheet->setCellValue('M'.$summarycurrentesth3, 'Customer Walkin');
	$summarysheet->setCellValue('N'.$summarycurrentesth3, 'Customer Left');
	$summarysheet->setCellValue('O'.$summarycurrentesth3, 'Diff');
	$summarysheet->setCellValue('P'.$summarycurrentesth3, 'Avg Customer Stay Duration(sec)');

	$summarysheet->getStyle('M'.$summarycurrentesth3)->applyFromArray([
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '92d050'] //ffc000
        ]
	]);
	$summarysheet->getStyle('N'.$summarycurrentesth3)->applyFromArray([
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'ffff00'] //ffc000
        ]
	]);
	$summarysheet->getStyle('O'.$summarycurrentesth3)->applyFromArray([
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'ff0000'] //ffc000
        ]
	]);
	$summarysheet->getStyle('P'.$summarycurrentesth3)->applyFromArray([
	    'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'bdd7ee'] //ffc000
        ]
	]);
	$summarysheet->getStyle('M'.$summarycurrentesth3.':P'.$summarycurrentesth3)
		->applyFromArray([
		    'font' => [
		        'bold' => true,
		        'size' => 11
		    ],
		    'borders' => [
	            'allBorders' => [
	                'borderStyle' => Border::BORDER_THIN
	            ]
	        ]
		])
		->getAlignment()
		->setWrapText(true)
		->setVertical(Alignment::VERTICAL_CENTER);


//Summary sheet end

//Test bill sheet init start
	$sheettest = $spreadsheet->createSheet((count($links)+2));
	$sheettest->setTitle('All Test Bills');

	$sheettest->setCellValue('A1', 'InvoiceNo');
	$sheettest->setCellValue('B1', 'StoreCode');
	$sheettest->setCellValue('C1', 'InvoiceAmt');
	$sheettest->setCellValue('D1', 'InvoiceDate');
	$sheettest->setCellValue('E1', 'InvoiceCreationtime');
	$sheettest->setCellValue('F1', 'TillNumber');
	$sheettest->setCellValue('G1', 'CashierName');
	$sheettest->setCellValue('H1', 'Cash Till Name');
	$sheettest->setCellValue('I1', 'Count');
	$sheettest->setCellValue('J1', 'Remark');
//Test bill sheet init end

//Test bill sheet init start
	$sheettesth = $spreadsheet->createSheet((count($links)+3));
	$sheettesth->setTitle('Test Bill Handover');

	$sheettesth->setCellValue('A1', 'Invoice No');
	$sheettesth->setCellValue('B1', 'Store Code');
	$sheettesth->setCellValue('C1', 'Invoice Amt');
	$sheettesth->setCellValue('D1', 'Invoice Date');
	$sheettesth->setCellValue('E1', 'Invoice Time');
	$sheettesth->setCellValue('F1', 'Till Number');
	$sheettesth->setCellValue('G1', 'Cashier Name');
//Test bill sheet init end

$alltestbills = [];
$testbillscurrentrow = 2;
$testbillshcurrentrow = 2;
$allcashiersandtills = [];
$allcashiersandtillsandtestbills = [];


foreach ($links as $store => $data) {
	
	if(array_key_exists($store, $salesrecords)){

		//Variable declaration start
			${'missing' . $store} = [];
			${'test'.$store} = [];
			${'alltest'.$store} = [];
			${'cos'.$store} = [];
			${'htest'.$store} = [];
			${'testh'.$store} = [];
			${'tests'.$store} = [];
			${'acccount'.$store} = [];
			${'cashiers'.$store} = [];
			${'cashiersTest'.$store} = [];

			$otherdatastart = 25;
			$erpvalue = 0;
			$scannedvalue = 0;
			$consvalue = 0;
			$difference = 0;
		//Variable declaration end

		//Scanned data fetching start	
			$reqInvoices = $bdd->prepare("
				SELECT invno, COUNT(invno) as c 
				FROM invoices
				WHERE invdate = :invdate
					AND store_code = :store_code
				GROUP BY invno, store_code
				ORDER BY id DESC
			");
			$reqInvoices->bindParam(':store_code', $store, PDO::PARAM_STR, 12);
			$reqInvoices->bindParam(':invdate', $invdate, PDO::PARAM_STR, 12);
			$reqInvoices->execute();
			$reqqInvoices = $reqInvoices->fetchAll(PDO::FETCH_COLUMN);

			$reqMInvoices = $bdd->prepare("
				SELECT invno, COUNT(invno) as c 
				FROM invoices_manager
				WHERE invdate = :invdate
					AND store_code = :store_code
				GROUP BY invno, store_code
				ORDER BY id DESC
			");
			$reqMInvoices->bindParam(':store_code', $store, PDO::PARAM_STR, 12);
			$reqMInvoices->bindParam(':invdate', $invdate, PDO::PARAM_STR, 12);
			$reqMInvoices->execute();
			$reqqMInvoices = $reqMInvoices->fetchAll(PDO::FETCH_COLUMN);


			$reqAlerts = $bdd->prepare("
				SELECT 
					a_type,
					COUNT(a_id) as c
					
				FROM alerts a
				WHERE 
					a_store_code = :store_code
					AND DATE(a_entrytime) = :sqldate
					
				GROUP BY a_type
			");
			$reqAlerts->bindParam(':store_code', $store, PDO::PARAM_STR, 12);
			$reqAlerts->bindParam(':sqldate', $sqldate, PDO::PARAM_STR, 12);
			$reqAlerts->execute();
			$reqqAlerts = $reqAlerts->fetchAll(PDO::FETCH_COLUMN|PDO::FETCH_GROUP);	
		//Scanned data fetching end
		
		//Data comparison start
			foreach ($salesrecords[$store] as $data) {

				$erpvalue = $erpvalue + $data[2];
				
				if(!in_array($data[0], $reqqInvoices)){

					if($data[2] == '0.01' || $data[2] == '.01'){
						// array_push($alltestbills, $data);
						// array_push(${'alltest'.$store}, $data);
						// if(array_key_exists($data[6], ${'test' . $store})){
						// 	${'test' . $store}[$data[6]][0] = ${'test' . $store}[$data[6]][0] + 1;

						// }else{
						// 	${'test' . $store}[$data[6]] = [1, $data[5]];
						// }

						// if(!in_array($data[0], $reqqMInvoices)){
						// 	${'htest'.$store}[$data[0]] = $data;
						// }

					}else if(array_key_exists($data[5].$data[1], $consumableTill)){
						array_push(${'cos'.$store}, array_merge($data, [$consumableTill[$data[5].$data[1]][2]]));

						$consvalue = $consvalue + $data[2];

					}else{
						array_push(${'missing' . $store}, $data);
					}

				}else{
					$scannedvalue = $scannedvalue + $data[2];

					if($data[2] == '0.01' || $data[2] == '.01'){
						${'tests'.$store}[$data[0]] = $data;
					}
				}

				if($data[2] == '0.01' || $data[2] == '.01'){
					${'alltest'.$store}[$data[0]] = $data;

					if(!array_key_exists($data[5].$data[6], ${'cashiersTest'.$store})) {
						${'cashiersTest'.$store}[$data[5].$data[6]] = $data;
						// $allcashiersandtillsandtestbills[$data[5].$data[6]] = $data;
					}

					if(array_key_exists($data[6], ${'test' . $store})){
						${'test' . $store}[$data[6]][0] = ${'test' . $store}[$data[6]][0] + 1;

					}else{
						${'test' . $store}[$data[6]] = [1, $data[5]];
					}

					if(!in_array($data[0], $reqqMInvoices)){
						${'htest'.$store}[$data[0]] = $data;
					}else{
						${'testh'.$store}[$data[0]] = $data;
					}
					

				}
				
				if(!array_key_exists($data[5].$data[6], ${'cashiers'.$store})) {
					${'cashiers'.$store}[$data[5].$data[6]] = $data;
					// $allcashiersandtills[$data[5].$data[6]] = $data;
				}
			}

			

			// foreach ($reqqDateMismatch as $records) {
			// 	if(array_key_exists($records[4], ${'acccount'.$store})){
			// 		${'acccount'.$store}[$records[4]] += 1;

			// 	}else{
			// 		${'acccount'.$store}[$records[4]] = 1;
			// 	}
			// }
		//Data comparison end

		
		//Test bill writting start
			foreach (${'alltest'.$store} as $inv => $ctestdata) {
				$sheettest->setCellValue('A'.$testbillscurrentrow, $ctestdata[0]);
				$sheettest->setCellValue('B'.$testbillscurrentrow, $ctestdata[1]);
				$sheettest->setCellValue('C'.$testbillscurrentrow, $ctestdata[2]);
				$sheettest->setCellValue('D'.$testbillscurrentrow, $ctestdata[3]);
				$sheettest->setCellValue('E'.$testbillscurrentrow, $ctestdata[4]);
				$sheettest->setCellValue('F'.$testbillscurrentrow, $ctestdata[5]);
				$sheettest->setCellValue('G'.$testbillscurrentrow, $ctestdata[6]);
				$sheettest->setCellValue('H'.$testbillscurrentrow, array_key_exists($ctestdata[5].$ctestdata[1], $consumableTill) ? $consumableTill[$ctestdata[5].$ctestdata[1]][2] : '');
				$sheettest->setCellValue('I'.$testbillscurrentrow, '');
				$sheettest->setCellValue('J'.$testbillscurrentrow, 'Test Bill');

				$testbillscurrentrow++;
			}
		//Test bill writting end

		//Test h bill writting start
			foreach (${'testh'.$store} as  $datah) {
				$sheettesth->setCellValue('A'.$testbillshcurrentrow, $datah[0]);
				$sheettesth->setCellValue('B'.$testbillshcurrentrow, $datah[1]);
				$sheettesth->setCellValue('C'.$testbillshcurrentrow, $datah[2]);
				$sheettesth->setCellValue('D'.$testbillshcurrentrow, $datah[3]);
				$sheettesth->setCellValue('E'.$testbillshcurrentrow, $datah[4]);
				$sheettesth->setCellValue('F'.$testbillshcurrentrow, $datah[5]);
				$sheettesth->setCellValue('G'.$testbillshcurrentrow, $datah[6]);
				
				$testbillshcurrentrow++;
			}
		//Test h bill writting end




		if($sheetCount == 0){
			$sheet = $spreadsheet->getActiveSheet(0);
		}else{
			$sheet = $spreadsheet->createSheet($sheetCount);
		}
		
		// $sheet->getSheetView()->setZoomScale(80);
		$sheet->setSelectedCell('A1');
		$sheet->setTitle($store);


		//First Line Start
			$sheet->setCellValue('E2', 'Shop Name:');
			$sheet->mergeCells('E2:G2');
			$sheet->getStyle('E2:G2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

			$sheet->setCellValue('H2', $links[$data[1]][1]);
			$sheet->mergeCells('H2:J2');
			
			$sheet->setCellValue('Q2', 'Date of Invoice:');
			$sheet->mergeCells('Q2:R2');
			$sheet->getStyle('Q2:R2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

			$sheet->setCellValue('S2', $invdatewithdash);
			$sheet->mergeCells('S2:T2');

			$sheet->getStyle('E2:S2')->applyFromArray([
			    'font' => [
			        'bold' => true,
			        'size' => 16
			    ]
			]);	
		//First Line End

		//Second Line start

			$sheet->mergeCells('C4:AD4');
			$sheet->setCellValue('C4', ' ERP Invoice and Scan Comparison');

			$sheet->getStyle('C4:AD4')->applyFromArray([
			    'alignment' => [
			        'wrapText' => true,
			        'horizontal' => Alignment::HORIZONTAL_CENTER,
			        'vertical' => Alignment::VERTICAL_CENTER
			    ],
			    'fill' => [
		            'fillType' => Fill::FILL_SOLID,
		            'startColor' => ['rgb' => 'dcbff7'] //ffc000
		        ],
			    'font' => [
			        'bold' => true,
			        'size' => 30
			    ]
			]);
		//Second Line end

		//Third Line Start

			$difference = $erpvalue - $scannedvalue - $consvalue;
			$diffpercent = ($difference / $erpvalue) * 100;
			$ttacounted = count(${'alltest' . $store}) + count(${'cos' . $store}) + count($reqqInvoices);


			$sheet->setCellValue('C8', 'Shop Code');
			$sheet->setCellValue('C9', $store);

			$sheet->setCellValue('D8', 'Shop Name');
			$sheet->setCellValue('D9', $links[$data[1]][1]);

			$sheet->setCellValue('E8', 'ERP NOB');
			$sheet->setCellValue('E9', count($salesrecords[$store]));

			$sheet->setCellValue('F8', 'Scan NOB');
			$sheet->setCellValue('F9', count($reqqInvoices));

			$sheet->setCellValue('G8', 'Consumable Till NOB');
			$sheet->setCellValue('G9', count(${'cos' . $store}));

			$sheet->setCellValue('H8', 'Test Bills');
			$sheet->setCellValue('H9', count(${'alltest' . $store}));

			$sheet->setCellValue('I8', 'Total Accounted Bills');
			$sheet->setCellValue('I9', $ttacounted);

			$sheet->setCellValue('J8', 'Bills not scanned');
			$sheet->setCellValue('J9', count($salesrecords[$store]) - $ttacounted);

			$sheet->setCellValue('K8', 'Bill %');
			$sheet->setCellValue('K9', round(($ttacounted / count($salesrecords[$store])) * 100).'%' );

			

	        $sheet->setCellValue('L8', 'ERP NOB (GHS)');
			$sheet->setCellValue('L9', number_format($erpvalue, 2));

			$sheet->setCellValue('M8', 'Scanned NOB (GHS)');
			$sheet->setCellValue('M9', number_format($scannedvalue, 2));

			$sheet->setCellValue('N8', 'Consumable NOB (GHS)');
			$sheet->setCellValue('N9', number_format($consvalue, 2));

			$sheet->setCellValue('O8', 'Diff (GHS)');
			$sheet->setCellValue('O9', number_format($difference, 2));

			$sheet->setCellValue('P8', 'Diff in %');
			$sheet->setCellValue('P9', round($diffpercent).'%');

			

	        $sheet->setCellValue('Q8', 'Test Bill Scanned');
			$sheet->setCellValue('Q9', count(${'tests' . $store}));

			$sheet->setCellValue('R8', 'Bill Date Mismatched');
			$sheet->setCellValue('R9', array_key_exists('Bill Date Mismatch', $reqqAlerts) ? $reqqAlerts['Bill Date Mismatch'][0] : 0);

			$sheet->setCellValue('S8', 'Duplicate');
			$sheet->setCellValue('S9', array_key_exists('Duplicate bill', $reqqAlerts) ? $reqqAlerts['Duplicate bill'][0] : 0);

			$sheet->setCellValue('T8', 'Wrong Shop');
			$sheet->setCellValue('T9', array_key_exists('Invalid store code', $reqqAlerts) ? $reqqAlerts['Invalid store code'][0] : 0);

			$sheet->setCellValue('U8', 'High Value Bill');
			$sheet->setCellValue('U9', array_key_exists('High Bill Amount', $reqqAlerts) ? $reqqAlerts['High Bill Amount'][0] : 0);


			$sheet->getStyle('C8:U8')->applyFromArray([
		        'fill' => [
		            'fillType' => Fill::FILL_SOLID,
		            'startColor' => ['rgb' => 'ffd966'] //ffc000
		        ],
		        'font' => [
			        'bold' => true,
			        'size'=>14,
			    ],
		        'borders' => [
		            'allBorders' => [
		                'borderStyle' => Border::BORDER_THIN
		            ]
		        ]
		    ]);

			$sheet->getStyle('C8:U8')->getAlignment()
				->setWrapText(true)
				->setVertical(Alignment::VERTICAL_CENTER);

			$sheet->getStyle('F8')->applyFromArray([
		        'fill' => [
		            'fillType' => Fill::FILL_SOLID,
		            'startColor' => ['rgb' => '00b050'] //ffc000
		        ],
		    ]);

		    $sheet->getStyle('M8')->applyFromArray([
		        'fill' => [
		            'fillType' => Fill::FILL_SOLID,
		            'startColor' => ['rgb' => '00b050'] //ffc000
		        ],
		    ]);

		    $sheet->getStyle('L8')->applyFromArray([
		        'fill' => [
		            'fillType' => Fill::FILL_SOLID,
		            'startColor' => ['rgb' => 'ffc000'] //ffc000
		        ],
		    ]);

		    $sheet->getStyle('N8')->applyFromArray([
		        'fill' => [
		            'fillType' => Fill::FILL_SOLID,
		            'startColor' => ['rgb' => 'ffc000'] //ffc000
		        ],
		    ]);

		    $sheet->getStyle('J8:K8')->applyFromArray([
		        'fill' => [
		            'fillType' => Fill::FILL_SOLID,
		            'startColor' => ['rgb' => 'ff0000'] //ffc000
		        ],
		    ]);

		    $sheet->getStyle('O8:P8')->applyFromArray([
		        'fill' => [
		            'fillType' => Fill::FILL_SOLID,
		            'startColor' => ['rgb' => 'ff0000'] //ffc000
		        ],
		    ]);	
		//Third Line End

		// Fourth Line Start

			$sheet->setCellValue('E17', ' Cashier wise Test Bill ');

			$sheet->mergeCells('E17:G17');
			$sheet->getStyle('E17:G17')->applyFromArray([
			    'alignment' => [
			        'wrapText' => true,
			        'horizontal' => Alignment::HORIZONTAL_CENTER,
			        'vertical' => Alignment::VERTICAL_CENTER
			    ],
			    'fill' => [
		            'fillType' => Fill::FILL_SOLID,
		            'startColor' => ['rgb' => 'ffd966'] //ffc000
		        ],
			    'font' => [
			        'bold' => true,
			        'size' => 16
			    ]
			]);

			$sheet->setCellValue('H17', 'Test Bill Hand Over to Manager');

			$sheet->mergeCells('H17:M17');
			$sheet->getStyle('H17:M17')->applyFromArray([
			    'alignment' => [
			        'wrapText' => true,
			        'horizontal' => Alignment::HORIZONTAL_CENTER,
			        'vertical' => Alignment::VERTICAL_CENTER
			    ],
			    'fill' => [
		            'fillType' => Fill::FILL_SOLID,
		            'startColor' => ['rgb' => 'ffc000'] //ffc000
		        ],
			    'font' => [
			        'bold' => true,
			        'size' => 16
			    ]
			]);
		// Fourth Line End

		// Fifth Line Start

			$sheet->setCellValue('C15', 'Shop wise Test Bill analysis');

			$sheet->mergeCells('C15:M15');
			$sheet->getStyle('C15:M15')->applyFromArray([
			    'alignment' => [
			        'wrapText' => true,
			        'horizontal' => Alignment::HORIZONTAL_CENTER,
			        'vertical' => Alignment::VERTICAL_CENTER
			    ],
			    'font' => [
			        'bold' => true,
			        'size' => 25,
			        'color' => ['rgb' => 'FFFFFF']
			    ],
			    'fill' => [
		            'fillType' => Fill::FILL_SOLID,
		            'startColor' => ['rgb' => '44546a'] //ffc000
		        ],
			]);

			$sheet->setCellValue('C18', 'Shop Code');
			$sheet->setCellValue('C19', $store);

			$sheet->setCellValue('D18', 'Shop Name');
			$sheet->setCellValue('D19', $links[$data[1]][1]);

			$sheet->setCellValue('E18', 'Cashier Login');
			$sheet->setCellValue('E19', count(${'cashiers'.$store}));

			$sheet->setCellValue('F18', 'Test Bill Gen');
			$sheet->setCellValue('F19', count(${'alltest'.$store}));

			$sheet->setCellValue('G18', 'Not Gen Test Bill');
			$sheet->setCellValue('G19', (count(${'cashiers'.$store}) - count(${'alltest'.$store})));

			$sheet->setCellValue('H18', 'Hand Over test Bill to Manager');
			$sheet->setCellValue('H19', count(${'testh' . $store}));

			$sheet->setCellValue('I18', 'Missing  Test Bill');
			$sheet->setCellValue('I19', count(${'htest' . $store}));

			$sheet->setCellValue('J18', 'Achieved %');
			$sheet->setCellValue('J19', (count(${'alltest'.$store}) > 0 ? round(count(${'testh' . $store}) / count(${'cashiers'.$store}) * 100) : 0).'%' );

			$sheet->setCellValue('K18', 'Daily Test Form Submitted');
			$sheet->setCellValue('K19', 'NO');

			$sheet->setCellValue('L18', 'Daily Test Form Submitted Date & Time');
			$sheet->setCellValue('L19', '');	

			$sheet->getStyle('C18:L18')->applyFromArray([
			    'font' => [
			        'bold' => true,
			        'size' => 12
			    ],
			    'borders' => [
		            'allBorders' => [
		                'borderStyle' => Border::BORDER_THIN
		            ]
		        ]
			]);

			$sheet->getStyle('C19:L19')->applyFromArray([
			    
			    'borders' => [
		            'allBorders' => [
		                'borderStyle' => Border::BORDER_THIN
		            ]
		        ]
			]);

			$sheet->getStyle('C18:D18')->applyFromArray([
			    'fill' => [
		            'fillType' => Fill::FILL_SOLID,
		            'startColor' => ['rgb' => 'ffd966'] //ffc000
		        ]
			]);
			$sheet->getStyle('E18:L18')->applyFromArray([
			    'fill' => [
		            'fillType' => Fill::FILL_SOLID,
		            'startColor' => ['rgb' => 'ffff00'] //ffc000
		        ]
			]);

			$sheet->getStyle('F18:H18')->applyFromArray([
			    'fill' => [
		            'fillType' => Fill::FILL_SOLID,
		            'startColor' => ['rgb' => '00b050'] //ffc000
		        ]
			]);

			$sheet->getStyle('G18')->applyFromArray([
			    'fill' => [
		            'fillType' => Fill::FILL_SOLID,
		            'startColor' => ['rgb' => 'ff0000'] //ffc000
		        ]
			]);
			$sheet->getStyle('I18')->applyFromArray([
			    'fill' => [
		            'fillType' => Fill::FILL_SOLID,
		            'startColor' => ['rgb' => 'ff0000'] //ffc000
		        ]
			]);
			$sheet->getStyle('J18')->applyFromArray([
			    'fill' => [
		            'fillType' => Fill::FILL_SOLID,
		            'startColor' => ['rgb' => '548235'] //ffc000
		        ]
			]);
		// Fifth Line End

		//Listing missing items start
			$sheet->setCellValue('C22', 'Missing Invoice Data for the Day');

			$sheet->mergeCells('C22:H22');
			$sheet->getStyle('C22:H22')->applyFromArray([
			    'alignment' => [
			        'wrapText' => true,
			        'horizontal' => Alignment::HORIZONTAL_CENTER,
			        'vertical' => Alignment::VERTICAL_CENTER
			    ],
			    'font' => [
			        'bold' => true,
			        'size' => 13
			    ]
			]);

			$sheet->setCellValue('C24', 'ERP Invoice number');
			$sheet->setCellValue('D24', 'Invoice Amount');
			$sheet->setCellValue('E24', 'ERP Invoice Created date');
			$sheet->setCellValue('F24', 'ERP Invoice Created Time');
			$sheet->setCellValue('G24', 'Invoice Created Till Number');
			$sheet->setCellValue('H24', 'Invoice Created Cashier');

			$sheet->getStyle('C24:H24')->applyFromArray([
			    'font' => [
			        'bold' => true,
			    ],
	            'borders' => [
	                'allBorders' => [
	                    'borderStyle' => Border::BORDER_THIN
	                ]
	            ]
	        ]);

			foreach (${'missing' . $store} as $missingData) {
				$sheet->setCellValue('C'.$otherdatastart, $missingData[0]);
				$sheet->setCellValue('D'.$otherdatastart, $missingData[2]);
				$sheet->setCellValue('E'.$otherdatastart, $missingData[3]);
				$sheet->setCellValue('F'.$otherdatastart, $missingData[4]);
				$sheet->setCellValue('G'.$otherdatastart, $missingData[5]);
				$sheet->setCellValue('H'.$otherdatastart, $missingData[6]);

				$otherdatastart++;
			}

			$sheet->getStyle('C25:H'.($otherdatastart-1))->applyFromArray([
	            'borders' => [
	                'allBorders' => [
	                    'borderStyle' => Border::BORDER_THIN
	                ]
	            ]
	        ]);
		//Listing missing items end	

		//Listing test items start
			$sheet->setCellValue('J22', 'Test bill generated Data');

			$otherdatastart = 25;

			$sheet->mergeCells('J22:L22');
			$sheet->getStyle('J22:L22')->applyFromArray([
			    'alignment' => [
			        'wrapText' => true,
			        'horizontal' => Alignment::HORIZONTAL_CENTER,
			        'vertical' => Alignment::VERTICAL_CENTER
			    ],
			    'font' => [
			        'bold' => true,
			        'size' => 13
			    ]
			]);

			$sheet->setCellValue('J24', 'TILL NUMBER');
			$sheet->setCellValue('K24', 'TILL NUMBER');
			$sheet->setCellValue('L24', 'COUNT OF INVOICE');
			
			$sheet->getStyle('J24:L24')->applyFromArray([
			    'font' => [
			        'bold' => true,
			    ],
	            'borders' => [
	                'allBorders' => [
	                    'borderStyle' => Border::BORDER_THIN
	                ]
	            ]
	        ]);

	        $sheet->getStyle('J'.$otherdatastart.':L'.($otherdatastart + count(${'test' . $store})-1))->applyFromArray([
		        'borders' => [
		            'allBorders' => [
		                'borderStyle' => Border::BORDER_THIN
		            ]
		        ]
		    ]);

			foreach (${'test' . $store} as $cashier => $testdata) {
				$sheet->setCellValue('J'.$otherdatastart, $testdata[1]);
				$sheet->setCellValue('K'.$otherdatastart, $cashier);
				$sheet->setCellValue('L'.$otherdatastart, $testdata[0]);
				$otherdatastart++;
			}


			$otherdatastart = $otherdatastart + 5;


			$sheet->setCellValue('J'.$otherdatastart, 'Missing Test Bills handed Over to Manager');

			$sheet->mergeCells('J'.$otherdatastart.':L'.$otherdatastart);
			$sheet->getStyle('J'.$otherdatastart.':L'.$otherdatastart)->applyFromArray([
			    'alignment' => [
			        'wrapText' => true,
			        'horizontal' => Alignment::HORIZONTAL_CENTER,
			        'vertical' => Alignment::VERTICAL_CENTER
			    ],
			    'font' => [
			        'bold' => true,
			        'size' => 14
			    ]
			]);

			$otherdatastart = $otherdatastart + 2;
			
			$sheet->setCellValue('J'.$otherdatastart, 'TEST BILLS');
			$sheet->setCellValue('k'.$otherdatastart, 'CASHIER');
			$sheet->setCellValue('L'.$otherdatastart, 'TILL NUMBER');
			
			$sheet->getStyle('J'.$otherdatastart.':L'.$otherdatastart)->applyFromArray([
			    'font' => [
			        'bold' => true,
			    ],
	            'borders' => [
	                'allBorders' => [
	                    'borderStyle' => Border::BORDER_THIN
	                ]
	            ]
	        ]);

			$otherdatastart++;

			$sheet->getStyle('J'.$otherdatastart.':L'.($otherdatastart + count(${'htest' . $store})-1))->applyFromArray([
		        'borders' => [
		            'allBorders' => [
		                'borderStyle' => Border::BORDER_THIN
		            ]
		        ]
		    ]);
			foreach (${'htest' . $store} as $invoice => $data) {
				$sheet->setCellValue('J'.$otherdatastart, $invoice);
				$sheet->setCellValue('K'.$otherdatastart, $data[6]);
				$sheet->setCellValue('L'.$otherdatastart, $data[5]);
				$otherdatastart++;
			}
		//Listing test items end

		//Listing consummable items start
			$sheet->setCellValue('P22', 'Invoice not Scaneed in Consumable Till Bill');

			$sheet->mergeCells('P22:V22');
			$sheet->getStyle('P22:V22')->applyFromArray([
			    'alignment' => [
			        'wrapText' => true,
			        'horizontal' => Alignment::HORIZONTAL_CENTER,
			        'vertical' => Alignment::VERTICAL_CENTER
			    ],
			    'font' => [
			        'bold' => true,
			        'size' => 13
			    ]
			]);


			$otherdatastart = 25;

			$sheet->setCellValue('P24', 'ERP Invoice number');
			$sheet->setCellValue('Q24', 'Invoice Amount');
			$sheet->setCellValue('R24', 'ERP Invoice Created date');
			$sheet->setCellValue('S24', 'ERP Invoice Created Time');
			$sheet->setCellValue('T24', 'Invoice Created Till Number');
			$sheet->setCellValue('U24', 'Invoice Till Name');	
			$sheet->setCellValue('V24', 'Invoice Created Cashier');

			$sheet->getStyle('P24:V24')->applyFromArray([
			    'font' => [
			        'bold' => true,
			    ],
	            'borders' => [
	                'allBorders' => [
	                    'borderStyle' => Border::BORDER_THIN
	                ]
	            ]
	        ]);

			foreach (${'cos' . $store} as $cosData) {
				if($cosData[2] == '0.01' || $cosData[2] == '.01'){

				}else{
					$sheet->setCellValue('P'.$otherdatastart, $cosData[0]);
					$sheet->setCellValue('Q'.$otherdatastart, $cosData[2]);
					$sheet->setCellValue('R'.$otherdatastart, $cosData[3]);
					$sheet->setCellValue('S'.$otherdatastart, $cosData[4]);
					$sheet->setCellValue('T'.$otherdatastart, $cosData[5]);
					$sheet->setCellValue('U'.$otherdatastart, $cosData[7]);
					$sheet->setCellValue('V'.$otherdatastart, $cosData[6]);
					$otherdatastart++;
				}
				
			}

			$sheet->getStyle('P25:V'.($otherdatastart-1))->applyFromArray([
	            'borders' => [
	                'allBorders' => [
	                    'borderStyle' => Border::BORDER_THIN
	                ]
	            ]
	        ]);
		//Listing consummable items end

		//Listing accumulation items start
			// $sheet->setCellValue('Y22', 'Cashier wise Accumulated Later Scanned/ collected Bill this month');

			// $sheet->mergeCells('Y22:AD22');
			// $sheet->getStyle('Y22:AD22')->applyFromArray([
			//     'alignment' => [
			//         'wrapText' => true,
			//         'horizontal' => Alignment::HORIZONTAL_CENTER,
			//         'vertical' => Alignment::VERTICAL_CENTER
			//     ],
			//     'font' => [
			//         'bold' => true,
			//         'size' => 13
			//     ]
			// ]);


			// $otherdatastart = 25;

			// $sheet->setCellValue('Y24', 'ERP Invoice number');
			// $sheet->setCellValue('Z24', 'Invoice Amount');
			// $sheet->setCellValue('AA24', 'ERP Invoice Created date');
			// $sheet->setCellValue('AB24', 'Invoice Created Cashier');
			// $sheet->setCellValue('AC24', 'Scanned Date & Time');
			// $sheet->setCellValue('AD24', 'Total Count');

			// $sheet->getStyle('Y24:AD24')->applyFromArray([
			//     'font' => [
			//         'bold' => true,
			//     ],
	        //     'borders' => [
	        //         'allBorders' => [
	        //             'borderStyle' => Border::BORDER_THIN
	        //         ]
	        //     ]
	        // ]);


			// foreach ($reqqDateMismatch as $accdata) {

			// 	$sheet->setCellValue('Y'.$otherdatastart, $accdata[1]);
			// 	$sheet->setCellValue('Z'.$otherdatastart, $accdata[2]);
			// 	$sheet->setCellValue('AA'.$otherdatastart, $accdata[3]);
			// 	$sheet->setCellValue('AB'.$otherdatastart, $accdata[4]);
			// 	$sheet->setCellValue('AC'.$otherdatastart, $accdata[5]);
			// 	$sheet->setCellValue('AD'.$otherdatastart, ${'acccount'.$store}[$accdata[4]]);
			// 	$otherdatastart++;
			// }

			// $sheet->getStyle('Y25:AD'.($otherdatastart-1))->applyFromArray([
	        //     'borders' => [
	        //         'allBorders' => [
	        //             'borderStyle' => Border::BORDER_THIN
	        //         ]
	        //     ]
	        // ]);
		//Listing accumulation items end


		//Summary start

			$summarysheet->setCellValue('A'.$summarycurrent, $store);
			$summarysheet->setCellValue('B'.$summarycurrent, $links[$data[1]][1]);
			$summarysheet->setCellValue('C'.$summarycurrent, count($salesrecords[$store]));
			$summarysheet->setCellValue('D'.$summarycurrent, count($reqqInvoices));
			$summarysheet->setCellValue('E'.$summarycurrent, count(${'cos' . $store}));
			$summarysheet->setCellValue('F'.$summarycurrent, count(${'alltest' . $store}));
			$summarysheet->setCellValue('G'.$summarycurrent, $ttacounted);
			$summarysheet->setCellValue('H'.$summarycurrent, count($salesrecords[$store]) - $ttacounted);
			$summarysheet->setCellValue('I'.$summarycurrent, round(($ttacounted / count($salesrecords[$store])) * 100).'%' );
			$summarysheet->setCellValue('J'.$summarycurrent, number_format($erpvalue, 2));
			$summarysheet->setCellValue('K'.$summarycurrent, number_format($scannedvalue, 2));
			$summarysheet->setCellValue('L'.$summarycurrent, number_format($consvalue, 2));
			$summarysheet->setCellValue('M'.$summarycurrent, number_format($difference, 2));
			$summarysheet->setCellValue('N'.$summarycurrent, round($diffpercent).'%');
			$summarysheet->setCellValue('O'.$summarycurrent, count(${'tests' . $store}));

			$summarysheet->setCellValue('P'.$summarycurrent, array_key_exists('Bill Date Mismatch', $reqqAlerts) ? $reqqAlerts['Bill Date Mismatch'][0] : 0);

			$summarysheet->setCellValue('Q'.$summarycurrent, array_key_exists('Duplicate bill', $reqqAlerts) ? $reqqAlerts['Duplicate bill'][0] : 0);

			$summarysheet->setCellValue('R'.$summarycurrent, array_key_exists('Invalid store code', $reqqAlerts) ? $reqqAlerts['Invalid store code'][0] : 0);

			$summarysheet->setCellValue('S'.$summarycurrent, array_key_exists('High Bill Amount', $reqqAlerts) ? $reqqAlerts['High Bill Amount'][0] : 0);


			$summarysheet->getStyle('A'.$summarycurrent.':S'.$summarycurrent)->applyFromArray([
	            'borders' => [
	                'allBorders' => [
	                    'borderStyle' => Border::BORDER_THIN
	                ]
	            ]
	        ]);

			$summarycurrent++;

			$chasierwithoutteststore = array_diff_key(${'cashiers'.$store}, ${'cashiersTest'.$store});


			$summarysheet->setCellValue('A'.$summarycurrentest, $store);
			$summarysheet->setCellValue('B'.$summarycurrentest, $links[$data[1]][1]);
			$summarysheet->setCellValue('C'.$summarycurrentest, count(${'cashiers'.$store}));
			$summarysheet->setCellValue('D'.$summarycurrentest, count($chasierwithoutteststore));
			$summarysheet->setCellValue('E'.$summarycurrentest, (count(${'cashiers'.$store}) > 0 ? round(count($chasierwithoutteststore) / count(${'cashiers'.$store}) * 100) : 0).'%');
			$summarysheet->setCellValue('F'.$summarycurrentest, count(${'alltest'.$store}));
			$summarysheet->setCellValue('G'.$summarycurrentest, count(${'testh' . $store}));
			$summarysheet->setCellValue('H'.$summarycurrentest, count(${'htest' . $store}));
			$summarysheet->setCellValue('I'.$summarycurrentest, (count(${'alltest'.$store}) > 0 ? round(count(${'testh' . $store}) / count(${'alltest'.$store}) * 100) : 0).'%' );
			$summarysheet->setCellValue('J'.$summarycurrentest, '');
			$summarysheet->setCellValue('K'.$summarycurrentest, '');	

			$summarysheet->getStyle('A'.$summarycurrentest.':K'.$summarycurrentest)->applyFromArray([
	            'borders' => [
	                'allBorders' => [
	                    'borderStyle' => Border::BORDER_THIN
	                ]
	            ]
	        ]);
			$summarycurrentest++;
		//Summary end

		
		//Cells width setup start
			$sheet->getColumnDimension('C')->setWidth(15);

			$sheet->getColumnDimension('D')->setWidth(15);
			$sheet->getColumnDimension('E')->setWidth(15);
			$sheet->getColumnDimension('F')->setWidth(15);
			$sheet->getColumnDimension('G')->setWidth(15);
			$sheet->getColumnDimension('H')->setWidth(15);

			$sheet->getColumnDimension('M')->setWidth(20);
			$sheet->getColumnDimension('N')->setWidth(20);
			$sheet->getColumnDimension('O')->setWidth(20);

			$sheet->getColumnDimension('P')->setWidth(25);
			$sheet->getColumnDimension('Q')->setWidth(15);
			$sheet->getColumnDimension('R')->setWidth(15);
			$sheet->getColumnDimension('S')->setWidth(15);

			$sheet->getColumnDimension('J')->setWidth(20);
			$sheet->getColumnDimension('H')->setWidth(30);
			$sheet->getColumnDimension('K')->setWidth(30);
			$sheet->getColumnDimension('L')->setWidth(15);
			$sheet->getColumnDimension('V')->setWidth(30);

			$sheet->getColumnDimension('Y')->setWidth(15);
			$sheet->getColumnDimension('Z')->setWidth(15);
			$sheet->getColumnDimension('AA')->setWidth(15);
			$sheet->getColumnDimension('AB')->setWidth(30);
			$sheet->getColumnDimension('AC')->setWidth(15);
			$sheet->getColumnDimension('AD')->setWidth(15);

			$sheet->getStyle('A1:AD24')->getAlignment()
				->setWrapText(true)
				->setVertical(Alignment::VERTICAL_CENTER);
		//Cells width setup end

		$sheetCount++;
	}

	//Test sheet formating Start
		$sheettest->getStyle('A1:J'.($testbillscurrentrow-1))->applyFromArray([
	        'borders' => [
	            'allBorders' => [
	                'borderStyle' => Border::BORDER_THIN
	            ]
	        ]
	    ]);
	    $sheettest->getStyle('A1:J1')->applyFromArray([
		    'font' => [
		        'bold' => true,
		    ]
		]);

		$sheettesth->getStyle('A1:H'.($testbillshcurrentrow-1))->applyFromArray([
	        'borders' => [
	            'allBorders' => [
	                'borderStyle' => Border::BORDER_THIN
	            ]
	        ]
	    ]);
	    $sheettesth->getStyle('A1:H1')->applyFromArray([
		    'font' => [
		        'bold' => true,
		    ]
		]);
	//Test sheet formating End

}

$filename = $formatted.'.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
return $filename;
?>