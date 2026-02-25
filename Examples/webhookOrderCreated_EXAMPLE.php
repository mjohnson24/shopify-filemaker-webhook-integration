<?php
/**
 * Example: Shopify Webhook - Order Created
 *
 * This demonstrates how to reuse the FileMakerDataAPI functions
 * for a different webhook endpoint
 */

// Import reusable FileMaker Data API functions
require_once __DIR__ . '/FileMakerDataAPI.php';
require_once __DIR__ . '/config.php';

// Configure error reporting
configureErrorReporting();


$layout = 'YOUR LAYOUT NAME HERE';
$scriptName = 'YOUR SCRIPT NAME HERE';

// LOGIN to FileMaker
$loginResult = fmLogin(
    $config['hostname'],
    $config['database'],
    $config['username'],
    $config['password'],
    $config['version']
);

if (!$loginResult['success']) {
    echo $loginResult['error'];
    die;
}

$token = $loginResult['token'];

// GET WEBHOOK DATA
$webhookData = getWebhookData('php://input');

if (!$webhookData['success']) {
    $errorMessage = "Webhook data error: " . $webhookData['error'];
    sendNotificationEmail("Order Webhook Data Error", $errorMessage);
    fmLogout($config['hostname'], $config['database'], $token, $config['version']);
    echo $errorMessage;
    die;
}

$order = $webhookData['data'];
$orderJSON = $webhookData['json'];

// Get the Shopify Order ID
$shopifyOrderID = $order->id ?? null;

if (!$shopifyOrderID) {
    $errorMessage = "Missing Shopify Order ID in webhook data";
    sendNotificationEmail("Missing Order ID", $errorMessage . "\n\n" . $orderJSON);
    fmLogout($config['hostname'], $config['database'], $token, $config['version']);
    echo $errorMessage;
    die;
}

// EXECUTE FILEMAKER SCRIPT with order data
$scriptResult = fmExecuteScript(
    $config['hostname'],
    $config['database'],
    $layout,
    $scriptName,
    $orderJSON,  // Pass the entire order JSON
    $token,
    $config['version']
);

if (!$scriptResult['success']) {
    $errorMessage = "Order script execution error: " . ($scriptResult['error'] ?? 'Unknown error');
    sendNotificationEmail("Order Script Execution Error", $errorMessage);
}

// LOGOUT from FileMaker
$logoutResult = fmLogout($config['hostname'], $config['database'], $token, $config['version']);

if (!$logoutResult['success']) {
    echo $logoutResult['error'];
    die;
}

// Success response
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'message' => 'Order webhook processed',
    'orderId' => $shopifyOrderID
]);