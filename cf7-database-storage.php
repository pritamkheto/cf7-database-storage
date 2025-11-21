<?php
/**
 * Plugin Name: CF7 Database Storage
 * Description: Store Contact Form 7 submissions to database with advanced admin management
 * Version: 1.0.0
 * Author: Pritam Kheto
 * License: GPL v2 or later
 * Text Domain: cf7-db-storage
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('CF7DB_VERSION', '1.0.0');
define('CF7DB_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CF7DB_PLUGIN_URL', plugin_dir_url(__FILE__));
define('CF7DB_PLUGIN_FILE', __FILE__);

// Require Composer autoloader
require_once CF7DB_PLUGIN_DIR . 'vendor/autoload.php';

/**
 * Main plugin class
 */
final class CF7_Database_Storage {

    /**
     * Plugin instance
     *
     * @var CF7_Database_Storage
     */
    private static $instance = null;

    /**
     * Get plugin instance
     *
     * @return CF7_Database_Storage
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        register_activation_hook(CF7DB_PLUGIN_FILE, [$this, 'activate']);
        register_deactivation_hook(CF7DB_PLUGIN_FILE, [$this, 'deactivate']);

        add_action('plugins_loaded', [$this, 'init']);
    }

    /**
     * Initialize plugin
     */
    public function init() {
        // Check if Contact Form 7 is active
        if (!class_exists('WPCF7')) {
            add_action('admin_notices', [$this, 'cf7_missing_notice']);
            return;
        }

        // Initialize components
        new \CF7DB\Core\Database();
        new \CF7DB\Core\FormHandler();
        new \CF7DB\Admin\AdminMenu();
        new \CF7DB\Admin\FormSettings();
    }

    /**
     * Plugin activation
     */
    public function activate() {
        $database = new \CF7DB\Core\Database();
        $database->create_tables();

        // Set default options
        if (!get_option('cf7db_version')) {
            add_option('cf7db_version', CF7DB_VERSION);
        }
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Cleanup if needed
    }

    /**
     * Show admin notice if CF7 is not active
     */
    public function cf7_missing_notice() {
        ?>
        <div class="notice notice-error">
            <p><?php _e('CF7 Database Storage requires Contact Form 7 to be installed and active.', 'cf7-db-storage'); ?></p>
        </div>
        <?php
    }
}

// Initialize plugin
function cf7db_init() {
    return CF7_Database_Storage::get_instance();
}

// Start the plugin
cf7db_init();