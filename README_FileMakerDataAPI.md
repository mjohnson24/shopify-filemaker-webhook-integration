# FileMaker Data API Helper Library

This library provides reusable PHP functions for interacting with the FileMaker Data API, making it easy to create webhook endpoints and other integrations.

## Files

- **FileMakerDataAPI.php** - Core library with reusable functions
- **config.php** - Centralized configuration file for database connection settings, Shopify webhook secret, and webhook enable/disable switches
- **webhookUpdateCustomer copy 3.php** - Refactored customer update webhook
- **webhookOrderCreated_EXAMPLE.php** - Example showing how to use the library for different endpoints

## Configuration

### config.php

All FileMaker database connection settings are centralized in `config.php` for easy maintenance. This allows you to update connection details in one place rather than modifying multiple files.

**Configuration array:**

```php
// http:// or https:// is controlled via the functions in FileMakerDataAPI.php so if you need to change it to http instead then change them there.
$config = [
    'hostname' => 'your hostname without the http:// or https://',  // FileMaker Server DNS name
    'database' => 'name of your database',                          // Database name
    'username' => 'username for your database',                     // API username
    'password' => 'password for your database',                     // API password
    'version' => 'vLatest',                                         // API version (v1 for FM17, vLatest for FM18+)
    'shopify_api_secret' => 'your shopify webhook verification secret', // Used to verify Shopify webhook HMAC signatures

    // Webhook master switch
    'webhooks_enabled' => false,  // Set to true to enable ALL webhooks globally

    // Individual webhook switches (only evaluated if 'webhooks_enabled' is true)
    // Setting a specific webhook to false disables only that .php file
    'webhook_switches' => [
        'webhookNewOrder.php'              => true,
        'webhookNewProduct.php'            => true,
        'webhookNewCollection.php'         => true,
        'webhookNewTenderTransactions.php' => true,
        'webhookUpdateOrder.php'           => true,
        'webhookUpdateCollection.php'      => true,
        'webhookUpdateCustomer.php'        => true,
        'webhookCancelOrder.php'           => true,
        'webhookDeleteOrder.php'           => true,
        'webhookDeleteProduct.php'         => true,
        'webhookDeleteCollection.php'      => true,
        'inventory_items_webhook.php'      => false,
        'inventory_levels_webhook.php'     => false,
    ]
];
```

**Important:** The config file contains _only_ database connection settings, Shopify API secret, and webhook enable/disable switches. Layout names and script names are defined in individual webhook files since they are specific to each webhook's purpose.

---

## Webhook Enable / Disable System

### Master Switch

The `webhooks_enabled` key acts as a **global kill switch** for all webhooks. When set to `false`, every webhook endpoint will immediately return an HTTP `503` response, regardless of individual webhook switches.

```php
'webhooks_enabled' => false,  // Disables ALL webhooks site-wide
```

### Individual Webhook Switches

When `webhooks_enabled` is `true`, each webhook file can still be individually enabled or disabled using the `webhook_switches` array. The key is the **filename** of the webhook PHP file.

```php
'webhook_switches' => [
    'webhookNewOrder.php' => true,   // enabled
    'inventory_items_webhook.php' => false,  // disabled individually
]
```

### Behavior Summary

| `webhooks_enabled` | Individual switch | Result                      |
| ------------------ | ----------------- | --------------------------- |
| `false`            | any               | 503 - All webhooks disabled |
| `true`             | `true`            | Webhook runs normally       |
| `true`             | `false`           | 503 - This webhook disabled |
| `true`             | not listed        | Webhook runs normally       |

### Required Code in Each Webhook File

Every webhook file must include the following checks at the **very top**, before any other logic:

```php
<?php

// Check if webhooks are globally enabled
if (!($config['webhooks_enabled'] ?? false)) {
    http_response_code(503);
    exit('Webhooks temporarily disabled');
}

// Check individual webhook switch
$scriptName = basename(__FILE__);
if (isset($config['webhook_switches'][$scriptName]) && !$config['webhook_switches'][$scriptName]) {
    http_response_code(503);
    exit('This webhook is temporarily disabled');
}
```

> **Note:** `config.php` must be included before these checks run, since `$config` must already be defined. Because `config.php` itself includes `FileMakerDataAPI.php` via `require_once`, you only need to include `config.php` at the top of each webhook file.

---

## Available Functions

### 1. `fmLogin($hostname, $database, $username, $password, $version = 'vLatest')`

Authenticates with FileMaker Data API and returns a session token.

**Parameters:**

- `$hostname` - FileMaker Server DNS name
- `$database` - Database name
- `$username` - Username for authentication
- `$password` - Password for authentication
- `$version` - API version ('v1' for FM17, 'vLatest' for FM18+)

**Returns:**

```php
[
    'success' => bool,
    'token' => string|null,
    'error' => string|null,
    'errorCode' => string
]
```

**Example:**

```php
$loginResult = fmLogin(
    $config['hostname'],
    $config['database'],
    $config['username'],
    $config['password'],
    $config['version']
);
if ($loginResult['success']) {
    $token = $loginResult['token'];
}
```

---

### 2. `getFMToken()`

A convenience wrapper around `fmLogin()` defined in `config.php`. Logs in using `$config` values, sends a notification email on failure, and returns the session token directly. Calls `die` if login fails.

**Returns:** `string` - Session token

**Example:**

```php
$token = getFMToken();
```

> **Note:** This function uses `global $config` and depends on `sendNotificationEmail()` from `FileMakerDataAPI.php`. It is defined in `config.php`, not `FileMakerDataAPI.php`.

---

### 3. `fmLogout($hostname, $database, $token, $version = 'vLatest')`

Closes a FileMaker Data API session.

**Parameters:**

- `$hostname` - FileMaker Server DNS name
- `$database` - Database name
- `$token` - Session token from login
- `$version` - API version

**Returns:**

```php
[
    'success' => bool,
    'error' => string|null,
    'errorCode' => string
]
```

---

### 4. `fmCreateRecord($hostname, $database, $layout, $fieldData, $token, $version = 'vLatest')`

Creates a new record in FileMaker.

**Parameters:**

- `$hostname` - FileMaker Server DNS name
- `$database` - Database name
- `$layout` - Layout name
- `$fieldData` - Associative array of field names and values
- `$token` - Session token from login
- `$version` - API version

**Returns:**

```php
[
    'success' => bool,
    'recordId' => string|null,
    'response' => array,
    'error' => string|null,
    'errorCode' => string
]
```

**Example:**

```php
$fieldData = [
    'WebhookJsonData' => $customerJSON,
    'Description' => $shopifyCustomerID,
    'Status' => 'New'
];

$createResult = fmCreateRecord(
    $config['hostname'],
    $config['database'],
    $layout,
    $fieldData,
    $token,
    $config['version']
);

if ($createResult['success']) {
    $recordId = $createResult['recordId'];
    echo "Created record: $recordId";
}
```

---

### 5. `fmFindRecords($hostname, $database, $layout, $query, $token, $version = 'vLatest')`

Finds records in FileMaker based on search criteria.

**Parameters:**

- `$hostname` - FileMaker Server DNS name
- `$database` - Database name
- `$layout` - Layout name
- `$query` - Array of search criteria (each element is an associative array of field => value)
- `$token` - Session token from login
- `$version` - API version

**Returns:**

```php
[
    'success' => bool,
    'records' => array,
    'foundCount' => int,
    'response' => array,
    'error' => string|null,
    'errorCode' => string
]
```

**Example:**

```php
// Single search criteria
$query = [
    ['Description' => '123456789']
];

// Multiple criteria (OR search)
$query = [
    ['Description' => '123456789'],
    ['fmRecID' => '161']
];

$findResult = fmFindRecords(
    $config['hostname'],
    $config['database'],
    $layout,
    $query,
    $token,
    $config['version']
);

if ($findResult['success'] && $findResult['foundCount'] > 0) {
    $recordId = $findResult['records'][0]['recordId'];
    $fieldData = $findResult['records'][0]['fieldData'];
}
```

---

### 6. `fmUpdateRecord($hostname, $database, $layout, $recordId, $fieldData, $token, $version = 'vLatest')`

Updates an existing record in FileMaker.

**Parameters:**

- `$hostname` - FileMaker Server DNS name
- `$database` - Database name
- `$layout` - Layout name
- `$recordId` - FileMaker internal record ID
- `$fieldData` - Associative array of field names and values to update
- `$token` - Session token from login
- `$version` - API version

**Returns:**

```php
[
    'success' => bool,
    'recordId' => string,
    'response' => array,
    'error' => string|null,
    'errorCode' => string
]
```

**Example:**

```php
$fieldData = [
    'Description' => '987654321',
    'WebhookJsonData' => $updatedJSON,
    'Status' => 'Updated'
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

if ($updateResult['success']) {
    echo "Record updated successfully";
}
```

---

### 7. `fmExecuteScript($hostname, $database, $layout, $scriptName, $scriptParam, $token, $version = 'vLatest')`

Executes a FileMaker script with parameters.

**Parameters:**

- `$hostname` - FileMaker Server DNS name
- `$database` - Database name
- `$layout` - Layout name
- `$scriptName` - Script name to execute
- `$scriptParam` - Parameter to pass (string, array, or object - will be JSON encoded if needed)
- `$token` - Session token
- `$version` - API version

**Returns:**

```php
[
    'success' => bool,
    'response' => array,
    'rawResponse' => string,
    'error' => string|null,
    'httpInfo' => array
]
```

---

### 8. `sendNotificationEmail($subject, $message, $to = "your_email@your_domain.com", $from = "your_email@your_domain.com")`

Sends notification emails for debugging/monitoring.

**Parameters:**

- `$subject` - Email subject
- `$message` - Email body
- `$to` - Recipient email (optional, defaults to <your_email@your_domain.com>)
- `$from` - Sender email (optional, defaults to <your_email@your_domain.com>)

**Returns:** `bool` - True if at least one mail method succeeded

---

### 9. `getWebhookData($inputMethod = 'php://input')`

Retrieves and parses webhook data.

**Parameters:**

- `$inputMethod` - Where to get data from ('php://input', 'GET', 'POST')

**Returns:**

```php
[
    'success' => bool,
    'data' => mixed,        // Decoded JSON object
    'json' => string,       // Raw JSON string
    'error' => string|null
]
```

---

### 10. `configureErrorReporting()`

Sets up appropriate PHP error reporting based on PHP version.

---

### 11. `verify_webhook($data, $hmac_header, $secret)`

Verifies the HMAC signature of an incoming Shopify webhook request to confirm it originated from Shopify.

**Parameters:**

- `$data` - Raw request body from `php://input`
- `$hmac_header` - Value of the `HTTP_X_SHOPIFY_HMAC_SHA256` server header
- `$secret` - Shopify webhook API secret from `$config['shopify_api_secret']`

**Returns:** `bool` - `true` if signature is valid, `false` otherwise

**Example:**

```php
$hmac_header = $_SERVER['HTTP_X_SHOPIFY_HMAC_SHA256'] ?? '';
$data = file_get_contents('php://input');

if (!verify_webhook($data, $hmac_header, $config['shopify_api_secret'] ?? '')) {
    http_response_code(401);
    error_log("Unauthorized webhook attempt");
    exit('Unauthorized');
}
```

> **Important:** Always use `$config['shopify_api_secret']` from `config.php`. Never hardcode the secret directly in a webhook file.

---

## Usage Examples

### Complete Webhook Pattern

```php
<?php
require_once __DIR__ . '/config.php';
// Note: FileMakerDataAPI.php is already included by config.php

// ── Enable/Disable Checks ──────────────────────────────────────────────────

// Check master switch
if (!($config['webhooks_enabled'] ?? false)) {
    http_response_code(503);
    exit('Webhooks temporarily disabled');
}

// Check individual webhook switch
$scriptFile = basename(__FILE__);
if (isset($config['webhook_switches'][$scriptFile]) && !$config['webhook_switches'][$scriptFile]) {
    http_response_code(503);
    exit('This webhook is temporarily disabled');
}

// ── Request Validation ─────────────────────────────────────────────────────

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// Verify Shopify HMAC signature
$hmac_header = $_SERVER['HTTP_X_SHOPIFY_HMAC_SHA256'] ?? '';
$data = file_get_contents('php://input');

if (!verify_webhook($data, $hmac_header, $config['shopify_api_secret'] ?? '')) {
    http_response_code(401);
    exit('Unauthorized');
}

// ── Setup ──────────────────────────────────────────────────────────────────

configureErrorReporting();

$baseScriptName = basename($_SERVER['SCRIPT_FILENAME']);

// Define webhook-specific settings
$layout = 'YourLayout';
$scriptName = 'YourScript';

// ── FileMaker Login ────────────────────────────────────────────────────────

$token = getFMToken();

// ── Get Webhook Data ───────────────────────────────────────────────────────

$webhookData = getWebhookData('php://input');

if (!$webhookData['success']) {
    sendNotificationEmail("$baseScriptName - Webhook Data Error", $webhookData['error']);
    fmLogout($config['hostname'], $config['database'], $token, $config['version']);
    http_response_code(400);
    exit($webhookData['error']);
}

// ── Execute FileMaker Script ───────────────────────────────────────────────

$scriptResult = fmExecuteScript(
    $config['hostname'],
    $config['database'],
    $layout,
    $scriptName,
    $webhookData['json'],
    $token,
    $config['version']
);

if (!$scriptResult['success']) {
    sendNotificationEmail("$baseScriptName - Script Error", $scriptResult['error']);
}

// ── Logout ─────────────────────────────────────────────────────────────────

fmLogout($config['hostname'], $config['database'], $token, $config['version']);

// ── Response ───────────────────────────────────────────────────────────────

http_response_code(200);
echo json_encode(['status' => 'success']);
```

---

### Passing Different Data Types

```php
// Pass JSON string
$scriptResult = fmExecuteScript(..., $jsonString, ...);

// Pass array (will be auto-converted to JSON)
$data = ['id' => 123, 'name' => 'Test'];
$scriptResult = fmExecuteScript(..., $data, ...);

// Pass object (will be auto-converted to JSON)
$scriptResult = fmExecuteScript(..., $webhookData['data'], ...);

// Wrap object in a named key before passing (useful when FM script expects a root key)
$wrapped = json_encode(['order' => $webhookData['data']]);
$scriptResult = fmExecuteScript(..., $wrapped, ...);
```

---

### Error Handling

```php
// Check login (or just use getFMToken() which handles this automatically)
if (!$loginResult['success']) {
    error_log("FM Login failed: " . $loginResult['error']);
    sendNotificationEmail("Login Error", $loginResult['error']);
    die;
}

// Check script execution
if (!$scriptResult['success']) {
    error_log("Script failed: " . $scriptResult['error']);
    sendNotificationEmail("Script Error", $scriptResult['error']);
}

// Check logout
if (!$logoutResult['success']) {
    error_log("Logout failed: " . $logoutResult['error']);
}
```

---

## Creating New Webhook Endpoints

1. Create a new PHP file in the `shopifyPT` directory
2. Add the filename to `config.php` under `webhook_switches`:

   ```php
   'webhook_switches' => [
       // ...existing entries...
       'webhookMyNewEndpoint.php' => true,
   ]
   ```

3. At the top of your new file, include config (which also loads `FileMakerDataAPI.php`):

   ```php
   require_once __DIR__ . '/config.php';
   ```

4. Add the master switch and individual switch checks immediately after:

   ```php
   if (!($config['webhooks_enabled'] ?? false)) {
       http_response_code(503);
       exit('Webhooks temporarily disabled');
   }

   $scriptFile = basename(__FILE__);
   if (isset($config['webhook_switches'][$scriptFile]) && !$config['webhook_switches'][$scriptFile]) {
       http_response_code(503);
       exit('This webhook is temporarily disabled');
   }
   ```

5. Add Shopify HMAC verification

6. Define your webhook-specific layout and script name:

   ```php
   $layout = 'YourLayout';
   $scriptName = 'YourScript';
   ```

7. Follow the complete webhook pattern above

---

## Benefits of This Refactoring

✅ **Reusability** - Functions can be used across multiple webhook files  
✅ **Maintainability** - Update FileMaker connection logic in one place  
✅ **Error Handling** - Consistent error handling and reporting  
✅ **Clean Code** - Each webhook file is now much shorter and focused  
✅ **Flexibility** - Easy to create new endpoints by importing and configuring  
✅ **Type Safety** - Functions handle data type conversions automatically  
✅ **Global Kill Switch** - Disable all webhooks instantly via `webhooks_enabled`  
✅ **Granular Control** - Disable individual webhooks without touching other files  
✅ **Security** - Shopify HMAC verification via centralized `shopify_api_secret`

---

## Migration Guide

To migrate existing webhook files:

1. Add this require at the top (it loads `FileMakerDataAPI.php` automatically):

   ```php
   require_once __DIR__ . '/config.php';
   ```

2. Add the master switch and individual switch checks after the require

3. Add Shopify HMAC signature verification using `$config['shopify_api_secret']`

4. Replace login code with `getFMToken()` — it handles errors and notifications automatically

5. Define layout and script name specific to your webhook:

   ```php
   $layout = 'YourLayout';
   $scriptName = 'YourScript';
   ```

6. Replace logout code with `fmLogout()`
7. Replace script execution with `fmExecuteScript()` using `$layout` and `$scriptName` variables
8. Replace webhook data retrieval with `getWebhookData()`
9. Use the existing `sendNotificationEmail()` function for error notifications
10. Add the new webhook filename to `webhook_switches` in `config.php`

---

## FileMaker Server Versions

- **FileMaker 17**: Set `$version = 'v1'`
- **FileMaker 18+**: Set `$version = 'vLatest'`

---

## Notes

- All functions return associative arrays with consistent structure
- Functions handle URL encoding automatically
- SSL verification is disabled for development (update for production)
- Functions include verbose curl logging for debugging
- `config.php` includes `FileMakerDataAPI.php` via `require_once` — you do not need to include it separately in webhook files
- The `getFMToken()` convenience function is defined in `config.php`, not `FileMakerDataAPI.php`
- Always verify Shopify webhooks using `verify_webhook()` before processing any data
