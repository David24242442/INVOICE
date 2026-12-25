<?php
session_start();
if(!isset($_SESSION['u_username'])){
	header('location:../index.php');
}
include('postfolder/connection.php');
?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title>Staffs</title>
<style>
	#dropsettings{
        display: block;
    }
    #users{
        border-left: 6px solid white;
    }
    
	#table{
		width: 95% !important;
		/*margin:auto;*/
		margin-top:20px;
		border-collapse: collapse;
	}
	th{
		border:1px solid #aaa;
	}
	td{
		border:1px solid #aaa;
	}
	.dataTables_wrapper .dataTables_length, .dataTables_wrapper .dataTables_filter, .dataTables_wrapper .dataTables_info, .dataTables_wrapper .dataTables_processing, .dataTables_wrapper .dataTables_paginate{
		margin:20px;
	}
	
	#addStaffDiv{
		display:none;
	}
	#addStaffDiv form {
		background-color: white;
		padding:20px;
		margin-bottom: 30px;	
	}
	#addStaffDiv form label{
		display:block;
		margin-bottom: 5px;
	}
	#addStaffDiv form input, #addStaffDiv form select, #addStaffDiv form textarea{
		display: block;
		width: 60%;
		margin-bottom: 15px;
		padding: 5px 5px 7px;
	}
	#addStaffDiv form input[type=submit]{
		width:unset;
		background-color: #0d6efd;
		color:white;
		font-weight: bold;
		border:0;
		text-align: center;
		width: 150px;
		padding:10px;
		margin-top: 10px;
	}
	#addStaffDiv form input[type=submit]:hover{
		background-color: black;
	}
	#addStaffDiv form *:focus{
		border:1px solid  #26a69a;
	}	
</style>
<?php if(isset($_COOKIE['shrinkToggle'])){ ?>
	<style type="text/css">
		nav a span span{
			display:none;
		}
		nav{
			width:00px;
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
	
	<section class='d-flex'>

<div id='content' class="flex-grow-1">
	<button class='btn btn-primary btn-sm mt-3 ms-3' id='addStaffButton'>Add users</button>
		
	<div id='addStaffDiv' >
		<form method='post' action='postfolder/ajaxPost.php'> 
			<input type="hidden" name="addStaff">
			<div>
				<label for=''>Full Name</label>
				<input type='text' name='u_name' placeholder="" required>
			</div>
			<div>
				<label for=''>Username</label>
				<input type='text' name='u_username' placeholder="" required>
			</div>
			
			<div>
				<!-- <label for=''>IP</label>
				<textarea name='u_ip' placeholder="102.160.1.8" required></textarea> -->
				<!-- <input type='text' name='u_ip' placeholder="102.160.1.8" required> -->
			</div>
			
			<div>
				<label for=''>Password</label>
				<input type='text' name='u_password' placeholder="" required>
			</div>

			

			
			<input type='submit' value='Add'>
		</form>
	</div>

	<div style='margin-top:30px'>
		<?php 


			$i = 1;

			$req = $bdd->prepare('SELECT * FROM users ');

			$req->execute();


			?>
		<table id='table'>
		<thead>
			<tr>
				<th>Username</th>
				<th>Name</th>
				<th>Date created</th>
				<th>Satus</th>
				<td>Actions</td>
			</tr>
		</thead>
		<tbody>
			<?php
			
			while($reqq = $req->fetch()){
					
				?>
				<tr>

					<td><?php echo $reqq['u_username'];?></td>
					<td><?php echo $reqq['u_name'];?></td>
					<td><?php echo $reqq['u_datecreated'];?></td>
					<td><?php echo $reqq['u_status'];?></td>
					
					<td><a href="staff-editing.php?u_username=<?= $reqq['u_username'] ?>"><button class='btn btn-outline-primary btn-sm'><i class='bi bi-pencil'></i> Edit</button></a></td>
				</tr>
				<?php
				$i++;
			}


			?>
		</tbody>
		</table>
		
	</div>

	
</div>
	</section>
	<?php include('footer.php'); ?>

<script>

	$(document).ready(function(){

		var table = $('#table').dataTable({
			"lengthMenu": [[50,100,200, -1], [50,100,200, "All"]]
		})
	})

	$(addStaffButton).click(function(){		
		$(addStaffDiv).toggle()
	})

	$('#addStaffDiv form').submit(function(e){
		e.preventDefault();
		var data = $(this).serialize();

		$.ajax({
	        url:'postfolder/ajaxpost.php',
	        type:'post',
	        data:data,
	        dataType:'text',
	        success: function(donnee,statut){
	        	ss(donnee)
	        	if(donnee.trim() == 'exist'){
	        		notify('error','User with the username exists');
	        	}
	        	if(donnee.trim() == 'ok'){
	        		notify('success','User created');
	        		$('#addStaffDiv form')[0].reset()
	        		$(addStaffDiv).hide()
	        	}
	        },
	        error:function(){
	        	
	        }
		})
	})

	
</script>	
</body>
</html>