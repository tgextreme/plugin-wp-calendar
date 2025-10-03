<?php
/**
 * Language Detector for WP Calendar Manager
 * 
 * This class helps detect and set the appropriate language based on WordPress settings
 */
class WP_Calendar_Language_Detector {
    
    private $supported_languages = array(
        'en_US' => 'English',
        'es_ES' => 'Español',
        'es_MX' => 'Español (México)',
        'es_AR' => 'Español (Argentina)',
        'es_CO' => 'Español (Colombia)',
        'es_VE' => 'Español (Venezuela)'
    );
    
    /**
     * Get the best language match for the user
     */
    public function get_user_language() {
        $locale = get_locale();
        
        // Direct match
        if (isset($this->supported_languages[$locale])) {
            return $locale;
        }
        
        // Language family match (es_* -> es_ES)
        $language_family = substr($locale, 0, 2);
        if ($language_family === 'es') {
            return 'es_ES';
        }
        
        // Default to English
        return 'en_US';
    }
    
    /**
     * Get language name for display
     */
    public function get_language_name($locale = null) {
        if (!$locale) {
            $locale = $this->get_user_language();
        }
        
        return isset($this->supported_languages[$locale]) 
            ? $this->supported_languages[$locale] 
            : 'English';
    }
    
    /**
     * Check if current language is Spanish variant
     */
    public function is_spanish() {
        $locale = $this->get_user_language();
        return substr($locale, 0, 2) === 'es';
    }
    
    /**
     * Get all supported languages
     */
    public function get_supported_languages() {
        return $this->supported_languages;
    }
}