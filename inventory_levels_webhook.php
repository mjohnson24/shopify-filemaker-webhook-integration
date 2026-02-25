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

// Import reusable FileMaker Data API functions
require_once __DIR__ . '/FileMakerDataAPI.php';
require_once __DIR__ . '/config.php';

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


$inventory_level = json_decode($data, true);


if ($topic === 'inventory_levels/update') {
    update_inventory_level($inventory_level);
}

http_response_code(200);

function update_inventory_level($level)
{
    // Update FileMaker with new inventory quantities
    // $level will contain: inventory_item_id, location_id, available, updated_at
    // FileMaker API connection
    global $config;
    global $baseScriptName;

    $fm_layout = 'DEV InventoryLevels';
    
    // Similar to create, but update existing record
    // # LOGIN to FileMaker
    $token = getFMToken();


    // # FIND existing record in FileMaker
    // Both conditions in same array = AND search
    $query = [
            [
                '_kf_ShopifyInventoryID' => strval($level['inventory_item_id']),
                '_kf_ShopifyLocationID' => strval($level['location_id'])
            ]
    ];

    $findResult = fmFindRecords(
        $config['hostname'],
        $config['database'],
        $fm_layout,
        $query,
        $token,
        $config['version']
    );

    // Get the FileMaker record ID from the found record ONLY if find was successful
    $recordId = ($findResult['success'] && isset($findResult['records'][0]['recordId'])) ? $findResult['records'][0]['recordId'] : null;

    // Update RECORD in FileMaker
    if ($recordId) {
        // Create record via FileMaker Data API
        
        $fieldData = [
            "Available" => $level['available'],
            "UpdatedAt" => formatDate($level['updated_at'])
        ];

        $updateResult = fmUpdateRecord(
            $config['hostname'],
            $config['database'],
            $fm_layout,
            $recordId,
            $fieldData,
            $token,
            $config['version']
        );

        if (!$updateResult['success']) {
            $errorMessage = "Update Inventory Items record error: " . $updateResult['error'];
            sendNotificationEmail("$baseScriptName - FileMaker Update Inventory Items Error", $errorMessage);
            fmLogout($config['hostname'], $config['database'], $token, $config['version']);
            echo $errorMessage;
            die;
        }
    } else {
        // Record not found, create a new one
        $errorMessage = "Inventory Level record not found for inventory_item_id: \n\n" . $level;
        sendNotificationEmail("$baseScriptName - FileMaker Update Inventory Levels Error", $errorMessage);

    }

    // # LOGOUT from FileMaker
    $logoutResult = fmLogout($config['hostname'], $config['database'], $token, $config['version']);

    if (!$logoutResult['success']) {
        echo $logoutResult['error'];
        die;
    }
}