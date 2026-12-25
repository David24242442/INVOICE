<?php
include('../postfolder/connection.php');


$store = htmlspecialchars($_GET['store_code']);
$days = htmlspecialchars($_GET['days']);

$date=date_create(date('Y-m-d'));
date_sub($date,date_interval_create_from_date_string($days." day"));
  
$invdate = date_format($date,"Ymd");


$store_data = $bdd->prepare('SELECT * FROM erpdata WHERE store_code = ? AND invdate = ? ');
$store_data->execute(array(htmlspecialchars($store), $invdate));
$data = $store_data->fetchAll();

echo json_encode($data);