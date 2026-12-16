<?php
/**
 * Plugin Name: CUTA Custom Pop-up
 * Plugin URI: https://cutaactu.ca
 * Description: A customizable pop-up plugin for CUTA website with professional transit industry styling
 * Version: 1.0.1
 * Author: Jay Kumar
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class CUTAPopup {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_footer', array($this, 'display_popup'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'settings_init'));
        add_action('wp_ajax_cuta_popup_dismiss', array($this, 'dismiss_popup'));
        add_action('wp_ajax_nopriv_cuta_popup_dismiss', array($this, 'dismiss_popup'));
    }
    
    public function init() {
        // Initialize plugin
    }
    
    public function enqueue_scripts() {
        if (!$this->should_show_popup()) return;
        wp_enqueue_script('cuta-popup-js', plugin_dir_url(__FILE__) . 'cuta-popup.js', array('jquery'), '1.0.1', true);
        wp_enqueue_style('cuta-popup-css', plugin_dir_url(__FILE__) . 'cuta-popup.css', array(), '1.0.1');
        
        // Localize script for AJAX
        wp_localize_script('cuta-popup-js', 'cuta_popup_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('cuta_popup_nonce')
        ));
    }
    
    public function display_popup() {
        // Check if popup should be shown
        if (!$this->should_show_popup()) {
            return;
        }
        
        $options = get_option('cuta_popup_settings');
        $title = isset($options['popup_title']) ? $options['popup_title'] : '';
        $content = isset($options['popup_content']) ? $options['popup_content'] : '';
        $button_text = isset($options['button_text']) ? $options['button_text'] : '';
        $button_url = isset($options['button_url']) ? $options['button_url'] : '';
        $delay = isset($options['popup_delay']) ? intval($options['popup_delay']) : 3;
        
        // Get color settings
        $primary_color = isset($options['primary_color']) ? $options['primary_color'] : '#0066cc';
        $secondary_color = isset($options['secondary_color']) ? $options['secondary_color'] : '#004499';
        $accent_color = isset($options['accent_color']) ? $options['accent_color'] : '#00aa44';
        $text_color = isset($options['text_color']) ? $options['text_color'] : '#333333';
        
        ?>
        <div id="cuta-popup-overlay" class="cuta-popup-overlay" style="--primary-color: <?php echo esc_attr($primary_color); ?>; --secondary-color: <?php echo esc_attr($secondary_color); ?>; --accent-color: <?php echo esc_attr($accent_color); ?>; --text-color: <?php echo esc_attr($text_color); ?>;" data-delay="<?php echo esc_attr($delay); ?>">
            <div class="cuta-popup-container" role="dialog" aria-modal="true" aria-labelledby="cuta-popup-title" tabindex="-1">
                <div class="cuta-popup-header">
                    <button class="cuta-popup-close" type="button" aria-label="Close pop-up">&times;</button>
                </div>
                <div class="cuta-popup-content">
                    <div class="cuta-popup-icon">
                        <svg width="60" height="60" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M3 13H11L14 21L21 7L13 11L10 3L3 13Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <h2 class="cuta-popup-title" id="cuta-popup-title"><?php echo wp_kses_post($title); ?></h2>
                    <div class="cuta-popup-text"><?php echo wp_kses_post($content); ?></div>
                    <div class="cuta-popup-buttons">
                    <?php if ( ! empty( $button_url ) && ! empty( $button_text ) ) : ?>
                        <a href="<?php echo esc_url( $button_url ); ?>" class="cuta-popup-btn cuta-popup-btn-primary" target="_blank" rel="noopener noreferrer">
                            <?php echo esc_html( $button_text ); ?>
                        </a>
                <?php endif; ?>
                        <button type="button" class="cuta-popup-btn cuta-popup-btn-secondary cuta-popup-dismiss">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    private function should_show_popup() {
        // Check if user has dismissed popup recently
        if (isset($_COOKIE['cuta_popup_dismissed'])) {
            return false;
        }
        
        // Check if popup is enabled
        $options = get_option('cuta_popup_settings');
        $enabled = !empty($options['popup_enabled']);
        
        return $enabled;
    }
    
    public function dismiss_popup() {
        check_ajax_referer('cuta_popup_nonce', 'nonce');
        
        // Set cookie for 30 days
        setcookie('cuta_popup_dismissed', '1', time() + (30 * DAY_IN_SECONDS), COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true);
        
        wp_send_json_success();
    }
    
    public function add_admin_menu() {
        add_options_page(
            'CUTA Pop-up Settings',
            'CUTA Pop-up',
            'manage_options',
            'cuta_popup_settings',
            array($this, 'options_page')
        );
    }
    
    public function settings_init() {
        register_setting('cuta_popup_settings', 'cuta_popup_settings', array('sanitize_callback' => array($this, 'sanitize_settings')));
        
        add_settings_section(
            'cuta_popup_section',
            'Pop-up Configuration',
            null,
            'cuta_popup_settings'
        );
        
        // Add settings fields
        $fields = array(
            'popup_enabled' => 'Enable Pop-up',
            'popup_title' => 'Pop-up Title',
            'popup_content' => 'Pop-up Content',
            'button_text' => 'Button Text',
            'button_url' => 'Button URL',
            'popup_delay' => 'Delay (seconds)',
            'primary_color' => 'Primary Color',
            'secondary_color' => 'Secondary Color',
            'accent_color' => 'Accent Color',
            'text_color' => 'Text Color'
        );
        
        foreach ($fields as $field => $label) {
            add_settings_field(
                $field,
                $label,
                array($this, 'field_callback'),
                'cuta_popup_settings',
                'cuta_popup_section',
                array('field' => $field, 'label' => $label)
            );
        }
    }
    
    public function sanitize_settings($input) {
        $input = is_array($input) ? $input : array();
        $clean = array(
            'popup_enabled' => empty($input['popup_enabled']) ? 0 : 1,
            'popup_title' => sanitize_text_field($input['popup_title'] ?? ''),
            'popup_content' => wp_kses_post($input['popup_content'] ?? ''),
            'button_text' => sanitize_text_field($input['button_text'] ?? ''),
            'button_url' => esc_url_raw($input['button_url'] ?? ''),
            'popup_delay' => min(60, max(0, (int)($input['popup_delay'] ?? 3))),
        );
        foreach (array('primary_color'=>'#0066cc','secondary_color'=>'#004499','accent_color'=>'#00aa44','text_color'=>'#333333') as $key=>$default) {
            $clean[$key] = sanitize_hex_color($input[$key] ?? '') ?: $default;
        }
        return $clean;
    }

    public function field_callback($args) {
        $options = get_option('cuta_popup_settings');
        $field = $args['field'];
        $value = isset($options[$field]) ? $options[$field] : '';
        
        // Set default values
        $defaults = array(
            'popup_enabled' => '0',
            'popup_title' => '',
            'popup_content' => '',
            'button_text' => '',
            'button_url' => '',
            'popup_delay' => '3',
            'primary_color' => '#0066cc',
            'secondary_color' => '#004499',
            'accent_color' => '#00aa44',
            'text_color' => '#333333'
        );
        
        if (!isset($options[$field]) && isset($defaults[$field])) {
            $value = $defaults[$field];
        }
        
        switch ($field) {
            case 'popup_enabled':
                echo '<input type="checkbox" name="cuta_popup_settings[' . $field . ']" value="1" ' . checked(1, $value, false) . ' />';
                break;
            case 'popup_content':
                echo '<textarea name="cuta_popup_settings[' . $field . ']" rows="4" cols="50">' . esc_textarea($value) . '</textarea>';
                break;
            case 'primary_color':
            case 'secondary_color':
            case 'accent_color':
            case 'text_color':
                echo '<input type="color" name="cuta_popup_settings[' . $field . ']" value="' . esc_attr($value) . '" />';
                break;
            case 'popup_delay':
                echo '<input type="number" name="cuta_popup_settings[' . $field . ']" value="' . esc_attr($value) . '" min="0" max="60" />';
                break;
            default:
                echo '<input type="text" name="cuta_popup_settings[' . $field . ']" value="' . esc_attr($value) . '" class="regular-text" />';
                break;
        }
    }
    
    public function options_page() {
        ?>
        <div class="wrap">
            <h1>CUTA Pop-up Settings</h1>
            <form action="options.php" method="post">
                <?php
                settings_fields('cuta_popup_settings');
                do_settings_sections('cuta_popup_settings');
                submit_button();
                ?>
            </form>
            
            <div class="cuta-popup-preview" style="margin-top: 30px; padding: 20px; border: 1px solid #ccc; background: #f9f9f9;">
                <h3>Preview</h3>
               
                <p><strong>Note:</strong> Clear your browser cookies to test the pop-up again after dismissing it.</p>
            </div>
        </div>
        <?php
    }
}

// Initialize the plugin
new CUTAPopup();

