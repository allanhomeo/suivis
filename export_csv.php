
<?php
require_once __DIR__.'/auth.php';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=envois-'.date('Ymd').'.csv');

$out = fopen('php://output', 'w');
fputcsv($out, ['ID','Numéro','Client','Email','Entité','Transporteur','Date']);

$stmt = db()->query('SELECT * FROM shipments ORDER BY id DESC');
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($out, [$row['id'],$row['tracking_number'],$row['client_name'],$row['client_email'],$row['entity'],$row['carrier'],$row['send_date']]);
}
fclose($out);
?>
