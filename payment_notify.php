<?php
// ================================================================
// FILE: payment_notify.php
// PURPOSE: PayFast Instant Transaction Notification (ITN) handler
// ================================================================

require_once __DIR__ . '/includes/db.php';

// Log notification details for debugging
file_put_contents(__DIR__ . '/payfast_itn_log.txt', date('[Y-m-d H:i:s] ') . json_encode($_POST) . PHP_EOL, FILE_APPEND);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST;

    // 1. Signature Verification (if passphrase is set)
    $passphrase = defined('PAYFAST_PASSPHRASE') ? PAYFAST_PASSPHRASE : '';
    $is_sandbox = defined('PAYFAST_SANDBOX') ? PAYFAST_SANDBOX : true;

    // Reconstruct the parameter string in the exact received order (excluding signature)
    $pfParamString = '';
    foreach ($data as $key => $val) {
        if ($key !== 'signature') {
            $pfParamString .= $key . '=' . urlencode(stripslashes($val)) . '&';
        } else {
            break; // Stop when we reach the signature field
        }
    }
    $pfParamString = substr($pfParamString, 0, -1);

    if ($passphrase !== '') {
        $pfParamString .= '&passphrase=' . urlencode($passphrase);
    }
    $signature = md5($pfParamString);

    if ($signature !== ($data['signature'] ?? '')) {
        file_put_contents(__DIR__ . '/payfast_itn_log.txt', date('[Y-m-d H:i:s] ') . 'ERROR: Signature verification failed. Expected: ' . $signature . ' | Got: ' . ($data['signature'] ?? '') . PHP_EOL, FILE_APPEND);
        if (!$is_sandbox) {
            http_response_code(400);
            echo 'Signature verification failed';
            exit;
        }
    }

    // 2. Validate Payment Status
    $payment_status = $data['payment_status'] ?? '';
    if ($payment_status === 'COMPLETE') {
        // Read the order references passed via custom_str1
        $custom_str1 = trim($data['custom_str1'] ?? '');
        $order_refs = !empty($custom_str1) ? explode(',', $custom_str1) : [];

        // Fallback: If custom_str1 is empty, try using the main m_payment_id as a single reference
        if (empty($order_refs) && !empty($data['m_payment_id'])) {
            $order_refs[] = $data['m_payment_id'];
        }

        if (!empty($order_refs)) {
            foreach ($order_refs as $ref) {
                $ref = trim($ref);
                if (empty($ref)) continue;

                // Load order details
                $stmt = $pdo->prepare("SELECT * FROM orders WHERE ref_number = ?");
                $stmt->execute([$ref]);
                $order = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($order && $order['status'] === 'pending') {
                    $pdo->beginTransaction();
                    try {
                        // 1. Mark order as paid
                        $updateOrder = $pdo->prepare("UPDATE orders SET status = 'paid' WHERE order_id = ?");
                        $updateOrder->execute([$order['order_id']]);

                        // 2. Mark listing as sold
                        $updateListing = $pdo->prepare("UPDATE listings SET status = 'sold' WHERE listing_id = ?");
                        $updateListing->execute([$order['listing_id']]);

                        // 3. Log the payment record
                        $insertPayment = $pdo->prepare("
                            INSERT INTO payments (listing_id, amount, payfast_data, created_at)
                            VALUES (?, ?, ?, NOW())
                        ");
                        $insertPayment->execute([
                            $order['listing_id'],
                            $order['amount'],
                            json_encode($data)
                        ]);

                        $pdo->commit();
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        // Log failure for this specific order
                        file_put_contents(__DIR__ . '/payfast_itn_log.txt', date('[Y-m-d H:i:s] ERROR: ') . $e->getMessage() . PHP_EOL, FILE_APPEND);
                    }
                }
            }
        }
    }

    // PayFast requires a 200 OK response to acknowledge receipt
    http_response_code(200);
    echo 'OK';
}
?>