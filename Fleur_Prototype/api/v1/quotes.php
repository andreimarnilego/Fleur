<?php
require_once __DIR__ . '/../../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['success'=>false,'message'=>'Method not allowed.'], 405);
$body = read_json_body();
$quote = get_order_items($body['items'] ?? [], true);
$budget = isset($body['budget']) && $body['budget'] !== '' ? (float)$body['budget'] : null;
json_response(['success'=>true,'data'=>$quote,'budget'=>$budget,'within_budget'=>$budget === null ? null : $quote['total'] <= $budget]);
