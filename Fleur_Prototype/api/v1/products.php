<?php
require_once __DIR__ . '/../../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_response(['success'=>false,'message'=>'Method not allowed.'], 405);
$category = $_GET['category'] ?? '';
$allowed = ['flower','bouquet','wrapping','ribbon','decoration'];
$sql = 'SELECT id, sku, name, category, description, color_label, price, stock, unit_label, icon FROM products WHERE is_active = 1';
$params = [];
if ($category !== '' && in_array($category, $allowed, true)) { $sql .= ' AND category = ?'; $params[] = $category; }
$sql .= ' ORDER BY FIELD(category, "bouquet", "flower", "wrapping", "ribbon", "decoration"), name';
$stmt = db()->prepare($sql); $stmt->execute($params);
$rows = array_map(static function($p) { $p['id']=(int)$p['id']; $p['price']=(float)$p['price']; $p['stock']=(int)$p['stock']; $p['available']=$p['stock']>0; return $p; }, $stmt->fetchAll());
json_response(['success'=>true,'data'=>$rows]);
