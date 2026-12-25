<?php
include(__DIR__ . '/links.php');
include(__DIR__ . '/../postfolder/connection.php');


$date=date_create(date('Y-m-d'));
date_sub($date,date_interval_create_from_date_string("1 day"));
  
$invdate = date_format($date,"Ymd");

foreach ($links as $store => $link) {
	echo $store."\n";

	try{
		$storelink = new PDO('mysql:host='.$link[0].';dbname=inv;charset=utf8', 'root', '',array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
	}
	catch(Exception $e){
		die('erreur : '.$e->getMessage());
	}


	$reqalerts = $storelink->query('SELECT * FROM alerts WHERE DATE(a_entrytime) = DATE_SUB(CURDATE(), INTERVAL 1 DAY) ORDER BY a_id');
	$reqqalerts = $reqalerts->fetchAll();
	
	$raToday = $bdd->prepare('SELECT count(a_id) as enteredCount FROM alerts WHERE DATE(a_sync_time) = CURDATE() AND a_store_code = ?');
	$raToday->execute(array(htmlspecialchars($store)));
	$raqToday = $raToday->fetch();
	

	if($reqalerts->rowCount() != $raqToday['enteredCount']){

		$reqdelete = $bdd->prepare('DELETE FROM alerts WHERE DATE(a_sync_time) = CURDATE() AND a_store_code = ?');
		$reqdelete->execute(array(htmlspecialchars($store)));

		foreach($reqqalerts as $data){
			$raltert = $bdd->prepare('INSERT INTO alerts(
					a_store_code,
					a_invoice,
					a_entrytime,
					tillno,
					cashier,
					a_type,
					a_details,
					scanned_date,
					a_device_info,
					a_original_id,
					a_sync_time
				)
			VALUES (?,?,?,?,?,?,?,?,?,?,NOW()) ');
			$raltert->execute(array(
				$data['a_store_code'],
				$data['a_invoice'],
				$data['a_entrytime'],
				$data['tillno'],
				$data['cashier'],
				$data['a_type'],
				$data['a_details'],
				$data['scanned_date'],
				$data['a_device_info'],
				$data['a_id']
			));

		}
	}
	echo "Alert - Done\n";


	$reqinvoices = $storelink->query('SELECT * FROM invoices WHERE DATE(entry_time) = DATE_SUB(CURDATE(), INTERVAL 1 DAY) ORDER BY id');
	$reqqinvoices = $reqinvoices->fetchAll();

	$riToday = $bdd->prepare('SELECT count(id) as enteredCount FROM invoices WHERE DATE(sync_time) = CURDATE() AND store_code = ?');
	$riToday->execute(array(htmlspecialchars($store)));
	$riqToday = $riToday->fetch();

	if($reqinvoices->rowCount() != $riqToday['enteredCount']){

		$reqdeletei = $bdd->prepare('DELETE FROM invoices WHERE DATE(sync_time) = CURDATE()  AND store_code = ?');
		$reqdeletei->execute(array(htmlspecialchars($store)));

		foreach($reqqinvoices as $data){
			$rinvoice = $bdd->prepare('INSERT INTO invoices(
					invno,
					store_code,
					amt,
					invdate,
					entry_time,
					tillno,
					cashier,
					fullqrcode,
					device_info,
					original_id,
					sync_time
				)
			VALUES (?,?,?,?,?,?,?,?,?,?,NOW()) ');
			$rinvoice->execute(array(
				$data['invno'],
				$data['store_code'],
				$data['amt'],
				$data['invdate'],
				$data['entry_time'],
				$data['tillno'],
				$data['cashier'],
				$data['fullqrcode'],
				$data['device_info'],
				$data['id']
			));
		}
	}

	echo "Invoices - Done\n";



	$reqinvoicesm = $storelink->query('SELECT * FROM invoices_manager WHERE DATE(entry_time) = DATE_SUB(CURDATE(), INTERVAL 1 DAY) ORDER BY id');
	$reqqinvoicesm = $reqinvoicesm->fetchAll();

	$rimToday = $bdd->prepare('SELECT count(id) as enteredCount FROM invoices_manager WHERE DATE(sync_time) = CURDATE() AND store_code = ?');
	$rimToday->execute(array(htmlspecialchars($store)));
	$rimqToday = $rimToday->fetch();

	if($reqinvoicesm->rowCount() != $rimqToday['enteredCount']){

		$reqdeletem = $bdd->prepare('DELETE FROM invoices_manager WHERE DATE(sync_time) = CURDATE()  AND store_code = ?');
		$reqdeletem->execute(array(htmlspecialchars($store)));


		foreach($reqqinvoicesm as $data){
			$rinvoicem = $bdd->prepare('INSERT INTO invoices_manager(
					invno,
					store_code,
					amt,
					invdate,
					entry_time,
					tillno,
					cashier,
					fullqrcode,
					device_info,
					original_id,
					sync_time
				)
			VALUES (?,?,?,?,?,?,?,?,?,?,NOW()) ');
			$rinvoicem->execute(array(
				$data['invno'],
				$data['store_code'],
				$data['amt'],
				$data['invdate'],
				$data['entry_time'],
				$data['tillno'],
				$data['cashier'],
				$data['fullqrcode'],
				$data['device_info'],
				$data['id']
			));
		}
	}


	echo "Store manager - Done\n";
	
}
	