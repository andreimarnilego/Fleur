<?php
require_once __DIR__ . '/../../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['success'=>false,'message'=>'Method not allowed.'], 405);
$body = read_json_body();
$name = trim((string)($body['customer_name'] ?? ''));
$phone = trim((string)($body['phone'] ?? ''));
$email = trim((string)($body['email'] ?? ''));
$fulfillment = $body['fulfillment_method'] ?? 'pickup';
$address = trim((string)($body['delivery_address'] ?? ''));
$date = trim((string)($body['scheduled_date'] ?? ''));
$time = trim((string)($body['scheduled_time'] ?? ''));
$notes = trim((string)($body['notes'] ?? ''));
$source = ($body['source'] ?? 'website') === 'kiosk' ? 'kiosk' : 'website';
$key = trim((string)($body['idempotency_key'] ?? ''));

if (text_length($name) < 2 || text_length($name) > 120) json_response(['success'=>false,'message'=>'Enter a customer name between 2 and 120 characters.'], 422);
if (!preg_match('/^[0-9+()\-\s]{7,30}$/', $phone)) json_response(['success'=>false,'message'=>'Enter a valid contact number.'], 422);
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) json_response(['success'=>false,'message'=>'Enter a valid email address.'], 422);
if (!in_array($fulfillment, ['pickup','delivery'], true)) json_response(['success'=>false,'message'=>'Select a valid fulfillment method.'], 422);
if ($fulfillment === 'delivery' && ($address === '' || text_length($address) > 500)) json_response(['success'=>false,'message'=>'Enter a delivery address (up to 500 characters).'], 422);
if (!valid_date($date) || !in_array($time,['09:00','11:00','13:00','15:00','17:00'],true) || ($date===date('Y-m-d') && $time<=date('H:i'))) json_response(['success'=>false,'message'=>'Choose a valid future date and time window.'], 422);
if (text_length($notes) > 500) json_response(['success'=>false,'message'=>'Notes must not exceed 500 characters.'], 422);
if ($key === '' || text_length($key) > 80) json_response(['success'=>false,'message'=>'A valid order request key is required.'], 422);

$pdo = db();
try {
    $pdo->beginTransaction();
    $existing = $pdo->prepare('SELECT order_code, status, total FROM orders WHERE idempotency_key = ? LIMIT 1');
    $existing->execute([$key]);
    if ($found = $existing->fetch()) {
        $pdo->commit();
        json_response(['success'=>true,'message'=>'This order request was already received.','data'=>$found,'duplicate'=>true]);
    }

    // Lock selected product rows so simultaneous orders cannot reserve the same stock.
    $items = $body['items'] ?? [];
    if (!is_array($items) || empty($items) || count($items) > 30) { $pdo->rollBack(); json_response(['success'=>false,'message'=>'Select between 1 and 30 items.'], 422); }
    $qtyById = [];
    foreach ($items as $item) {
        if (!is_array($item)) { $pdo->rollBack(); json_response(['success'=>false,'message'=>'Invalid item in request.'],422); }
        $id = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT);
        $qty = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || !$qty || $qty < 1 || $qty > 100) { $pdo->rollBack(); json_response(['success'=>false,'message'=>'Each item must have a valid product and quantity (1–100).'], 422); }
        $qtyById[$id] = ($qtyById[$id] ?? 0) + $qty;
        if ($qtyById[$id] > 100) { $pdo->rollBack(); json_response(['success'=>false,'message'=>'The total quantity for one product cannot exceed 100.'],422); }
    }
    $ids = array_keys($qtyById); $ph = implode(',', array_fill(0, count($ids), '?'));
    $pstmt = $pdo->prepare("SELECT id, name, category, price, stock FROM products WHERE is_active=1 AND id IN ($ph) FOR UPDATE");
    $pstmt->execute($ids); $productRows=[];
    foreach ($pstmt->fetchAll() as $p) $productRows[(int)$p['id']]=$p;
    if (count($productRows) !== count($ids)) { $pdo->rollBack(); json_response(['success'=>false,'message'=>'A selected product is no longer available. Refresh and try again.'], 409); }
    $normalized=[]; $total=0.0;
    foreach ($qtyById as $id=>$qty) {
        $p=$productRows[$id];
        if ((int)$p['stock'] < $qty) { $pdo->rollBack(); json_response(['success'=>false,'message'=>$p['name'].' no longer has enough stock. Please review your cart.'], 409); }
        $unit=(float)$p['price']; $line=round($unit*$qty,2); $total += $line;
        $normalized[]=['id'=>$id,'name'=>$p['name'],'category'=>$p['category'],'qty'=>$qty,'unit'=>$unit,'line'=>$line];
    }
    // Reserve a shop time window before committing the order.
    $pdo->prepare('INSERT IGNORE INTO schedule_slots (schedule_date,time_window,fulfillment_method,capacity) VALUES (?,?,?,6)')->execute([$date,$time,$fulfillment]);
    $slotStmt=$pdo->prepare('SELECT id,capacity,reserved_count FROM schedule_slots WHERE schedule_date=? AND time_window=? AND fulfillment_method=? FOR UPDATE');
    $slotStmt->execute([$date,$time,$fulfillment]); $slot=$slotStmt->fetch();
    if (!$slot || (int)$slot['reserved_count'] >= (int)$slot['capacity']) { $pdo->rollBack(); json_response(['success'=>false,'message'=>'That time window is fully booked. Please choose another available time.'],409); }
    $pdo->prepare('UPDATE schedule_slots SET reserved_count=reserved_count+1 WHERE id=?')->execute([(int)$slot['id']]);

    $code=order_code();
    $insert=$pdo->prepare('INSERT INTO orders (order_code,idempotency_key,source,customer_name,phone,email,fulfillment_method,schedule_slot_id,delivery_address,scheduled_date,scheduled_time,notes,subtotal,total,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $insert->execute([$code,$key,$source,$name,$phone,$email ?: null,$fulfillment,(int)$slot['id'],$fulfillment==='delivery'?$address:null,$date,$time,$notes ?: null,$total,$total,'Pending']);
    $orderId=(int)$pdo->lastInsertId();
    $itemInsert=$pdo->prepare('INSERT INTO order_items (order_id,product_id,product_name,category,quantity,unit_price,line_total) VALUES (?,?,?,?,?,?,?)');
    $stockUpdate=$pdo->prepare('UPDATE products SET stock=stock-? WHERE id=? AND stock>=?');
    $movement=$pdo->prepare("INSERT INTO stock_movements (product_id,order_id,movement_type,quantity_change,note) VALUES (?,?, 'reserved', ?, ?)");
    foreach ($normalized as $it) {
        $itemInsert->execute([$orderId,$it['id'],$it['name'],$it['category'],$it['qty'],$it['unit'],$it['line']]);
        $stockUpdate->execute([$it['qty'],$it['id'],$it['qty']]);
        if ($stockUpdate->rowCount() !== 1) { $pdo->rollBack(); json_response(['success'=>false,'message'=>'Stock changed while placing the order. Please try again.'],409); }
        $movement->execute([$it['id'],$orderId,-$it['qty'],'Stock reserved for '.$code]);
    }
    $hist=$pdo->prepare('INSERT INTO order_status_history (order_id,from_status,to_status,note) VALUES (?,NULL,?,?)');
    $hist->execute([$orderId,'Pending','Order submitted through '.$source]);
    $pdo->commit();
    json_response(['success'=>true,'message'=>'Your order has been submitted.','data'=>['order_code'=>$code,'status'=>'Pending','total'=>round($total,2),'source'=>$source]],201);
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($ex->getCode() === '23000') {
        $q=$pdo->prepare('SELECT order_code,status,total FROM orders WHERE idempotency_key=?'); $q->execute([$key]);
        if ($found=$q->fetch()) json_response(['success'=>true,'message'=>'This order request was already received.','data'=>$found,'duplicate'=>true]);
    }
    error_log($ex->getMessage());
    json_response(['success'=>false,'message'=>'The order could not be saved. Please try again.'],500);
}
