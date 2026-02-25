<?php
/**
 * Example: Creating FileMaker Records from Webhook Data
 *
 * This demonstrates how to use fmCreateRecord() to store
 * webhook data directly in FileMaker tables
 */

// Import reusable FileMaker Data API functions
require_once __DIR__ . '/FileMakerDataAPI.php';
require_once __DIR__ . '/config.php';

// Configure error reporting
configureErrorReporting();


$layout = 'YOUR LAYOUT NAME HERE';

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
    sendNotificationEmail("Webhook Data Error", $errorMessage);
    fmLogout($config['hostname'], $config['database'], $token, $config['version']);
    echo $errorMessage;
    die;
}

$customer = $webhookData['data'];
$customerJSON = $webhookData['json'];

// Get the Shopify Customer ID
$shopifyCustomerID = $customer->id ?? null;

if (!$shopifyCustomerID) {
    $errorMessage = "Missing Shopify Customer ID in webhook data";
    sendNotificationEmail("Missing Customer ID", $errorMessage . "\n\n" . $customerJSON);
    fmLogout($config['hostname'], $config['database'], $token, $config['version']);
    echo $errorMessage;
    die;
}

// Prepare field data for FileMaker record
$fieldData = [
    'WebhookJsonData' => $customerJSON,
    'Description' => strval($shopifyCustomerID),
    'Timestamp' => date('Y-m-d H:i:s'),
    'Source' => 'Shopify Customer Webhook'
];

// CREATE RECORD in FileMaker
$createResult = fmCreateRecord(
    $config['hostname'],
    $config['database'],
    $layout,
    $fieldData,
    $token,
    $config['version']
);

if (!$createResult['success']) {
    $errorMessage = "Create record error: " . $createResult['error'];
    sendNotificationEmail("FileMaker Record Creation Error", $errorMessage);
    fmLogout($config['hostname'], $config['database'], $token, $config['version']);
    echo $errorMessage;
    die;
}

// LOGOUT from FileMaker
$logoutResult = fmLogout($config['hostname'], $config['database'], $token, $config['version']);

// Success response
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'message' => 'Customer webhook processed and record created',
    'customerId' => $shopifyCustomerID,
    'recordId' => $createResult['recordId']
]);