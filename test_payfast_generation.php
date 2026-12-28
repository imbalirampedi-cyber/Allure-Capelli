<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Mock the values that would be used in checkout.php
$merchant_id = '10000100';
$merchant_key = '46f0cd694581a';
$passphrase = 'jt7NOE43FZPn';
$is_sandbox = true;

$return_url = 'http://localhost/allure_capelli/payment_success.php';
$cancel_url = 'http://localhost/allure_capelli/checkout.php';
$notify_url = 'http://localhost/allure_capelli/payment_notify.php';

$buyer_username = 'Buyer';
$buyer_email = 'buyer@allurecapelli.co.za';

$order_refs = ['AC-ABCDEF12', 'AC-12345678'];
$total_price = 2500.00;
$item_name_str = 'Allure Capelli: Deep Wave Wig';

// Define fields in the EXACT order defined in PayFast documentation
$pf_data = [
    'merchant_id' => $merchant_id,
    'merchant_key' => $merchant_key,
    'return_url' => $return_url,
    'cancel_url' => $cancel_url,
    'notify_url' => $notify_url,
    'name_first' => $buyer_username,
    'email_address' => $buyer_email,
    'm_payment_id' => $order_refs[0],
    'amount' => number_format($total_price, 2, '.', ''),
    'item_name' => $item_name_str,
    'custom_str1' => implode(',', $order_refs)
];

// Uppercase hex percent-encoding function
function payfast_urlencode($str) {
    return preg_replace_callback('/%[0-9a-f]{2}/', function($matches) {
        return strtoupper($matches[0]);
    }, urlencode(trim($str)));
}

// Generate signature string in the correct parameter order
$pf_output = '';
foreach ($pf_data as $k => $val) {
    if ($val !== '') {
        $pf_output .= $k . '=' . payfast_urlencode($val) . '&';
    }
}
$getString = substr($pf_output, 0, -1);
if ($passphrase !== '') {
    $getString .= '&passphrase=' . payfast_urlencode($passphrase);
}
$signature = md5($getString);
$pf_data['signature'] = $signature;

echo "Signature String:\n$getString\n\n";
echo "MD5 Hash (Signature):\n$signature\n\n";
echo "Post Data:\n";
print_r($pf_data);
?>
