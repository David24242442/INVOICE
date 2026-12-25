<?php
session_start();
if(!isset($_SESSION['u_username'])){
	header('location:index.php');
}

include('postfolder/connection.php');
?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title>Serial Scans</title>
<style>
	.table>:not(caption)>*>*{
		background-color: unset;
	}
	th {
        background-color: #4472C4;
        color: white;
        padding: 8px;
        text-align: left;
        border: 1px solid #ddd;
    }
    td {
        padding: 8px;
        border: 1px solid #ddd;
        text-align: left;
    }
    tr:nth-child(even) {
        background-color: #f9f9f9;
    }
    .diff-col {
        background-color: #FF6B6B;
        color: white;
        font-weight: bold;
    }
    .high-diff td:last-child{
        background-color: #FFB3BA !important;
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

	<?php
		$date=date_create(date('Y-m-d'));
		date_sub($date,date_interval_create_from_date_string("1 day"));

		$startDate = date_format($date,"Y-m-d");
		$endDate = date_format($date,"Y-m-d");

		if(isset($_GET['filter'])){

			$startDate = htmlspecialchars($_GET['startDate']);
        	$endDate = htmlspecialchars($_GET['endDate']);
		}
	?>

	<?php if($startDate != $endDate){ ?> 
		<h1 class="text-center">Serial Number Matching Report for <?= aDate($startDate) ?> to <?= aDate($endDate) ?></h1>
	<?php }else{ ?>
		<h1 class="text-center">Serial Number Matching Report for <?= aDate($startDate) ?></h1>
	<?php } ?>

	<div id='filter' style="margin-bottom:20px;display: flex;align-items: end;gap: 20px; margin-top: 30px;">
		<form  id='filterForm'  method='get' action='serialscans.php' style="display:flex;align-items: flex-end;flex-wrap: wrap;">

			<input type="hidden" name="filter">

			<div class='text-center' >
				<label class='form-label'>Scan Date</label>
				<div style="display:flex;align-items: center; gap: 5px;">
					<input type="date" class='form-control ' name="startDate" value="<?= $startDate ?>">
					<input type="date" class='form-control ' name="endDate" value="<?= $endDate ?>">
				</div>
			</div>

			<div class='pt-3'>
				<input id='filterSubmit' class="btn btn-primary ms-3" type="submit" value='Filter'>
			</div>
		</form>

		<form method='get' action='postfolder/serialscanreport.php'>
			<input type="hidden" name="export">
			<input type="hidden" name="startDate" value="<?= $startDate ?>">
			<input type="hidden" name="endDate" value="<?= $endDate ?>">
			<button class="btn btn-secondary">Export</button>
		</form>

	</div>

			

	<?php

		$sql = "SELECT 
            shop_code AS ShopCode,
            bill_date As BillDate,
            COUNT(*) AS Qty,
            SUM(CASE WHEN serial_check = 'Y' THEN 1 ELSE 0 END) AS `MatchedQty`,
            SUM(CASE WHEN serial_check = 'N' THEN 1 ELSE 0 END) AS `NotMatchedQty`,
            (SUM(CASE WHEN serial_check = 'N' THEN 1 ELSE 0 END)) AS `Difference`,
            CONCAT(ROUND((SUM(CASE WHEN serial_check = 'N' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 0), '%') AS `Diff`
        FROM serial_scans
        WHERE 
        	bill_date >= ?
        	AND bill_date <= ?
        GROUP BY shop_code, bill_date
        ORDER BY shop_code";

		$req = $bdd->prepare($sql);
		$req->execute(array(htmlspecialchars($startDate), htmlspecialchars($endDate)));
		$results = $req->fetchAll(PDO::FETCH_ASSOC);

	?>



	<table class="table table-hover">
	    <thead>
	        <tr>
	        	<?php if($startDate != $endDate){ ?> <th>Bill Date</th> <?php } ?>
	            <th>Shop Code</th>
	            <th>Shop Name</th>
	            <th>Total Serial Item Sale Qty</th>
	            <th>Matched Serial Number Qty</th>
	            <th>Not Matched Serial Number Qty</th>
	            <th class='diff-col'>Difference</th>
	            <th class='diff-col'>Diff %</th>
	        </tr>
	    </thead>
	    <tbody>
	    	<?php
	    	foreach ($results as $row) {
		        $diffPercent = (int)str_replace('%', '', $row['Diff']);
		        $rowClass = ($diffPercent >= 50) ? "class='high-diff'" : "";
		    		?>
		       	<tr <?= $rowClass ?> >
		       		<?php if($startDate != $endDate){ ?> <td><?= $row['BillDate'] ?></td> <?php } ?>
					<td><?= $row['ShopCode'] ?></td>
					<td><?= isset($shops[$row['ShopCode']]) ? $shops[$row['ShopCode']] : $row['ShopCode'] ?></td>
					<td><?= $row['Qty'] ?></td>
					<td><?= $row['MatchedQty'] ?></td>
					<td><?= $row['NotMatchedQty'] ?></td>
					<td><?= $row['Difference'] ?></td>
					<td><?= $row['Diff'] ?></td>
				</tr>
			<?php } ?>
	    </tbody>
	</table>

</div>
	</section>

<?php include('footer.php'); ?>
<script>

	$(document).ready(function(){
		var table = $('.table').dataTable({
			"lengthMenu": [[100,200, -1], [100,200, "All"]]
		})
	})
	
</script>
</body>
</html>