<?php
require_once __DIR__ . '/../../../includes/functions.php';
require_admin_api();
if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_response(['success'=>false,'message'=>'Method not allowed.'],405);
$rows=db()->query('SELECT id,sku,name,category,price,stock,unit_label,is_active,updated_at FROM products ORDER BY category,name')->fetchAll();
json_response(['success'=>true,'data'=>$rows]);
