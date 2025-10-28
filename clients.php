<?php
require_once __DIR__.'/auth.php';
header('Content-Type: application/json; charset=utf-8');
$rows=db()->query('SELECT name,email,postal_code,representative FROM clients ORDER BY name')->fetchAll();
echo json_encode($rows);
?>