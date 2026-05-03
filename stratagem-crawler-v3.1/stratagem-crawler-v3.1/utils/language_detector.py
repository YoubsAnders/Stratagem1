"""
Dynamic Language Detection Utility

This module provides sophisticated language detection capabilities for French and English content.
It uses multiple detection methods including SpaCy language detection, word frequency analysis,
and character-based analysis for accurate language identification.
"""

import logging
from typing import Optional

logger = logging.getLogger(__name__)


class DynamicLanguageDetector:
    """Dynamic language detector with multiple detection methods"""
    
    def __init__(self, en_nlp=None):
        """Initialize the language detector with optional SpaCy model"""
        self.en_nlp = en_nlp
        
        # Enhanced French indicators
        self.french_indicators = [
            # Articles
            'le', 'la', 'les', 'un', 'une', 'des', 'du', 'de', 'd\'',
            # Prepositions
            'à', 'au', 'aux', 'pour', 'avec', 'sur', 'sous', 'dans', 'par',
            # Common verbs
            'est', 'sont', 'avoir', 'être', 'faire', 'aller', 'venir', 'voir',
            # Common words
            'que', 'qui', 'dont', 'où', 'quand', 'comment', 'pourquoi',
            # French-specific characters and patterns
            'ç', 'é', 'è', 'ê', 'ë', 'à', 'â', 'ä', 'ô', 'ö', 'ù', 'û', 'ü', 'ÿ'
        ]
        
        # English indicators
        self.english_indicators = [
            'the', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with',
            'by', 'from', 'up', 'about', 'into', 'through', 'during', 'before',
            'after', 'above', 'below', 'between', 'among', 'is', 'are', 'was', 'were',
            'have', 'has', 'had', 'do', 'does', 'did', 'will', 'would', 'could', 'should'
        ]
        
        # French-specific characters
        self.french_chars = 'çéèêëàâäôöùûüÿ'
    
    def detect_language(self, text: str, context: str = "general") -> str:
        """
        Detect language of the text using multiple methods
        
        Args:
            text: Text to analyze
            context: Context for logging (e.g., "semantic_matcher", "entity_extractor")
            
        Returns:
            Language code ('fr' or 'en')
        """
        if not text or len(text.strip()) < 10:
            return 'en'  # Default fallback
        
        text_lower = text.lower()
        
        # Method 1: SpaCy language detection (if available)
        spacy_result = self._detect_with_spacy(text, context)
        if spacy_result:
            return spacy_result
        
        # Method 2: Word frequency analysis
        french_score, english_score = self._analyze_word_frequency(text_lower)
        
        # Method 3: Character-based analysis
        accent_ratio = self._analyze_characters(text)
        
        # Decision logic
        french_score += (accent_ratio * 10)  # Boost for accents
        
        # Threshold-based decision
        if french_score >= 3 or accent_ratio > 0.02:  # 2% accent threshold
            logger.debug(f"🌍 {context} - Dynamic detection: French (score: {french_score:.2f}, accents: {accent_ratio:.3f})")
            return 'fr'
        elif english_score >= 2:
            logger.debug(f"🌍 {context} - Dynamic detection: English (score: {english_score})")
            return 'en'
        else:
            # Default to English if unclear
            logger.debug(f"🌍 {context} - Dynamic detection: Defaulting to English (fr: {french_score:.2f}, en: {english_score})")
            return 'en'
    
    def _detect_with_spacy(self, text: str, context: str) -> Optional[str]:
        """Detect language using SpaCy model"""
        try:
            if self.en_nlp:
                doc = self.en_nlp(text[:1000])  # Use first 1000 chars for speed
                if hasattr(doc, 'lang_') and doc.lang_:
                    detected_lang = doc.lang_
                    if detected_lang in ['fr', 'en']:
                        logger.debug(f"🌍 {context} - SpaCy detected language: {detected_lang}")
                        return detected_lang
        except Exception as e:
            logger.debug(f"{context} - SpaCy language detection failed: {e}")
        return None
    
    def _analyze_word_frequency(self, text_lower: str) -> tuple[float, int]:
        """Analyze word frequency for French and English indicators"""
        words = text_lower.split()
        
        # Count French indicators
        french_count = 0
        for word in words:
            if word in self.french_indicators:
                french_count += 1
            # Check for French-specific characters
            elif any(char in word for char in self.french_chars):
                french_count += 0.5  # Partial score for accented characters
        
        # Count English indicators
        english_count = sum(1 for word in words if word in self.english_indicators)
        
        return french_count, english_count
    
    def _analyze_characters(self, text: str) -> float:
        """Analyze character patterns for language detection"""
        accented_chars = sum(1 for char in text if char in self.french_chars)
        total_chars = len(text.replace(' ', ''))
        return accented_chars / total_chars if total_chars > 0 else 0


# Global instance for shared use
_language_detector = None


def get_language_detector(en_nlp=None) -> DynamicLanguageDetector:
    """Get or create the global language detector instance"""
    global _language_detector
    if _language_detector is None:
        _language_detector = DynamicLanguageDetector(en_nlp)
    return _language_detector


def detect_language(text: str, context: str = "general", en_nlp=None) -> str:
    """
    Convenience function for language detection
    
    Args:
        text: Text to analyze
        context: Context for logging
        en_nlp: Optional SpaCy model
        
    Returns:
        Language code ('fr' or 'en')
    """
    detector = get_language_detector(en_nlp)
    return detector.detect_language(text, context)
