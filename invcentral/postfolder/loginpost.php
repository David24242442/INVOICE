<?php
	include('connection.php');

	$ip = $_SERVER['REMOTE_ADDR'];

	$req = $bdd->prepare("SELECT * FROM users WHERE u_username = ? AND u_password = ?");
	$req->execute(array(htmlspecialchars($_POST['username']), md5($_POST['password'])));
	$reqResult = $req->fetch();

	/*if(htmlspecialchars($_POST['username']) == "admin" && $_POST['password'] == "ADMIN"){
		
		session_start();
		setcookie('error', (int)$_COOKIE['error'] +1, time() -1,'/');

		$_SESSION['s_username'] = "admin";
		$_SESSION['s_id'] = "Admin";
		$_SESSION['s_empCode'] = "Admin";
		
		header('location:../admin/dashboard.php');
		exit;
	}else*/ if($req->rowCount() == 0 ) {
		if(((int)$_COOKIE['error'] +1) < 3){
			setcookie('inactive', 'ok', time() -1,'/');
			setcookie('error', (int)$_COOKIE['error'] +1, time() + 3*60,'/');
			header('location:../index.php?error=Wrong credentials');
			exit;
		}else{
			setcookie('inactive', 'ok', time() -1,'/');
			setcookie('error', (int)$_COOKIE['error'] +1, time() -1,'/');
			setcookie('lock', time()+3*60, time() + 3*60,'/');
			header('location:../index.php?error=Wrong credentials');
			exit;
		}
	}
	else{
		if($reqResult['u_status'] != 'Active'){
			setcookie('error', (int)$_COOKIE['error'] +1, time() -1,'/');
			setcookie('inactive', time()+3*60, time() + 3*60,'/');
			header('location:../index.php?error=Your account is not active, contact the admin');
			exit;
		}
		// if($reqResult['u_ip'] != 'local'){
		// 	if(! in_array($ip, explode(',', $reqResult['u_ip'])) ){
		// 		setcookie('error', (int)$_COOKIE['error'] +1, time() -1,'/');
		// 		setcookie('inactive', time()+3*60, time() + 3*60,'/');
		// 		header('location:../index.php?error=System not currently active. Kindly check later');
		// 		exit;
		// 	}
		// }
		

		session_start();
		setcookie('error', (int)$_COOKIE['error'] +1, time() -1,'/');

		$_SESSION['u_username'] = $reqResult['u_username'];
		$_SESSION['u_name'] = $reqResult['u_name'];
		$_SESSION['u_role'] = explode('#',$reqResult['u_roles']);
		$_SESSION['admin'] = $reqResult['admin'];
		

		header('location:../dashboard.php');
		exit;
	}

