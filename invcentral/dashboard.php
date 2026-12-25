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
	<title>Dashboard</title>
<style>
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
		<h1>Welcome <?= $_SESSION['u_name'] ?></h1>
	</div>
	</section>

<?php include('footer.php'); ?>
<script>

</script>
</body>
</html>