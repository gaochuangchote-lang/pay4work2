<?php
/**
 * Pay4Work Webhook Receiver
 * Deployed on Render.com via Docker + Apache
 */

// --- CONFIGURATION ---
define('LOG_FILE', '/tmp/pay4work.log');       // /tmp is writable on Render
define('SECRET_KEY', 'YOUR_SECRET_KEY_HERE');  // Set if Pay4Work provides one

// --- SECURITY: Only allow POST requests ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// --- READ RAW PAYLOAD ---
$payload = file_get_contents('php://input');

if (empty($payload)) {
    http_response_code(400);
    exit('Empty payload');
}

// --- OPTIONAL: Verify signature (uncomment if Pay4Work sends a signature header) ---
// $signature = $_SERVER['HTTP_X_PAY4WORK_SIGNATURE'] ?? '';
// $expected  = hash_hmac('sha256', $payload, SECRET_KEY);
// if (!hash_equals($expected, $signature)) {
//     http_response_code(401);
//     exit('Invalid signature');
// }

// --- PARSE JSON ---
$data = json_decode($payload, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    log_event('ERROR', ['error' => 'Invalid JSON', 'raw' => $payload]);
    exit('Invalid JSON');
}

// --- HANDLE EVENTS ---
$event = $data['event'] ?? $data['type'] ?? 'unknown';

switch ($event) {
    case 'payment.success':
    case 'Payment Success':
        handle_payment_success($data);
        break;

    case 'payment.failed':
    case 'Payment Failed':
        handle_payment_failed($data);
        break;

    case 'refund.processed':
    case 'Refund Processed':
        handle_refund($data);
        break;

    case 'settlement.completed':
    case 'Settlement Completed':
        handle_settlement($data);
        break;

    default:
        log_event('UNKNOWN_EVENT', $data);
        break;
}

// --- RESPOND OK ---
http_response_code(200);
echo 'OK';
exit;


// =============================================================================
// EVENT HANDLERS — put your business logic here
// =============================================================================

function handle_payment_success(array $data): void {
    log_event('PAYMENT_SUCCESS', $data);

    // Example: update your database
    // $order_id = $data['order_id'] ?? null;
    // $amount   = $data['amount'] ?? null;
    // db_update_order($order_id, 'paid', $amount);
}

function handle_payment_failed(array $data): void {
    log_event('PAYMENT_FAILED', $data);

    // Example: notify customer or flag the order
    // $order_id = $data['order_id'] ?? null;
    // db_update_order($order_id, 'failed');
}

function handle_refund(array $data): void {
    log_event('REFUND_PROCESSED', $data);

    // Example: process refund in your system
    // $order_id = $data['order_id'] ?? null;
    // db_update_order($order_id, 'refunded');
}

function handle_settlement(array $data): void {
    log_event('SETTLEMENT_COMPLETED', $data);

    // Example: record settlement
}


// =============================================================================
// LOGGING HELPER
// =============================================================================

function log_event(string $type, array $data): void {
    $entry = sprintf(
        "[%s] [%s] %s\n",
        date('Y-m-d H:i:s'),
        $type,
        json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    );
    file_put_contents(LOG_FILE, $entry, FILE_APPEND | LOCK_EX);
}
