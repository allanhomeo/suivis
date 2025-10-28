<?php
require_once __DIR__.'/auth.php';
require_once __DIR__.'/functions.php';
header('Content-Type: application/json; charset=utf-8');

if(empty($_SESSION['user'])){echo json_encode(['ok'=>false,'msg'=>'Non authentifié']);exit;}
try{
  $track=trim($_POST['tracking_number']??'');$name=trim($_POST['client_name']??'');
  if(!$track||!$name) throw new Exception('Champs obligatoires manquants');
  $cp=trim($_POST['postal_code']??'');$email=trim($_POST['client_email']??'');
  $rep=$_POST['representative']??'autre';$entity=$_POST['entity']??'pharmacie';$date=$_POST['send_date']??date('Y-m-d');
  $carrier=detectCarrier($track);
  $row=db()->prepare('SELECT id,representative FROM clients WHERE name=?')->fetch(PDO::FETCH_ASSOC,[$name]);
  if($row){$cid=$row['id'];if($rep==='autre')$rep=$row['representative'];
         db()->prepare('UPDATE clients SET email=?,postal_code=?,representative=? WHERE id=?')->execute([$email,$cp,$rep,$cid]);
  }else{db()->prepare('INSERT INTO clients(name,email,postal_code,representative) VALUES (?,?,?,?)')->execute([$name,$email,$cp,$rep]);$cid=db()->lastInsertId();}
  db()->prepare('INSERT INTO shipments(tracking_number,client_id,client_name,postal_code,client_email,representative,entity,carrier,send_date) VALUES (?,?,?,?,?,?,?,?,?)')
     ->execute([$track,$cid,$name,$cp,$email,$rep,$entity,$carrier,$date]);
  logAction('add_shipment_scan',$track);echo json_encode(['ok'=>true]);
}catch(Throwable $e){echo json_encode(['ok'=>false,'msg'=>$e->getMessage()]);}
?>