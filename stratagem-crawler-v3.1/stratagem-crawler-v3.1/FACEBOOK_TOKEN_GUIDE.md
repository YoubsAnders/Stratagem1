# Facebook Access Token Setup Guide

## Issue Detected
Your current Facebook token has **expired** (expired on Monday, October 20, 2025).

Error: `Session has expired on Monday, 20-Oct-25 12:00:00 PDT`

## How to Generate a New Facebook Access Token

### Option 1: Quick Test Token (Short-lived, 1-2 hours)

1. **Go to Facebook Graph API Explorer:**
   - Visit: https://developers.facebook.com/tools/explorer/

2. **Select Your App:**
   - In the top right, click on the app dropdown
   - Select your app (or create a new one if needed)

3. **Generate Access Token:**
   - Click "Generate Access Token" button
   - Grant the required permissions:
     - `pages_read_engagement` (to read page posts)
     - `pages_show_list` (to list pages)
     - `public_profile` (basic info)
     - `pages_read_user_content` (optional, for more detailed content)

4. **Copy the Token:**
   - Copy the generated token
   - This token is **short-lived** (1-2 hours)

### Option 2: Long-Lived User Token (60 days)

1. **Get a Short-Lived Token** (from Option 1)

2. **Exchange for Long-Lived Token:**
   - Use this URL (replace values):
   ```
   https://graph.facebook.com/v18.0/oauth/access_token?
     grant_type=fb_exchange_token&
     client_id={app-id}&
     client_secret={app-secret}&
     fb_exchange_token={short-lived-token}
   ```

3. **Or use this curl command:**
   ```bash
   curl -X GET "https://graph.facebook.com/v18.0/oauth/access_token?grant_type=fb_exchange_token&client_id=YOUR_APP_ID&client_secret=YOUR_APP_SECRET&fb_exchange_token=YOUR_SHORT_LIVED_TOKEN"
   ```

### Option 3: Never-Expiring Page Token (Recommended for Production)

1. **Get a Long-Lived User Token** (from Option 2)

2. **Get Your Facebook Pages:**
   ```bash
   curl -X GET "https://graph.facebook.com/v18.0/me/accounts?access_token=YOUR_LONG_LIVED_USER_TOKEN"
   ```

3. **Use the Page Access Token:**
   - From the response, get the `access_token` for your page
   - This token **never expires** as long as:
     - Your app remains active
     - The page admin doesn't revoke permissions
     - You don't change app settings

4. **Verify the Token:**
   ```bash
   curl -X GET "https://graph.facebook.com/v18.0/debug_token?input_token=YOUR_PAGE_TOKEN&access_token=YOUR_APP_TOKEN"
   ```

## Required Permissions

For the StratagemAI crawler, you need these permissions:

### Basic (Required):
- `public_profile` - Basic profile information
- `pages_show_list` - List pages you manage

### For Reading Content (Recommended):
- `pages_read_engagement` - Read page posts and engagement metrics
- `pages_read_user_content` - Read user-generated content on pages

### For Searching (Optional):
- `pages_manage_metadata` - Access to page metadata
- `read_insights` - Read page insights/analytics

## Quick Setup Script

Run this after getting a new token:

```bash
# Test your new token
python3 test_facebook_auto.py
```

## Update Config File

Once you have a new token, update `config.yaml`:

```yaml
social_media_apis:
  twitter_bearer_token: "your_twitter_token"
  linkedin_access_token: "your_linkedin_access_token_here"
  facebook_access_token: "YOUR_NEW_FACEBOOK_TOKEN_HERE"  # ← Update this
  instagram_access_token: "your_instagram_access_token_here"
```

## Testing After Update

1. **Test the token:**
   ```bash
   python3 test_facebook_auto.py
   ```

2. **Test crawling with a competitor:**
   ```bash
   python3 main.py --mode=competitors --limit=1
   ```

3. **Test full crawl:**
   ```bash
   python3 main.py --mode=both --limit=5
   ```

## Common Issues

### Issue: "Invalid OAuth access token"
**Solution:** Token is malformed. Copy it again carefully, ensuring no extra spaces.

### Issue: "Session has expired"
**Solution:** Token has expired. Generate a new one using the steps above.

### Issue: "Insufficient permissions"
**Solution:** When generating the token, make sure to select all required permissions.

### Issue: "App not approved"
**Solution:** For production, your Facebook app needs to be reviewed and approved. For development/testing, make sure you're an admin/developer of the app.

## Resources

- [Facebook Access Token Documentation](https://developers.facebook.com/docs/facebook-login/guides/access-tokens)
- [Graph API Explorer](https://developers.facebook.com/tools/explorer/)
- [Graph API Reference](https://developers.facebook.com/docs/graph-api)
- [Access Token Debugger](https://developers.facebook.com/tools/debug/accesstoken/)

## Need Help?

1. Check token at: https://developers.facebook.com/tools/debug/accesstoken/
2. Review app settings at: https://developers.facebook.com/apps/
3. Check API errors at: https://developers.facebook.com/tools/debug/

---

**Last Updated:** October 21, 2025
**Token Status:** ❌ Expired (Needs renewal)

