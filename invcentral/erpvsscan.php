<?php
session_start();
if(!isset($_SESSION['u_username'])){
	header('location:index.php');
}
include('postfolder/connection.php');

include('sync/links.php');
include('data.php');

?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title>ERP Vs Scans</title>
<style>
	th{
		border:1px solid #aaa;
		font-size: 13px;
		;
	}
	td{
		border:1px solid #aaa;
		font-size: 13px;
		padding: 2px !important;
	}
	.dataTables_wrapper .dataTables_length, .dataTables_wrapper .dataTables_filter, .dataTables_wrapper .dataTables_info, .dataTables_wrapper .dataTables_processing, .dataTables_wrapper .dataTables_paginate{
		margin:20px;
	}
	#content{
		/*overflow-x: auto;*/
	}
	table button{
		min-width: 70px;
	}
	#addItemFormDiv{
		display:none;
	}
	#paginatetionDiv{
		display: flex;
		gap:5px;
		align-items: center;
	}
	#paginatetionDiv a{
		padding:10px;
		border:1px solid black;
	}
	#paginatetionDiv a:hover{
		background-color: black;
		color:white;
	}
	#paginatetionDiv strong{
		padding:10px;
		opacity: 0.5;
		min-width: 50px;
	}
	#filter .form-label{
		display: block;
		font-weight: bold;
	}
	#filterForm{
		display: flex;

	}
	#filter input{
		height: 30px;
	}
	#filter input[type=date]{
		height: 26px;
	}
	#filterSubmit{
		width:unset;
		background-color: #0d6efd;
		color:white;
		font-weight: bold;
		border:0;
		text-align: center;
		width: 100px;
		/*	padding:10px;*/
		margin-top: 10px;
		height: 34px;
		margin-left: 5px;

	}
	#filterSubmit:hover{
		background-color: black;
	}

	.dClose{
		display: none;
	}
	.dCloseShow{
		display: block;
		position: relative;
    	left: -4px;
	}

	#block > div{
		display: flex;
		/*	justify-content: space-between;	*/
		gap:50px;
		margin: 10px 0px;
		flex-wrap: wrap;

	}
	#block > div > div{
	/*	min-width: 200px;*/
		padding:10px;
		text-align: center;
		background-color: grey;
		color:white;
	}
	#block > div > div span{
		font-size: 30px;
	}
	#tables{
		margin-top: 30px;
		display: flex;
		gap:40px;
		justify-content: space-between;
	}
	#tables h2{
		text-decoration: underline;
	}
	#tables > div{
		width: 50%;
		height: fit-content;
		box-shadow: 0 4px 8px 0 rgba(0, 0, 0, 0.2), 0 6px 20px 0 rgba(0, 0, 0, 0.19);
		padding: 10px;
	}
	#autoreloaddiv{
		text-align: center;
		gap: 5px !important;
		justify-content: center;
	}
	#autoreloaddiv label{
		font-weight: bold;
	}

	#topsectionheader, #testsummarydivheader, #walkingsummarydivheader{
		display: flex;
	}
	#topsectionheader > span, #testsummarydivheader > span, #walkingsummarydivheader > span{
		min-width: 100px !important;
		max-width: 100px !important;
		display: inline-block;
		padding: 5px;
		border:1px solid black;
		font-weight: bold;
		font-size: 18px;

	}

	.topsectionbody, .testsummarydivbody{
		display: flex;
	}
	.topsectionbody > span, .testsummarydivbody > span{
		min-width: 100px !important;
		max-width: 100px !important;
		display: inline-block;
		padding: 5px;
		border:1px solid #00000073;
	}
	
</style>
<?php if(isset($_COOKIE['shrinkToggle'])){ ?>
	<style type="text/css">
		nav a span{
			display:none;
		}
		nav{
			width:0px;
			text-align: center;
		}
		section{
			margin-left: 10px;
		}
	</style>	
<?php } ?>
</head>
<body>
	<?php include('header.php'); ?>
	<section>
<div id='content'>

	<h1 style="text-align:center;margin:50px 0px ">Shop wise ERP Invoice and Scan Comparison</h1>
	<?php 

		$date=date_create(date('Y-m-d'));
		date_sub($date,date_interval_create_from_date_string("1 day"));

		$store = '';
		$storeQuery = '';
		$astoreQuery = '';

		if(isset($_GET['filter'])){

			$date = date_create(htmlspecialchars($_GET['startDate']));
			  
			$invdate = date_format($date,"Ymd");

			$invdatewithdash = date_format($date,"d-m-Y");
			$sqldate = date_format($date,"Y-m-d");


			$formatted = substr($invdate, 0, 4) . "-" . substr($invdate, 4, 2) . "-" . substr($invdate, 6, 2);
			$formatted =  date("jS M Y", strtotime($formatted));

			if($_GET['store']){
				$store = htmlspecialchars($_GET['store']);
				$storeQuery = "AND store_code = '".$store."'";
				$astoreQuery = "AND a_store_code = '".$store."'";
			}
		}

		$invdate = date_format($date,"Ymd");

		$invdatewithdash = date_format($date,"d-m-Y");
		$sqldate = date_format($date,"Y-m-d");


		$formatted = substr($invdate, 0, 4) . "-" . substr($invdate, 4, 2) . "-" . substr($invdate, 6, 2);
		$formatted =  date("jS M Y", strtotime($formatted));
	?>

	<div id='filter' style="margin-bottom:20px;display: flex;align-items: end;gap: 20px;">
		<form  id='filterForm'  method='get' action='erpvsscan.php' style="display:flex;align-items: flex-end;flex-wrap: wrap;">

			<input type="hidden" name="filter">

			<div class=''>
				<label class='form-label'>Store code </label>
				<!-- <input type="search" name="store" class="form-control form-control" value="<?= $store ?>" style="width: 120px;"> -->

				<select name="store" style="padding:6px">
					<option value="">All stores</option>
					<?php foreach($links as $sstore => $sdata){ 
						$selected = ( $sstore == $store ) ? 'selected' : '';
					?>
						<option value="<?= $sstore ?>" <?= $selected ?>><?= $sdata[1] ?></option>
					<?php } ?>
				</select>
			</div> 
			
			<div style="text-align: center; margin-right: 10px;margin-left: 10px">
				<label class='form-label' >Order Date</label>
				<div style="display:flex;align-items: center; gap: 5px;">
					<input type="date" class='form-control ' name="startDate" value="<?= $sqldate ?>">
				</div>
			</div>

			<div class='pt-3'>
				<input id='filterSubmit' type="submit" value='Filter'>

			</div>
		</form>

		<form method='get' action='report.php'>
			<input type="hidden" name="export">
			<input type="hidden" name="store" value="<?= $store ?>">
			<input type="hidden" name="startDate" value="<?= $sqldate ?>">
			<button style="background-color: #d9d3d3;padding: 7px 23px;cursor: pointer;height: 30px;border: 1px solid #d9d3d3;">Export</button>
		</form>
		<!-- <a href="report.php">Export</a> -->
	</div>

	<h1 style="text-align:center;margin:40px 0px 15px">Dashboard ERP Compare</h1>

	<div style="overflow-x: auto;">
		<div id="topsectionheader">
			<span style="background-color: #ffd966">Shop Code</span>
			<span style="min-width: 150px !important; background-color: #ffd966;">Shop Name</span>
			<span style="background-color: #ffd966">ERP NOB</span>
			<span style="background-color: #00b050">Scan NOB</span>
			<span style="background-color: #ffd966">Consumable Till NOB</span>
			<span style="background-color: #ffd966">Test Bills</span>
			<span style="background-color: #ffd966">Total Accounted Bills</span>
			<span style="background-color: #ff0000">Bills not scanned</span>
			<span style="background-color: #ff0000">Bill %</span>

			<span style="background-color: #ffc000">ERP ERP NOB (GHS)</span>
			<span style="background-color: #00b050">Scanned NOB (GHS)</span>
			<span style="background-color: #ffc000">Consumable NOB (GHS)</span>
			<span style="background-color: #ff0000">Diff (GHS)</span>
			<span style="background-color: #ff0000">Diff in %</span>
			<span style="background-color: #ffd966">Test Bill Scanned</span>
			<span style="background-color: #ffd966">Bill Date Mismatched</span>
			<span style="background-color: #ffd966">Duplicate</span>
			<span style="background-color: #ffd966">Wrong Shop</span>
			<span style="background-color: #ffd966">High Value Bill</span>
		</div>

		<?php 

			$allmissingtestbills = [];
			$allmissingbills = [];

			$allcashiersandtills = [];
			$allcashiersandtillsandtestbills = [];

			$testbillsContent = "";

			$salesrecords = [];
			$reqERP = $bdd->prepare("
				SELECT
					*
				FROM erpdata
				WHERE invdate = :invdate
					$storeQuery
					-- AND store_code = :store_code
			");
			// $reqERP->bindParam(':store_code', $store, PDO::PARAM_STR, 12);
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
									array_push($allmissingbills, $data);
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
									$allcashiersandtillsandtestbills[$data[5].$data[6]] = $data;
								}

								// if(!in_array($data[5].$data[6], ${'cashiersTest'.$store})) array_push(${'cashiersTest'.$store}, $data);

								if(array_key_exists($data[6], ${'test' . $store})){
									${'test' . $store}[$data[6]][0] = ${'test' . $store}[$data[6]][0] + 1;

								}else{
									${'test' . $store}[$data[6]] = [1, $data[5]];
								}

								if(!in_array($data[0], $reqqMInvoices)){
									${'htest'.$store}[$data[0]] = $data;
									$allmissingtestbills[$data[0]] = $data;
								}else{
									${'testh'.$store}[$data[0]] = $data;
								}

							}

							if(!array_key_exists($data[5].$data[6], ${'cashiers'.$store})) {
								${'cashiers'.$store}[$data[5].$data[6]] = $data;
								$allcashiersandtills[$data[5].$data[6]] = $data;
							}
							
							// if(!in_array($data[5].$data[6], ${'cashiers'.$store})) array_push(${'cashiers'.$store}, $data[5].$data[6]);
						}
					//Data comparison end

					//First Line Start



					$difference = $erpvalue - $scannedvalue - $consvalue;
					$diffpercent = ($difference / $erpvalue) * 100;
					$ttacounted = count(${'alltest' . $store}) + count(${'cos' . $store}) + count($reqqInvoices);
				?>
					

					<div class="topsectionbody">
						<span><?= $store ?></span>
						<span style="min-width: 150px !important;"><?= $links[$data[1]][1] ?></span>
						<span><?= count($salesrecords[$store]) ?></span>
						<span><?= count($reqqInvoices) ?></span>
						<span><?= count(${'cos' . $store}) ?></span>
						<span><?= count(${'alltest' . $store}) ?></span>
						<span><?= $ttacounted ?></span>
						<span><?= count($salesrecords[$store]) - $ttacounted ?></span>
						<span><?= round(($ttacounted / count($salesrecords[$store])) * 100).'%' ?></span>

						<span><?= number_format($erpvalue, 2) ?></span>
						<span><?= number_format($scannedvalue, 2) ?></span>
						<span><?= number_format($consvalue, 2) ?></span>
						<span><?= number_format($difference, 2) ?></span>
						<span><?= round($diffpercent).'%' ?></span>
						<span><?= count(${'tests' . $store}) ?></span>
						<span><?= array_key_exists('Bill Date Mismatch', $reqqAlerts) ? $reqqAlerts['Bill Date Mismatch'][0] : 0 ?></span>
						<span><?=  array_key_exists('Duplicate bill', $reqqAlerts) ? $reqqAlerts['Duplicate bill'][0] : 0 ?></span>
						<span><?= array_key_exists('Invalid store code', $reqqAlerts) ? $reqqAlerts['Invalid store code'][0] : 0 ?></span>
						<span><?= array_key_exists('High Bill Amount', $reqqAlerts) ? $reqqAlerts['High Bill Amount'][0] : 0 ?></span>
						
					</div>

				<?php

				
					$chasierwithoutteststore = array_diff_key(${'cashiers'.$store}, ${'cashiersTest'.$store});
				

					$testbillsContent .= "
					<div class='testsummarydivbody'>
					
						<span>".$store."</span>
		    			<span style='min-width: 150px !important;'>".$links[$data[1]][1]."</span>
		    			<span>".count(${'cashiers'.$store})."</span>
		    			<span>".count($chasierwithoutteststore)."</span>
		    			<span>".(count(${'cashiers'.$store}) > 0 ? round(count($chasierwithoutteststore) / count(${'cashiers'.$store}) * 100) : 0).'%'."</span>
		    			<span>".count(${'alltest'.$store})."</span>
		    			
		    			<span>".count(${'testh' . $store})."</span>
		    			<span>".count(${'htest' . $store})."</span>
		    			<span>".(count(${'alltest'.$store}) > 0 ? round(count(${'testh' . $store}) / count(${'alltest'.$store}) * 100) : 0).'%'."</span>
		    			<span></span>
		    			<span></span>
		    		</div>";

				}
			}

		?>
	</div>

	<h1 style="margin-top:50px; margin-bottom: 15px;text-align: center;">Test Bill Analysis</h1>

	<div style="overflow-x:auto; display: flex;gap: 150px;">

		<div>

			<div id="testsummarydivheader">
				<span style="background-color: #ffd966">Shop Code</span>
				<span style="min-width: 150px !important; background-color: #ffd966;">Shop Name</span>
				<span style="background-color: #ffff00">Cashier Login</span>
				<span style="background-color: #ff0000">Not Gen Test Bill</span>
				<span style="background-color: #548235">Diff %</span>
				<span style="background-color: #00b050">Test Bill Gennerated</span>
				
				<span style="background-color: #00b050">Hand Over test Bill to Manager</span>
				<span style="background-color: #ff0000">Missing  Test Bill</span>
				<span style="background-color: #548235">Achieved %</span>
				<span style="background-color: #ffff00">Daily Test Form Submitted</span>
				<span style="background-color: #ffff00">Daily Test Form Submitted Date & Time</span>
			</div>

			<?= $testbillsContent ?>
		</div>
		<div>
			<div id="walkingsummarydivheader">
				<span style="background-color: #92d050">Customer Walkin</span>
				<span style="background-color: #ffff00;">Customer Left</span>
				<span style="background-color: #ff0000">Diff</span>
				<span style="background-color: #bdd7ee">Avg Customer Stay Duration(sec)	</span>
			</div>
			<div>

			</div>
		</div>
	</div>

	<?php 

		$startDateTime = $sqldate.' 00:00:00';
        $endDateTime = $sqldate.' 23:59:59';
		
		$chasierwithouttest = array_diff_key($allcashiersandtills, $allcashiersandtillsandtestbills);

	?>

	<?php 

		$reqd = $bdd->prepare("

			SELECT *, COUNT(invno) as c 
			FROM invoices_manager
			WHERE entry_time >= :startDateTime AND entry_time <= :endDateTime
				$storeQuery
			GROUP BY invno, store_code
			ORDER BY id DESC
		");
		// ".$invnoquery."
		$reqd->bindParam(':startDateTime', $startDateTime, PDO::PARAM_STR, 12);
		$reqd->bindParam(':endDateTime', $endDateTime, PDO::PARAM_STR, 12);
		$reqd->execute();

		

	
		$req = $bdd->prepare("

			SELECT *, COUNT(invno) as c 
			FROM invoices
			WHERE entry_time >= :startDateTime AND entry_time <= :endDateTime
				$storeQuery
			GROUP BY invno, store_code
			ORDER BY id DESC
		");
		// ".$invnoquery."
		$req->bindParam(':startDateTime', $startDateTime, PDO::PARAM_STR, 12);
		$req->bindParam(':endDateTime', $endDateTime, PDO::PARAM_STR, 12);
		$req->execute();

		$reqalerts = $bdd->prepare("

			SELECT * 
			FROM alerts LEFT JOIN (
				SELECT * 
				FROM invoices 
				WHERE entry_time >= :startDateTime AND entry_time <= :endDateTime 
				$storeQuery
				GROUP BY invno
				) as uniqinvoice ON a_invoice = invno 
			WHERE a_entrytime >= :startDateTime AND a_entrytime <= :endDateTime
				$astoreQuery
			ORDER BY a_invoice, alerts.scanned_date DESC

		");
		// ".$invnoquery."
		// ".$ainvnoquery."
		$reqalerts->bindParam(':startDateTime', $startDateTime, PDO::PARAM_STR, 12);
		$reqalerts->bindParam(':endDateTime', $endDateTime, PDO::PARAM_STR, 12);
		$reqalerts->execute();
	?>

	
	<div style='margin-top:30px'>
		
		<!-- <h1 style="font-size: 30px;margin: 20px;text-align: center;">All stores</h1> -->
		<div id='tables'>
			<div>
				<div style="overflow: auto;">
					<h2>Not Scanned Invoices for the day</h2>
					<table id='table5' class='table table-hover'>
						<thead>
							<tr>
								<th>Store Code</th>
								<th>Invoice No</th>
								<th>Cashier</th>
								<th>Till no</th>
								<th>Invoice Amt (GHS)</th>
								<th>Invoice Date</th>
								<th>Invoice Time</th>
							</tr>
						</thead>
						<tbody>
							<?php
							foreach($allmissingbills as $reqdd ){	
								?>
								<tr>
									<td><?= $reqdd[1];?></td>
									<td><?= $reqdd[0];?></td>
									<td><?= $reqdd[6];?></td>
									<td><?= $reqdd[5];?></td>
									<td><?= number_format($reqdd[2], 2);?></td>
									<td><?= formatDate($reqdd[3]) ;?></td>
									<td><?= $reqdd[4];?></td>
								</tr>
								<?php
							}

							?>
						</tbody>
					</table>
				</div>

				<div style="overflow: auto;">
					<h2>Alert List</h2>
					<table id='table2' class='table table-hover'>
						<thead>
							<tr>
								<th>AlertType</th>
								<th>Invoice No</th>
								<th>Invoice Amt (GHS)</th>
								<th>Store Code</th>
								<th>Till No</th>
								<th>Cashier</th>
								<th>First Scanned Date & Time</th>
								<th>Deivce Info</th>
								<th>Creation Time</th>
								
							</tr>
						</thead>
						<tbody>
							<?php
							while($reqqalerts = $reqalerts->fetch()){
									
								?>
								<tr>
									<td><?= $reqqalerts['a_type'];?></td>
									<td><?= $reqqalerts['a_invoice'];?></td>
									
									<td><?= number_format($reqqalerts['amt'], 2);?></td>
									<td><?= $reqqalerts['store_code'];?></td>
									<td><?= $reqqalerts['tillno'];?></td>
									<td><?= $reqqalerts['cashier'];?></td>
									<td><?= $reqqalerts['scanned_date'] ? formatDate($reqqalerts['scanned_date']) : '' ;?></td>
									<td><?= $reqqalerts['a_device_info'];?></td>
									<td><?= $reqqalerts['a_entrytime'];?></td>
								</tr>
								<?php
							}

							?>
						</tbody>
					</table>
				</div>


				<div style="overflow: auto;">
					<h2>Test bill handover to managers</h2>
					<table id='table3' class='table table-hover'>
						<thead>
							<tr>
								<th>Invoice No</th>
								<th>Store Code</th>
								<th>Invoice Amt (GHS)</th>
								<th>Till no</th>
								<th>Cashier</th>
								<th>Invoice Date</th>
								<th>Creation Time</th>
							</tr>
						</thead>
						<tbody>
							<?php
							while($reqdd = $reqd->fetch()){	
								?>
								<tr>
									<td><?= $reqdd['invno'];?></td>
									<td><?= $reqdd['store_code'];?></td>
									<td><?= number_format($reqdd['amt'], 2);?></td>
									<td><?= $reqdd['tillno'];?></td>
									<td><?= $reqdd['cashier'];?></td>
									<td><?= formatDate($reqdd['invdate']) ;?></td>
									<td><?= $reqdd['entry_time'];?></td>
								</tr>
								<?php
							}

							?>
						</tbody>
					</table>
				</div>

			</div>

			<div style="overflow: auto;">

				<div style="overflow: auto;">
					<h2>Invoice List</h2>
					<table id='table' class='table table-hover'>
						<thead>
							<tr>
								<th>Store Code</th>
								<th>Invoice No</th>
								<th>Count</th>
								<th>Cashier</th>
								<th>Till no</th>
								<th>Amt (GHS)</th>
								
								<th>Invoice Date</th>
								<th>Scanner Info</th>
								<th>Scanned Time</th>
							</tr>
						</thead>
						<tbody>
							<?php
							while($reqq = $req->fetch()){	
								?>
								<tr>
									<td><?= $reqq['store_code'];?></td>
									<td><?= $reqq['invno'];?></td>
									<td><?= $reqq['c'];?></td>
									<td><?= $reqq['cashier'];?></td>
									<td><?= $reqq['tillno'];?></td>
									<td><?= number_format($reqq['amt'], 2);?></td>
									<td><?= formatDate($reqq['invdate']) ;?></td>
									<td><?= $reqq['device_info'];?></td>
									<td><?= $reqq['entry_time'];?></td>
								</tr>
								<?php
							}

							?>
						</tbody>
					</table>
				</div>

				<div style="overflow: auto;">
					<h2>Cashiers/Tills without test bills</h2>
					<table id='table4' class='table table-hover'>
						<thead>
							<tr>
								
								<th>Store Code</th>
								<th>Cashier</th>
								<th>Till no</th>
								<th>First Invoice Time</th>
								<th>Frist Invoice No</th>
								<th>Invoice Amt (GHS)</th>
								
							</tr>
						</thead>
						<tbody>
							<?php
							foreach($chasierwithouttest as $reqdd ){	
								?>
								<tr>
									<td><?= $reqdd[1];?></td>
									<td><?= $reqdd[6];?></td>
									<td><?= $reqdd[5];?></td>
									<td><?= $reqdd[4];?></td>
									<td><?= $reqdd[0];?></td>
									<td><?= number_format($reqdd[2], 2) ;?></td>
								</tr>
								<?php
							}

							?>
						</tbody>
					</table>
				</div>
				
				<div style="overflow: auto;">
					<h2>Missing test bill handover to managers</h2>
					<table id='table4' class='table table-hover'>
						<thead>
							<tr>
								<th>Invoice No</th>
								<th>Store Code</th>
								<th>Invoice Amt (GHS)</th>
								<th>Till no</th>
								<th>Cashier</th>
								<th>Invoice Date</th>
								<th>Invoice Time</th>
							</tr>
						</thead>
						<tbody>
							<?php
							foreach($allmissingtestbills as $reqdd ){	
								?>
								<tr>
									<td><?= $reqdd[0];?></td>
									<td><?= $reqdd[1];?></td>
									<td><?= number_format($reqdd[2], 2);?></td>
									<td><?= $reqdd[5];?></td>
									<td><?= $reqdd[6];?></td>
									<td><?= formatDate($reqdd[3]) ;?></td>
									<td><?= $reqdd[4];?></td>
								</tr>
								<?php
							}

							?>
						</tbody>
					</table>
				</div>
			</div>
	
		</div>

	</div>

</div>
	</section>

<?php include('footer.php'); ?>
<script>

	var store_code = <?=json_encode($store) ?>;
	var auto;

	$(document).ready(function(){
		var table = $('.table').dataTable({
			"lengthMenu": [[10,50,100,200, -1], [10,50,100,200, "All"]]
		})
	
	})
	
</script>
</body>
</html>