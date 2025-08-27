<?php
/**
 * Plugin Name: CUTA Custom Pop-up
 * Plugin URI: https://cutaactu.ca
 * Description: A customizable pop-up plugin for CUTA website with professional transit industry styling
 * Version: 1.0.0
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
        wp_enqueue_script('cuta-popup-js', plugin_dir_url(__FILE__) . 'cuta-popup.js', array('jquery'), '1.0.0', true);
        wp_enqueue_style('cuta-popup-css', plugin_dir_url(__FILE__) . 'cuta-popup.css', array(), '1.0.0');
        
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
            <div class="cuta-popup-container">
                <div class="cuta-popup-header">
                    <button class="cuta-popup-close" type="button">&times;</button>
                </div>
                <div class="cuta-popup-content">
                    <div class="cuta-popup-icon">
                        <svg width="60" height="60" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M3 13H11L14 21L21 7L13 11L10 3L3 13Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <h2 class="cuta-popup-title"><?php echo wp_kses_post($title); ?></h2>
                    <p class="cuta-popup-text"><?php echo wp_kses_post($content); ?></p>
                 <?php if ( ! empty( $button_url ) && ! empty( $button_text ) ) : ?>
                    <div class="cuta-popup-buttons">
                        <a href="<?php echo esc_url( $button_url ); ?>" class="cuta-popup-btn cuta-popup-btn-primary" target="_blank">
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
        $enabled = isset($options['popup_enabled']) ? $options['popup_enabled'] : true;
        
        return $enabled;
    }
    
    public function dismiss_popup() {
        check_ajax_referer('cuta_popup_nonce', 'nonce');
        
        // Set cookie for 30 days
        // setcookie('cuta_popup_dismissed', '1', time() + (30 * DAY_IN_SECONDS), COOKIEPATH, COOKIE_DOMAIN);
        
        wp_die();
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
        register_setting('cuta_popup_settings', 'cuta_popup_settings');
        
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
    
    public function field_callback($args) {
        $options = get_option('cuta_popup_settings');
        $field = $args['field'];
        $value = isset($options[$field]) ? $options[$field] : '';
        
        // Set default values
        $defaults = array(
            'popup_enabled' => '1',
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
        
        if (empty($value) && isset($defaults[$field])) {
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

// Create CSS file content
function cuta_popup_create_css_file() {
    $css_content = '
/* CUTA Pop-up Styles */
.cuta-popup-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(5px);
    z-index: 999999;
    display: none;
    justify-content: center;
    align-items: center;
    animation: fadeIn 0.3s ease-in-out;
}

.cuta-popup-overlay.show {
    display: flex;
}

.cuta-popup-container {
    background: white;
    border-radius: 12px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    max-width: 480px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
    animation: slideUp 0.4s ease-out;
}

.cuta-popup-header {
    position: relative;
    padding: 15px 20px 0;
}

.cuta-popup-close {
    position: absolute;
    top: 15px;
    right: 20px;
    background: none;
    border: none;
    font-size: 28px;
    color: #999;
    cursor: pointer;
    padding: 0;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.cuta-popup-close:hover {
    background: #f5f5f5;
    color: #666;
    transform: scale(1.1);
}

.cuta-popup-content {
    padding: 20px 30px 30px;
    text-align: center;
}

.cuta-popup-icon {
    color: var(--primary-color, #0066cc);
    margin-bottom: 20px;
}

.cuta-popup-icon svg {
    display: block;
    margin: 0 auto;
}

.cuta-popup-title {
    font-size: 28px;
    font-weight: bold;
    color: var(--text-color, #333);
    margin: 0 0 15px 0;
    line-height: 1.3;
}

.cuta-popup-text {
    font-size: 16px;
    color: var(--text-color, #333);
    line-height: 1.6;
    margin: 0 0 25px 0;
    opacity: 0.8;
}

.cuta-popup-buttons {
    display: flex;
    gap: 12px;
    justify-content: center;
    flex-wrap: wrap;
}

.cuta-popup-btn {
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 140px;
}

.cuta-popup-btn-primary {
    background: var(--primary-color, #0066cc);
    color: white;
}

.cuta-popup-btn-primary:hover {
    background: var(--secondary-color, #004499);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 102, 204, 0.3);
    color: white;
    text-decoration: none;
}

.cuta-popup-btn-secondary {
    background: transparent;
    color: var(--text-color, #333);
    border: 2px solid #ddd;
}

.cuta-popup-btn-secondary:hover {
    background: #f5f5f5;
    border-color: #bbb;
    transform: translateY(-1px);
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(50px) scale(0.9);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

@media (max-width: 600px) {
    .cuta-popup-container {
        margin: 20px;
        width: calc(100% - 40px);
    }
    
    .cuta-popup-content {
        padding: 15px 20px 25px;
    }
    
    .cuta-popup-title {
        font-size: 24px;
    }
    
    .cuta-popup-text {
        font-size: 15px;
    }
    
    .cuta-popup-buttons {
        flex-direction: column;
        align-items: stretch;
    }
    
    .cuta-popup-btn {
        width: 100%;
        min-width: auto;
    }
}
';

    // Create CSS file in plugin directory
    $css_file = plugin_dir_path(__FILE__) . 'cuta-popup.css';
    file_put_contents($css_file, $css_content);
}

// Create JS file content
function cuta_popup_create_js_file() {
    $js_content = '
jQuery(document).ready(function($) {
    var popup = $("#cuta-popup-overlay");
    var delay = parseInt(popup.data("delay")) * 1000 || 3000;
    
    // Show popup after delay
    setTimeout(function() {
        popup.addClass("show");
    }, delay);
    
    // Close popup handlers
    $(".cuta-popup-close, .cuta-popup-dismiss").on("click", function(e) {
        e.preventDefault();
        closePopup();
    });
    
    // Close on overlay click
    popup.on("click", function(e) {
        if (e.target === this) {
            closePopup();
        }
    });
    
    // Close on escape key
    $(document).on("keydown", function(e) {
        if (e.keyCode === 27 && popup.hasClass("show")) {
            closePopup();
        }
    });
    
    function closePopup() {
        popup.removeClass("show");
        
        // Send AJAX request to dismiss popup
        $.ajax({
            url: cuta_popup_ajax.ajax_url,
            type: "POST",
            data: {
                action: "cuta_popup_dismiss",
                nonce: cuta_popup_ajax.nonce
            }
        });
    }
});
';

    // Create JS file in plugin directory
    $js_file = plugin_dir_path(__FILE__) . 'cuta-popup.js';
    file_put_contents($js_file, $js_content);
}

// Create files on activation
register_activation_hook(__FILE__, 'cuta_popup_activate');
function cuta_popup_activate() {
    cuta_popup_create_css_file();
    cuta_popup_create_js_file();
}

// Create files if they don't exist
if (!file_exists(plugin_dir_path(__FILE__) . 'cuta-popup.css')) {
    cuta_popup_create_css_file();
}
if (!file_exists(plugin_dir_path(__FILE__) . 'cuta-popup.js')) {
    cuta_popup_create_js_file();
}
?>