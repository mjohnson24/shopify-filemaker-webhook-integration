<?php
/**
 * FileMaker Data API Helper Functions
 *
 * Reusable functions for interacting with FileMaker Data API
 * Compatible with FileMaker Server 17+ / FileMaker Cloud
 */


/**
 * Login to FileMaker Data API
 *
 * @param string $hostname FileMaker Server DNS name
 * @param string $database Database name
 * @param string $username Username for authentication
 * @param string $password Password for authentication
 * @param string $version API version ('v1' for FM17, 'vLatest' for FM18+)
 * @return array ['success' => bool, 'token' => string|null, 'error' => string|null]
 */
function fmLogin($hostname, $database, $username, $password, $version = 'vLatest')
{
    $url = 'https://' . $hostname . '/fmi/data/' . $version . '/databases/' . rawurlencode($database) . '/sessions';

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_VERBOSE, 1);
    curl_setopt($ch, CURLOPT_FRESH_CONNECT, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Authorization: Basic ' . base64_encode($username . ':' . $password)
    ));
    curl_setopt($ch, CURLOPT_POSTFIELDS, '{}');
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    curl_setopt($ch, CURLOPT_URL, $url);

    $result = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    $loginResultArray = json_decode($result, true);

    $errorCode = $loginResultArray['messages'][0]['code'] ?? null;
    $errorMessage = $loginResultArray['messages'][0]['message'] ?? 'Unknown error';

    if ($errorCode !== '0') {
        return [
            'success' => false,
            'token' => null,
            'error' => 'Login Error: ' . $errorMessage . ' (' . $errorCode . ')',
            'errorCode' => $errorCode
        ];
    }

    return [
        'success' => true,
        'token' => $loginResultArray['response']['token'] ?? null,
        'error' => null,
        'errorCode' => '0'
    ];
}


/**
 * Logout from FileMaker Data API
 *
 * @param string $hostname FileMaker Server DNS name
 * @param string $database Database name
 * @param string $token Session token from login
 * @param string $version API version ('v1' for FM17, 'vLatest' for FM18+)
 * @return array ['success' => bool, 'error' => string|null]
 */
function fmLogout($hostname, $database, $token, $version = 'vLatest')
{
    $url = 'https://' . $hostname . '/fmi/data/' . $version . '/databases/' . rawurlencode($database) . '/sessions/' . $token;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_VERBOSE, 1);
    curl_setopt($ch, CURLOPT_FRESH_CONNECT, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json'
    ));
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
    curl_setopt($ch, CURLOPT_URL, $url);

    $logoutResult = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    $logoutResultArray = json_decode($logoutResult, true);

    $errorCode = $logoutResultArray['messages'][0]['code'] ?? null;
    $errorMessage = $logoutResultArray['messages'][0]['message'] ?? 'Unknown error';

    if ($errorCode !== '0') {
        return [
            'success' => false,
            'error' => 'Logout Error: ' . $errorMessage . ' (' . $errorCode . ')',
            'errorCode' => $errorCode
        ];
    }

    return [
        'success' => true,
        'error' => null,
        'errorCode' => '0'
    ];
}


/**
 * Create a new record in FileMaker
 *
 * @param string $hostname FileMaker Server DNS name
 * @param string $database Database name
 * @param string $layout Layout name
 * @param array $fieldData Associative array of field names and values
 * @param string $token Session token from login
 * @param string $version API version ('v1' for FM17, 'vLatest' for FM18+)
 * @return array ['success' => bool, 'recordId' => string|null, 'response' => mixed, 'error' => string|null]
 */
function fmCreateRecord($hostname, $database, $layout, $fieldData, $token, $version = 'vLatest')
{
    $data = ['fieldData' => $fieldData];
    $data_json = json_encode($data);

    $url = 'https://' . $hostname . '/fmi/data/' . $version . '/databases/' . rawurlencode($database) . '/layouts/' . rawurlencode($layout) . '/records';

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_VERBOSE, 1);
    curl_setopt($ch, CURLOPT_FRESH_CONNECT, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token
    ));
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data_json);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    curl_setopt($ch, CURLOPT_URL, $url);

    $result = curl_exec($ch);
    $error = curl_error($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);

    $resultArray = json_decode($result, true);

    $errorCode = $resultArray['messages'][0]['code'] ?? null;
    $errorMessage = $resultArray['messages'][0]['message'] ?? 'Unknown error';

    if ($errorCode !== '0') {
        return [
            'success' => false,
            'recordId' => null,
            'response' => $resultArray,
            'error' => 'Create Record Error: ' . $errorMessage . ' (' . $errorCode . ')',
            'errorCode' => $errorCode
        ];
    }

    return [
        'success' => true,
        'recordId' => $resultArray['response']['recordId'] ?? null,
        'response' => $resultArray,
        'error' => null,
        'errorCode' => '0'
    ];
}


/**
 * Find records in FileMaker
 *
 * @param string $hostname FileMaker Server DNS name
 * @param string $database Database name
 * @param string $layout Layout name
 * @param array $query Array of search criteria (each element is an associative array of field => value)
 * @param string $token Session token from login
 * @param string $version API version ('v1' for FM17, 'vLatest' for FM18+)
 * @return array ['success' => bool, 'records' => array, 'foundCount' => int, 'error' => string|null]
 */
function fmFindRecords($hostname, $database, $layout, $query, $token, $version = 'vLatest')
{
    $findQuery = json_encode(['query' => $query]);

    $url = 'https://' . $hostname . '/fmi/data/' . $version . '/databases/' . rawurlencode($database) . '/layouts/' . rawurlencode($layout) . '/_find';

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_VERBOSE, 1);
    curl_setopt($ch, CURLOPT_FRESH_CONNECT, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token
    ));
    curl_setopt($ch, CURLOPT_POSTFIELDS, $findQuery);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    curl_setopt($ch, CURLOPT_URL, $url);

    $result = curl_exec($ch);
    $error = curl_error($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);

    $resultArray = json_decode($result, true);

    $errorCode = $resultArray['messages'][0]['code'] ?? null;
    $errorMessage = $resultArray['messages'][0]['message'] ?? 'Unknown error';

    if ($errorCode !== '0') {
        return [
            'success' => false,
            'records' => [],
            'foundCount' => 0,
            'response' => $resultArray,
            'error' => 'Find Records Error: ' . $errorMessage . ' (' . $errorCode . ')',
            'errorCode' => $errorCode
        ];
    }

    return [
        'success' => true,
        'records' => $resultArray['response']['data'] ?? [],
        'foundCount' => count($resultArray['response']['data'] ?? []),
        'response' => $resultArray,
        'error' => null,
        'errorCode' => '0'
    ];
}


/**
 * Update an existing record in FileMaker
 *
 * @param string $hostname FileMaker Server DNS name
 * @param string $database Database name
 * @param string $layout Layout name
 * @param string $recordId FileMaker internal record ID
 * @param array $fieldData Associative array of field names and values to update
 * @param string $token Session token from login
 * @param string $version API version ('v1' for FM17, 'vLatest' for FM18+)
 * @return array ['success' => bool, 'recordId' => string|null, 'response' => mixed, 'error' => string|null]
 */
function fmUpdateRecord($hostname, $database, $layout, $recordId, $fieldData, $token, $version = 'vLatest')
{
    $data = ['fieldData' => $fieldData];
    $data_json = json_encode($data);

    $url = 'https://' . $hostname . '/fmi/data/' . $version . '/databases/' . rawurlencode($database) . '/layouts/' . rawurlencode($layout) . '/records/' . $recordId;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_VERBOSE, 1);
    curl_setopt($ch, CURLOPT_FRESH_CONNECT, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token
    ));
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data_json);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
    curl_setopt($ch, CURLOPT_URL, $url);

    $result = curl_exec($ch);
    $error = curl_error($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);

    $resultArray = json_decode($result, true);

    $errorCode = $resultArray['messages'][0]['code'] ?? null;
    $errorMessage = $resultArray['messages'][0]['message'] ?? 'Unknown error';

    if ($errorCode !== '0') {
        return [
            'success' => false,
            'recordId' => $recordId,
            'response' => $resultArray,
            'error' => 'Update Record Error: ' . $errorMessage . ' (' . $errorCode . ')',
            'errorCode' => $errorCode
        ];
    }

    return [
        'success' => true,
        'recordId' => $recordId,
        'response' => $resultArray,
        'error' => null,
        'errorCode' => '0'
    ];
}


/**
 * Execute a FileMaker script with parameters
 *
 * @param string $hostname FileMaker Server DNS name
 * @param string $database Database name
 * @param string $layout Layout name
 * @param string $scriptName Script name to execute
 * @param mixed $scriptParam Parameter to pass to the script (will be URL encoded)
 * @param string $token Session token from login
 * @param string $version API version ('v1' for FM17, 'vLatest' for FM18+)
 * @return array ['success' => bool, 'response' => mixed, 'error' => string|null, 'httpInfo' => array]
 */
function fmExecuteScript($hostname, $database, $layout, $scriptName, $scriptParam, $token, $version = 'vLatest')
{
    // Convert script parameter to string if needed
    if (is_array($scriptParam) || is_object($scriptParam)) {
        $scriptParam = json_encode($scriptParam);
    }

    $url = 'https://' . $hostname . '/fmi/data/' . $version . '/databases/' . rawurlencode($database) . '/layouts/' . rawurlencode($layout) . '/script/' . $scriptName . '?script.param=' . rawurlencode($scriptParam);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_VERBOSE, 1);
    curl_setopt($ch, CURLOPT_FRESH_CONNECT, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token
    ));
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
    curl_setopt($ch, CURLOPT_URL, $url);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);

    $responseArray = json_decode($response, true);

    return [
        'success' => !empty($response) && empty($error),
        'response' => $responseArray,
        'rawResponse' => $response,
        'error' => $error ?: null,
        'httpInfo' => $info
    ];
}


/**
 * Send notification email for debugging/monitoring
 *
 * @param string $subject Email subject
 * @param string $message Email message body
 * @param string $to Recipient email address
 * @param string $from Sender email address
 * @return bool True if at least one mail method succeeded
 */
function sendNotificationEmail($subject, $message, $to = "email@yourdomain.com", $from = "email@yourdomain.com")
{
    // Add server info to debug mail issues
    $serverInfo = "\n\n--- Server Info ---\n";
    $serverInfo .= "Host: " . ($_SERVER['HTTP_HOST'] ?? 'Unknown') . "\n";
    $serverInfo .= "Remote IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown') . "\n";
    $serverInfo .= "Real IP: " . ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? 'N/A') . "\n";
    $serverInfo .= "User Agent: " . ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown') . "\n";
    $serverInfo .= "Request Method: " . ($_SERVER['REQUEST_METHOD'] ?? 'Unknown') . "\n";

    $fullMessage = "Timestamp: " . date('Y-m-d H:i:s') . "\n\n" . $message . $serverInfo;

    // Try multiple mail methods
    $headers = "From: " . $from . "\r\n";
    $headers .= "Reply-To: " . $from . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

    // Method 1: Standard mail()
    $result1 = mail($to, $subject, $fullMessage, $headers);

    // Method 2: Try with different headers
    $headers2 = array(
        'From' => $from,
        'Reply-To' => $from,
        'Content-Type' => 'text/plain; charset=utf-8'
    );

    $headerString = '';
    foreach ($headers2 as $key => $value) {
        $headerString .= $key . ': ' . $value . "\r\n";
    }

    $result2 = mail($to, $subject . " (Method 2)", $fullMessage, $headerString);

    // Log results
    error_log("Mail Method 1 result: " . ($result1 ? "Success" : "Failed"));
    error_log("Mail Method 2 result: " . ($result2 ? "Success" : "Failed"));

    return $result1 || $result2;
}


/**
 * Process Shopify webhook data
 *
 * @param string $inputMethod Method to get input data ('php://input', 'GET', 'POST')
 * @return array ['success' => bool, 'data' => mixed, 'json' => string, 'error' => string|null]
 */
function getWebhookData($inputMethod = 'php://input')
{
    if ($inputMethod === 'php://input') {
        $json = file_get_contents('php://input');
    } elseif ($inputMethod === 'GET') {
        $json = json_encode($_GET);
    } elseif ($inputMethod === 'POST') {
        $json = json_encode($_POST);
    } else {
        return [
            'success' => false,
            'data' => null,
            'json' => null,
            'error' => 'Invalid input method'
        ];
    }

    if (empty($json)) {
        return [
            'success' => false,
            'data' => null,
            'json' => null,
            'error' => 'No data received'
        ];
    }

    $data = json_decode($json);

    if (json_last_error() !== JSON_ERROR_NONE) {
        return [
            'success' => false,
            'data' => null,
            'json' => $json,
            'error' => 'JSON decode error: ' . json_last_error_msg()
        ];
    }

    return [
        'success' => true,
        'data' => $data,
        'json' => $json,
        'error' => null
    ];
}


/**
 * Configure PHP error reporting based on version
 *
 * @return void
 */
function configureErrorReporting()
{
    if (version_compare(PHP_VERSION, '5.3.0') >= 0) {
        error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
    } else {
        error_reporting(E_ALL ^ E_NOTICE);
    }
}


/**
 * Format a Shopify ISO 8601 timestamp to FileMaker date/time format
 *
 * Converts ISO 8601 formatted timestamps to FileMaker's expected m/d/Y H:i:s format.
 * If the timestamp cannot be parsed or is empty, returns the original value or empty string.
 *
 * @param string $timestamp ISO 8601 formatted date string (e.g., "2024-02-09T12:30:45Z")
 * @return string Formatted date (m/d/Y H:i:s) or original timestamp on conversion error, empty string if input is empty
 */
function formatDate($timestamp)
{
    if (empty($timestamp)) {
        return '';
    }

    try {
        $date = new DateTime($timestamp);
        return $date->format('m/d/Y H:i:s');
    } catch (Exception $e) {
        return $timestamp;
    }
}


/**
 * Convert a boolean-like value to a FileMaker flag
 *
 * @param mixed $value Value to evaluate as truthy or falsy
 * @return int|null Returns 1 for truthy values, null otherwise
 */
function convertBooleanToFlag($value)
{
    return $value == true ? 1 : null;
}


/**
 * Remove empty or null values from field data before sending to FileMaker
 *
 * Filters out null values and empty strings to prevent "Parameter value is invalid" errors.
 *
 * @param array $fieldData Array of field name => value pairs
 * @return array Cleaned field data with empty/null values removed
 */
function cleanFieldData($fieldData)
{
    return array_filter($fieldData, function ($value) {
        return $value !== null && $value !== '';
    });
}


/**
 * Verify Shopify webhook authenticity using HMAC signature
 *
 * Validates that the webhook request came from Shopify by comparing the provided
 * HMAC signature with a calculated signature using the Shopify API secret.
 *
 * @param string $data Raw webhook payload data
 * @param string $hmac_header HMAC signature from X-Shopify-Hmac-SHA256 header
 * @param string $api_secret Shopify API secret (from config['shopify_api_secret'])
 * @return bool True if webhook is authentic, false otherwise
 */
function verify_webhook($data, $hmac_header, $api_secret)
{
    if (empty($api_secret)) {
        error_log("ERROR: Shopify API secret not configured in config.php");
        return false;
    }
    $calculated_hmac = base64_encode(hash_hmac('sha256', $data, $api_secret, true));
    return hash_equals($hmac_header, $calculated_hmac);
}