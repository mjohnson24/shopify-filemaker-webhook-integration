# Security Guidelines

## Before Using This Code

### 1. Configure Your Credentials

**NEVER** commit actual credentials to version control. Instead:

1. Copy `.env.example` to `.env`:

   ```bash
   cp .env.example .env
   ```

2. Edit `.env` with your actual credentials

3. Ensure `.env` is in your `.gitignore` (it should be by default)

### 2. Update config.php

The `config.php` file contains placeholder values. Replace them with your actual FileMaker and Shopify credentials:

```php
$config = [
    'hostname' => 'your-actual-hostname.com',
    'database' => 'YourActualDatabase',
    'username' => 'YourActualUsername',
    'password' => 'YourActualPassword',
    'version' => 'vLatest',
    'shopify_api_secret' => 'your_actual_shopify_secret'
];
```

**IMPORTANT**: Keep your production `config.php` file out of version control or use environment variables. If you need to use config.php file instead of .env file then put the config.php file a folder or two before your root web folder so it's not accessible via web.'

### 3. Email Configuration

Update the email addresses in `FileMakerDataAPI.php` function `sendNotificationEmail()` or pass them as parameters:

```php
sendNotificationEmail($subject, $message, "your-email@domain.com", "from@domain.com");
```

### 4. Shopify Webhook Verification

All webhook endpoints use the `verify_webhook()` function to validate requests are from Shopify. Make sure:

- Your `shopify_api_secret` is correctly set in `config.php`
- Never disable webhook verification in production
- Use HTTPS for all webhook endpoints

### 5. FileMaker Layouts and Scripts

Update placeholder values in webhook files:

```php
$layout = 'YOUR LAYOUT NAME HERE';  // Replace with actual layout name
$scriptName = 'YOUR SCRIPT NAME HERE';  // Replace with actual script name
```

### 6. Production Checklist

Before deploying to production:

- [ ] All credentials moved to environment variables or secure config
- [ ] `.env` file is in `.gitignore`
- [ ] Webhook verification is enabled
- [ ] HTTPS is configured
- [ ] Error reporting is appropriate for production
- [ ] Email notifications are configured correctly
- [ ] FileMaker layouts and scripts are properly named
- [ ] SSL certificate verification is enabled in production (remove `CURLOPT_SSL_VERIFYPEER` false)

### 7. Security Best Practices

- **Use environment variables** for sensitive data
- **Enable SSL verification** in production (remove `CURLOPT_SSL_VERIFYPEER => 0`)
- **Use HTTPS** for all webhook endpoints
- **Restrict API user permissions** in FileMaker to minimum required
- **Monitor logs** for unauthorized webhook attempts
- **Regularly rotate** API credentials
- **Keep dependencies updated**

## Reporting Security Issues

If you discover a security vulnerability, please email [your-security-email@domain.com] instead of using the issue tracker.
