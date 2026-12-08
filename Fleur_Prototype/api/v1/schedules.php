<?php
require_once __DIR__ . '/../../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_response(['success'=>false,'message'=>'Method not allowed.'],405);
$date=trim((string)($_GET['date']??''));
$fulfillment=trim((string)($_GET['fulfillment']??'pickup'));
$times=['09:00','11:00','13:00','15:00','17:00'];
if (!valid_date($date) || !in_array($fulfillment,['pickup','delivery'],true)) json_response(['success'=>false,'message'=>'Choose a valid date and fulfillment method.'],422);
$times=array_values(array_filter($times,static fn($time)=>$date!==date('Y-m-d') || $time>date('H:i')));
$pdo=db();
$insert=$pdo->prepare('INSERT IGNORE INTO schedule_slots (schedule_date,time_window,fulfillment_method,capacity) VALUES (?,?,?,6)');
foreach($times as $time) $insert->execute([$date,$time,$fulfillment]);
$stmt=$pdo->prepare('SELECT time_window,capacity,reserved_count FROM schedule_slots WHERE schedule_date=? AND fulfillment_method=? ORDER BY time_window');
$stmt->execute([$date,$fulfillment]);
$slots=array_map(static function($slot){$remaining=max(0,(int)$slot['capacity']-(int)$slot['reserved_count']);return ['time'=>$slot['time_window'],'capacity'=>(int)$slot['capacity'],'remaining'=>$remaining,'available'=>$remaining>0];},$stmt->fetchAll());
json_response(['success'=>true,'data'=>$slots]);
