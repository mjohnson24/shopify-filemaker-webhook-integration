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
 * Example: Shopify Webhook - Customer Created
 *
 * This demonstrates how to reuse the FileMakerDataAPI functions
 * for a different webhook endpoint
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

$customer = null;
$customer = $webhookData['data'];
$customerJSON = $webhookData['json'];

if (!$webhookData['success']) {
    $errorMessage = "Webhook data error: " . $webhookData['error'];
    sendNotificationEmail("$baseScriptName - Customer Webhook Data Error", $errorMessage);
    fmLogout($config['hostname'], $config['database'], $token, $config['version']);
    echo $errorMessage;
    die;
}

//error_log('$customerJSON', 0);
//error_log($customerJSON, 0);

// Get the Shopify Customer ID
$shopifyCustomerID = $customer->id ?? null;

// Convert the Shopify Customer ID to a string for the script parameter (just be string)
$shopifyCustomerID = strval($shopifyCustomerID);

if (!isset($token) || !$shopifyCustomerID) {
    $errorMessage = "Missing Shopify Customer ID in webhook data";
    sendNotificationEmail("$baseScriptName - Missing Customer ID", $errorMessage . "\n\n" . $customerJSON);
    fmLogout($config['hostname'], $config['database'], $token, $config['version']);
    echo $errorMessage;
    die;
}


// EXECUTE FILEMAKER SCRIPT with Customer data
$scriptResult = fmExecuteScript(
    $config['hostname'],
    $config['database'],
    $layout,
    $scriptName,
    $customerJSON,  // Pass the entire customer JSON
    $token,
    $config['version']
);

if (!$scriptResult['success']) {
    $errorMessage = "Customer script execution error: " . ($scriptResult['error'] ?? 'Unknown error');
    sendNotificationEmail("$baseScriptName - Customer Script Execution Error", $errorMessage);
}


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
//     'message' => 'Customer webhook processed',
//     'customerId' => $shopifyCustomerID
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