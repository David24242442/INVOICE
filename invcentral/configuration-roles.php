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
	<title>Staffs</title>
<style>
	#dropsettings{
        display: block;
    }
    #roles{
        border-left: 6px solid white;
    }
	input[type=radio]{
		display: inline-block !important;
		width: unset !important;
	}
	label{
		display: inline-block;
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
		/*display:block;*/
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
	#updateForm input{
		padding: 5px;
	}
	#updatePopup{
		width: 400px;
		height: 250px;
		background: white;
		z-index:500;
		position: fixed;
		top:calc( 50% - 125px );
		left:calc( 50% - 200px );
		padding:15px;
		border:1px solid black;
		display: none;
		overflow-y: auto;
	}
	.closeRound{
		background-color:black;
		color:white;
		position: absolute;
		top:2px;
		right: 2px;
		padding:3px 4px 4px 3px;
		border-radius: 30px;
		cursor:pointer;


	}
	#updatePopup form > div{
		display: flex;
		flex-direction: column;
		margin-bottom: 5px;
	}
	#roleGroupSelectDiv{
		display: none;
	}
	#roleList{
		background-color: white;
		padding: 5px;
	}
	.block{
    	font-weight: bold;
	}
	.title{
		display:flex;
		justify-content: space-between;
		padding: 12px;
		cursor:pointer;
	}
	.description{
		display:none;
		padding: 10px 20px;
		background-color: #f5f5f5;	
		color: black;
	}
	.description span{
		display: block;
		margin-bottom: 5px;
	}
	#openAllBut{
		position: absolute;
	    top: -20px;
	    right: 10px;
	    
	}
	
</style>
<?php if(isset($_COOKIE['shrinkToggle'])){ ?>
	<style type="text/css">
		nav a span span{
			display:none;
		}
		nav{
			width:50px;
			text-align: center;
		}
		section{
			margin-left: 60px;
		}
	</style>	
<?php } ?>
</head>
<body>
	<?php include('header.php'); ?>
	
<section class='d-flex'>
	<div id='content' class='flex-grow-1'>

		<button id='addStaffButton' class='btn btn-primary btn-sm mt-3 ms-3'>Add Role</button>
		
			<div id='addStaffDiv'>
				<form method='post' action='postfolder/ajaxPost.php'> 
					<input type="hidden" name="addrole">
					<input type='radio' id='rGroup' name='role' value='rGroup' checked><label for='rGroup'>Role group</label>  <input type='radio' name='role' id='rName' value='rName'><label for="rName">Role</label> 

					<div>
						<label id='roleLabel' for=''>Role group name</label>
						<input type='text' name='role_name' placeholder="" required>
					</div>
					<div id='roleGroupSelect'>
						
					</div>

					<input type='submit' value='Add'>
				</form>
			</div>

			<div id='roleList' style='margin-top:30px;position:relative'>
				<button class='btn btn-outline-primary btn-sm' id='openAllBut'>Open All</button>
			<?php 

				$req = $bdd->query('SELECT * FROM roles WHERE role_parent = 0');
				while($reqq = $req->fetch()){
					$reqRole = $bdd->prepare('SELECT * FROM roles WHERE role_parent = ? ');
					$reqRole->execute(array($reqq['role_id']));

				?>
					<div class='block'>
						
							<div class='title' data-roleCount="<?= $reqRole->rowCount() ?>">
								<span style="flex:1"><?= $reqq['role_name']; ?></span>
								<span style="display:inline-block;margin-right:5px"><?= $reqRole->rowCount() ?> option(s) </span>
								<?php if($reqRole->rowCount() > 0){?> <i  class='fa fa-plus'></i> <?php } ?>
							</div >
						<div class='description'>
						<?php 
							while($reqqRole = $reqRole->fetch()){ ?>
								
									<span>Role ID: <?= $reqqRole['role_id'] ?> || Role name: <?= $reqqRole['role_name'] ?></span>
									
								
							<?php }
						?>
						</div>
					</div>
				<?php
				}
				

			?>
			
			
			</div>
		</div>
</section>

<div id='roleGroupSelectDiv'>
	<label for=''>Role Group</label>
	<select name='role_group' required>
		<option value=''>Select roole group</option>
		<?php 
			$reqRoleGroup = $bdd->query('SELECT * FROM roles WHERE role_parent = 0');
			while($reqqRoleGroup = $reqRoleGroup->fetch()){
				echo "<option value='".$reqqRoleGroup['role_id']."'>".$reqqRoleGroup['role_name']."</option>";
			}
		?>
	</select>
</div>
<div id='updatePopup'>
	<i class='closeRound fa fa-remove'></i>
	<h3>Edit Location</h3>
	<form id='updateForm'>
		<input type='hidden' name='freqUpdate' id='updateHidden' >
			<div>
				<label for=''>Frequency name</label>
			<input type='text' name='f_name' id='ef_name' placeholder="" required>
			</div>
			
			<div>
				<label>Status</label>
				<select name='f_status' id='ef_status'>
					<option>Active</option>
					<option>Inactive</option>
				</select>
			</div>
		
		<input type='submit' value='Update'>
	</form>
</div>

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

	$('input[name=role]').change(function(){
		if($(this).val() == 'rGroup'){
			$('#roleLabel').text('Role group name')
			$('#roleGroupSelect').empty()
		}else{
			$('#roleLabel').text('Role name')
			$('#roleGroupSelect').html($('#roleGroupSelectDiv').html())
		}
		console.log($(this).val())
	})
	// $('.closeRound').click(function(){
	// 	$(this).parent().hide()
	// 	affectedTr = null;
	// })

	$('#addStaffDiv form').submit(function(e){
		e.preventDefault();
		
		var data = $(this).serialize();

		$.ajax({
	        url:'postfolder/ajaxPost.php',
	        type:'post',
	        data:data,
	        dataType:'text',
	        success: function(donnee,statut){
	        	if(donnee.trim() == 'ok'){
	        		notify('success','Role added',function(){
	        			location.reload()
	        		});	
	        	}
	        },
	        error:function(){
	        	
	        }
		})
	})

	$('.title').click(function(){
		if($(this).attr('data-roleCount') > 0){
			if($(this).next('.description').css('display') == 'block'){
				$(this).next('.description').slideUp()
				$(this).children('i').attr('class','fa fa-plus')
			}else{
				$(this).next('.description').slideDown()
				$(this).children('i').attr('class','fa fa-minus')
			}
		}
		
		
	})
	$('#openAllBut').click(function(){
		if($(this).text() == 'Open All'){
			$('.description').show()
			$(this).text('Close All')
			$('.title i').attr('class','fa fa-minus')
		}else{
			$('.description').hide()
			$(this).text('Open All')
			$('.title i').attr('class','fa fa-plus')
		}
	})
	// $('.edit').click(function(){
	// 	affectedTr = $(this).parent('td').parent('tr')
	// 	id = affectedTr.attr('id')
	// 	name = affectedTr.children('.name').text()
	// 	status = affectedTr.children('.status').text()
		
	// 	$('#updateHidden').val(id)
	// 	$('#ef_name').val(name)
	// 	$('#ef_status').val(status).change()
	// 	$('#updatePopup').show(200)
	// })

	// $('#updateForm').submit(function(e){
	// 	e.preventDefault()

	// 		var data = $(this).serialize();
	// 		d = new FormData($(this)[0])

	// 		    $.ajax({
	//            url:'postfolder/ajaxPost.php',
	//            type:'post',
	//            data:data,
	//            dataType:'text',
	//            success: function(donnee,statut){
	//            	ss(donnee)
	//            		if(donnee.trim() == 'ok'){

	//            			notify('success','Frequency updated');

	// 								affectedTr.children('.name').text(d.get('f_name'))
	// 								affectedTr.children('.status').text(d.get('f_status'))
									

	// 								$('#updatePopup').slideUp(200)
	// 							}
	//            },
	//            error:function(){
	           
	//            }
 //         })
	// })

</script>	
</body>
</html>