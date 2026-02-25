<?php

// Import reusable FileMaker Data API functions
require_once __DIR__ . '/FileMakerDataAPI.php';


// FileMaker configuration settings
$config = [
    'hostname' => 'your hostname',
    'database' => 'your database',
    'username' => 'your username',
    'password' => 'your password',
    'version' => 'vLatest',
    'shopify_api_secret' => 'your shopify webhook verification secret',  // Shopify webhook verification secret (your webhook will be signed with ID)
    
    // Webhook master switch
    'webhooks_enabled' => false,  // Set to true to enable all webhooks
    
    // Individual webhook switches (optional) (only used if 'webhooks_enabled' is true)
    // if one of the options below is false then that .php page only is disabled
    'webhook_switches' => [
        'webhookNewOrder.php' => true,
        'webhookNewProduct.php' => true,
        'webhookNewCollection.php' => true,
        'webhookNewTenderTransactions.php' => true,
        'webhookUpdateOrder.php' => true,
        'webhookUpdateCollection.php' => true,
        'webhookUpdateCustomer.php' => true,
        'webhookCancelOrder.php' => true,
        'webhookDeleteOrder.php' => true,
        'webhookDeleteProduct.php' => true,
        'webhookDeleteCollection.php' => true,
        'inventory_items_webhook.php' => false,
        'inventory_levels_webhook.php' => false,
    ]
];


/**
 * Get FileMaker session token
 * Performs login and returns token, or dies with error notification
 *
 * @return string Session token
 */
function getFMToken()
{
    global $config;
    
    $loginResult = fmLogin(
        $config['hostname'],
        $config['database'],
        $config['username'],
        $config['password'],
        $config['version']
    );
    
    // GET SCRIPT NAME (PHP Filename) for email notifications
    $baseScriptName = basename($_SERVER['SCRIPT_FILENAME']);

    if (!$loginResult['success']) {
        $errorMessage = "FileMaker Login error: " . $loginResult['errorCode'] . " " . $loginResult['error'];
        sendNotificationEmail("$baseScriptName - Filemaker Login Error", $errorMessage);
        die;
    }

    return $loginResult['token'];
}