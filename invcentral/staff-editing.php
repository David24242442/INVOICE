<?php
session_start();
if(!isset($_SESSION['u_username'])){
	header('location:index.php');
}

include('postfolder/connection.php');
	
	$req = $bdd->prepare('SELECT * FROM users WHERE u_username = ?');
	$req->execute(array(htmlspecialchars($_GET['u_username'])));
	$r = $req->fetch();
	$allocatedRoles = explode('#',$r['u_roles']);
	
?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title>Staffs</title>
<style>
	section{
		margin-left: 170px;
	}
	form {
		background-color: white;
		padding:30px;	
	}
	form label{
		display:block;
		margin-bottom: 5px;
	}
	form input, form select, form textarea{
		display: block;
		width: 60%;
		margin-bottom: 10px;
		padding: 5px 5px 7px;
	}
	form input[type=submit]{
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
	.checkbox{
		display:flex;
		align-items: center;
	}
	#roleList{
		background-color: white;
		padding: 5px;
	}
	.block{
    	font-weight: bold;
    	width: 60%;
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
	#roleAssignment{
		padding: 20px 0px;
		background-color: white;
		margin-top: 45px;
		position: relative;
	}
	#roleAssignment h2{
		margin-left: 27px;
	}
	#roleAssignment form{
		display: none;
	}
	#roleAssignment form input{
		display: inline-block;
		width: unset;
	}
	#roleAssignment form label{
		display: inline-block;
	}
	#openTrayButton{
		position: absolute;
		top: 43px;
		right: 0;
	}
	#openAllBut{
		position: absolute;
	    top: 43px;
	    right: 100px;
	    
	}
	
</style>
<?php if(isset($_COOKIE['shrinkToggle'])){ ?>
	<style type="text/css">
		nav a span span{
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
	<div id='EditStaffInfosDiv'>
		<form method='post' action='postfolder/ajaxPost.php'> 
			<h2>Edit user</h2>
			<input type="hidden" name="editStaffInfos">
			<div>
				<label for=''>User username</label>
				<input type='hidden' name='u_username' value="<?= $r['u_username'] ?>" >
				<input type='text' name='u_username' placeholder="" value="<?= $r['u_username'] ?>" disabled required>
			</div>
			<div>
				<label for=''>Full Name</label>
				<input type='text' name='u_name' placeholder="" value="<?= $r['u_name'] ?>" required>
			</div>

			<div>
				<label for=''>Admin ?</label>
				<input type='number' name='admin' min="0" max="1" placeholder="" value="<?= $r['admin'] ?>">
			</div>
		

			<div>
				<label for=''>Status</label>

				<select name='u_status'>
					<option <?php if($r['u_status'] == 'Active') echo 'selected'; ?> >Active</option>
					<option <?php if($r['u_status'] == 'Inactive') echo 'selected'; ?>>Inactive</option>
				</select>
			</div>
			

			<br>
			
			
			<input type='submit' value='Edit'>
		</form>
	</div>

	<div id='roleAssignment'>
		<button id='openTrayButton' class='btn btn-outline-primary btn-sm'>Open Tray</button>
		<h2>Role Assignment</h2>
		<form>
			<span class='btn btn-outline-info btn-sm' id='openAllBut'>Open All</span>
			<input type='hidden' name='u_username' value="<?= $r['u_username'] ?>" >
			<input type="hidden" name="roleAssignmentInput">
			
			<div id='roleList' style='margin-top:30px'>
			<?php 

				$reqR = $bdd->query('SELECT * FROM roles WHERE role_parent = 0');
				while($reqqR = $reqR->fetch()){
					$reqRole = $bdd->prepare('SELECT * FROM roles WHERE role_parent = ? ');
					$reqRole->execute(array($reqqR['role_id']));

				?>
					<div class='block'>
						
							<div class='title' data-roleCount="<?= $reqRole->rowCount() ?>">
							<span style="flex:1"><?= $reqqR['role_name']; ?></span>
							<span style="display:inline-block;margin-right:5px"><?= $reqRole->rowCount() ?> option(s) </span>
							<?php if($reqRole->rowCount() > 0){?> <i  class='bi bi-plus-lg'></i> <?php } ?>
							</div >
						<div class='description'>
						<?php 
							while($reqqRole = $reqRole->fetch()){ ?>
								<span>
									<input 

										type='checkbox' 
										id="<?= $reqqRole['role_id'] ?>" 
										name="<?= $reqqRole['role_id'] ?>"
										<?php if(in_array($reqqRole['role_id'], $allocatedRoles)) echo 'checked'; ?> > 
									<label for="<?= $reqqRole['role_id'] ?>"><?= $reqqRole['role_name'] ?> </label>
								</span>
									
								
							<?php }
						?>
						</div>
					</div>
				<?php
				}
				

			?>
			
			
			</div>
		
			<input type="submit" value="Submit">
		</form>
	</div>
	
	<div id='editStaffPasswordDiv' style='margin-top:50px'>
		<form>
			<h2>Edit Password</h2> 
			<input type="hidden" name="editStaffPassword">
			<input type='hidden' name='u_username' value="<?= $r['u_username'] ?>" >
			<label>Password </label><input type="password" name="password" id='password' required> 
			<label>Password Confirmation </label><input type="password" name="password" id='repassword' required> 
			<div class='checkbox'>
				<input type="checkbox" id="showPassword"> <label for='showPassword'>Show Passwords</label>
			</div>
			<input type='submit' value='Update'>
		</form>
	</div>

	
</div>
	</section>
	<?php include('footer.php'); ?>

<script>

	$('#EditStaffInfosDiv form').submit(function(e){
		e.preventDefault();
		var data = $(this).serialize();
		$.ajax({
	        url:'postfolder/ajaxPost.php',
	        type:'post',
	        data:data,
	        dataType:'text',
	        success: function(donnee,statut){

	        	if(donnee.trim() == 'ok'){
	        		notify('success','Informations edited');
	        		
	        	}
	        },
	        error:function(){
	        	
	        }
		})
	})

	var showPassword = $('#showPassword');
	var password = $('input[type=password]');
	showPassword.click(function(){
		if($(this).prop("checked") == true) {
			password.attr('type','text')
			$('label[for=showPassword]').text('Hide')
		}else {
			password.attr('type','password')
			$('label[for=showPassword]').text('Show')
		}
	})

	$('#editStaffPasswordDiv form').submit(function(e){
		e.preventDefault();
		if($(password).val() != $(repassword).val() ){
			notify('error','Both passwords are differents');
			return false;
		}
		var data = $(this).serialize();
		$.ajax({
	        url:'postfolder/ajaxPost.php',
	        type:'post',
	        data:data,
	        dataType:'text',
	        success: function(donnee,statut){

	        	if(donnee.trim() == 'ok'){
	        		notify('success','Informations edited');	       		
	        	}
	        },
	        error:function(){
	        	
	        }
		})
	})
	$('#openTrayButton').click(function(){
		if($(this).text() == 'Open Tray'){
			$('#roleAssignment form').show()
			$(this).text('Closed Tray')
		}else{
			$('#roleAssignment form').hide()
			$(this).text('Open Tray')
		}
	})
	$('#openAllBut').click(function(){
		if($(this).text() == 'Open All'){
			$('.description').show()
			$(this).text('Close All')
			$('.title i').attr('class','bi bi-dash-lg')
		}else{
			$('.description').hide()
			$(this).text('Open All')
			$('.title i').attr('class','bi bi-plus-lg')
		}
	})
	$('.title').click(function(){
		if($(this).attr('data-roleCount') > 0){
			if($(this).next('.description').css('display') == 'block'){
				$(this).next('.description').slideUp()
				$(this).children('i').attr('class','bi bi-plus-lg')
				$('#openAllBut').text('Open All')
			}else{
				$(this).next('.description').slideDown()
				$(this).children('i').attr('class','bi bi-dash-lg')
			}
		}
		
		
	})


	$('#roleAssignment form').submit(function(e){
		e.preventDefault();
		
		var data = $(this).serialize();
		$.ajax({
	        url:'postfolder/ajaxPost.php',
	        type:'post',
	        data:data,
	        dataType:'text',
	        success: function(donnee,statut){

	        	if(donnee.trim() == 'ok'){
	        		notify('success','Roles edited');	        		
	        	}
	        },
	        error:function(){
	        	
	        }
		})
	})
	
</script>	
</body>
</html>