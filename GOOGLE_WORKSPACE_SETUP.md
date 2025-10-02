# Google Workspace Email Setup for BNI Eagles

## Advantages of Google Workspace for Email Sending

✅ **Higher sending limits**: 2,000 emails/day (vs 500 for regular Gmail)
✅ **Custom domain**: Use your own domain (e.g., noreply@bnieagles.com)
✅ **Better deliverability**: Professional domain improves inbox placement
✅ **Multiple sender addresses**: Can create aliases like info@, support@, etc.
✅ **Admin console**: Better monitoring and management

## Step 1: Enable 2-Step Verification

1. Sign in to your Google Workspace account
2. Go to: https://myaccount.google.com/security
3. Enable "2-Step Verification" if not already enabled
4. This is required for App Passwords

## Step 2: Generate App-Specific Password

1. Go to: **https://myaccount.google.com/apppasswords**
2. You may need to verify your password
3. For "Select app", choose **"Mail"**
4. For "Select device", choose **"Other (Custom name)"**
5. Enter: **"BNI Eagles Email System"**
6. Click **"Generate"**
7. **COPY THE 16-CHARACTER PASSWORD** (format: xxxx xxxx xxxx xxxx)
   ⚠️ This password is shown only once!

## Step 3: Configure Your .env File

Update your .env file with these settings:

```env
# Google Workspace Configuration
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=noreply@yourdomain.com    # Your Workspace email
MAIL_PASSWORD="xxxx xxxx xxxx xxxx"      # The 16-character app password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@yourdomain.com # Same as username
MAIL_FROM_NAME="BNI Eagles"

# Optional: Improve deliverability
MAIL_EHLO_DOMAIN=yourdomain.com          # Your actual domain
```

### Example for BNI Eagles domain:
```env
MAIL_USERNAME=noreply@bnieagles.com
MAIL_PASSWORD="abcd efgh ijkl mnop"
MAIL_FROM_ADDRESS=noreply@bnieagles.com
MAIL_FROM_NAME="BNI Eagles"
MAIL_EHLO_DOMAIN=bnieagles.com
```

## Step 4: Clear Cache and Test

```bash
# Clear Laravel's configuration cache
php artisan config:clear
php artisan cache:clear

# Test the email configuration
php artisan email:test-config your.test@email.com
```

## Step 5: (Optional) Create Email Aliases

In Google Workspace Admin:
1. Go to: https://admin.google.com
2. Navigate to: Users → Select your user
3. Click on "User information" → "Email aliases"
4. Add aliases like:
   - info@yourdomain.com
   - support@yourdomain.com
   - notifications@yourdomain.com

These can all use the same App Password!

## Advanced Configuration

### SPF Record (Add to your DNS):
```
v=spf1 include:_spf.google.com ~all
```

### DKIM Setup:
1. In Google Admin Console → Apps → Google Workspace → Gmail
2. Click "Authenticate email"
3. Generate DKIM key
4. Add to your DNS records

### DMARC Record (Add to your DNS):
```
v=DMARC1; p=quarantine; rua=mailto:admin@yourdomain.com
```

## Sending Limits & Best Practices

### Google Workspace Limits:
- **Daily limit**: 2,000 messages per day
- **Recipients per message**: 2,000 (500 external)
- **Recipients per day**: 10,000
- **Rate limit**: ~20 emails per second

### Best Practices:
1. **Warm up your domain**: Start with 50-100 emails/day, increase gradually
2. **Use consistent "From" address**: Don't change sender frequently
3. **Monitor bounce rates**: Keep under 5%
4. **Include unsubscribe links**: Required by law in many countries
5. **Avoid spam triggers**: Don't use ALL CAPS, excessive punctuation!!!
6. **Send during business hours**: Better engagement rates

## Troubleshooting

### "Authentication failed"
- Verify you're using the App Password, not your regular password
- Check that the email address is correct
- Ensure 2-Step Verification is enabled

### "Daily limit exceeded"
- You've hit the 2,000 email/day limit
- Wait until the next day (resets at midnight Pacific Time)
- Consider batch sending or using a service like SendGrid for higher volumes

### "Message blocked"
- Check spam score at: https://www.mail-tester.com/
- Ensure SPF/DKIM records are configured
- Avoid spam trigger words

### "Connection timeout"
- Try port 465 with MAIL_ENCRYPTION=ssl
- Check firewall settings for outbound SMTP

## Monitoring & Logs

### Check email logs in Google Workspace:
1. Admin Console → Reports → Email Log Search
2. Filter by date, sender, status
3. View delivery status and any errors

### Laravel logs:
```bash
# View Laravel mail logs
tail -f storage/logs/laravel.log

# Check queue jobs
php artisan queue:failed
```

## Migration from Mailtrap

When ready to switch from development (Mailtrap) to production (Google Workspace):

1. **Test with a small batch first**
   ```php
   // Send to your own email first
   Mail::raw('Test from production', function($message) {
       $message->to('your-email@domain.com')
               ->subject('Production Test');
   });
   ```

2. **Gradually increase volume**
   - Day 1-3: 50 emails
   - Day 4-7: 200 emails
   - Week 2: 500 emails
   - Week 3+: Full volume (up to 2,000/day)

3. **Monitor deliverability**
   - Check Google Workspace email logs
   - Monitor bounce rates
   - Track open rates if possible

## Security Recommendations

⚠️ **NEVER**:
- Commit .env files to version control
- Share App Passwords
- Use regular passwords instead of App Passwords
- Enable "Less Secure Apps" (deprecated and insecure)

✅ **ALWAYS**:
- Use environment variables on production servers
- Rotate App Passwords every 3-6 months
- Monitor for suspicious activity
- Keep audit logs of email sending

## Support Resources

- Google Workspace Admin Help: https://support.google.com/a
- Laravel Mail Docs: https://laravel.com/docs/mail
- Email Testing: https://www.mail-tester.com/
- SPF/DKIM Validator: https://mxtoolbox.com/

---

**Ready to proceed?** Follow steps 1-4 above, and your BNI Eagles system will be sending emails through Google Workspace!