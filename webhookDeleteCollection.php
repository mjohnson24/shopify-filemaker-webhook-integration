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
 * Example: Shopify Webhook - Collection Deleted
 *
 * This demonstrates how to reuse the FileMakerDataAPI functions
 * for a different webhook endpoint.
 *
 * Description: This shopify webhook endpoint processes new Collections from Shopify. It retrieves the Collection data from the webhook, creates a new record, and then executes a FileMaker script only using the Shopify Collection ID as a parameter to process the Collection within FileMaker.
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

$collection = null;
$collection = $webhookData['data'];
$collectionJSON = $webhookData['json'];

if (!$webhookData['success']) {
    $errorMessage = "Webhook collection data error: " . $webhookData['error'] . "\n\n" . "CollectionData:" . "\n" . $collectionJSON;
    sendNotificationEmail("$baseScriptName - Collection Webhook Data Error", $errorMessage);
    fmLogout($config['hostname'], $config['database'], $token, $config['version']);
    echo $errorMessage;
    die;
}

//error_log('collectionJSON', 0);
//error_log(collectionJSON, 0);

// Get the Shopify Collection ID
$shopifyCollectionID = $collection->id ?? null;

// Convert the Shopify Collection ID to a string for the script parameter (just be string)
$shopifyCollectionID = strval($shopifyCollectionID);

if (!isset($token) || !$shopifyCollectionID) {
    $errorMessage = "Missing Shopify Collection ID in webhook data: " . "\n\n" . "CollectionData:" . "\n" . $collectionJSON;
    sendNotificationEmail("$baseScriptName - Missing Collection ID", $errorMessage);
    fmLogout($config['hostname'], $config['database'], $token, $config['version']);
    echo $errorMessage;
    die;
}



// # FIND EXISTING COLLECTION RECORD by Shopify Collection ID
$query = [
    ['_kf_ShopifyID' => strval($shopifyCollectionID)]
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


/// Wrap the collection object in an "collection" key and encode to JSON for filemaker script that is already set to get the collection keys by "collection.id or collection.email" etc.
$wrappedCollectionJSON = json_encode(['collection' => $collection]);


// # If existing record found, Run script in filemaker and Delete
if ($recordId) {
    // # EXECUTE FILEMAKER SCRIPT with Collection data
    $scriptResult = fmExecuteScript(
        $config['hostname'],
        $config['database'],
        $layout,
        $scriptName,
        $shopifyCollectionID,  // Pass the entire collection JSON
        $token,
        $config['version']
    );

    if (!$scriptResult['success']) {
        $errorMessage = "Collection script execution error: " . ($scriptResult['error'] ?? 'Unknown error') . "\n\n" . "CollectionData:" . "\n" . $collectionJSON;
        sendNotificationEmail("$baseScriptName - Collection Script Execution Error", $errorMessage);
    }
}
// sendNotificationEmail("Collection Script Executed", "Collection Script has been Executed: \n\n" . $scriptResult['error'] . "\n\n" . $scriptResult['response']);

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
//     'message' => 'Collection webhook processed',
//     'collectionId' => $shopifyCollectionID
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