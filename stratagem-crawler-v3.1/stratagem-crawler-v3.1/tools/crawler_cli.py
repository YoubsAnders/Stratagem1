#!/usr/bin/env python3
"""
Crawler CLI Tool
Command-line interface for interacting with the crawler statistics API
"""

import requests
import json
import argparse
import sys
from typing import Dict, Any, Optional

class CrawlerCLI:
    def __init__(self, base_url: str = "http://localhost:5001"):
        self.base_url = f"{base_url}/api/crawler-stats"
    
    def _make_request(self, method: str, endpoint: str, data: Dict = None) -> Dict[str, Any]:
        """Make HTTP request to API"""
        url = f"{self.base_url}{endpoint}"
        
        try:
            if method.upper() == 'GET':
                response = requests.get(url)
            elif method.upper() == 'POST':
                response = requests.post(url, json=data)
            else:
                raise ValueError(f"Unsupported method: {method}")
            
            response.raise_for_status()
            return response.json()
        
        except requests.exceptions.ConnectionError:
            print(f"❌ Error: Cannot connect to API at {self.base_url}")
            print("   Make sure the API server is running: python3 api/unified_crawler_api.py")
            sys.exit(1)
        except requests.exceptions.HTTPError as e:
            print(f"❌ HTTP Error: {e}")
            if e.response.status_code == 404:
                print("   Endpoint not found. Check the API documentation.")
            sys.exit(1)
        except Exception as e:
            print(f"❌ Error: {e}")
            sys.exit(1)
    
    def health_check(self):
        """Check API health"""
        result = self._make_request('GET', '/health')
        print("🏥 API Health Check")
        print("=" * 30)
        print(f"Status: {result['status']}")
        print(f"Selector Initialized: {result['selector_initialized']}")
        print(f"Timestamp: {result['timestamp']}")
    
    def get_stats(self):
        """Get overall statistics"""
        result = self._make_request('GET', '')
        data = result['data']
        
        print("📊 Overall Crawler Statistics")
        print("=" * 40)
        
        # Global stats
        global_stats = data['global_stats']
        print(f"Total Crawls: {global_stats['total_crawls']}")
        print(f"Web Crawler Usage: {global_stats['web_crawler_usage']}")
        print(f"Playwright Usage: {global_stats['playwright_crawler_usage']}")
        print(f"Fallback Usage: {global_stats['fallback_usage']}")
        
        # Usage distribution
        distribution = data['crawler_usage_distribution']
        print(f"\nUsage Distribution:")
        print(f"  Web Crawler: {distribution['web']:.1%}")
        print(f"  Playwright: {distribution['playwright']:.1%}")
        print(f"  Fallback: {distribution['fallback']:.1%}")
        
        # Top domains
        print(f"\nTop Performing Domains:")
        for i, domain in enumerate(data['top_performing_domains'][:5], 1):
            print(f"  {i}. {domain['domain']} ({domain['best_crawler']}) - {domain['efficiency_score']:.2f}")
    
    def get_domain_stats(self, domain: str):
        """Get domain-specific statistics"""
        result = self._make_request('GET', f'/domain/{domain}')
        data = result['data']
        
        print(f"📈 Statistics for {domain}")
        print("=" * (25 + len(domain)))
        
        # Domain profile
        profile = data['profile']
        print(f"Preferred Crawler: {profile['preferred_crawler']}")
        print(f"Confidence: {profile['confidence']:.2f}")
        
        characteristics = profile['characteristics']
        print(f"Anti-Bot Level: {characteristics['anti_bot_level']}")
        print(f"Content Type: {characteristics['content_type']}")
        print(f"Response Time: {characteristics['response_time_category']}")
        print(f"Requires Stealth: {characteristics['requires_stealth']}")
        
        # Performance data
        print(f"\nPerformance Data:")
        for crawler_type, perf in data['performance'].items():
            print(f"\n{crawler_type.upper()} Crawler:")
            print(f"  Total Attempts: {perf['total_attempts']}")
            print(f"  Successful: {perf['successful_attempts']}")
            print(f"  Failed: {perf['failed_attempts']}")
            print(f"  Success Rate: {perf['success_rate']:.2f}")
            print(f"  Efficiency Score: {perf['efficiency_score']:.2f}")
            if perf['avg_response_time'] > 0:
                print(f"  Avg Response Time: {perf['avg_response_time']:.2f}s")
    
    def test_selection(self, domain: str, url: str = None):
        """Test crawler selection for a domain"""
        if not url:
            url = f"https://{domain}"
        
        data = {
            "domain": domain,
            "url": url,
            "context": {"keywords": ["maritime", "shipping"]}
        }
        
        result = self._make_request('POST', '/select', data)
        selection = result['data']
        
        print(f"🎯 Crawler Selection Test")
        print("=" * 30)
        print(f"Domain: {selection['domain']}")
        print(f"URL: {selection['url']}")
        print(f"Selected Crawler: {selection['selected_crawler']}")
        print(f"Confidence: {selection['confidence']:.2f}")
        
        # Interpret confidence
        if selection['confidence'] >= 0.8:
            confidence_level = "High"
        elif selection['confidence'] >= 0.6:
            confidence_level = "Medium"
        else:
            confidence_level = "Low"
        
        print(f"Confidence Level: {confidence_level}")
    
    def get_recommendations(self, domain: str = None):
        """Get optimization recommendations"""
        endpoint = '/recommendations'
        if domain:
            endpoint += f'?domain={domain}'
        
        result = self._make_request('GET', endpoint)
        recommendations = result['data']
        
        print("💡 Optimization Recommendations")
        print("=" * 35)
        
        if recommendations['general']:
            print("General Recommendations:")
            for rec in recommendations['general']:
                print(f"  • {rec}")
        
        if recommendations['domain_specific']:
            print(f"\nDomain-Specific Recommendations:")
            for dom, recs in recommendations['domain_specific'].items():
                print(f"  {dom}:")
                for rec in recs:
                    print(f"    • {rec}")
        
        if not recommendations['general'] and not recommendations['domain_specific']:
            print("No specific recommendations at this time.")
    
    def get_top_domains(self, limit: int = 10):
        """Get top performing domains"""
        result = self._make_request('GET', f'/top-domains?limit={limit}')
        domains = result['data']['top_domains']
        
        print(f"🏆 Top {len(domains)} Performing Domains")
        print("=" * (25 + len(str(len(domains)))))
        
        for i, domain in enumerate(domains, 1):
            print(f"{i:2d}. {domain['domain']:<25} | {domain['best_crawler']:<10} | {domain['efficiency_score']:.2f}")
    
    def reset_data(self, domain: str = None):
        """Reset performance data"""
        data = {}
        if domain:
            data['domain'] = domain
        
        result = self._make_request('POST', '/reset', data)
        
        print("🔄 Reset Performance Data")
        print("=" * 30)
        print(f"Status: {result['status']}")
        print(f"Message: {result['message']}")


def main():
    parser = argparse.ArgumentParser(description='Crawler Statistics CLI Tool')
    parser.add_argument('--url', default='http://localhost:5001', help='API base URL')
    
    subparsers = parser.add_subparsers(dest='command', help='Available commands')
    
    # Health check
    subparsers.add_parser('health', help='Check API health')
    
    # Get stats
    subparsers.add_parser('stats', help='Get overall statistics')
    
    # Domain stats
    domain_parser = subparsers.add_parser('domain', help='Get domain statistics')
    domain_parser.add_argument('domain_name', help='Domain name')
    
    # Test selection
    select_parser = subparsers.add_parser('select', help='Test crawler selection')
    select_parser.add_argument('domain', help='Domain name')
    select_parser.add_argument('--url', help='Full URL (optional)')
    
    # Recommendations
    rec_parser = subparsers.add_parser('recommendations', help='Get recommendations')
    rec_parser.add_argument('--domain', help='Specific domain (optional)')
    
    # Top domains
    top_parser = subparsers.add_parser('top', help='Get top performing domains')
    top_parser.add_argument('--limit', type=int, default=10, help='Number of domains to show')
    
    # Reset
    reset_parser = subparsers.add_parser('reset', help='Reset performance data')
    reset_parser.add_argument('--domain', help='Specific domain to reset (optional)')
    
    args = parser.parse_args()
    
    if not args.command:
        parser.print_help()
        return
    
    cli = CrawlerCLI(args.url)
    
    if args.command == 'health':
        cli.health_check()
    elif args.command == 'stats':
        cli.get_stats()
    elif args.command == 'domain':
        cli.get_domain_stats(args.domain_name)
    elif args.command == 'select':
        cli.test_selection(args.domain, args.url)
    elif args.command == 'recommendations':
        cli.get_recommendations(args.domain)
    elif args.command == 'top':
        cli.get_top_domains(args.limit)
    elif args.command == 'reset':
        cli.reset_data(args.domain)


if __name__ == '__main__':
    main()
