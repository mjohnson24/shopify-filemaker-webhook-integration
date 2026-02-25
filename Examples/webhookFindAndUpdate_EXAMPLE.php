<?php
/**
 * Example: Find and Update FileMaker Records
 *
 * This demonstrates how to use fmFindRecords() and fmUpdateRecord()
 * to search for existing records and update them with webhook data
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

// FIND EXISTING RECORD by Shopify Customer ID
$query = [
    ['Description' => strval($shopifyCustomerID)]
];

$findResult = fmFindRecords(
    $config['hostname'],
    $config['database'],
    $layout,
    $query,
    $token,
    $config['version']
);

if (!$findResult['success']) {
    $errorMessage = "Find record error: " . $findResult['error'];
    sendNotificationEmail("FileMaker Find Error", $errorMessage);
    fmLogout($config['hostname'], $config['database'], $token, $config['version']);
    echo $errorMessage;
    die;
}

// Check if record was found
if ($findResult['foundCount'] === 0) {
    $errorMessage = "No record found for Customer ID: " . $shopifyCustomerID;
    sendNotificationEmail("Record Not Found", $errorMessage);
    fmLogout($config['hostname'], $config['database'], $token, $config['version']);
    echo $errorMessage;
    die;
}

// Get the FileMaker record ID from the found record
$recordId = $findResult['records'][0]['recordId'];

// UPDATE THE RECORD with new webhook data
$fieldData = [
    'Description' => strval($shopifyCustomerID),
    'WebhookJsonData' => $customerJSON,
    'LastUpdated' => date('Y-m-d H:i:s')
];

$updateResult = fmUpdateRecord(
    $config['hostname'],
    $config['database'],
    $layout,
    $recordId,
    $fieldData,
    $token,
    $config['version']
);

if (!$updateResult['success']) {
    $errorMessage = "Update record error: " . $updateResult['error'];
    sendNotificationEmail("FileMaker Update Error", $errorMessage);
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
    'message' => 'Customer record found and updated',
    'customerId' => $shopifyCustomerID,
    'recordId' => $recordId
]);