<?php
require_once __DIR__.'/auth.php';
require_once __DIR__.'/functions.php';

$tracking_number = trim($_POST['tracking_number']??'');
$client_name     = trim($_POST['client_name']??'');
$postal_code     = trim($_POST['postal_code']??'');
$client_email    = trim($_POST['client_email']??'');
$representative  = $_POST['representative']??'autre';
$entity          = $_POST['entity']??'';
$carrier         = detectCarrier($tracking_number); // auto
$send_date       = $_POST['send_date']??date('Y-m-d');

if(!$tracking_number || !$client_name){ die('Champs obligatoires manquants'); }
if($postal_code && !preg_match('/^[0-9]{4}$/',$postal_code)){ die('CP invalide'); }
if($client_email && !filter_var($client_email,FILTER_VALIDATE_EMAIL)){ die('Email invalide'); }

// upsert client
$stmt=db()->prepare('SELECT id FROM clients WHERE name=?');
$stmt->execute([$client_name]);
$cid=$stmt->fetchColumn();
if($cid){
   db()->prepare('UPDATE clients SET email=?, postal_code=?, representative=? WHERE id=?')
      ->execute([$client_email,$postal_code,$representative,$cid]);
}else{
   db()->prepare('INSERT INTO clients(name,email,postal_code,representative) VALUES (?,?,?,?)')
      ->execute([$client_name,$client_email,$postal_code,$representative]);
   $cid=db()->lastInsertId();
}

// insert shipment
db()->prepare('INSERT INTO shipments(tracking_number,client_id,client_name,postal_code,client_email,representative,entity,carrier,send_date) VALUES (?,?,?,?,?,?,?,?,?)')
   ->execute([$tracking_number,$cid,$client_name,$postal_code,$client_email,$representative,$entity,$carrier,$send_date]);
logAction('add_shipment', $tracking_number);
if($client_email){
   sendShipmentEmail([
      'tracking_number'=>$tracking_number,
      'client_name'=>$client_name,
      'client_email'=>$client_email,
      'entity'=>$entity,
      'carrier'=>$carrier,
      'send_date'=>$send_date
   ]);
}
header('Location: history.php?ok=1'); exit;
?>