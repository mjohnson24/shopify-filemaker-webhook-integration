<?php
// order-created.php

// 1) CONFIG
$SHOPIFY_WEBHOOK_SECRET = getenv('SHOPIFY_WEBHOOK_SECRET'); // set in env
$FM_SERVER   = 'https://your-filemaker-server.com';
$FM_DATABASE = 'YourDatabaseName';
$FM_SCRIPT   = 'ImportShopifyOrder'; // FileMaker script name
$FM_USER     = getenv('FM_ODATA_USER'); // Basic auth user
$FM_PASS     = getenv('FM_ODATA_PASS'); // Basic auth pass

// 2) READ RAW BODY
$rawBody = file_get_contents('php://input');
if ($rawBody === false) {
  http_response_code(400);
  echo "Missing body";
  exit;
}


// 4) PARSE JSON
$payload = json_decode($rawBody, true);
if (!is_array($payload)) {
  http_response_code(400);
  echo "Invalid JSON";
  exit;
}

// 5) (RECOMMENDED) BUILD A SMALLER PARAM OBJECT
// Shopify order webhooks can be large; pass only what you need.
$orderParam = [
//   "topic" => $_SERVER['HTTP_X_SHOPIFY_TOPIC'] ?? null,
//   "shop_domain" => $_SERVER['HTTP_X_SHOPIFY_SHOP_DOMAIN'] ?? null,
//   "webhook_id" => $_SERVER['HTTP_X_SHOPIFY_WEBHOOK_ID'] ?? null,
  "order" => [
    "id" => $payload["id"] ?? null
    // "name" => $payload["name"] ?? null,
    // "created_at" => $payload["created_at"] ?? null,
    // "updated_at" => $payload["updated_at"] ?? null,
    // "financial_status" => $payload["financial_status"] ?? null,
    // "fulfillment_status" => $payload["fulfillment_status"] ?? null,
    // "currency" => $payload["currency"] ?? null,
    // "total_price" => $payload["total_price"] ?? null,
    // "email" => $payload["email"] ?? null,
    // "phone" => $payload["phone"] ?? null,
    // "customer" => $payload["customer"] ?? null, // could trim further
    // "line_items" => $payload["line_items"] ?? [],
    // "shipping_address" => $payload["shipping_address"] ?? null,
    // "billing_address" => $payload["billing_address"] ?? null,
    // "tags" => $payload["tags"] ?? null
  ]
];

// 6) CALL FILEMAKER ODATA SCRIPT ENDPOINT
$odataUrl = $FM_SERVER . "/fmi/odata/v4/" . rawurlencode($FM_DATABASE) . "/Script." . rawurlencode($FM_SCRIPT);

// OData expects: { "scriptParameterValue": <string/number/object> }
$fmBody = json_encode([
  "scriptParameterValue" => $orderParam
], JSON_UNESCAPED_SLASHES);

$ch = curl_init($odataUrl);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_POST => true,
  CURLOPT_POSTFIELDS => $fmBody,
  CURLOPT_HTTPHEADER => [
    'Accept: application/json',
    'Content-Type: application/json'
  ],
  CURLOPT_USERPWD => $FM_USER . ":" . $FM_PASS,
  CURLOPT_TIMEOUT => 25,
]);

$fmResponse = curl_exec($ch);
$fmErr = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// 7) HANDLE FILEMAKER RESPONSE
if ($fmResponse === false) {
  http_response_code(502);
  echo "FileMaker request failed: " . $fmErr;
  exit;
}

$fmJson = json_decode($fmResponse, true);

// If FileMaker script ran, you typically get scriptResult.code
$scriptCode = $fmJson["scriptResult"]["code"] ?? null;

if ($httpCode < 200 || $httpCode >= 300) {
  // Log $fmResponse somewhere. For Shopify, still respond 200 if you don't want retries.
  http_response_code(502);
  echo "FileMaker HTTP $httpCode: " . $fmResponse;
  exit;
}

if ($scriptCode !== 0 && $scriptCode !== null) {
  // Script ran but returned a FileMaker error code.
  // Still respond 200 to Shopify if you don't want retries; up to you.
  http_response_code(200);
  echo "Shopify OK, but FileMaker script code=$scriptCode; response=" . $fmResponse;
  exit;
}

// 8) RESPOND TO SHOPIFY QUICKLY
http_response_code(200);
echo "OK";