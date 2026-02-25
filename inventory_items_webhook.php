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

$baseScriptName = basename(path: $_SERVER['SCRIPT_FILENAME']);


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

// Validate JSON
$inventory_item = json_decode($data, true);
if ($inventory_item === null || json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    error_log("Invalid JSON received in webhook: " . json_last_error_msg());
    exit('Invalid JSON');
}

// Determine action based on topic
if ($topic === 'inventory_items/create') {
    create_filemaker_record($inventory_item);
} elseif ($topic === 'inventory_items/update') {
    update_filemaker_record($inventory_item);
} elseif ($topic === 'inventory_items/delete') {
    delete_filemaker_record($inventory_item);
}

http_response_code(200);


function create_filemaker_record($item)
{
    // FileMaker API connection
    global $config;
    global $baseScriptName;


    $fm_layout = 'DEV InventoryItems';
    
    
    // Make FileMaker API call
    // (You'll need to implement FileMaker Data API authentication and record creation)

    // # LOGIN to FileMaker
    $token = getFMToken();

    // # FIND existing record in FileMaker
    $query = [
        ['_kf_ShopifyID' => strval($item['id'])]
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
    $recordId = ($findResult['success'] && isset($findResult['records'][0]['recordId']))
        ? $findResult['records'][0]['recordId']
        : null;

    // CREATE RECORD in FileMaker
    if (!$recordId) {
        // # FIND existing related product variant record in FileMaker via _kf_ShopifyInventoryItemID and get the _kp_ProductVariantID. It will be passed to the $fieldData variable to set a field in InventoryItems table
        $query = [
            ['_kf_ShopifyInventoryItemID' => strval($item['id'])]
        ];

        $productVariantFindResult = fmFindRecords(
            $config['hostname'],
            $config['database'],
            "YOUR LAYOUT NAME HERE",
            $query,
            $token,
            $config['version']
        );

        // Get the FileMaker record ID from the found record ONLY if find was successful
        $productVariantRecordId = ($productVariantFindResult['success'] && isset($productVariantFindResult['records'][0]['fieldData']['_kp_ProductVariantID']))
            ? $productVariantFindResult['records'][0]['fieldData']['_kp_ProductVariantID']
            : null;


        // Create record via FileMaker Data API
        $fieldData = cleanFieldData([
            '_kf_ShopifyID' => $item['id'],
            '_kf_ProductVariantID' => $productVariantRecordId,
            'SKU' => $item['sku'],
            'Cost' => (float) $item['cost'] ?? null,
            'CountryCodeOfOrigin' => $item['country_code_of_origin'],
            'CreatedAt' => formatDate($item['created_at']),
            'UpdatedAt' => formatDate($item['updated_at']),
            'FlagRequiresShipping' => convertBooleanToFlag($item['requires_shipping']),
            'HarmonizedSystemCode' => $item['harmonized_system_code'],
            'ProvinceCodeOfOrigin' => $item['province_code_of_origin'],
            'FlagTracked' => convertBooleanToFlag($item['tracked'])
        ]);
    
        $createResult = fmCreateRecord(
            $config['hostname'],
            $config['database'],
            $fm_layout,
            $fieldData,
            $token,
            $config['version']
        );

        if (!$createResult['success']) {
            $errorMessage = "Create Inventory Items record error: " . $createResult['error'];
            error_log("$baseScriptName - FileMaker Creation Error: " . $errorMessage);
            sendNotificationEmail("$baseScriptName - FileMaker Inventory Items Record Creation Error", $errorMessage);
            fmLogout($config['hostname'], $config['database'], $token, $config['version']);
            http_response_code(500);
            exit('Record creation failed');
        }
    } else {
        update_filemaker_record($item);
    }

    // # LOGOUT from FileMaker
    $logoutResult = fmLogout($config['hostname'], $config['database'], $token, $config['version']);

    if (!$logoutResult['success']) {
        error_log("Logout error in create_filemaker_record: " . $logoutResult['error']);
    }
}

function update_filemaker_record($item)
{
    // FileMaker API connection
    global $config;
    global $baseScriptName;
    

    $fm_layout = 'DEV InventoryItems';
    // $fm_layout = 'DEV ServerSideErrors';
    
    // Similar to create, but update existing record
    // # LOGIN to FileMaker
    $token = getFMToken();

    // # FIND existing record in FileMaker
    $query = [
        ['_kf_ShopifyID' => strval($item['id'])]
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
        $fieldData = cleanFieldData([
            'SKU' => $item['sku'],
            'Cost' => (float) $item['cost'] ?? null,
            'CountryCodeOfOrigin' => $item['country_code_of_origin'],
            'CreatedAt' => formatDate($item['created_at']),
            'UpdatedAt' => formatDate($item['updated_at']),
            'FlagRequiresShipping' => convertBooleanToFlag($item['requires_shipping']),
            'HarmonizedSystemCode' => $item['harmonized_system_code'],
            'ProvinceCodeOfOrigin' => $item['province_code_of_origin'],
            'FlagTracked' => convertBooleanToFlag($item['tracked'])
        ]);
        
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
            error_log("$baseScriptName - FileMaker Update Error: " . $errorMessage);
            sendNotificationEmail("$baseScriptName - FileMaker Update Inventory Items Error", $errorMessage);
            fmLogout($config['hostname'], $config['database'], $token, $config['version']);
            http_response_code(500);
            exit('Record update failed');
        }
    } else {
        create_filemaker_record($item);
    }

    // # LOGOUT from FileMaker
    $logoutResult = fmLogout($config['hostname'], $config['database'], $token, $config['version']);

    if (!$logoutResult['success']) {
        error_log("Logout error in update_filemaker_record: " . $logoutResult['error']);
    }
}

function delete_filemaker_record($item)
{
    // Delete record from FileMaker
}