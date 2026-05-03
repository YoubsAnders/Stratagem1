# Facebook Crawler - Quick Start Guide 🚀

## ✅ What's Ready

Both social media crawlers now have **real Facebook API integration**:
- ✅ `CompetitorSocialMediaCrawler` - Monitors competitor pages
- ✅ `SocialMediaCrawler` - Searches Facebook for keywords
- ✅ Real posts, real engagement metrics, real-time data

## ❌ Current Issue

Your Facebook token **expired on October 20, 2025**.

## 🔧 Fix in 3 Steps

### Step 1: Get New Token (Choose One)

**A) Quick Test Token (1-2 hours)**
```
1. Visit: https://developers.facebook.com/tools/explorer/
2. Click "Generate Access Token"
3. Grant: pages_read_engagement, pages_show_list, public_profile
4. Copy token
```

**B) Long-Lived Token (60 days) - RECOMMENDED**
```bash
python3 facebook_token_helper.py
# Choose option 1 or 4
```

**C) Never-Expiring Page Token (Best)**
```bash
python3 facebook_token_helper.py
# Choose option 4 (Full Setup)
# Use the PAGE token
```

### Step 2: Update Config

Edit `config.yaml` line 198:
```yaml
facebook_access_token: "PASTE_YOUR_NEW_TOKEN_HERE"
```

### Step 3: Test

```bash
# Verify token works
python3 test_facebook_auto.py

# Test crawling
python3 main.py --mode=competitors --limit=1
```

## 📚 Available Tools

| Tool | Purpose | Command |
|------|---------|---------|
| **Token Tester** | Validate token | `python3 test_facebook_auto.py` |
| **Token Helper** | Get/exchange tokens | `python3 facebook_token_helper.py` |
| **Test Crawl** | Test crawling | `python3 main.py --mode=both --limit=1` |

## 🎯 What It Does

### For Keywords:
```
"artificial intelligence" → Searches Facebook pages → Fetches posts → Saves results
```

### For Competitors:
```
Competitor with FB handle → Fetches page posts → Gets engagement → Saves results
```

### Data Captured:
- Post content/message
- Created date
- Likes, comments, shares
- Post URL
- Images (if any)

## 🆘 Common Issues

| Problem | Solution |
|---------|----------|
| Token expired | Run `python3 facebook_token_helper.py` |
| Permission denied | Need `pages_read_engagement` permission |
| No results | Page might be private or name mismatch |
| Invalid token | Check for spaces, copy full token |

## 📖 Documentation

- **Complete Guide**: `FACEBOOK_SETUP_SUMMARY.md`
- **Token Guide**: `FACEBOOK_TOKEN_GUIDE.md`
- **API Details**: `FACEBOOK_API_IMPLEMENTATION.md`

## ⚡ Quick Commands

```bash
# Get token and test
python3 facebook_token_helper.py
# Update config.yaml with new token
python3 test_facebook_auto.py
python3 main.py --mode=both --limit=5

# Monitor logs
tail -f logs/crawler.log

# Verbose mode
python3 main.py --verbose --mode=competitors --limit=1
```

## 🎉 You're Almost There!

Just get a new token and you're ready to crawl Facebook! 🚀

---
**Need Help?** Check `FACEBOOK_SETUP_SUMMARY.md` for detailed instructions.

