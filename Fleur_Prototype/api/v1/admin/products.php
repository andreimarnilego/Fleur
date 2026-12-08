<?php
require_once __DIR__ . '/../../../includes/functions.php';
require_admin_api();
verify_csrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') json_response(['success'=>false,'message'=>'Use PATCH to update a product.'],405);
$body=read_json_body();
$id=filter_var($body['product_id']??null,FILTER_VALIDATE_INT);
$price=filter_var($body['price']??null,FILTER_VALIDATE_FLOAT);
$active=filter_var($body['is_active']??null,FILTER_VALIDATE_INT);
$delta=filter_var($body['quantity_change']??0,FILTER_VALIDATE_INT);
$note=trim((string)($body['note']??'Manual inventory adjustment from admin portal'));
if (!$id || $price===false || $price<0 || $price>1000000 || !in_array($active,[0,1],true) || $delta===false || abs($delta)>1000 || text_length($note)>255) json_response(['success'=>false,'message'=>'Enter a valid product, price, active setting, and stock adjustment.'],422);
$pdo=db();
try {
    $pdo->beginTransaction();
    $s=$pdo->prepare('SELECT stock FROM products WHERE id=? FOR UPDATE');$s->execute([$id]);$product=$s->fetch();
    if(!$product){$pdo->rollBack();json_response(['success'=>false,'message'=>'Product not found.'],404);}
    $newStock=(int)$product['stock']+(int)$delta;
    if($newStock<0){$pdo->rollBack();json_response(['success'=>false,'message'=>'Stock cannot become negative.'],422);}
    $pdo->prepare('UPDATE products SET price=?,is_active=?,stock=? WHERE id=?')->execute([$price,$active,$newStock,$id]);
    if($delta!==0){$pdo->prepare("INSERT INTO stock_movements (product_id,movement_type,quantity_change,note) VALUES (?,'adjustment',?,?)")->execute([$id,$delta,$note?:'Manual inventory adjustment']);}
    $pdo->commit();
    json_response(['success'=>true,'message'=>'Product and inventory details updated.','data'=>['stock'=>$newStock]]);
} catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();error_log($ex->getMessage());json_response(['success'=>false,'message'=>'Product update failed.'],500);}
