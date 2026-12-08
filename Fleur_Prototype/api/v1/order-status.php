<?php
require_once __DIR__ . '/../../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_response(['success'=>false,'message'=>'Method not allowed.'],405);
$code = strtoupper(trim((string)($_GET['code'] ?? '')));
if (!preg_match('/^FLR-[0-9]{6}-[A-F0-9]{16}$/', $code)) json_response(['success'=>false,'message'=>'Enter a valid order reference.'],422);
$stmt=db()->prepare('SELECT order_code, fulfillment_method, scheduled_date, scheduled_time, status, created_at FROM orders WHERE order_code=?');
$stmt->execute([$code]);
$order=$stmt->fetch();
if (!$order) json_response(['success'=>false,'message'=>'No order was found with that reference.'],404);
json_response(['success'=>true,'data'=>$order]);
