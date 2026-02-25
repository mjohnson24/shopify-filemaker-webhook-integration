<?php

// Check if webhooks are globally enabled
if (!($config['webhooks_enabled'] ?? false)) {
    http_response_code(503);
    exit('Webhooks temporarily disabled');
}

// Optional: Check individual webhook switch
$scriptName = basename(__FILE__);
if (isset($config['webhook_switches'][$scriptName]) && !$config['webhook_switches'][$scriptName]) {
    http_response_code(503);
    exit('This webhook is temporarily disabled');
}

/**
 * Example: Shopify Webhook - Order Created
 *
 * This demonstrates how to reuse the FileMakerDataAPI functions
 * for a different webhook endpoint.
 *
 * Description: This shopify webhook endpoint processes new orders from Shopify. It retrieves the order data from the webhook, creates a new record, and then executes a FileMaker script only using the Shopify Order ID as a parameter to process the order within FileMaker.
 */

// Import reusable FileMaker Data API functions
require_once __DIR__ . '/FileMakerDataAPI.php';
require_once __DIR__ . '/config.php';


$baseScriptName = basename($_SERVER['SCRIPT_FILENAME']);

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// Get webhook data
$hmac_header = $_SERVER['HTTP_X_SHOPIFY_HMAC_SHA256'] ?? '';
$shop_domain = $_SERVER['HTTP_X_SHOPIFY_SHOP_DOMAIN'] ?? '';
$topic = $_SERVER['HTTP_X_SHOPIFY_TOPIC'] ?? '';
$data = file_get_contents('php://input');

// Verify the webhook - use API secret from config.php, NOT hardcoded
if (!verify_webhook($data, $hmac_header, $config['shopify_api_secret'] ?? '')) {
    http_response_code(401);
    error_log("Unauthorized webhook attempt from $shop_domain");
    exit('Unauthorized');
}


// Configure error reporting
configureErrorReporting();

// FileMaker Configuration
$layout = 'YOUR LAYOUT NAME HERE';
$scriptName = 'YOUR SCRIPT NAME HERE';


// # LOGIN to FileMaker
$token = getFMToken();
    

// GET WEBHOOK DATA
$webhookData = getWebhookData('php://input');

$order = null;
$order = $webhookData['data'];
$orderJSON = $webhookData['json'];

if (!$webhookData['success']) {
    $errorMessage = "Webhook order data error: " . $webhookData['error'] . "\n\n" . "OrderData:" . "\n" . $orderJSON;
    sendNotificationEmail("$baseScriptName - Order Webhook Data Error", $errorMessage);
    fmLogout($config['hostname'], $config['database'], $token, $config['version']);
    echo $errorMessage;
    die;
}

//error_log('orderJSON', 0);
//error_log(orderJSON, 0);

// Get the Shopify Order ID
$shopifyOrderID = $order->id ?? null;

// Convert the Shopify Order ID to a string for the script parameter (just be string)
$shopifyOrderID = strval($shopifyOrderID);

if (!isset($token) || !$shopifyOrderID) {
    $errorMessage = "Missing Shopify Order ID in webhook data: " . "\n\n" . "OrderData:" . "\n" . $orderJSON;
    sendNotificationEmail("$baseScriptName - Missing Order ID", $errorMessage);
    fmLogout($config['hostname'], $config['database'], $token, $config['version']);
    echo $errorMessage;
    die;
}



// FIND EXISTING ORDER RECORD by Shopify Order ID
$query = [
    ['_kf_ShopifyID' => strval($shopifyOrderID)]
];

$findResult = fmFindRecords(
    $config['hostname'],
    $config['database'],
    $layout,
    $query,
    $token,
    $config['version']
);

// Get the FileMaker record ID from the found record
$recordId = $findResult['records'][0]['recordId'];


// If no existing record found, create a new one
if (!$recordId) {
    $errorMessage = "No record ID found for Order ID: " . $shopifyOrderID . "\n\n" . "OrderData:" . "\n" . $orderJSON;
    sendNotificationEmail("$baseScriptName - Record ID Not Found", $errorMessage);
    fmLogout($config['hostname'], $config['database'], $token, $config['version']);
    die;
}


// UPDATE THE ORDER RECORD with new webhook data
$fieldData = [
    'WebhookOrderJSON' => $orderJSON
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
    $errorMessage = "Update order record error: " . $updateResult['error'] . "\n\n" . "OrderData:" . "\n" . $orderJSON;
    sendNotificationEmail("$baseScriptName - FileMaker Update Order Error", $errorMessage);
    fmLogout($config['hostname'], $config['database'], $token, $config['version']);
    echo $errorMessage;
    die;
}


// EXECUTE FILEMAKER SCRIPT with Order data
$scriptResult = fmExecuteScript(
    $config['hostname'],
    $config['database'],
    $layout,
    $scriptName,
    $shopifyOrderID,  // Pass the entire order JSON
    $token,
    $config['version']
);

if (!$scriptResult['success']) {
    $errorMessage = "Order script execution error: " . ($scriptResult['error'] ?? 'Unknown error') . "\n\n" . "OrderData:" . "\n" . $orderJSON;
    sendNotificationEmail("$baseScriptName - Order Script Execution Error", $errorMessage);
}
// sendNotificationEmail("Order Script Executed", "Order Script has been Executed: \n\n" . $scriptResult['error'] . "\n\n" . $scriptResult['response']);


// LOGOUT from FileMaker
$logoutResult = fmLogout($config['hostname'], $config['database'], $token, $config['version']);

if (!$logoutResult['success']) {
    echo $logoutResult['error'];
    die;
}

// Success response
http_response_code(200);
// echo json_encode([
//     'status' => 'success',
//     'message' => 'Order webhook processed',
//     'orderId' => $shopifyOrderID
// ]);

?>


<!DOCTYPE HTML
		  PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">
<html>

<head>
	<meta http-equiv="content-type"
		  content="text/html; charset=utf-8">
	<title>
		Webhook Response
	</title>

</head>

<body>

	<?php echo $errorMessage ;?>

</body>

</html>