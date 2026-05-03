# Facebook Crawler Setup - Complete Guide

## Current Status ✅

Your Facebook crawler is now **fully configured and ready to use** - you just need a valid access token!

### What We've Done:
1. ✅ Verified your token configuration in `config.yaml`
2. ✅ Created comprehensive token testing tools
3. ✅ Implemented **real Facebook Graph API integration** (not mock data!)
4. ✅ Added helper tools for token management

### Current Issue:
❌ Your Facebook token has **expired** (expired on Monday, October 20, 2025)

## Quick Start - 3 Steps to Get Running

### Step 1: Get a New Facebook Token

**Option A: Quick Test (1-2 hours)**
1. Go to: https://developers.facebook.com/tools/explorer/
2. Select your app (or create one)
3. Click "Generate Access Token"
4. Grant permissions: `pages_read_engagement`, `pages_show_list`, `public_profile`
5. Copy the token

**Option B: Long-Lived Token (60 days) - RECOMMENDED**
```bash
# Use our helper tool (interactive mode)
python3 facebook_token_helper.py

# Or command line:
python3 facebook_token_helper.py exchange <app_id> <app_secret> <short_token>
```

**Option C: Never-Expiring Page Token (Best for Production)**
```bash
# Get page tokens (interactive)
python3 facebook_token_helper.py

# Or full setup wizard
python3 facebook_token_helper.py
# Then choose option 4 for full setup
```

### Step 2: Update Your Config

Edit `/Users/mbutuhescarter/Code/projects/StratagemAI/stratagem-crawler-v3.1/config.yaml`:

```yaml
social_media_apis:
  facebook_access_token: "YOUR_NEW_TOKEN_HERE"  # ← Paste your new token here
```

### Step 3: Test Everything

```bash
# Test the token
python3 test_facebook_auto.py

# Test crawling
python3 main.py --mode=competitors --limit=1
```

## Testing Tools Available

### 1. Automated Token Test
```bash
python3 test_facebook_auto.py
```
- ✅ Validates token
- ✅ Checks permissions
- ✅ Tests search functionality
- ✅ Shows expiration date

### 2. Interactive Token Test
```bash
python3 test_facebook_token.py
```
- Allows custom searches
- Tests specific pages
- Fetches posts from pages

### 3. Token Helper
```bash
python3 facebook_token_helper.py
```
- Exchanges short-lived for long-lived tokens
- Gets never-expiring page tokens
- Debugs existing tokens

## Real Facebook API Features Implemented

The crawler now has **full Facebook Graph API integration**:

### For Competitor Pages:
- ✅ Search for pages by company name
- ✅ Fetch recent posts from pages
- ✅ Get engagement metrics (likes, comments, shares)
- ✅ Extract post content and metadata
- ✅ Handle rate limiting automatically
- ✅ Proper error handling with clear messages

### Data Captured:
- Post text/message
- Created date/time
- Permalink URL
- Images (if available)
- Likes count
- Comments count
- Shares count

## How to Use with Competitors

### Via Laravel (Recommended):
1. Add competitors in your Laravel app
2. Add Facebook handles to competitors:
   ```
   https://facebook.com/CompanyPage
   ```
3. Run the crawler:
   ```bash
   python3 main.py --mode=competitors
   ```

### Direct Test:
```python
# The crawler will automatically:
# 1. Search for the competitor's Facebook page
# 2. Fetch recent posts
# 3. Extract and analyze content
# 4. Save to Laravel API
```

## Example Crawl Commands

### Test with one competitor:
```bash
python3 main.py --mode=competitors --limit=1 --verbose
```

### Full competitor scan:
```bash
python3 main.py --mode=competitors
```

### Mixed crawl (keywords + competitors):
```bash
python3 main.py --mode=both --limit=10
```

### Dry run (see what would be processed):
```bash
python3 main.py --dry-run --mode=competitors
```

## Troubleshooting

### Token Expired
**Error:** `Session has expired`
**Solution:**
```bash
# Generate new token and update config.yaml
python3 facebook_token_helper.py
```

### Invalid Token
**Error:** `Invalid OAuth access token`
**Solution:**
1. Check for extra spaces in config.yaml
2. Ensure token is copied completely
3. Generate a fresh token

### Permission Denied
**Error:** `Permission denied for Facebook page`
**Solution:**
- Token needs `pages_read_engagement` permission
- Regenerate token with correct permissions:
  https://developers.facebook.com/tools/explorer/

### No Pages Found
**Issue:** Search returns no results
**Possible Causes:**
1. Page name doesn't match search query
2. Page is private/restricted
3. Use the exact Facebook page ID instead

**Solution:**
```bash
# Find the page ID manually:
# 1. Go to facebook.com/CompanyPage
# 2. Use ID from URL or About section
# 3. Update competitor's Facebook handle with the ID
```

## API Rate Limits

Facebook Graph API limits (with user token):
- **200 calls per hour** per user
- **App-level limits** vary by app

The crawler automatically:
- ✅ Implements rate limiting
- ✅ Handles errors gracefully
- ✅ Retries on temporary failures
- ✅ Skips on permanent failures

## Token Types Comparison

| Type | Duration | Best For | How to Get |
|------|----------|----------|------------|
| **Short-lived** | 1-2 hours | Quick testing | Graph API Explorer |
| **Long-lived** | 60 days | Development | Exchange short token |
| **Page token** | Never expires* | Production | Get from user token |

\* Page tokens don't expire unless app settings change or permissions are revoked

## Next Steps

1. **Get a new token** using one of the methods above
2. **Update config.yaml** with the new token
3. **Run test:** `python3 test_facebook_auto.py`
4. **Test crawling:** `python3 main.py --mode=competitors --limit=1`
5. **Monitor logs** in `logs/crawler.log`

## Resources

- **Graph API Explorer:** https://developers.facebook.com/tools/explorer/
- **Access Token Debugger:** https://developers.facebook.com/tools/debug/accesstoken/
- **Graph API Docs:** https://developers.facebook.com/docs/graph-api
- **Your Apps:** https://developers.facebook.com/apps/

## Files Created/Modified

### New Files:
- ✅ `test_facebook_auto.py` - Automated token tester
- ✅ `test_facebook_token.py` - Interactive token tester
- ✅ `facebook_token_helper.py` - Token management tool
- ✅ `FACEBOOK_TOKEN_GUIDE.md` - Detailed token guide
- ✅ `FACEBOOK_SETUP_SUMMARY.md` - This file

### Modified Files:
- ✅ `crawlers/competitor_social_media_crawler.py` - Added real Facebook API integration

## Support

If you need help:
1. Check logs: `tail -f logs/crawler.log`
2. Run verbose mode: `python3 main.py --verbose`
3. Test token: `python3 test_facebook_auto.py`
4. Debug token: `python3 facebook_token_helper.py` (option 3)

---

**Ready to Go!** 🚀

Just get a new token, update the config, and you're ready to crawl Facebook!

```bash
# Quick start:
python3 facebook_token_helper.py  # Get token
# Update config.yaml with new token
python3 test_facebook_auto.py     # Verify it works
python3 main.py --mode=competitors --limit=1  # Test crawl!
```

---
**Last Updated:** October 21, 2025

