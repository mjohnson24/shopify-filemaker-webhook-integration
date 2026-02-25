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
 * Example: Shopify Webhook - Product Created
 *
 * This demonstrates how to reuse the FileMakerDataAPI functions
 * for a different webhook endpoint.
 *
 * Description: This shopify webhook endpoint processes new Products from Shopify. It retrieves the Product data from the webhook, creates a new record, and then executes a FileMaker script only using the Shopify Product ID as a parameter to process the Product within FileMaker.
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
    

// # GET WEBHOOK DATA
$webhookData = getWebhookData('php://input');

$product = null;
$product = $webhookData['data'];
$productJSON = $webhookData['json'];

if (!$webhookData['success']) {
    $errorMessage = "Webhook product data error: " . $webhookData['error'] . "\n\n" . "ProductData:" . "\n" . $productJSON;
    sendNotificationEmail("$baseScriptName - Product Webhook Data Error", $errorMessage);
    fmLogout($config['hostname'], $config['database'], $token, $config['version']);
    echo $errorMessage;
    die;
}

//error_log('productJSON', 0);
//error_log(productJSON, 0);

// Get the Shopify Product ID
$shopifyProductID = $product->id ?? null;

// Convert the Shopify Product ID to a string for the script parameter (just be string)
$shopifyProductID = strval($shopifyProductID);

if (!isset($token) || !$shopifyProductID) {
    $errorMessage = "Missing Shopify Product ID in webhook data: " . "\n\n" . "ProductData:" . "\n" . $productJSON;
    sendNotificationEmail("$baseScriptName - Missing Product ID", $errorMessage);
    fmLogout($config['hostname'], $config['database'], $token, $config['version']);
    echo $errorMessage;
    die;
}



// # FIND EXISTING PRODUCT RECORD by Shopify Product ID
$query = [
    ['_kf_ShopifyID' => strval($shopifyProductID)]
];

$findResult = fmFindRecords(
    $config['hostname'],
    $config['database'],
    $layout,
    $query,
    $token,
    $config['version']
);


// Get the FileMaker record ID from the found record ONLY if find was successful
$recordId = ($findResult['success'] && isset($findResult['records'][0]['recordId']))
    ? $findResult['records'][0]['recordId']
    : null;


/// Wrap the product object in an "product" key and encode to JSON for filemaker script that is already set to get the product keys by "product.id or product.email" etc.
$wrappedProductJSON = json_encode(['product' => $product]);

// Prepare field data for FileMaker record
$fieldData = [
    'WebhookProductJSON' => $wrappedProductJSON,
    '_kf_ShopifyID' => strval($shopifyProductID)
];


// # If no existing record found, create
if (!$recordId) {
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
        $errorMessage = "Create product record error: " . $createResult['error'] . "\n\n" . "ProductData:" . "\n" . $productJSON;
        sendNotificationEmail("$baseScriptName - FileMaker Product Record Creation Error", $errorMessage);
        fmLogout($config['hostname'], $config['database'], $token, $config['version']);
        echo $errorMessage;
        die;
    }
    
    // # If existing record found, update webhookProductJSON field
} else {
    // Prepare field data for FileMaker record
    $fieldData = [
        'WebhookProductJSON' => $wrappedProductJSON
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
        sendNotificationEmail("$baseScriptName - FileMaker Update Error", $errorMessage);
        fmLogout($config['hostname'], $config['database'], $token, $config['version']);
        echo $errorMessage;
        die;
    }
}

// # EXECUTE FILEMAKER SCRIPT with Product data
$scriptResult = fmExecuteScript(
    $config['hostname'],
    $config['database'],
    $layout,
    $scriptName,
    $shopifyProductID,  // Pass the entire product JSON
    $token,
    $config['version']
);

if (!$scriptResult['success']) {
    $errorMessage = "Product script execution error: " . ($scriptResult['error'] ?? 'Unknown error') . "\n\n" . "ProductData:" . "\n" . $productJSON;
    sendNotificationEmail("$baseScriptName - Product Script Execution Error", $errorMessage);
}
// sendNotificationEmail("Product Script Executed", "Product Script has been Executed: \n\n" . $scriptResult['error'] . "\n\n" . $scriptResult['response']);

// # LOGOUT from FileMaker
$logoutResult = fmLogout($config['hostname'], $config['database'], $token, $config['version']);

if (!$logoutResult['success']) {
    echo $logoutResult['error'];
    die;
}

// Success response
http_response_code(200);
// echo json_encode([
//     'status' => 'success',
//     'message' => 'Product webhook processed',
//     'productId' => $shopifyProductID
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