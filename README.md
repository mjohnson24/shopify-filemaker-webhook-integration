# Shopify to FileMaker Webhook Integration

A PHP-based integration for processing Shopify webhooks and syncing data with FileMaker Pro using the FileMaker Data API.

## Features

- 🔐 Secure webhook verification using HMAC signatures
- 📦 Reusable FileMaker Data API functions
- 🎯 Multiple webhook endpoints for different Shopify events
- 🔄 Support for Create, Update, and Delete operations
- 📧 Email notifications for error monitoring
- 🛡️ Built-in error handling and logging
- 📝 Comprehensive examples included

## Supported Webhooks

### Orders

- `webhookNewOrder.php` - Process new orders
- `webhookUpdateOrder.php` - Handle order updates

### Products

- `webhookNewProduct.php` - Create new products
- `webhookDeleteProduct.php` - Handle product deletions

### Collections

- `webhookNewCollection.php` - Process new collections
- `webhookUpdateCollection.php` - Handle collection updates
- `webhookDeleteCollection.php` - Handle collection deletions

### Customers

- `webhookUpdateCustomer.php` - Process customer updates

### Inventory

These are not used in mine due to when updating Product Variant in Shopify, it performs a script in filemaker that deletes the existing variants in filemaker and recreates them but when deleting variants in filemaker, it deletes related records like 'Inventory Items', 'Inventory Levels' and 'productOptions' and 'productImages' as well and will recreate them also.

- `inventory_items_webhook.php` - Handle inventory item changes
- `inventory_levels_webhook.php` - Process inventory level updates

## Prerequisites

- PHP 7.4 or higher
- FileMaker Server 17+ or FileMaker Cloud
- Shopify store with webhook access
- SSL certificate for webhook endpoints (HTTPS required)
- cURL extension enabled in PHP

## Installation

1. Clone or download this repository
2. Copy `.env.example` to `.env` and configure your credentials
3. Update `config.php` with your FileMaker and Shopify settings
4. Upload files to your web server
5. Configure webhooks in your Shopify admin panel

## Configuration

### 1. Update config.php

```php
$config = [
    'hostname' => 'your-filemaker-server.com',
    'database' => 'YourDatabaseName',
    'username' => 'YourAPIUsername',
    'password' => 'YourAPIPassword',
    'version' => 'vLatest',
    'shopify_api_secret' => 'your_shopify_webhook_secret'
];
```

### 2. Configure Webhook Endpoints

Update each webhook file with your FileMaker layout and script names:

```php
$layout = 'YourActualLayoutName';
$scriptName = 'YourActualScriptName';
```

### 3. Set Up Shopify Webhooks

In your Shopify admin:

1. Go to Settings → Notifications → Webhooks
2. Create webhooks pointing to your PHP endpoints
3. Use the API secret for webhook verification

Example webhook URL:

```
https://yourdomain.com/webhookNewOrder.php
```

## Security

⚠️ **IMPORTANT**: Never commit actual credentials to version control!

See [SECURITY.md](SECURITY.md) for detailed security guidelines including:

- Credential management
- Webhook verification
- SSL/TLS configuration
- Production deployment checklist

## Usage

### FileMaker Data API Functions

Available functions in `FileMakerDataAPI.php`:

- `fmLogin()` - Authenticate and get session token
- `fmLogout()` - End FileMaker session
- `fmCreateRecord()` - Create new records
- `fmUpdateRecord()` - Update existing records
- `fmDeleteRecord()` - Delete records
- `fmFindRecords()` - Search for records
- `fmExecuteScript()` - Run FileMaker scripts
- `verify_webhook()` - Validate Shopify webhooks
- `sendNotificationEmail()` - Send error notifications
- `getWebhookData()` - Parse webhook payloads

See [README_FileMakerDataAPI.md](README_FileMakerDataAPI.md) for detailed API documentation.

### Basic Workflow

1. Shopify sends webhook to your endpoint
2. PHP script verifies the webhook signature
3. Script logs into FileMaker Data API
4. Data is processed (create/update/delete)
5. FileMaker script is executed (optional)
6. Script logs out of FileMaker
7. Response sent back to Shopify

## Examples

The `Examples/` directory contains sample implementations:

- `testCreateOrder.php` - OData endpoint example
- `webhookOrderCreated_EXAMPLE.php` - Basic order webhook
- `webhookCreateRecord_EXAMPLE.php` - Record creation example
- `webhookFindAndUpdate_EXAMPLE.php` - Find and update pattern

## Error Handling

All webhook endpoints include comprehensive error handling:

```php
if (!$loginResult['success']) {
    sendNotificationEmail("Login Error", $loginResult['error']);
    die;
}
```

Email notifications are sent for:

- FileMaker login failures
- Webhook data validation errors
- Record creation/update failures
- Script execution errors

## Troubleshooting

### Webhook Verification Fails

- Ensure `shopify_api_secret` matches your Shopify webhook secret
- Check that raw POST data is being read correctly
- Verify HMAC header is present in request

### FileMaker Connection Issues

- Verify FileMaker Server is accessible from web server
- Check Data API is enabled in FileMaker Admin Console
- Confirm credentials have appropriate privileges
- Review FileMaker Server logs

### SSL Certificate Errors

Production environments should enable SSL verification:

```php
// Remove these lines in production:
// curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 1);
// curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
```

## Contributing

Contributions are welcome! Please:

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Ensure no sensitive data is committed
5. Submit a pull request

## License

[Specify your license here]

## Support

For issues and questions:

- Review the documentation
- Check [SECURITY.md](SECURITY.md) for security concerns
- Open an issue on GitHub

## Credits

Developed for integrating Shopify e-commerce with FileMaker Pro databases using the FileMaker Data API.

---

**⚠️ Important Reminders:**

- Always use HTTPS for webhook endpoints
- Keep your API credentials secure
- Test thoroughly in a development environment
- Enable proper error logging
- Monitor webhook activity in Shopify admin
