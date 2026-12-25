<?php

include('postfolder/connection.php');


?>
<!DOCTYPE html>
<html>
<head>
	<meta charset='utf-8'>
	<link rel="stylesheet" type="text/css" href="css/jqD.css">
	<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1"/>
	<meta name="HandheldFriendly" content="true" />
	<title>Entries</title>
<style>
	th{
		border:1px solid #aaa;
	}
	td{
		border:1px solid #aaa;
	}
	.dataTables_wrapper .dataTables_length, .dataTables_wrapper .dataTables_filter, .dataTables_wrapper .dataTables_info, .dataTables_wrapper .dataTables_processing, .dataTables_wrapper .dataTables_paginate{
		margin:20px;
	}
	#content{
		padding:20px;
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
	
	/*th:first-child, td:first-child
	{
	  position:sticky;
	  left:0px;
	  background-color:grey;
	}*/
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
	
	<section>
<div id='content'>

	<?php 

		$date=date_create(date('Y-m-d'));
		// date_sub($date,date_interval_create_from_date_string("1 day"));


		$startDate = date("Y-m-d");
		$endDate = date("Y-m-d");

		$startDateTime = $startDate.' 00:00:00';
        $endDateTime = $endDate.' 23:59:59';

		$invno = '';
		$invnoquery = '';
		
		if(isset($_GET['filter'])){


        	if($_GET['invno']){
        		$invno = htmlspecialchars($_GET['invno']);
        		$invnoquery = "AND invno = '".$invno."'";
        	}

        	$startDate = htmlspecialchars($_GET['startDate']);
        	$endDate = htmlspecialchars($_GET['endDate']);
        	$startDateTime = $startDate.' 00:00:00';
        	$endDateTime = $endDate.' 23:59:59';
        }


		
	?>

	<!-- <button class='btn btn-primary  my-3 ms-3' id='addItemButton'>Add a new sku</button> -->
	
	<div id='filter'>
		<form  id='filterForm'  method='get' action='entries.php' style="display:flex;align-items: flex-end;flex-wrap: wrap;">

			<input type="hidden" name="filter">

			

			<div class=''>
				<label class='form-label'>Invoice No </label>
				<input type="search" name="invno" class="form-control form-control" value="<?= $invno ?>" style="width: 120px;">
			</div> 

			
			<div style="text-align: center; margin-right: 10px;margin-left: 10px">
				<label class='form-label' >Order time</label>
				<div style="display:flex;align-items: center; gap: 5px;">
					<input type="date" class='form-control ' name="startDate" value="<?= $startDate ?>">
					
					<input type="date" class='form-control ' name="endDate" value="<?= $endDate ?>">
					
				</div>
			</div>

			<div class='pt-3'>
				<input id='filterSubmit' type="submit" value='Filter'>
			</div>
		</form>
	</div>
	
	<!-- <form id='exportform' class='d-none' action="postfolder/export.php" method='POST'>
		
		<input name='ordersjourney' >

		<input name='orderno' value="<?= $orderno ?>" >
		<input name='status' value="<?= $status ?>" >
		<input name='startDate' value="<?= $startDate ?>" >
		<input name='endDate' value="<?= $endDate ?>" >

		<input type="submit" value="Export">
	</form> -->

	<!-- <div class='mt-3'>
		<button class='btn btn-secondary' id='exportbut'>Export</button>
	</div> -->

	<div style='margin-top:30px'>
		<?php 
		
			$req = $bdd->prepare("

				SELECT * 
				FROM invoices
				WHERE entry_time >= :startDateTime AND entry_time <= :endDateTime
				".$invnoquery."
				ORDER BY id DESC

			");
			$req->bindParam(':startDateTime', $startDateTime, PDO::PARAM_STR, 12);
			$req->bindParam(':endDateTime', $endDateTime, PDO::PARAM_STR, 12);
			$req->execute();
		?>

		
		<table id='table' class='table table-hover'>
			<thead>
				<tr>
					<th>Invoice No</th>
					<th>Store Code</th>
					<th>Invoice Amt</th>
					<th>Scanned Qr Code</th>
					<th>Invoice Date</th>
					<th>Till no</th>
					<th>Cashier</th>
					<th>Device Info</th>
					<th>Creation Time</th>
					
				</tr>
			</thead>
			<tbody>
				<?php
				while($reqq = $req->fetch()){
						
					?>
					<tr>
						<td><?= $reqq['invno'];?></td>
						<td><?= $reqq['store_code'];?></td>
						<td><?= $reqq['amt'];?></td>
						<td><?= $reqq['fullqrcode'];?></td>
						<td><?= formatDate($reqq['invdate']) ;?></td>
						<td><?= $reqq['tillno'];?></td>
						<td><?= $reqq['cashier'];?></td>
						<td><?= $reqq['device_info'];?></td>
						<td><?= $reqq['entry_time'];?></td>
					
					</tr>
					<?php
					// $i++;
				}

				
				?>
			</tbody>
		</table>


		<!-- <div style="display: flex; justify-content: space-between;align-items: center;" class="<?= (!$row_total["total"]) ? 'd-none' :'' ?>"> -->
			
			<!-- <div>
				Showing <?= (($page - 1) * $paginate) + 1 ?> 
				to <?= ($row_total["total"] > $paginate) ?  ($page * $paginate) : $row_total["total"] ?> 
				of <?= $row_total["total"] ?> entr<?= ($row_total["total"] > 1 ) ? 'ies':'y' ?>
			</div>
			
			
			<div id='paginatetionDiv'>
				<?php 

					$params = $_GET;

					if($page > 1 ) {
						$params['page'] = $page-1;
						$query_string = http_build_query($params);
						echo "<a href='catalog.php?".$query_string."'>Prev</a>";
					}

					echo '<strong>'.$page.' / '.$total_pages.'</strong>';

					if($page < $total_pages) {
						$params['page'] = $page+1;
						$query_string = http_build_query($params);

						echo "<a href='catalog.php?".$query_string."'>Next</a>";
					}
				?>
			</div> -->
		<!-- </div>	 -->
	</div>

</div>
	</section>
	
<?php 	
// if (array_key_exists('nb', $_GET)) unset($_GET['nb']);
?>

<script src="js/jq.js"></script>
<script src="js/jqD.js"></script>
<script>

	

	$(document).ready(function(){

		var table = $('#table').dataTable({
			"lengthMenu": [[50,100,200, -1], [50,100,200, "All"]]
		})
		table.fnSort( [0,'desc'])
		

	})
	$('#exportbut').click(function(){
		$('#exportform').submit()
	})

	// $('.icontoggler').change(function(){
	// 	$(this).next().addClass('dCloseShow')
	// })
	// $('.dClose').click(function(){
	// 	$(this).prev().val('')
	// 	$(this).removeClass('dCloseShow')
	// })

	// $('#nb').change(function(){
	// 	var querytext = $('#querytext').text()
	// 	location.href = 'catalog.php?'+querytext+'&nb='+$(this).val()
	// })

	// $('#exportbut').click(function(){

	// })

	// $(addItemButton).click(function(){		
	// 	$(addItemFormDiv).toggle()
	// })

	// $('#categoryselect').change(function(){
	// 	var category = $(this).val();

	// 	$.ajax({
	//         url:'postfolder/ajaxPost.php',
	//         type:'post',
	//         data:'categorySelect='+category,
	//         dataType:'json',
	//         success: function(donnee,statut){
	//         	// ss(donnee)
	//         	$('#subgroupselect').empty()
	//         	.append("<option value=''>All subcategories</option>")
	//         	.trigger('chosen:updated')

	//         	donnee.forEach(function(dt){
	//         		console.log(dt)
	//         		$('#subgroupselect').append("<option value='"+dt[0]+"'>"+dt[1]+"</option>")
	//         	})

	//         	$('#subgroupselect').trigger('chosen:updated')
	//         	// if(donnee.trim() == 'ok'){
	//         	// 	notify('success','Item created');
	//         	// 	$('#addItemForm')[0].reset()
	//         	// 	// $(addItemFormDiv).hide()
	//         	// }
	//         },
	//         error:function(){
	        	
	//         }
	// 	})
		
	// })

	
	
</script>
</body>
</html>