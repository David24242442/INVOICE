<?php
session_start();
if(!isset($_SESSION['u_username'])){
	header('location:login.php');
	exit;
}
include('postfolder/connection.php');

if(isset($_POST['staffId'])){

	$rePass = $bdd->prepare('SELECT u_password FROM users WHERE u_username = ?');
	$rePass->execute(array(htmlspecialchars($_SESSION['u_username'])));
	$rrePass = $rePass->fetch();


	if(md5($_POST['oPassword']) != $rrePass['u_password'] ){
		header('location:profile.php?error=The old password is wrong.');
		exit;
	}

	$req = $bdd->prepare('UPDATE users SET u_password = ? WHERE u_username = ?');
	$req->execute(array(md5($_POST['nPassword']), htmlspecialchars($_SESSION['u_username'])));
	header('location:profile.php?success=Your password is changed successfully.');
		exit;
}

?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title>Profile</title>
<style type="text/css">
	
	#content{
		padding:20px;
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
<div id='content' class="bg-white">
	<div style='margin:auto;'>

	<div>
 		<h2>Edit your password</h2>
			<?php

			if(isset($_GET['error'])){
				?>
				<p style='width:500px; border-width: 1px; padding:10px' class="error">
					<?php echo $_GET['error'];?>
				</p>
				<?php
			}
			else if(isset($_GET['success'])){
				?>
				<p style='width:500px; border-width: 1px; padding:10px' class="success">
					<?php echo $_GET['success'];?>
				</p>
				<?php
			}
			?>

			<form id='editPasswordForm' method='post' action='profile.php' class="w-50"> 
				<input type='hidden' name='staffId' >
				<div class="mb-3">
					<label class='required form-label'>Old password </label> 
					<input class="form-control" type="password" name="oPassword" required> 
				</div>
				<div class="mb-3">
					<label class='required form-label'>New password </label>
					<input class="form-control" type="password" name="nPassword" id='password' required> 
				</div>
				<div class="mb-3">
					<label  class='required form-label'>Confirm new password </label> 
					<input class="form-control" type="password" name="cNPassword" id='repassword' required> 
				</div>
				<input type='submit' class="btn btn-primary px-5 mt-3" value='Change'>
			</form>
		</div>
</div>
	</section>

<?php include('footer.php'); ?>
<script>

	$('#editPasswordForm').submit(function(e){
		if($('#password').val() != $('#repassword').val() ){
			e.preventDefault();
			notify('error',"Both passwords don't match",function(){});
			return false;
		}

		
		
	})
</script>
</body>
</html>