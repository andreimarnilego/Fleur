<?php
require_once __DIR__ . '/../../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_response(['success'=>false,'message'=>'Method not allowed.'], 405);
$stmt = db()->query("SELECT id, name, category, price, stock, unit_label, icon FROM products WHERE is_active=1 AND category IN ('wrapping','ribbon','decoration') ORDER BY category, name");
json_response(['success'=>true,'data'=>$stmt->fetchAll()]);
