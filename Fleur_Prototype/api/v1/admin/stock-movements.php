<?php
require_once __DIR__ . '/../../../includes/functions.php';
require_admin_api();
verify_csrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['success'=>false,'message'=>'Method not allowed.'],405);
$body=read_json_body();
$id=filter_var($body['product_id']??null,FILTER_VALIDATE_INT);
$delta=filter_var($body['quantity_change']??null,FILTER_VALIDATE_INT);
$note=trim((string)($body['note']??'Manual stock adjustment'));
if (!$id || $delta===false || $delta===0 || abs($delta)>1000 || text_length($note)>255) json_response(['success'=>false,'message'=>'Enter a valid stock adjustment (between -1000 and 1000).'],422);
$pdo=db();
try {
 $pdo->beginTransaction();
 $s=$pdo->prepare('SELECT stock FROM products WHERE id=? FOR UPDATE');$s->execute([$id]);$p=$s->fetch();
 if(!$p){$pdo->rollBack();json_response(['success'=>false,'message'=>'Product not found.'],404);}
 $new=(int)$p['stock']+(int)$delta;
 if($new<0){$pdo->rollBack();json_response(['success'=>false,'message'=>'Stock cannot become negative.'],422);}
 $pdo->prepare('UPDATE products SET stock=? WHERE id=?')->execute([$new,$id]);
 $pdo->prepare("INSERT INTO stock_movements (product_id,movement_type,quantity_change,note) VALUES (?,'adjustment',?,?)")->execute([$id,$delta,$note?:'Manual inventory adjustment']);
 $pdo->commit();json_response(['success'=>true,'message'=>'Inventory adjustment saved.','data'=>['stock'=>$new]]);
} catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();error_log($ex->getMessage());json_response(['success'=>false,'message'=>'Inventory adjustment failed.'],500);}
