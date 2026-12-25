<?php

include('connection.php');

date_default_timezone_set("Africa/Accra");

if(isset($_POST['addStaff'])){

	$reqStaff = $bdd->prepare('SELECT u_username FROM users WHERE u_username = ?');
	$reqStaff->execute(array(htmlspecialchars($_POST['u_username'])));

	if($reqStaff->rowCount()){
		echo 'exist';
		exit;
	}
	
	$tic = $bdd->prepare('INSERT INTO users(u_username, u_name,  u_password ,u_datecreated) VALUES(?,?,?,NOW())');
	$tic->execute(array(htmlspecialchars($_POST['u_username']), htmlspecialchars($_POST['u_name']),md5(htmlspecialchars($_POST['u_password']))));
	echo 'ok';
}
if(isset($_POST['editStaffInfos'])){
	
	$req = $bdd->prepare('UPDATE users SET u_name = ?, admin = ? WHERE u_username =?');
	$req->execute(array(htmlspecialchars($_POST['u_name']), htmlspecialchars($_POST['admin']), htmlspecialchars($_POST['u_username']) ));
	
	if(isset($_POST['u_status'])){
		$req = $bdd->prepare('UPDATE users SET  u_status = ? WHERE u_username =?');
		$req->execute(array(htmlspecialchars($_POST['u_status']), htmlspecialchars($_POST['u_username']) ));
	}
	echo 'ok';
}
if(isset($_POST['editStaffPassword'])){
	$req = $bdd->prepare('UPDATE users SET u_password = ? WHERE u_username =?');
	$req->execute(array(md5(htmlspecialchars($_POST['password'])), htmlspecialchars($_POST['u_username'])));
	echo 'ok';
}
if(isset($_POST['addrole'])){
	$roleParent = 0;
	if(isset($_POST['role_group'])) $roleParent = htmlspecialchars($_POST['role_group']);
	$tic = $bdd->prepare('INSERT INTO roles(role_name, role_parent) VALUES(?,?)');
	$tic->execute(array(htmlspecialchars($_POST['role_name']),$roleParent));
	echo 'ok';
}
if(isset($_POST['roleAssignmentInput'])){

	
	$roleValue = '';
	foreach ($_POST as $key => $value) {
		if($key != 'roleAssignmentInput' AND $key != 'u_username')
		$roleValue = $roleValue.'#'.(string)$key;
	}
	$req = $bdd->prepare('UPDATE users SET u_roles = ?, u_editedtime = NOW() WHERE u_username =?');
	$req->execute(array($roleValue, htmlspecialchars($_POST['u_username'])));
	echo 'ok';
}
