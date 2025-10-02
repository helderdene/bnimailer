# Gmail Email Setup for BNI Eagles

## Step 1: Enable 2-Factor Authentication (Required)

1. Go to your Google Account settings: https://myaccount.google.com/
2. Click on "Security" in the left sidebar
3. Under "How you sign in to Google", click on "2-Step Verification"
4. Follow the steps to enable 2-Step Verification if not already enabled

## Step 2: Generate App-Specific Password

1. Go to: https://myaccount.google.com/apppasswords
   (Or from Security settings, click "App passwords" under 2-Step Verification)

2. You may need to verify your Google password

3. Under "Select app", choose "Mail"

4. Under "Select device", choose "Other (custom name)"

5. Enter a name like "BNI Eagles Email System"

6. Click "Generate"

7. **IMPORTANT**: Copy the 16-character password shown (looks like: xxxx xxxx xxxx xxxx)
   This password will only be shown once!

## Step 3: Update Your .env File

Replace the following values in your .env file:

```env
# Change from Mailtrap to Gmail
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your.email@gmail.com  # Your full Gmail address
MAIL_PASSWORD="xxxx xxxx xxxx xxxx"  # The 16-character app password (with or without spaces)
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=your.email@gmail.com  # Same as username
MAIL_FROM_NAME="BNI Eagles"
```

## Step 4: Clear Configuration Cache

After updating .env, run:
```bash
php artisan config:clear
php artisan cache:clear
```

## Step 5: Test Your Configuration

```bash
php artisan email:test-config your.email@gmail.com
```

## Troubleshooting

### "Authentication Failed" Error
- Make sure you're using the App Password, NOT your regular Gmail password
- Check that 2-Factor Authentication is enabled
- Verify the email address in MAIL_USERNAME is correct

### "Connection Timeout" Error
- Check your firewall allows outbound connections on port 587
- Try changing MAIL_PORT to 465 and MAIL_ENCRYPTION to ssl

### "Less Secure Apps" Message
- This is outdated - App Passwords are the secure method
- Never enable "Less Secure Apps" - use App Passwords instead

### Daily Sending Limits
- Gmail has a limit of 500 emails per day for regular accounts
- Google Workspace accounts can send 2,000 emails per day
- Consider SendGrid or Amazon SES for higher volumes

## Security Best Practices

1. **Never commit your .env file** to version control
2. **Use environment variables** on your production server
3. **Rotate App Passwords** periodically (every 3-6 months)
4. **Monitor your Gmail account** for unusual activity
5. **Set up SPF/DKIM** records for better deliverability (optional)

## Next Steps

Once configured and tested:
1. Update your production server's environment variables
2. Test with a small batch of emails first
3. Monitor delivery rates in Gmail's sent folder
4. Consider setting up a dedicated email for sending (like noreply@yourdomain.com)

---
For high-volume sending (>500 emails/day), consider upgrading to:
- Google Workspace (2,000 emails/day)
- SendGrid (up to 100 emails/day free, then paid plans)
- Amazon SES (62,000 emails/month free with AWS)