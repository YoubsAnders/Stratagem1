# Source Location Learning System

## 🧠 Overview

The Source Location Learning System automatically handles unknown domains and continuously improves its geographic inference capabilities through multiple fallback mechanisms and learning algorithms.

## 🔄 Learning Mechanisms

### 1. **Known Domain Mapping** (Confidence: 95%)
- Pre-configured mappings for major news sources
- Examples: `bbc.com` → `United Kingdom`, `togofirst.com` → `Togo`
- Immediate lookup with high confidence

### 2. **Country TLD Inference** (Confidence: 90%)
- Uses country code top-level domains
- Examples: `.cm` → `Cameroon`, `.tg` → `Togo`, `.fr` → `France`
- Reliable for official country domains

### 3. **Subdomain TLD Analysis** (Confidence: 85%)
- Analyzes subdomains for country indicators
- Examples: `news.bbc.co.uk` → `United Kingdom`
- Useful for multi-level domains

### 4. **Regional Pattern Matching** (Confidence: 70%)
- Groups TLDs by geographic regions
- Examples: `.africa` region → `Unknown (Africa)`
- Provides regional context when country is unknown

### 5. **External API Lookup** (Confidence: 80%)
- IP geolocation services (e.g., ip-api.com)
- Resolves domain IP and looks up geographic location
- Requires internet connection and external service

### 6. **Content-Based Analysis** (Confidence: 50-75%)
- Analyzes article content for geographic keywords
- Looks for city names, port names, country references
- Examples: "Port de Douala" → `Cameroon`, "Lomé" → `Togo`

### 7. **Manual Review Queue** (Confidence: Variable)
- Unknown domains are logged for manual review
- Creates learning opportunities from human feedback
- Enables continuous system improvement

## 🎯 Learning Process

### Automatic Learning
1. **Content Analysis**: System analyzes article content for geographic indicators
2. **Pattern Recognition**: Identifies common geographic keywords and phrases
3. **Confidence Scoring**: Assigns confidence levels based on evidence strength
4. **Fallback Chain**: Tries multiple methods in order of reliability

### Manual Learning
1. **Review Queue**: Unknown domains are logged with context
2. **Human Feedback**: Administrators can provide correct mappings
3. **System Learning**: New mappings are added to known domains
4. **Persistence**: Learned mappings are stored for future use

## 📊 Confidence Levels

| Method | Confidence | Use Case |
|--------|------------|----------|
| Known Domain | 95% | Pre-configured sources |
| Country TLD | 90% | Official country domains |
| Subdomain TLD | 85% | Multi-level domains |
| IP Geolocation | 80% | External API lookup |
| Content Analysis | 50-75% | Article content analysis |
| Regional Inference | 70% | Regional TLD patterns |
| Manual Review | Variable | Human-verified mappings |

## 🔧 Implementation Features

### Content Analysis Keywords
The system recognizes geographic indicators in multiple languages:

```python
geographic_indicators = {
    'cameroon': ['douala', 'yaoundé', 'cameroon', 'cameroun', 'port autonome de douala'],
    'togo': ['lomé', 'togo', 'port autonome de lomé', 'port de lomé'],
    'france': ['paris', 'france', 'français', 'port de marseille', 'port du havre'],
    'senegal': ['dakar', 'senegal', 'port de dakar'],
    'ivory_coast': ['abidjan', 'côte d\'ivoire', 'port d\'abidjan'],
    # ... and many more
}
```

### Learning Methods
```python
# Learn from feedback
extractor.learn_from_feedback('newdomain.com', 'United States', 0.95)

# Get unknown domains report
unknown_domains = extractor.get_unknown_domains_report()
```

## 🚀 Benefits

### 1. **Automatic Adaptation**
- System learns from new domains without manual intervention
- Content analysis provides immediate geographic inference
- Reduces manual review workload

### 2. **High Accuracy**
- Multiple fallback mechanisms ensure coverage
- Confidence scoring helps prioritize results
- Human feedback improves accuracy over time

### 3. **Scalability**
- Handles unlimited new domains
- Efficient lookup mechanisms
- Minimal performance impact

### 4. **Continuous Improvement**
- Learning from user feedback
- Pattern recognition from content
- Automatic domain mapping updates

## 📈 Usage Examples

### Basic Usage
```python
from processors.source_location_extractor import SourceLocationExtractor

extractor = SourceLocationExtractor()

# Extract location from any domain
location = extractor.get_source_location_sync(crawl_result)

if location:
    print(f"Country: {location['country']}")
    print(f"Method: {location['method']}")
    print(f"Confidence: {location['confidence']}")
```

### Learning from Feedback
```python
# When you discover a new domain's location
extractor.learn_from_feedback('newmaritime.com', 'Singapore', 0.95)
```

### Review Queue Management
```python
# Get domains that need manual review
unknown_domains = extractor.get_unknown_domains_report()
for domain_info in unknown_domains:
    print(f"Domain: {domain_info['domain']}")
    print(f"Sample content: {domain_info['content_sample']}")
```

## 🔮 Future Enhancements

### 1. **Machine Learning Integration**
- Train models on geographic content patterns
- Improve content analysis accuracy
- Learn from user behavior patterns

### 2. **Database Persistence**
- Store learned mappings in database
- Share learning across crawler instances
- Maintain learning history

### 3. **Advanced APIs**
- Integration with paid geolocation services
- Domain registration data analysis
- Social media location data

### 4. **Real-time Learning**
- Learn from successful crawls
- Update mappings automatically
- Community-driven learning

## 🎯 Conclusion

The Source Location Learning System provides a robust, self-improving solution for geographic inference that:

- ✅ Handles unknown domains automatically
- ✅ Learns from content analysis
- ✅ Improves through human feedback
- ✅ Scales to unlimited domains
- ✅ Maintains high accuracy
- ✅ Reduces manual workload

This system ensures that the crawler can handle any domain, from major news sources to obscure maritime publications, while continuously improving its geographic inference capabilities.
