<?php
require_once __DIR__ . '/../../../includes/functions.php';
require_admin_api();
verify_csrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') json_response(['success'=>false,'message'=>'Use PATCH for order status updates.'],405);
$body=read_json_body();
$id=filter_var($body['order_id']??null,FILTER_VALIDATE_INT);
$new=trim((string)($body['status']??''));
$allowed=['Confirmed','Preparing','Ready for Pickup','Out for Delivery','Completed','Rejected'];
if (!$id || !in_array($new,$allowed,true)) json_response(['success'=>false,'message'=>'Invalid order or status.'],422);
$pdo=db();
try {
    $pdo->beginTransaction();
    $s=$pdo->prepare('SELECT * FROM orders WHERE id=? FOR UPDATE'); $s->execute([$id]); $order=$s->fetch();
    if (!$order) { $pdo->rollBack(); json_response(['success'=>false,'message'=>'Order not found.'],404); }
    $old=$order['status'];
    if (in_array($old,['Rejected','Completed'],true)) { $pdo->rollBack(); json_response(['success'=>false,'message'=>'This order is already closed and cannot be changed.'],409); }
    $allowedNext = [
        'Pending' => ['Confirmed','Rejected'],
        'Confirmed' => ['Preparing','Rejected'],
        'Preparing' => [$order['fulfillment_method']==='pickup' ? 'Ready for Pickup' : 'Out for Delivery','Rejected'],
        'Ready for Pickup' => ['Completed'],
        'Out for Delivery' => ['Completed'],
    ];
    if (!in_array($new, $allowedNext[$old] ?? [], true)) { $pdo->rollBack(); json_response(['success'=>false,'message'=>'That status transition is not allowed.'],422); }
    if ($new==='Out for Delivery' && $order['fulfillment_method']!=='delivery') { $pdo->rollBack(); json_response(['success'=>false,'message'=>'Only delivery orders can be marked Out for Delivery.'],422); }
    if ($new==='Ready for Pickup' && $order['fulfillment_method']!=='pickup') { $pdo->rollBack(); json_response(['success'=>false,'message'=>'Only pickup orders can be marked Ready for Pickup.'],422); }
    if ($new==='Rejected' && (int)$order['stock_released']===0) {
        $items=$pdo->prepare('SELECT product_id,quantity FROM order_items WHERE order_id=? AND product_id IS NOT NULL'); $items->execute([$id]);
        $restore=$pdo->prepare('UPDATE products SET stock=stock+? WHERE id=?');
        $movement=$pdo->prepare("INSERT INTO stock_movements (product_id,order_id,movement_type,quantity_change,note) VALUES (?,?, 'released', ?, ?)");
        foreach ($items->fetchAll() as $it) { $restore->execute([(int)$it['quantity'],(int)$it['product_id']]); $movement->execute([(int)$it['product_id'],$id,(int)$it['quantity'],'Stock released after order rejection']); }
        if (!empty($order['schedule_slot_id'])) {
            $pdo->prepare('UPDATE schedule_slots SET reserved_count=GREATEST(reserved_count-1,0) WHERE id=?')->execute([(int)$order['schedule_slot_id']]);
        }
        $pdo->prepare('UPDATE orders SET stock_released=1 WHERE id=?')->execute([$id]);
    }
    $pdo->prepare('UPDATE orders SET status=? WHERE id=?')->execute([$new,$id]);
    $h=$pdo->prepare('INSERT INTO order_status_history (order_id,from_status,to_status,changed_by,note) VALUES (?,?,?,?,?)');
    $h->execute([$id,$old,$new,(int)$_SESSION['user_id'],'Updated by shop staff']);
    $pdo->commit();
    json_response(['success'=>true,'message'=>'Order status updated.','data'=>['order_id'=>$id,'status'=>$new]]);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack(); error_log($ex->getMessage());
    json_response(['success'=>false,'message'=>'Could not update the order status.'],500);
}
