"""
Robust Global Singleton Browser Manager (Enhanced)

This module provides a robust singleton browser manager that prevents multiple Playwright browsers
from running simultaneously and causing TargetClosedError conflicts. Handles both sync and async API calls.
"""

import asyncio
import threading
import logging
from enum import Enum, auto
from functools import wraps
from typing import Optional, Tuple, Dict, Any, Awaitable
from playwright.async_api import async_playwright, Browser, BrowserContext, Playwright as AsyncPlaywright, Error as PlaywrightError
from playwright.sync_api import sync_playwright, Playwright as SyncPlaywright

logger = logging.getLogger(__name__)

# A simple state machine for the browser manager
class State(Enum):
    UNINITIALIZED = auto()
    INITIALIZING = auto()
    READY = auto()
    CLOSING = auto()

# A decorator to run sync functions from within an async loop
def to_thread(func):
    """Decorator to run sync functions in a separate thread."""
    @wraps(func)
    async def wrapper(*args, **kwargs):
        loop = asyncio.get_event_loop()
        return await loop.run_in_executor(None, func, *args, **kwargs)
    return wrapper

class GlobalBrowserManager:
    """
    Singleton browser manager that ensures only one Playwright browser instance is active at a time.
    Supports both async and sync operations with proper context management.
    """
    _instance = None
    _lock = threading.Lock()
    _async_lock = None
    
    def __new__(cls):
        if cls._instance is None:
            with cls._lock:
                if cls._instance is None:
                    cls._instance = super().__new__(cls)
                    cls._instance._initialized = False
        return cls._instance
    
    def __init__(self):
        if hasattr(self, '_initialized') and self._initialized:
            return
            
        self._initialized = True
        self._state = State.UNINITIALIZED
        self._browser = None
        self._playwright = None
        self._contexts = {}
        self._reference_count = 0
        self._active_operations = 0
        
        # Initialize async lock
        try:
            loop = asyncio.get_event_loop()
            self._async_lock = asyncio.Lock()
        except RuntimeError:
            # No event loop running, will create lock later
            self._async_lock = None
        
        logger.info("GlobalBrowserManager singleton instance created")
    
    async def _ensure_async_lock(self):
        """Ensure async lock is created"""
        if self._async_lock is None:
            self._async_lock = asyncio.Lock()
    
    async def get_browser(self) -> Browser:
        """Get or create the singleton browser instance"""
        await self._ensure_async_lock()
        
        async with self._async_lock:
            if self._state == State.UNINITIALIZED:
                await self._initialize_browser()
            elif self._state == State.INITIALIZING:
                # Wait for initialization to complete
                while self._state == State.INITIALIZING:
                    await asyncio.sleep(0.1)
            
            if self._state != State.READY:
                raise RuntimeError(f"Browser manager in invalid state: {self._state}")
            
            self._reference_count += 1
            self._active_operations += 1
            return self._browser
    
    async def _initialize_browser(self):
        """Initialize the browser with enhanced stealth settings"""
        try:
            self._state = State.INITIALIZING
            logger.info("Initializing singleton Playwright browser...")
            
            self._playwright = await async_playwright().start()
            
            # Enhanced browser arguments for better stealth
            browser_args = [
                '--no-sandbox',
                '--disable-setuid-sandbox',
                '--disable-dev-shm-usage',
                '--disable-accelerated-2d-canvas',
                '--no-first-run',
                '--no-zygote',
                '--disable-gpu',
                '--disable-background-timer-throttling',
                '--disable-backgrounding-occluded-windows',
                '--disable-renderer-backgrounding',
                '--disable-features=TranslateUI',
                '--disable-ipc-flooding-protection',
                '--disable-default-apps',
                '--disable-extensions',
                '--disable-plugins',
                '--disable-preconnect',
                '--disable-translate',
                '--hide-scrollbars',
                '--mute-audio',
                '--no-default-browser-check',
                '--no-pings',
                '--disable-blink-features=AutomationControlled',
                '--user-agent=Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
            ]
            
            self._browser = await self._playwright.chromium.launch(
                headless=True,
                args=browser_args
            )
            
            self._state = State.READY
            logger.info("✅ Singleton browser initialized successfully")
            
        except Exception as e:
            self._state = State.UNINITIALIZED
            logger.error(f"❌ Failed to initialize browser: {e}")
            raise
    
    async def get_browser_and_context(self, context_name: str) -> Tuple[Browser, BrowserContext]:
        """Get browser and create a new independent context"""
        await self._ensure_async_lock()
        
        browser = await self.get_browser()
        
        async with self._async_lock:
            # Create new context with stealth settings
            context = await browser.new_context(
                viewport={'width': 1920, 'height': 1080},
                user_agent='Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                extra_http_headers={
                    'Accept-Language': 'en-US,en;q=0.9,fr;q=0.8',
                    'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
                }
            )
            
            # Add stealth script
            await context.add_init_script("""
                // Remove webdriver property
                Object.defineProperty(navigator, 'webdriver', {
                    get: () => undefined,
                });
                
                // Mock plugins
                Object.defineProperty(navigator, 'plugins', {
                    get: () => [1, 2, 3, 4, 5],
                });
                
                // Mock languages
                Object.defineProperty(navigator, 'languages', {
                    get: () => ['en-US', 'en', 'fr'],
                });
                
                // Mock platform
                Object.defineProperty(navigator, 'platform', {
                    get: () => 'MacIntel',
                });
            """)
            
            self._contexts[context_name] = context
            logger.debug(f"Created new browser context: {context_name}")
            
            return browser, context
    
    def get_sync_browser_and_context(self, context_name: str) -> Tuple:
        """Synchronous wrapper for getting browser and context"""
        try:
            loop = asyncio.get_event_loop()
            if loop.is_running():
                # We're in an async context, need to use thread
                import concurrent.futures
                with concurrent.futures.ThreadPoolExecutor() as executor:
                    future = executor.submit(
                        asyncio.run, 
                        self.get_browser_and_context(context_name)
                    )
                    return future.result()
            else:
                # No running loop, can use asyncio.run
                return asyncio.run(self.get_browser_and_context(context_name))
        except Exception as e:
            logger.error(f"Error in sync browser access: {e}")
            raise
    
    async def handle_cloudflare_challenge_async(self, page) -> bool:
        """Handle Cloudflare challenges asynchronously"""
        try:
            # Get page content with timeout
            try:
                page_content = await asyncio.wait_for(page.content(), timeout=10.0)
            except asyncio.TimeoutError:
                logger.warning("Timeout getting page content for Cloudflare detection")
                return False
            
            if self.is_cloudflare_challenge_content(page_content):
                logger.info("🔒 Cloudflare challenge detected, attempting bypass...")
                
                # Wait for potential auto-redirect
                try:
                    await page.wait_for_load_state('networkidle', timeout=10000)
                    new_content = await asyncio.wait_for(page.content(), timeout=5.0)
                    if not self.is_cloudflare_challenge_content(new_content):
                        logger.info("✅ Cloudflare challenge auto-resolved")
                        return True
                except Exception as e:
                    logger.debug(f"Auto-resolve failed: {e}")
                
                # Try clicking challenge button
                try:
                    challenge_button = page.locator('input[type="button"][value*="Verify"], button:has-text("Verify"), .cf-browser-verification button')
                    if await challenge_button.count() > 0:
                        logger.info("🖱️ Clicking Cloudflare challenge button...")
                        await challenge_button.first.click()
                        await page.wait_for_load_state('networkidle', timeout=15000)
                        
                        new_content = await asyncio.wait_for(page.content(), timeout=5.0)
                        if not self.is_cloudflare_challenge_content(new_content):
                            logger.info("✅ Cloudflare challenge solved by clicking")
                            return True
                except Exception as e:
                    logger.debug(f"Button click failed: {e}")
                
                # Try refreshing
                try:
                    logger.info("🔄 Refreshing page to bypass Cloudflare...")
                    await page.reload(wait_until='networkidle', timeout=15000)
                    new_content = await asyncio.wait_for(page.content(), timeout=5.0)
                    if not self.is_cloudflare_challenge_content(new_content):
                        logger.info("✅ Cloudflare challenge bypassed by refresh")
                        return True
                except Exception as e:
                    logger.debug(f"Refresh failed: {e}")
                
                logger.warning("❌ Failed to bypass Cloudflare challenge")
                return False
            
            return True  # No challenge detected
            
        except Exception as e:
            logger.error(f"Error handling Cloudflare challenge: {e}")
            return False
    
    def handle_cloudflare_challenge_sync(self, page) -> bool:
        """Synchronous wrapper for Cloudflare challenge handling"""
        try:
            loop = asyncio.get_event_loop()
            if loop.is_running():
                # We're in an async context, need to use thread
                import concurrent.futures
                with concurrent.futures.ThreadPoolExecutor() as executor:
                    future = executor.submit(
                        asyncio.run, 
                        self.handle_cloudflare_challenge_async(page)
                    )
                    return future.result()
            else:
                # No running loop, can use asyncio.run
                return asyncio.run(self.handle_cloudflare_challenge_async(page))
        except Exception as e:
            logger.error(f"Error in sync Cloudflare handling: {e}")
            return False
    
    def is_cloudflare_challenge_content(self, content: str) -> bool:
        """Check if content indicates a Cloudflare challenge"""
        cloudflare_indicators = [
            'Checking your browser before accessing',
            'Please wait while we check your browser',
            'cf-browser-verification',
            'cf-challenge-form',
            'Just a moment',
            'DDoS protection by Cloudflare',
            'Ray ID:',
            'cloudflare.com/5xx-error-landing'
        ]
        
        content_lower = content.lower()
        return any(indicator.lower() in content_lower for indicator in cloudflare_indicators)
    
    def release_browser(self):
        """Release browser reference"""
        with self._lock:
            if self._reference_count > 0:
                self._reference_count -= 1
            if self._active_operations > 0:
                self._active_operations -= 1
            
            logger.debug(f"Browser reference released. Active: {self._reference_count}, Operations: {self._active_operations}")
    
    async def close_browser(self):
        """Close the browser and clean up resources"""
        await self._ensure_async_lock()
        
        async with self._async_lock:
            if self._state == State.READY:
                self._state = State.CLOSING
                
                try:
                    # Close all contexts
                    for context_name, context in self._contexts.items():
                        try:
                            await context.close()
                            logger.debug(f"Closed context: {context_name}")
                        except Exception as e:
                            logger.warning(f"Error closing context {context_name}: {e}")
                    
                    self._contexts.clear()
                    
                    # Close browser
                    if self._browser:
                        await self._browser.close()
                        logger.info("Browser closed")
                    
                    # Stop playwright
                    if self._playwright:
                        await self._playwright.stop()
                        logger.info("Playwright stopped")
                    
                except Exception as e:
                    logger.error(f"Error during browser cleanup: {e}")
                finally:
                    self._browser = None
                    self._playwright = None
                    self._state = State.UNINITIALIZED
                    self._reference_count = 0
                    self._active_operations = 0
    
    async def _teardown(self):
        """Internal teardown method"""
        await self.close_browser()

# Global instance
_manager_instance = None

def get_global_browser_manager() -> GlobalBrowserManager:
    """Get the global browser manager instance"""
    global _manager_instance
    if _manager_instance is None:
        _manager_instance = GlobalBrowserManager()
    return _manager_instance

# Cleanup function for atexit
def _cleanup_browser_manager():
    """Cleanup function called on exit"""
    global _manager_instance
    if _manager_instance is not None:
        try:
            asyncio.run(_manager_instance._teardown())
        except Exception as e:
            logger.error(f"Error during browser cleanup: {e}")

import atexit
atexit.register(_cleanup_browser_manager)
