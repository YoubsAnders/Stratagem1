"""
Sophisticated Stealth Playwright Crawler for TargetedCrawler
Military-grade anti-bot evasion with advanced human behavior simulation
"""

import asyncio
import random
import time
import json
from typing import Dict, List, Optional, Tuple, Any
from urllib.parse import urlparse, urljoin
from datetime import datetime
import logging
from bs4 import BeautifulSoup
import trafilatura

from playwright.async_api import async_playwright, Browser, BrowserContext, Page, TimeoutError as PlaywrightTimeoutError
from utils.anti_ban import AntiBanManager
from core.models import TargetedCrawlResult
from utils.date_extractor import PublishedDateExtractor

logger = logging.getLogger(__name__)


class StealthPlaywrightCrawler:
    """Sophisticated stealth Playwright crawler with advanced human behavior simulation"""
    
    def __init__(self, config, anti_ban_manager: AntiBanManager):
        self.config = config
        self.anti_ban_manager = anti_ban_manager
        self.playwright = None
        
        # Initialize sophisticated date extractor
        self.date_extractor = PublishedDateExtractor()
        self.browser: Optional[Browser] = None
        self.context: Optional[BrowserContext] = None
        
        # Advanced stealth configuration
        self.stealth_config = {
            'max_retries': 5,
            'retry_delays': [3, 6, 12, 24, 48],  # Progressive delays
            'page_timeout': 60000,  # 60 seconds
            'navigation_timeout': 45000,  # 45 seconds
            'human_behavior': {
                'scroll_delay_min': 0.5,
                'scroll_delay_max': 2.5,
                'mouse_move_delay_min': 0.1,
                'mouse_move_delay_max': 0.5,
                'typing_delay_min': 0.05,
                'typing_delay_max': 0.15,
                'page_read_min': 2.0,
                'page_read_max': 8.0,
                'click_delay_min': 0.3,
                'click_delay_max': 1.2
            },
            'viewport_sizes': [
                {'width': 1920, 'height': 1080},
                {'width': 1366, 'height': 768},
                {'width': 1536, 'height': 864},
                {'width': 1440, 'height': 900},
                {'width': 1280, 'height': 720}
            ],
            'bot_detection_selectors': [
                '[data-testid="captcha"]',
                '.captcha',
                '#captcha',
                '.cloudflare-challenge',
                '.cf-challenge',
                '[data-cf-challenge]',
                '.bot-detection',
                '.access-denied'
            ]
        }
        
        # Initialize advanced stealth features
        self.challenge_history = {}  # Track challenge types per domain
        self.success_patterns = {}   # Track successful bypass patterns
        self.fingerprint_rotation_count = 0
        self.human_behavior_patterns = self._init_behavior_patterns()
        
        logger.info("🎭 StealthPlaywrightCrawler initialized with AI-powered military-grade stealth")
    
    async def __aenter__(self):
        """Initialize Playwright - lightweight initialization"""
        # Don't initialize browser here, do it per request to avoid conflicts
        logger.info("🎭 StealthPlaywrightCrawler context manager ready")
        return self
    
    async def __aexit__(self, exc_type, exc_val, exc_tb):
        """Clean shutdown of Playwright"""
        await self._cleanup()
    
    async def _cleanup(self):
        """Clean up Playwright resources"""
        try:
            if self.context:
                await self.context.close()
                self.context = None
            
            if self.browser:
                await self.browser.close()
                self.browser = None
            
            if self.playwright:
                await self.playwright.stop()
                self.playwright = None
                
        except Exception as e:
            logger.debug(f"Cleanup warning: {e}")
    
    def _init_behavior_patterns(self) -> Dict[str, Any]:
        """Initialize realistic human behavior patterns"""
        return {
            'reading_patterns': [
                {'name': 'scanner', 'scroll_speed': 'fast', 'pause_frequency': 'low', 'attention_span': 3},
                {'name': 'reader', 'scroll_speed': 'medium', 'pause_frequency': 'medium', 'attention_span': 8},
                {'name': 'studier', 'scroll_speed': 'slow', 'pause_frequency': 'high', 'attention_span': 15},
            ],
            'mouse_patterns': [
                {'name': 'direct', 'path': 'straight', 'speed': 'fast', 'precision': 'high'},
                {'name': 'cautious', 'path': 'curved', 'speed': 'medium', 'precision': 'medium'},
                {'name': 'exploratory', 'path': 'wandering', 'speed': 'variable', 'precision': 'low'},
            ],
            'interaction_patterns': [
                {'name': 'focused', 'clicks_per_page': 1, 'scroll_before_click': True, 'hover_time': 0.5},
                {'name': 'browsing', 'clicks_per_page': 2, 'scroll_before_click': True, 'hover_time': 1.2},
                {'name': 'searching', 'clicks_per_page': 3, 'scroll_before_click': False, 'hover_time': 0.3},
            ],
            'challenge_strategies': [
                {'name': 'patient', 'wait_multiplier': 1.5, 'retry_aggressive': False},
                {'name': 'persistent', 'wait_multiplier': 1.0, 'retry_aggressive': True},
                {'name': 'adaptive', 'wait_multiplier': 'dynamic', 'retry_aggressive': 'context'},
            ]
        }
    
    async def _intelligent_challenge_detector(self, page: Page, url: str) -> Dict[str, Any]:
        """Advanced AI-powered challenge detection and classification"""
        try:
            content = await page.content()
            title = await page.title()
            current_url = page.url
            
            challenge_info = {
                'detected': False,
                'type': None,
                'confidence': 0.0,
                'indicators': [],
                'recommended_strategy': None
            }
            
            # Cloudflare Detection (Enhanced)
            cloudflare_indicators = [
                'attention required!',
                'cloudflare',
                'cf-challenge',
                'ray id',
                'please enable cookies',
                'checking your browser',
                'ddos protection by cloudflare'
            ]
            
            cf_score = 0
            for indicator in cloudflare_indicators:
                if indicator in content.lower() or indicator in title.lower():
                    cf_score += 1
                    challenge_info['indicators'].append(f"cloudflare:{indicator}")
            
            if cf_score >= 2:
                challenge_info.update({
                    'detected': True,
                    'type': 'cloudflare',
                    'confidence': min(cf_score / len(cloudflare_indicators), 1.0),
                    'recommended_strategy': 'cloudflare_solver'
                })
                return challenge_info
            
            # reCAPTCHA Detection
            recaptcha_selectors = ['.g-recaptcha', '#recaptcha', '[data-recaptcha]', '.recaptcha-checkbox']
            recaptcha_found = False
            for selector in recaptcha_selectors:
                if await page.query_selector(selector):
                    recaptcha_found = True
                    challenge_info['indicators'].append(f"recaptcha:{selector}")
                    break
            
            if recaptcha_found or 'recaptcha' in content.lower():
                challenge_info.update({
                    'detected': True,
                    'type': 'recaptcha',
                    'confidence': 0.9,
                    'recommended_strategy': 'recaptcha_solver'
                })
                return challenge_info
            
            # hCaptcha Detection
            hcaptcha_selectors = ['.h-captcha', '[data-hcaptcha-widget-id]', '.hcaptcha-box']
            hcaptcha_found = False
            for selector in hcaptcha_selectors:
                if await page.query_selector(selector):
                    hcaptcha_found = True
                    challenge_info['indicators'].append(f"hcaptcha:{selector}")
                    break
            
            if hcaptcha_found or 'hcaptcha' in content.lower():
                challenge_info.update({
                    'detected': True,
                    'type': 'hcaptcha',
                    'confidence': 0.9,
                    'recommended_strategy': 'hcaptcha_solver'
                })
                return challenge_info
            
            # Generic Bot Detection
            bot_keywords = [
                'access denied', 'blocked', 'suspicious activity',
                'verify you are human', 'robot', 'automated',
                'rate limit', 'too many requests'
            ]
            
            bot_score = 0
            for keyword in bot_keywords:
                if keyword in content.lower():
                    bot_score += 1
                    challenge_info['indicators'].append(f"generic:{keyword}")
            
            if bot_score >= 2:
                challenge_info.update({
                    'detected': True,
                    'type': 'generic_bot_detection',
                    'confidence': min(bot_score / len(bot_keywords), 1.0),
                    'recommended_strategy': 'generic_bypass'
                })
                return challenge_info
            
            # Advanced Behavioral Detection
            if current_url != url and 'verify' in current_url.lower():
                challenge_info.update({
                    'detected': True,
                    'type': 'redirect_challenge',
                    'confidence': 0.8,
                    'recommended_strategy': 'redirect_handler'
                })
                return challenge_info
            
            return challenge_info
            
        except Exception as e:
            logger.debug(f"Challenge detection error: {e}")
            return {'detected': False, 'type': None, 'confidence': 0.0, 'indicators': [], 'recommended_strategy': None}
    
    async def _adaptive_challenge_solver(self, page: Page, challenge_info: Dict[str, Any], domain: str) -> bool:
        """Adaptive challenge solver that learns from previous attempts"""
        try:
            challenge_type = challenge_info['type']
            strategy = challenge_info['recommended_strategy']
            
            # Check if we've successfully solved this type for this domain before
            domain_key = urlparse(domain).netloc
            if domain_key in self.success_patterns:
                if challenge_type in self.success_patterns[domain_key]:
                    logger.info(f"🧠 Using learned successful pattern for {challenge_type} on {domain_key}")
                    successful_method = self.success_patterns[domain_key][challenge_type]
                    return await self._execute_challenge_method(page, successful_method, challenge_info)
            
            # Try different solving methods based on challenge type
            if strategy == 'cloudflare_solver':
                return await self._solve_cloudflare_advanced(page, challenge_info)
            elif strategy == 'recaptcha_solver':
                return await self._solve_recaptcha_advanced(page, challenge_info)
            elif strategy == 'hcaptcha_solver':
                return await self._solve_hcaptcha_advanced(page, challenge_info)
            elif strategy == 'generic_bypass':
                return await self._solve_generic_challenge(page, challenge_info)
            elif strategy == 'redirect_handler':
                return await self._handle_redirect_challenge(page, challenge_info)
            
            return False
            
        except Exception as e:
            logger.error(f"❌ Adaptive challenge solver error: {e}")
            return False
    
    async def _solve_cloudflare_advanced(self, page: Page, challenge_info: Dict[str, Any]) -> bool:
        """Advanced Cloudflare challenge solver with multiple strategies"""
        try:
            logger.info("🛡️ Deploying advanced Cloudflare solver")
            
            # Strategy 1: Patient waiting (most effective)
            logger.info("⏳ Strategy 1: Patient automatic resolution")
            for wait_time in [5, 10, 15, 20]:
                await asyncio.sleep(wait_time)
                content = await page.content()
                if "attention required!" not in content.lower():
                    logger.info("✅ Cloudflare challenge auto-resolved via patient waiting")
                    return True
            
            # Strategy 2: Human-like interaction simulation
            logger.info("🎯 Strategy 2: Human interaction simulation")
            try:
                # Simulate realistic mouse movement
                await page.mouse.move(random.randint(100, 800), random.randint(100, 600))
                await asyncio.sleep(random.uniform(0.5, 1.5))
                
                # Look for and click verification elements
                verification_selectors = [
                    'input[type="checkbox"]',
                    '.cf-turnstile',
                    '[data-cf-challenge]',
                    'button[type="submit"]'
                ]
                
                for selector in verification_selectors:
                    element = await page.query_selector(selector)
                    if element:
                        await self._human_like_click(page, element)
                        await asyncio.sleep(random.uniform(2, 5))
                        
                        # Check if challenge resolved
                        content = await page.content()
                        if "attention required!" not in content.lower():
                            logger.info("✅ Cloudflare challenge resolved via interaction")
                            return True
                            
            except Exception as e:
                logger.debug(f"Interaction strategy failed: {e}")
            
            # Strategy 3: JavaScript execution
            logger.info("🔧 Strategy 3: JavaScript challenge execution")
            try:
                await page.evaluate("""
                    // Simulate browser environment signals
                    Object.defineProperty(navigator, 'webdriver', { get: () => undefined });
                    Object.defineProperty(navigator, 'plugins', { get: () => [1, 2, 3, 4, 5] });
                    Object.defineProperty(navigator, 'languages', { get: () => ['en-US', 'en'] });
                    
                    // Trigger any pending challenges
                    if (window.turnstile && window.turnstile.render) {
                        window.turnstile.render();
                    }
                    if (window.cf && window.cf.challenge) {
                        window.cf.challenge.execute();
                    }
                """)
                
                await asyncio.sleep(8)
                content = await page.content()
                if "attention required!" not in content.lower():
                    logger.info("✅ Cloudflare challenge resolved via JavaScript")
                    return True
                    
            except Exception as e:
                logger.debug(f"JavaScript strategy failed: {e}")
            
            # Strategy 4: Page refresh with headers
            logger.info("🔄 Strategy 4: Strategic page refresh")
            try:
                await page.reload(wait_until='domcontentloaded')
                await asyncio.sleep(random.uniform(3, 8))
                
                content = await page.content()
                if "attention required!" not in content.lower():
                    logger.info("✅ Cloudflare challenge resolved via refresh")
                    return True
                    
            except Exception as e:
                logger.debug(f"Refresh strategy failed: {e}")
            
            logger.warning("⚠️ All Cloudflare solving strategies failed")
            return False
            
        except Exception as e:
            logger.error(f"❌ Advanced Cloudflare solver error: {e}")
            return False
    
    async def _solve_recaptcha_advanced(self, page: Page, challenge_info: Dict[str, Any]) -> bool:
        """Advanced reCAPTCHA solver"""
        try:
            logger.info("🤖 Attempting reCAPTCHA challenge resolution")
            
            # Look for reCAPTCHA checkbox
            checkbox_selectors = [
                '.recaptcha-checkbox-border',
                '.recaptcha-checkbox',
                '#recaptcha-anchor',
                '.g-recaptcha iframe'
            ]
            
            for selector in checkbox_selectors:
                element = await page.query_selector(selector)
                if element:
                    logger.info(f"🎯 Found reCAPTCHA element: {selector}")
                    
                    # Human-like interaction with checkbox
                    await self._human_like_click(page, element)
                    await asyncio.sleep(random.uniform(2, 4))
                    
                    # Wait for potential image challenges (we can't solve these automatically)
                    # In a production environment, you might integrate with a CAPTCHA solving service
                    await asyncio.sleep(random.uniform(3, 8))
                    
                    # Check if simple checkbox was sufficient
                    recaptcha_elements = await page.query_selector_all('.g-recaptcha')
                    if not recaptcha_elements:
                        logger.info("✅ reCAPTCHA challenge resolved")
                        return True
                    break
            
            logger.warning("⚠️ reCAPTCHA requires human intervention or external service")
            return False
            
        except Exception as e:
            logger.error(f"❌ reCAPTCHA solver error: {e}")
            return False
    
    async def _solve_hcaptcha_advanced(self, page: Page, challenge_info: Dict[str, Any]) -> bool:
        """Advanced hCaptcha solver"""
        try:
            logger.info("🔧 Attempting hCaptcha challenge resolution")
            
            # Similar approach to reCAPTCHA but for hCaptcha
            checkbox_selectors = [
                '.hcaptcha-box',
                '.h-captcha iframe',
                '[data-hcaptcha-widget-id]'
            ]
            
            for selector in checkbox_selectors:
                element = await page.query_selector(selector)
                if element:
                    await self._human_like_click(page, element)
                    await asyncio.sleep(random.uniform(3, 6))
                    
                    # Check if resolved
                    hcaptcha_elements = await page.query_selector_all('.h-captcha')
                    if not hcaptcha_elements:
                        logger.info("✅ hCaptcha challenge resolved")
                        return True
                    break
            
            logger.warning("⚠️ hCaptcha requires human intervention or external service")
            return False
            
        except Exception as e:
            logger.error(f"❌ hCaptcha solver error: {e}")
            return False
    
    async def _solve_generic_challenge(self, page: Page, challenge_info: Dict[str, Any]) -> bool:
        """Generic challenge solver for unknown protection systems"""
        try:
            logger.info("🔍 Attempting generic challenge resolution")
            
            # Try common interactive elements
            interactive_selectors = [
                'button[type="submit"]',
                'input[type="submit"]',
                'button:contains("Continue")',
                'button:contains("Verify")',
                'button:contains("Proceed")',
                'a[href*="continue"]',
                '.continue-button',
                '.verify-button'
            ]
            
            for selector in interactive_selectors:
                try:
                    element = await page.query_selector(selector)
                    if element:
                        await self._human_like_click(page, element)
                        await asyncio.sleep(random.uniform(2, 5))
                        
                        # Check if page changed
                        new_content = await page.content()
                        if not any(keyword in new_content.lower() for keyword in challenge_info['indicators']):
                            logger.info("✅ Generic challenge resolved")
                            return True
                except:
                    continue
            
            logger.warning("⚠️ Generic challenge resolution failed")
            return False
            
        except Exception as e:
            logger.error(f"❌ Generic challenge solver error: {e}")
            return False
    
    async def _handle_redirect_challenge(self, page: Page, challenge_info: Dict[str, Any]) -> bool:
        """Handle redirect-based challenges"""
        try:
            logger.info("🔄 Handling redirect challenge")
            
            # Wait for redirect to complete
            await page.wait_for_load_state('networkidle', timeout=10000)
            await asyncio.sleep(random.uniform(2, 5))
            
            # Check if we're back to the original content
            current_url = page.url
            if 'verify' not in current_url.lower():
                logger.info("✅ Redirect challenge resolved")
                return True
            
            return False
            
        except Exception as e:
            logger.error(f"❌ Redirect challenge handler error: {e}")
            return False
    
    async def _human_like_click(self, page: Page, element) -> None:
        """Perform human-like click with realistic timing and movement"""
        try:
            # Get element position
            box = await element.bounding_box()
            if box:
                # Calculate click position with slight randomization
                x = box['x'] + box['width'] / 2 + random.uniform(-5, 5)
                y = box['y'] + box['height'] / 2 + random.uniform(-5, 5)
                
                # Move mouse to element with human-like curve
                await page.mouse.move(x - 50, y - 50)
                await asyncio.sleep(random.uniform(0.1, 0.3))
                await page.mouse.move(x, y)
                await asyncio.sleep(random.uniform(0.1, 0.5))
                
                # Click with realistic timing
                await page.mouse.click(x, y)
                await asyncio.sleep(random.uniform(0.1, 0.3))
                
        except Exception as e:
            logger.debug(f"Human-like click error: {e}")
            # Fallback to element click
            await element.click()
    
    async def _execute_challenge_method(self, page: Page, method: str, challenge_info: Dict[str, Any]) -> bool:
        """Execute a previously successful challenge method"""
        try:
            if method == 'patient_wait':
                return await self._solve_cloudflare_advanced(page, challenge_info)
            elif method == 'interaction':
                return await self._solve_recaptcha_advanced(page, challenge_info)
            elif method == 'javascript':
                return await self._solve_generic_challenge(page, challenge_info)
            
            return False
            
        except Exception as e:
            logger.error(f"❌ Challenge method execution error: {e}")
            return False
    
    async def _simulate_advanced_human_behavior(self, page: Page, url: str) -> None:
        """Simulate advanced human behavior patterns based on content type and user personas"""
        try:
            # Select a random behavior pattern
            reading_pattern = random.choice(self.human_behavior_patterns['reading_patterns'])
            mouse_pattern = random.choice(self.human_behavior_patterns['mouse_patterns'])
            interaction_pattern = random.choice(self.human_behavior_patterns['interaction_patterns'])
            
            logger.debug(f"🎭 Simulating {reading_pattern['name']} reader with {mouse_pattern['name']} mouse behavior")
            
            # Get page dimensions for realistic scrolling
            viewport = await page.evaluate('() => ({ width: window.innerWidth, height: window.innerHeight })')
            page_height = await page.evaluate('() => document.body.scrollHeight')
            
            # Simulate realistic reading time based on content length
            try:
                content_length = len(await page.inner_text('body'))
                reading_time = min(max(content_length / 1000, 2), 15)  # 2-15 seconds based on content
            except:
                reading_time = random.uniform(3, 8)
            
            # Adjust reading time based on pattern
            if reading_pattern['name'] == 'scanner':
                reading_time *= 0.5
            elif reading_pattern['name'] == 'studier':
                reading_time *= 1.8
            
            # Simulate mouse movements and scrolling
            await self._simulate_realistic_mouse_behavior(page, mouse_pattern, viewport)
            
            # Simulate scrolling behavior
            await self._simulate_realistic_scrolling(page, reading_pattern, page_height, viewport['height'])
            
            # Simulate occasional interactions
            if random.random() < 0.3:  # 30% chance of interaction
                await self._simulate_casual_interactions(page, interaction_pattern)
            
            # Final reading pause
            await asyncio.sleep(random.uniform(1, 3))
            
        except Exception as e:
            logger.debug(f"Advanced behavior simulation error: {e}")
            # Fallback to simple delay
            await asyncio.sleep(random.uniform(2, 5))
    
    async def _simulate_realistic_mouse_behavior(self, page: Page, pattern: Dict, viewport: Dict) -> None:
        """Simulate realistic mouse movement patterns"""
        try:
            if pattern['name'] == 'direct':
                # Quick, purposeful movements
                for _ in range(random.randint(1, 3)):
                    x = random.randint(100, viewport['width'] - 100)
                    y = random.randint(100, viewport['height'] - 100)
                    await page.mouse.move(x, y)
                    await asyncio.sleep(random.uniform(0.1, 0.3))
                    
            elif pattern['name'] == 'cautious':
                # Curved, careful movements
                for _ in range(random.randint(2, 5)):
                    x = random.randint(50, viewport['width'] - 50)
                    y = random.randint(50, viewport['height'] - 50)
                    
                    # Move in steps to create curved path
                    current_x, current_y = 0, 0
                    steps = random.randint(3, 6)
                    for step in range(steps):
                        intermediate_x = current_x + (x - current_x) * (step + 1) / steps
                        intermediate_y = current_y + (y - current_y) * (step + 1) / steps
                        await page.mouse.move(intermediate_x, intermediate_y)
                        await asyncio.sleep(random.uniform(0.05, 0.15))
                    
            elif pattern['name'] == 'exploratory':
                # Wandering, investigative movements
                for _ in range(random.randint(5, 10)):
                    x = random.randint(0, viewport['width'])
                    y = random.randint(0, viewport['height'])
                    await page.mouse.move(x, y)
                    await asyncio.sleep(random.uniform(0.2, 0.8))
                    
        except Exception as e:
            logger.debug(f"Mouse behavior simulation error: {e}")
    
    async def _simulate_realistic_scrolling(self, page: Page, pattern: Dict, page_height: int, viewport_height: int) -> None:
        """Simulate realistic scrolling behavior"""
        try:
            scroll_distance = 0
            max_scroll = page_height - viewport_height
            
            if max_scroll <= 0:
                return  # No scrolling needed
            
            # Determine scroll behavior based on pattern
            if pattern['name'] == 'scanner':
                # Fast scrolling with occasional pauses
                scroll_steps = random.randint(3, 6)
                for _ in range(scroll_steps):
                    step_distance = random.randint(200, 500)
                    await page.evaluate(f'window.scrollBy(0, {step_distance})')
                    scroll_distance += step_distance
                    
                    if scroll_distance >= max_scroll:
                        break
                        
                    if random.random() < 0.3:  # 30% chance to pause
                        await asyncio.sleep(random.uniform(0.5, 1.5))
                    else:
                        await asyncio.sleep(random.uniform(0.1, 0.3))
                        
            elif pattern['name'] == 'reader':
                # Medium-paced scrolling with regular pauses
                scroll_steps = random.randint(5, 10)
                for _ in range(scroll_steps):
                    step_distance = random.randint(150, 300)
                    await page.evaluate(f'window.scrollBy(0, {step_distance})')
                    scroll_distance += step_distance
                    
                    if scroll_distance >= max_scroll:
                        break
                        
                    await asyncio.sleep(random.uniform(1.0, 3.0))
                    
            elif pattern['name'] == 'studier':
                # Slow scrolling with long pauses
                scroll_steps = random.randint(8, 15)
                for _ in range(scroll_steps):
                    step_distance = random.randint(100, 200)
                    await page.evaluate(f'window.scrollBy(0, {step_distance})')
                    scroll_distance += step_distance
                    
                    if scroll_distance >= max_scroll:
                        break
                        
                    await asyncio.sleep(random.uniform(2.0, 5.0))
            
            # Occasionally scroll back up (realistic behavior)
            if random.random() < 0.2:  # 20% chance
                back_scroll = random.randint(100, min(300, scroll_distance))
                await page.evaluate(f'window.scrollBy(0, -{back_scroll})')
                await asyncio.sleep(random.uniform(1, 3))
                
        except Exception as e:
            logger.debug(f"Scrolling simulation error: {e}")
    
    async def _simulate_casual_interactions(self, page: Page, pattern: Dict) -> None:
        """Simulate casual user interactions like hovering over elements"""
        try:
            # Find interactive elements to hover over
            interactive_selectors = [
                'a', 'button', '[role="button"]', '.btn', 
                'input[type="text"]', 'input[type="search"]',
                '.menu', '.nav', '.navigation'
            ]
            
            for _ in range(random.randint(1, pattern['clicks_per_page'])):
                selector = random.choice(interactive_selectors)
                try:
                    elements = await page.query_selector_all(selector)
                    if elements:
                        element = random.choice(elements[:5])  # Only consider first 5 elements
                        
                        # Hover over element
                        await element.hover()
                        await asyncio.sleep(random.uniform(0.5, pattern['hover_time']))
                        
                        # Occasionally click non-navigation elements (very rarely)
                        if random.random() < 0.05 and selector not in ['a', '.nav', '.navigation']:
                            await element.click()
                            await asyncio.sleep(random.uniform(1, 3))
                            
                except:
                    continue
                    
        except Exception as e:
            logger.debug(f"Interaction simulation error: {e}")
    
    async def _create_stealth_context(self):
        """Create browser context with advanced stealth measures"""
        fingerprint = self.anti_ban_manager.fingerprint_randomizer.get_random_fingerprint()
        viewport = random.choice(self.stealth_config['viewport_sizes'])
        
        # Advanced context configuration
        self.context = await self.browser.new_context(
            viewport=viewport,
            user_agent=fingerprint['user_agent'],
            locale='en-US',
            timezone_id='America/New_York',
            permissions=['geolocation'],
            geolocation={'latitude': 40.7128, 'longitude': -74.0060},  # New York
            color_scheme='light',
            reduced_motion='no-preference',
            forced_colors='none',
            extra_http_headers={
                'Accept-Language': fingerprint.get('accept_language', 'en-US,en;q=0.9'),
                'Accept-Encoding': 'gzip, deflate, br',
                'Cache-Control': 'no-cache',
                'Pragma': 'no-cache',
                'DNT': '1',
                'Sec-CH-UA': fingerprint.get('sec_ch_ua', '"Not_A Brand";v="8", "Chromium";v="120"'),
                'Sec-CH-UA-Mobile': '?0',
                'Sec-CH-UA-Platform': f'"{fingerprint.get("platform", "Windows")}"'
            }
        )
        
        # Install advanced stealth scripts
        await self._install_stealth_scripts()
    
    async def _install_stealth_scripts(self):
        """Install advanced stealth scripts to evade detection"""
        stealth_script = """
        // Advanced stealth measures
        (() => {
            'use strict';
            
            // Override webdriver property
            Object.defineProperty(navigator, 'webdriver', {
                get: () => undefined,
                configurable: true
            });
            
            // Override plugins
            Object.defineProperty(navigator, 'plugins', {
                get: () => [1, 2, 3, 4, 5],
                configurable: true
            });
            
            // Override languages
            Object.defineProperty(navigator, 'languages', {
                get: () => ['en-US', 'en'],
                configurable: true
            });
            
            // Override permissions
            const originalQuery = window.navigator.permissions.query;
            window.navigator.permissions.query = (parameters) => (
                parameters.name === 'notifications' ?
                    Promise.resolve({ state: Notification.permission }) :
                    originalQuery(parameters)
            );
            
            // Override chrome runtime
            if (!window.chrome) {
                window.chrome = {};
            }
            window.chrome.runtime = {
                onConnect: null,
                onMessage: null
            };
            
            // Add realistic screen properties
            Object.defineProperty(screen, 'availTop', { get: () => 0 });
            Object.defineProperty(screen, 'availLeft', { get: () => 0 });
            
            // Override getContext for canvas fingerprinting
            const getContext = HTMLCanvasElement.prototype.getContext;
            HTMLCanvasElement.prototype.getContext = function(type, ...args) {
                if (type === '2d') {
                    const context = getContext.call(this, type, ...args);
                    const originalFillText = context.fillText;
                    context.fillText = function(text, x, y, maxWidth) {
                        // Add slight randomization to avoid fingerprinting
                        const noise = Math.random() * 0.001;
                        return originalFillText.call(this, text, x + noise, y + noise, maxWidth);
                    };
                    return context;
                }
                return getContext.call(this, type, ...args);
            };
            
            // Random mouse movements
            let lastMouseMove = Date.now();
            const originalAddEventListener = EventTarget.prototype.addEventListener;
            EventTarget.prototype.addEventListener = function(type, listener, options) {
                if (type === 'mousemove') {
                    const wrappedListener = function(event) {
                        if (Date.now() - lastMouseMove > 100) {
                            lastMouseMove = Date.now();
                            return listener.call(this, event);
                        }
                    };
                    return originalAddEventListener.call(this, type, wrappedListener, options);
                }
                return originalAddEventListener.call(this, type, listener, options);
            };
        })();
        """
        
        await self.context.add_init_script(stealth_script)
    
    async def crawl_url(self, url: str, keywords: List[str] = None) -> Optional[TargetedCrawlResult]:
        """
        Crawl single URL with sophisticated human behavior simulation
        
        Args:
            url: Target URL to crawl
            keywords: Keywords for relevance scoring
            
        Returns:
            TargetedCrawlResult or None if failed
        """
        domain = urlparse(url).netloc
        logger.info(f"🎭 Starting stealth Playwright crawl of: {url}")
        
        # Check if Playwright crawler is in cooldown
        if hasattr(self, 'anti_ban_manager') and self.anti_ban_manager.check_cooldown('stealth_playwright'):
            remaining = self.anti_ban_manager.cooldown_tracker.get_cooldown_remaining('stealth_playwright')
            logger.warning(f"🛑 Playwright crawler is in cooldown for {remaining}s - skipping crawl")
            return self._create_error_result(url, f"Playwright crawler in cooldown for {remaining}s")
        
        # Check if domain is blocked
        if self.anti_ban_manager.is_domain_blocked(domain):
            logger.warning(f"🚫 Domain {domain} is blocked, aborting")
            return self._create_error_result(url, "Domain blocked")
        
        # Initialize browser for this request
        playwright = None
        browser = None
        context = None
        
        try:
            # Initialize Playwright for this request
            playwright = await async_playwright().start()
            browser = await self._launch_stealth_browser(playwright)
            context = await self._create_stealth_context(browser)
            
            # Advanced retry logic with human-like behavior
            for attempt in range(self.stealth_config['max_retries']):
                page = None
                try:
                    logger.debug(f"🔄 Attempt {attempt + 1}/{self.stealth_config['max_retries']} for {domain}")
                    
                    # Create new page for each attempt
                    page = await context.new_page()
                    
                    # Configure page with stealth settings
                    await self._configure_page(page, domain)
                    
                    # Human-like pre-navigation delay
                    await self._simulate_human_delay('pre_navigation')
                    
                    # Navigate with advanced error handling
                    response = await self._navigate_with_stealth(page, url)
                    
                    if response:
                        # Advanced intelligent challenge detection
                        challenge_info = await self._intelligent_challenge_detector(page, url)
                        if challenge_info['detected']:
                            logger.warning(f"🧠 Intelligent challenge detected: {challenge_info['type']} (confidence: {challenge_info['confidence']:.2f}) for {domain}")
                            logger.info(f"🔍 Challenge indicators: {challenge_info['indicators']}")
                            
                            # Attempt to solve the challenge using adaptive solver
                            if await self._adaptive_challenge_solver(page, challenge_info, domain):
                                logger.info(f"✅ Challenge successfully resolved for {domain}")
                                
                                # Record successful pattern for future use
                                domain_key = urlparse(domain).netloc
                                if domain_key not in self.success_patterns:
                                    self.success_patterns[domain_key] = {}
                                self.success_patterns[domain_key][challenge_info['type']] = challenge_info['recommended_strategy']
                                
                                # Continue with extraction
                            else:
                                logger.warning(f"❌ Challenge resolution failed for {domain}")
                                continue
                        
                        # Simulate advanced human behavior based on patterns
                        await self._simulate_advanced_human_behavior(page, url)
                        
                        # Check final URL after navigation (detect redirects)
                        final_url = page.url
                        if final_url != url:
                            logger.warning(f"🔄 URL redirect detected: {url} → {final_url}")
                            
                            # Check if redirected to domain root
                            parsed_final = urlparse(final_url)
                            final_path = parsed_final.path.strip()
                            final_url_parts = final_url.rstrip('/').split('/')
                            
                            is_domain_root = (not final_path or final_path == "/" or len(final_url_parts) <= 3 or len(final_path) < 10)
                            
                            if is_domain_root:
                                logger.warning(f"🚫 Redirected to domain root, aborting crawl: {final_url}")
                                # Return error result instead of extracting homepage content
                                return self._create_error_result(url, f"Redirected to domain root: {final_url}")
                        
                        # Extract content with quality assessment using final URL
                        result = await self._extract_content(page, final_url, keywords)
                        
                        # Preserve original URL for tracking but note the final URL
                        if result and result.crawl_success:
                            # Add redirect info to result
                            if final_url != url:
                                result.url = url  # Keep original URL for consistency
                                if not hasattr(result, 'metadata'):
                                    result.metadata = {}
                                result.metadata['final_url'] = final_url
                                result.metadata['was_redirected'] = True
                                logger.info(f"✅ Content extracted from redirected URL: {url} → {final_url}")
                        
                        if result and result.crawl_success:
                            # Record success
                            await self.anti_ban_manager.handle_request_success(domain, None)
                            logger.info(f"✅ Stealth Playwright crawl successful: {domain}")
                            
                            # Record success - reset failure count
                            if hasattr(self, 'anti_ban_manager'):
                                self.anti_ban_manager.record_success('stealth_playwright')
                            
                            return result
                    
                except PlaywrightTimeoutError:
                    logger.warning(f"⏰ Playwright timeout for {domain} on attempt {attempt + 1}")
                    await self._handle_timeout(domain, attempt)
                    
                except Exception as e:
                    logger.error(f"❌ Playwright error for {domain}: {e}")
                    await self.anti_ban_manager.handle_request_failure(domain, None, None)
                    
                finally:
                    if page:
                        try:
                            await page.close()
                        except Exception:
                            pass
                
                # Progressive delay between retries with jitter
                if attempt < self.stealth_config['max_retries'] - 1:
                    delay = self.stealth_config['retry_delays'][attempt]
                    jitter = random.uniform(0.7, 1.3)
                    await asyncio.sleep(delay * jitter)
        
        finally:
            # Clean up browser resources
            try:
                if context:
                    await context.close()
                if browser:
                    await browser.close()
                if playwright:
                    await playwright.stop()
            except Exception as e:
                logger.debug(f"Browser cleanup warning: {e}")
        
        logger.error(f"💀 All Playwright attempts failed for {domain}")
        
        # Record failure and check for cooldown
        if hasattr(self, 'anti_ban_manager'):
            cooldown_triggered = self.anti_ban_manager.record_failure('stealth_playwright')
            if cooldown_triggered:
                logger.warning(f"🛑 Playwright crawler cooldown triggered after consecutive failures")
        
        return self._create_error_result(url, "All retry attempts failed")
    
    async def _configure_page(self, page: Page, domain: str):
        """Configure page with advanced stealth settings"""
        # Set timeouts
        page.set_default_timeout(self.stealth_config['page_timeout'])
        page.set_default_navigation_timeout(self.stealth_config['navigation_timeout'])
        
        # Block unnecessary resources for speed and stealth
        await page.route("**/*.{png,jpg,jpeg,gif,svg,css,woff,woff2}", lambda route: route.abort())
        await page.route("**/analytics**", lambda route: route.abort())
        await page.route("**/tracking**", lambda route: route.abort())
        await page.route("**/ads**", lambda route: route.abort())
        
        # Add realistic request headers
        await page.set_extra_http_headers(await self._get_domain_specific_headers(domain))
    
    async def _get_domain_specific_headers(self, domain: str) -> Dict[str, str]:
        """Get domain-specific headers for enhanced stealth"""
        base_headers = {
            'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'Accept-Encoding': 'gzip, deflate, br',
            'Accept-Language': 'en-US,en;q=0.5',
            'Connection': 'keep-alive',
            'Upgrade-Insecure-Requests': '1',
            'Sec-Fetch-Dest': 'document',
            'Sec-Fetch-Mode': 'navigate',
            'Sec-Fetch-Site': 'none',
            'Sec-Fetch-User': '?1'
        }
        
        # Domain-specific headers for challenging sites
        if 'msn.com' in domain:
            # MSN requires very specific headers to avoid blocking
            base_headers.update({
                'Sec-CH-UA': '"Microsoft Edge";v="119", "Chromium";v="119", "Not?A_Brand";v="24"',
                'Sec-CH-UA-Mobile': '?0',
                'Sec-CH-UA-Platform': '"Windows"',
                'Priority': 'u=0, i',
                'X-Edge-Shopping-Flag': '1',
                'Referer': 'https://www.bing.com/news',
                'Accept-Language': 'en-US,en;q=0.9'
            })
        elif 'france24.com' in domain:
            base_headers.update({
                'X-Requested-With': 'XMLHttpRequest',
                'Origin': f'https://{domain}',
                'Referer': f'https://{domain}/'
            })
        elif 'tv5monde.com' in domain:
            base_headers.update({
                'X-Forwarded-For': self._get_random_ip(),
                'X-Real-IP': self._get_random_ip(),
                'CF-Connecting-IP': self._get_random_ip()
            })
        elif 'bbc.com' in domain:
            base_headers.update({
                'X-BBC-Edge': 'true',
                'X-Forwarded-Proto': 'https'
            })
        
        return base_headers
    
    async def _navigate_with_stealth(self, page: Page, url: str) -> bool:
        """Navigate to URL with advanced stealth measures"""
        try:
            # Random delay before navigation
            await asyncio.sleep(random.uniform(0.5, 2.0))
            
            # Navigate with realistic options
            response = await page.goto(
                url,
                wait_until='domcontentloaded',
                timeout=self.stealth_config['navigation_timeout']
            )
            
            if response and response.status == 200:
                # Wait for page to stabilize
                await page.wait_for_load_state('networkidle', timeout=10000)
                
                # MSN-specific behavior simulation
                if 'msn.com' in url:
                    await self._simulate_msn_user_behavior(page)
                
                # Check for Cloudflare challenges and attempt to resolve them
                is_blocked = await self._check_for_cloudflare(page)
                if is_blocked:
                    logger.warning(f"🛡️ Cloudflare challenge could not be resolved")
                    return False
                
                return True
            else:
                logger.warning(f"⚠️ Navigation failed with status: {response.status if response else 'None'}")
                return False
                
        except PlaywrightTimeoutError:
            logger.warning(f"⏰ Navigation timeout for {url}")
            return False
        except Exception as e:
            logger.error(f"❌ Navigation error for {url}: {e}")
            return False
    
    async def _check_bot_detection(self, page: Page) -> bool:
        """Check for bot detection mechanisms"""
        try:
            # Check for common bot detection elements
            for selector in self.stealth_config['bot_detection_selectors']:
                element = await page.query_selector(selector)
                if element:
                    logger.warning(f"🤖 Bot detection element found: {selector}")
                    return True
            
            # Check page content for bot detection keywords
            content = await page.content()
            bot_keywords = ['blocked', 'captcha', 'verify you are human', 'suspicious activity']
            content_lower = content.lower()
            
            for keyword in bot_keywords:
                if keyword in content_lower:
                    logger.warning(f"🤖 Bot detection keyword found: {keyword}")
                    return True
            
            return False
            
        except Exception as e:
            logger.debug(f"Bot detection check failed: {e}")
            return False
    
    async def _handle_bot_detection(self, page: Page, domain: str, attempt: int):
        """Handle bot detection with sophisticated countermeasures"""
        logger.warning(f"🤖 Implementing bot detection countermeasures for {domain}")
        
        # Fast-fail for known problematic domains
        problematic_domains = ['msn.com', 'aps.sn', 'microsoft.com', 'outlook.com', 'africanews.dz']
        if any(prob_domain in domain for prob_domain in problematic_domains):
            logger.warning(f"⚡ FAST-FAIL: {domain} is problematic - using minimal countermeasure delay")
            # Much shorter delays for problematic domains (max 30 seconds total)
            delay = min(5 * (attempt + 1), 30)  # 5s, 10s, 15s, max 30s
            logger.info(f"🕐 Quick delay for problematic domain: {delay:.1f}s")
            await asyncio.sleep(delay)
            return
        
        try:
            # Try to solve simple challenges for normal domains
            await self._attempt_challenge_solving(page)
            
            # Reduced delays for all domains (was 5 minutes max, now 60s max)
            delay = min(15 * (2 ** attempt), 60)  # Cap at 1 minute instead of 5
            await asyncio.sleep(delay + random.uniform(5, 15))  # Reduced random component
            
        except Exception as e:
            logger.debug(f"Bot detection handling failed: {e}")
    
    async def _attempt_challenge_solving(self, page: Page):
        """Attempt to solve simple challenges automatically"""
        try:
            # Look for "I'm not a robot" checkboxes
            checkbox = await page.query_selector('input[type="checkbox"]')
            if checkbox:
                await self._simulate_human_click(page, checkbox)
                await asyncio.sleep(random.uniform(2, 4))
            
            # Look for continue buttons
            continue_selectors = [
                'button:has-text("Continue")',
                'button:has-text("Proceed")',
                'input[type="submit"][value*="Continue"]',
                '.continue-button',
                '#continue'
            ]
            
            for selector in continue_selectors:
                button = await page.query_selector(selector)
                if button:
                    await self._simulate_human_click(page, button)
                    break
                    
        except Exception as e:
            logger.debug(f"Challenge solving failed: {e}")
    
    async def _simulate_human_reading(self, page: Page):
        """Simulate realistic human reading behavior"""
        try:
            # Get page height for scrolling
            page_height = await page.evaluate('document.body.scrollHeight')
            viewport_height = await page.evaluate('window.innerHeight')
            
            if page_height > viewport_height:
                # Simulate reading with realistic scrolling
                scroll_positions = []
                current_position = 0
                
                # Generate realistic scroll positions
                while current_position < page_height:
                    scroll_distance = random.randint(100, 400)
                    current_position += scroll_distance
                    scroll_positions.append(min(current_position, page_height))
                
                # Scroll with human-like behavior
                for position in scroll_positions:
                    await page.evaluate(f'window.scrollTo({{top: {position}, behavior: "smooth"}})')
                    
                    # Human-like pause to "read"
                    read_time = random.uniform(
                        self.stealth_config['human_behavior']['scroll_delay_min'],
                        self.stealth_config['human_behavior']['scroll_delay_max']
                    )
                    await asyncio.sleep(read_time)
                
                # Random mouse movements during reading
                await self._simulate_mouse_movements(page)
            
            # Final reading pause
            final_read_time = random.uniform(
                self.stealth_config['human_behavior']['page_read_min'],
                self.stealth_config['human_behavior']['page_read_max']
            )
            await asyncio.sleep(final_read_time)
            
        except Exception as e:
            logger.debug(f"Human reading simulation failed: {e}")
    
    async def _simulate_mouse_movements(self, page: Page):
        """Simulate realistic mouse movements"""
        try:
            viewport = page.viewport_size
            if not viewport:
                return
            
            # Generate random mouse path
            for _ in range(random.randint(3, 7)):
                x = random.randint(50, viewport['width'] - 50)
                y = random.randint(50, viewport['height'] - 50)
                
                await page.mouse.move(x, y)
                
                delay = random.uniform(
                    self.stealth_config['human_behavior']['mouse_move_delay_min'],
                    self.stealth_config['human_behavior']['mouse_move_delay_max']
                )
                await asyncio.sleep(delay)
                
        except Exception as e:
            logger.debug(f"Mouse movement simulation failed: {e}")
    
    async def _simulate_human_click(self, page: Page, element):
        """Simulate human-like clicking behavior"""
        try:
            # Move to element first
            await element.hover()
            
            # Human-like delay before click
            delay = random.uniform(
                self.stealth_config['human_behavior']['click_delay_min'],
                self.stealth_config['human_behavior']['click_delay_max']
            )
            await asyncio.sleep(delay)
            
            # Click with slight randomization
            await element.click()
            
        except Exception as e:
            logger.debug(f"Human click simulation failed: {e}")
    
    async def _extract_content(self, page: Page, url: str, keywords: List[str]) -> Optional[TargetedCrawlResult]:
        """Extract content with quality assessment"""
        try:
            # Get page content
            html_content = await page.content()
            
            # Extract clean content using trafilatura
            clean_content = trafilatura.extract(
                html_content,
                include_comments=False,
                include_tables=True,
                include_images=False,
                include_formatting=True
            )
            
            if not clean_content or len(clean_content.strip()) < 100:
                # Fallback to Playwright text extraction
                clean_content = await page.evaluate('''
                    () => {
                        const article = document.querySelector('article') || 
                                      document.querySelector('main') || 
                                      document.querySelector('.content') ||
                                      document.querySelector('.article-content') ||
                                      document.body;
                        return article ? article.innerText : document.body.innerText;
                    }
                ''')
            
            if not clean_content or len(clean_content.strip()) < 100:
                logger.warning(f"⚠️ Insufficient content extracted from {url}")
                return self._create_error_result(url, "Insufficient content")
            
            # Extract title
            title = await page.title()
            if not title:
                title = await page.evaluate('''
                    () => {
                        const h1 = document.querySelector('h1');
                        return h1 ? h1.innerText : 'No title found';
                    }
                ''')
            
            # Calculate relevance score
            relevance_score = self._calculate_relevance(clean_content, title, keywords or [])
            
            # Extract publication date using sophisticated system
            html_content = await page.content()
            date_result, confidence, method = self.date_extractor.extract_date(html_content, url)
            published_at = date_result if date_result else datetime.now()
            
            # Log extraction details
            if confidence > 0:
                logger.info(f"📅 Playwright date extracted with {confidence:.1%} confidence using {method}")
            else:
                logger.warning(f"⚠️ Using current time as fallback for {url}")
            
            # Quality assessment
            quality_score = self._assess_content_quality(clean_content, title)
            
            logger.info(f"📄 Playwright content extracted: {len(clean_content)} chars, quality: {quality_score:.2f}")
            
            return TargetedCrawlResult(
                url=url,
                title=title,
                content=clean_content,
                published_at=published_at,
                source=urlparse(url).netloc,
                language=self._detect_language(clean_content),
                relevance_score=relevance_score,
                crawl_success=True,
                error_message=None
            )
            
        except Exception as e:
            logger.error(f"❌ Error extracting content from {url}: {e}")
            return self._create_error_result(url, f"Content extraction error: {str(e)}")
    
    def get_date_extraction_stats(self) -> Dict[str, Any]:
        """Get statistics on date extraction performance"""
        return self.date_extractor.get_extraction_statistics()
    
    def _calculate_relevance(self, content: str, title: str, keywords: List[str]) -> float:
        """Calculate content relevance to keywords"""
        if not keywords:
            return 0.5  # Neutral relevance
        
        text = f"{title} {content}".lower()
        matches = 0
        total_weight = 0
        
        for keyword in keywords:
            keyword_lower = keyword.lower()
            # Title matches get higher weight
            title_matches = title.lower().count(keyword_lower) * 3
            content_matches = content.lower().count(keyword_lower)
            
            matches += title_matches + content_matches
            total_weight += len(keyword.split())
        
        if total_weight == 0:
            return 0.0
        
        relevance = min(matches / (total_weight * 2), 1.0)
        return relevance
    
    def _detect_language(self, text: str) -> str:
        """Simple language detection"""
        french_words = ['le', 'la', 'les', 'de', 'du', 'des', 'et', 'est', 'une', 'pour']
        english_words = ['the', 'and', 'is', 'to', 'of', 'in', 'that', 'have', 'for', 'not']
        
        text_lower = text.lower()
        french_count = sum(1 for word in french_words if word in text_lower)
        english_count = sum(1 for word in english_words if word in text_lower)
        
        return 'fr' if french_count > english_count else 'en'
    
    def _assess_content_quality(self, content: str, title: str) -> float:
        """Assess content quality based on various factors"""
        if not content:
            return 0.0
        
        score = 0.0
        
        # Length factor
        if len(content) > 500:
            score += 0.3
        if len(content) > 1000:
            score += 0.2
        
        # Structure factor
        if title and len(title) > 10:
            score += 0.2
        
        # Sentence structure
        sentences = content.count('.') + content.count('!') + content.count('?')
        if sentences > 5:
            score += 0.2
        
        # Paragraph structure
        paragraphs = content.count('\n\n')
        if paragraphs > 2:
            score += 0.1
        
        return min(score, 1.0)
    
    async def _handle_timeout(self, domain: str, attempt: int):
        """Handle timeouts with progressive delays"""
        delay = min(15 * (attempt + 1), 120)  # Cap at 2 minutes
        logger.warning(f"⏰ Playwright timeout for {domain}, waiting {delay}s")
        await asyncio.sleep(delay)
    
    async def _simulate_human_delay(self, action_type: str):
        """Simulate human-like delays for different actions"""
        if action_type == 'pre_navigation':
            delay = random.uniform(1.0, 3.0)
        elif action_type == 'page_read':
            delay = random.uniform(2.0, 6.0)
        elif action_type == 'scroll':
            delay = random.uniform(0.5, 2.0)
        elif action_type == 'click':
            delay = random.uniform(0.3, 1.0)
        else:
            delay = random.uniform(0.5, 2.0)
        
        await asyncio.sleep(delay)
    
    def _get_random_ip(self) -> str:
        """Generate random IP for headers"""
        return f"{random.randint(1, 254)}.{random.randint(1, 254)}.{random.randint(1, 254)}.{random.randint(1, 254)}"
    
    async def _launch_stealth_browser(self, playwright):
        """Launch browser with stealth configuration"""
        return await playwright.chromium.launch(
            headless=True,
            args=[
                '--no-sandbox',
                '--disable-setuid-sandbox',
                '--disable-dev-shm-usage',
                '--disable-accelerated-2d-canvas',
                '--no-first-run',
                '--no-zygote',
                '--disable-gpu',
                '--disable-web-security',
                '--disable-features=VizDisplayCompositor',
                '--disable-background-timer-throttling',
                '--disable-backgrounding-occluded-windows',
                '--disable-renderer-backgrounding',
                '--disable-field-trial-config',
                '--disable-back-forward-cache',
                '--disable-hang-monitor',
                '--disable-prompt-on-repost',
                '--disable-sync',
                '--disable-translate',
                '--metrics-recording-only',
                '--no-default-browser-check',
                '--safebrowsing-disable-auto-update',
                '--enable-automation',
                '--password-store=basic',
                '--use-mock-keychain'
            ]
        )
    
    async def _create_stealth_context(self, browser):
        """Create browser context with advanced stealth measures"""
        fingerprint = self.anti_ban_manager.fingerprint_randomizer.get_random_fingerprint()
        viewport = random.choice(self.stealth_config['viewport_sizes'])
        
        # Advanced context configuration
        context = await browser.new_context(
            viewport=viewport,
            user_agent=fingerprint['user_agent'],
            locale='en-US',
            timezone_id='America/New_York',
            permissions=['geolocation'],
            geolocation={'latitude': 40.7128, 'longitude': -74.0060},  # New York
            color_scheme='light',
            reduced_motion='no-preference',
            forced_colors='none',
            extra_http_headers={
                'Accept-Language': fingerprint.get('accept_language', 'en-US,en;q=0.9'),
                'Accept-Encoding': 'gzip, deflate, br',
                'Cache-Control': 'no-cache',
                'Pragma': 'no-cache',
                'DNT': '1',
                'Sec-CH-UA': fingerprint.get('sec_ch_ua', '"Not_A Brand";v="8", "Chromium";v="120"'),
                'Sec-CH-UA-Mobile': '?0',
                'Sec-CH-UA-Platform': f'"{fingerprint.get("platform", "Windows")}"'
            }
        )
        
        # Install advanced stealth scripts
        await self._install_stealth_scripts(context)
        return context
    
    async def _install_stealth_scripts(self, context):
        """Install advanced stealth scripts to evade detection"""
        stealth_script = """
        // Advanced stealth measures
        (() => {
            'use strict';
            
            // Override webdriver property
            Object.defineProperty(navigator, 'webdriver', {
                get: () => undefined,
                configurable: true
            });
            
            // Override plugins
            Object.defineProperty(navigator, 'plugins', {
                get: () => [1, 2, 3, 4, 5],
                configurable: true
            });
            
            // Override languages
            Object.defineProperty(navigator, 'languages', {
                get: () => ['en-US', 'en'],
                configurable: true
            });
            
            // Override permissions
            const originalQuery = window.navigator.permissions.query;
            window.navigator.permissions.query = (parameters) => (
                parameters.name === 'notifications' ?
                    Promise.resolve({ state: Notification.permission }) :
                    originalQuery(parameters)
            );
            
            // Override chrome runtime
            if (!window.chrome) {
                window.chrome = {};
            }
            window.chrome.runtime = {
                onConnect: null,
                onMessage: null
            };
            
            // Add realistic screen properties
            Object.defineProperty(screen, 'availTop', { get: () => 0 });
            Object.defineProperty(screen, 'availLeft', { get: () => 0 });
            
            // Override getContext for canvas fingerprinting
            const getContext = HTMLCanvasElement.prototype.getContext;
            HTMLCanvasElement.prototype.getContext = function(type, ...args) {
                if (type === '2d') {
                    const context = getContext.call(this, type, ...args);
                    const originalFillText = context.fillText;
                    context.fillText = function(text, x, y, maxWidth) {
                        // Add slight randomization to avoid fingerprinting
                        const noise = Math.random() * 0.001;
                        return originalFillText.call(this, text, x + noise, y + noise, maxWidth);
                    };
                    return context;
                }
                return getContext.call(this, type, ...args);
            };
            
            // Random mouse movements
            let lastMouseMove = Date.now();
            const originalAddEventListener = EventTarget.prototype.addEventListener;
            EventTarget.prototype.addEventListener = function(type, listener, options) {
                if (type === 'mousemove') {
                    const wrappedListener = function(event) {
                        if (Date.now() - lastMouseMove > 100) {
                            lastMouseMove = Date.now();
                            return listener.call(this, event);
                        }
                    };
                    return originalAddEventListener.call(this, type, wrappedListener, options);
                }
                return originalAddEventListener.call(this, type, listener, options);
            };
        })();
        """
        
        await context.add_init_script(stealth_script)
    
    async def _solve_cloudflare_challenge(self, page) -> bool:
        """Advanced Cloudflare challenge resolution - inspired by playwright_crawler.py"""
        logger.warning(f"🛡️ Attempting to solve Cloudflare challenge with JavaScript execution")
        
        try:
            # Check if we're actually on a Cloudflare challenge page
            page_content = await page.content()
            if not ("Attention Required!" in page_content or "cloudflare" in page_content.lower()):
                logger.info("🛡️ No Cloudflare challenge detected")
                return False  # Not blocked
            
            logger.info("🛡️ Cloudflare challenge confirmed, applying advanced bypass methods...")
            
            # Method 1: Wait for automatic resolution (most common) - REDUCED TIMEOUT
            try:
                logger.info("⏳ Method 1: Waiting for automatic challenge resolution...")
                await page.wait_for_function(
                    "document.title !== 'Attention Required! | Cloudflare'",
                    timeout=12000  # Reduced from 20s to 12s
                )
                logger.info("✅ Cloudflare challenge auto-resolved!")
                return False  # Challenge resolved, not blocked
            except:
                logger.debug("Auto-resolution failed, trying manual bypass...")
            
            # Method 2: Try to interact with challenge elements
            try:
                logger.info("🎯 Method 2: Looking for challenge elements to interact with...")
                challenge_selectors = [
                    'input[type="checkbox"]', 
                    'button[type="submit"]',
                    '.cf-browser-verification', 
                    '#challenge-form',
                    'input[name="cf-turnstile-response"]',
                    '.challenge-form input[type="checkbox"]',
                    '.cf-challenge input'
                ]
                
                for selector in challenge_selectors:
                    try:
                        element = await page.wait_for_selector(selector, timeout=3000)
                        if element:
                            logger.info(f"🎯 Found challenge element: {selector}")
                            await element.click()
                            await asyncio.sleep(2)
                            
                            # Wait for challenge completion - REDUCED TIMEOUT
                            await page.wait_for_function(
                                "document.title !== 'Attention Required! | Cloudflare'",
                                timeout=8000  # Reduced from 15s to 8s
                            )
                            logger.info("✅ Cloudflare challenge bypassed via interaction!")
                            return False  # Challenge resolved
                    except:
                        continue
                        
            except Exception as e:
                logger.debug(f"Interaction bypass failed: {e}")
            
            # Method 3: Try strategic page refresh
            try:
                logger.info("🔄 Method 3: Trying strategic refresh with enhanced stealth...")
                await page.reload(wait_until='networkidle', timeout=20000)
                
                new_content = await page.content()
                if "Attention Required!" not in new_content:
                    logger.info("✅ Cloudflare challenge resolved via refresh!")
                    return False  # Challenge resolved
                    
            except Exception as e:
                logger.debug(f"Refresh bypass failed: {e}")
            
            # Method 4: Final attempt with reasonable timeout
            try:
                logger.info("⏳ Method 4: Final wait for challenge resolution...")
                max_wait_time = 20  # Reduced from 45s to 20s
                start_time = asyncio.get_event_loop().time()
                
                while (asyncio.get_event_loop().time() - start_time) < max_wait_time:
                    current_content = await page.content()
                    if "Attention Required!" not in current_content:
                        logger.info("✅ Cloudflare challenge resolved in final attempt!")
                        return False  # Challenge resolved
                    
                    await asyncio.sleep(2)  # Check every 2 seconds (faster)
                    
            except Exception as e:
                logger.debug(f"Extended wait failed: {e}")
            
            logger.warning("⚠️ All Cloudflare bypass methods failed")
            return True  # Still blocked
            
        except Exception as e:
            logger.error(f"❌ Error solving Cloudflare challenge: {e}")
            return True  # Assume blocked on error
    
    async def _check_for_cloudflare(self, page) -> bool:
        """Dynamic Cloudflare detection and resolution - inspired by playwright_crawler.py"""
        try:
            # Wait for content to stabilize first (like _wait_for_content pattern)
            await page.wait_for_load_state('domcontentloaded', timeout=5000)
            
            content = await page.content()
            
            # Dynamic detection - works for ANY domain
            if "Attention Required!" in content or "cloudflare" in content.lower():
                logger.warning(f"🛡️ Cloudflare challenge detected via dynamic content analysis")
                # Try to solve the challenge using our advanced methods
                return await self._solve_cloudflare_challenge(page)
            
            return False  # No Cloudflare challenge detected
            
        except Exception as e:
            logger.error(f"Error checking for Cloudflare: {e}")
            return False
    
    async def _simulate_msn_user_behavior(self, page):
        """Simulate realistic user behavior specifically for MSN.com"""
        try:
            logger.debug("🎭 Simulating MSN-specific user behavior")
            
            # 1. Wait for content to load (MSN is heavy)
            await asyncio.sleep(random.uniform(2.0, 4.0))
            
            # 2. Simulate scrolling (MSN tracks scroll behavior)
            await page.evaluate("""
                window.scrollTo({
                    top: Math.floor(Math.random() * 500),
                    behavior: 'smooth'
                });
            """)
            await asyncio.sleep(random.uniform(1.0, 2.0))
            
            # 3. Comprehensive cookie consent banner handling
            await self._handle_cookie_popups(page)
            
            # 4. Simulate reading behavior
            await asyncio.sleep(random.uniform(1.5, 3.0))
            
            # 5. Scroll to article content area
            await page.evaluate("""
                const article = document.querySelector('article, [data-module="ArticleBody"], .content-body');
                if (article) {
                    article.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            """)
            await asyncio.sleep(random.uniform(1.0, 2.0))
            
            logger.debug("✅ MSN user behavior simulation completed")
            
        except Exception as e:
            logger.debug(f"⚠️ MSN behavior simulation failed: {e}")
    
    def _create_error_result(self, url: str, error_message: str) -> TargetedCrawlResult:
        """Create error result"""
        return TargetedCrawlResult(
            url=url,
            title="",
            content="",
            published_at=datetime.now(),
            source=urlparse(url).netloc,
            language="",
            relevance_score=0.0,
            crawl_success=False,
            error_message=error_message
        )
    
    async def _handle_cookie_popups(self, page: Page) -> None:
        """Comprehensive cookie consent banner handling"""
        try:
            logger.debug("🍪 Checking for cookie consent banners...")
            
            # Comprehensive list of cookie banner selectors
            cookie_selectors = [
                # Generic cookie banners
                '[data-testid="cookie-banner"] button',
                '.cookie-banner button',
                '.consent-banner button',
                '.cookie-notice button',
                '.cookie-popup button',
                '.gdpr-banner button',
                '.privacy-banner button',
                
                # Accept/Agree buttons
                'button[id*="accept"]',
                'button[id*="agree"]',
                'button[id*="consent"]',
                'button[id*="cookie"]',
                'button[class*="accept"]',
                'button[class*="agree"]',
                'button[class*="consent"]',
                'button[class*="cookie"]',
                
                # Text-based selectors
                'button:has-text("Accept")',
                'button:has-text("Accept All")',
                'button:has-text("Accept Cookies")',
                'button:has-text("Accept All Cookies")',
                'button:has-text("I Accept")',
                'button:has-text("I Agree")',
                'button:has-text("Agree")',
                'button:has-text("Agree to All")',
                'button:has-text("Allow All")',
                'button:has-text("Allow Cookies")',
                'button:has-text("OK")',
                'button:has-text("Got it")',
                'button:has-text("Continue")',
                'button:has-text("Proceed")',
                
                # Common European cookie banners
                'button:has-text("Accepter")',  # French
                'button:has-text("Accepter tout")',  # French
                'button:has-text("Aceptar")',  # Spanish
                'button:has-text("Aceptar todo")',  # Spanish
                'button:has-text("Akzeptieren")',  # German
                'button:has-text("Alle akzeptieren")',  # German
                'button:has-text("Accetta")',  # Italian
                'button:has-text("Accetta tutto")',  # Italian
                
                # Specific frameworks
                '.cc-compliance button',
                '.cc-dismiss',
                '.cc-accept',
                '.cc-accept-all',
                '#onetrust-accept-btn-handler',
                '#onetrust-accept-all-btn-handler',
                '.ot-pc-refuse-all-handler',
                '.ot-pc-accept-all-handler',
                '.cmp-accept-all',
                '.cmp-accept',
                '.cmp-dismiss',
                
                # Close buttons
                '.cookie-banner .close',
                '.consent-banner .close',
                '.cookie-popup .close',
                '.gdpr-banner .close',
                '.privacy-banner .close',
                'button[aria-label*="close"]',
                'button[aria-label*="dismiss"]',
                'button[title*="close"]',
                'button[title*="dismiss"]',
                
                # Modal overlays
                '.modal button[id*="accept"]',
                '.modal button[class*="accept"]',
                '.overlay button[id*="accept"]',
                '.overlay button[class*="accept"]',
                '.popup button[id*="accept"]',
                '.popup button[class*="accept"]',
                
                # Footer banners
                '.footer .cookie-banner button',
                '.footer .consent-banner button',
                '.site-footer .cookie-banner button',
                '.site-footer .consent-banner button',
                
                # Fixed positioned banners
                '.fixed .cookie-banner button',
                '.fixed .consent-banner button',
                '.sticky .cookie-banner button',
                '.sticky .consent-banner button',
                
                # Common IDs
                '#cookie-accept',
                '#cookie-accept-all',
                '#consent-accept',
                '#consent-accept-all',
                '#gdpr-accept',
                '#gdpr-accept-all',
                '#privacy-accept',
                '#privacy-accept-all',
                
                # Common classes
                '.accept-cookies',
                '.accept-all-cookies',
                '.consent-accept',
                '.consent-accept-all',
                '.gdpr-accept',
                '.gdpr-accept-all',
                '.privacy-accept',
                '.privacy-accept-all',
                
                # Generic buttons in cookie-related containers
                '[class*="cookie"] button',
                '[id*="cookie"] button',
                '[class*="consent"] button',
                '[id*="consent"] button',
                '[class*="gdpr"] button',
                '[id*="gdpr"] button',
                '[class*="privacy"] button',
                '[id*="privacy"] button'
            ]
            
            # Try each selector
            for selector in cookie_selectors:
                try:
                    # Wait a bit for dynamic content
                    await asyncio.sleep(0.5)
                    
                    # Check if element exists and is visible
                    element = await page.query_selector(selector)
                    if element:
                        is_visible = await element.is_visible()
                        if is_visible:
                            # Try to click the element
                            await element.click()
                            logger.debug(f"🍪 Successfully clicked cookie banner: {selector}")
                            await asyncio.sleep(1)  # Wait for banner to disappear
                            
                            # Verify banner is gone
                            await asyncio.sleep(0.5)
                            still_visible = await element.is_visible()
                            if not still_visible:
                                logger.info(f"🍪 Cookie banner successfully dismissed with: {selector}")
                                return
                            else:
                                logger.debug(f"🍪 Banner still visible after click: {selector}")
                                
                except Exception as e:
                    logger.debug(f"🍪 Error with selector {selector}: {e}")
                    continue
            
            # If no specific button found, try to find any clickable element in cookie banners
            banner_containers = [
                '.cookie-banner',
                '.consent-banner',
                '.cookie-notice',
                '.cookie-popup',
                '.gdpr-banner',
                '.privacy-banner',
                '[class*="cookie"]',
                '[id*="cookie"]',
                '[class*="consent"]',
                '[id*="consent"]'
            ]
            
            for container in banner_containers:
                try:
                    container_element = await page.query_selector(container)
                    if container_element:
                        is_visible = await container_element.is_visible()
                        if is_visible:
                            # Look for any button inside the container
                            button = await container_element.query_selector('button')
                            if button:
                                await button.click()
                                logger.info(f"🍪 Clicked button in cookie container: {container}")
                                await asyncio.sleep(1)
                                return
                except Exception as e:
                    logger.debug(f"🍪 Error with container {container}: {e}")
                    continue
            
            logger.debug("🍪 No cookie banners found or successfully dismissed")
            
        except Exception as e:
            logger.error(f"❌ Error handling cookie popups: {e}")

