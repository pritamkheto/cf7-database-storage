<?php

/**
 * Admin menu and interface
 *
 * @package CF7DB\Admin
 */

namespace CF7DB\Admin;

use CF7DB\Core\Database;

class AdminMenu
{

    /**
     * Database instance
     *
     * @var Database
     */
    private $database;
    /**
     * Summary of __construct
     */
    public function __construct()
    {
        $this->database = new Database();
        $this->init_hooks();
    }

    /**
     * Summary of init_hooks
     * @return void
     */
    private function init_hooks()
    {
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('wp_ajax_cf7db_get_submissions', [$this, 'ajax_get_submissions']);
        add_action('wp_ajax_cf7db_delete_submission', [$this, 'ajax_delete_submission']);
        add_action('wp_ajax_cf7db_export_csv', [$this, 'ajax_export_csv']);
    }

    /**
     * Summary of add_admin_menu
     * @return void
     */
    public function add_admin_menu()
    {
        add_submenu_page(
            'wpcf7',
            __('CF7 Submissions', 'cf7-db-storage'),
            __('Submissions', 'cf7-db-storage'),
            'manage_options',
            'cf7-submissions',
            [$this, 'render_submissions_page']
        );
    }

    /**
     * Summary of enqueue_assets
     * @param mixed $hook
     * @return void
     */
    public function enqueue_assets($hook)
    {
        if ('contact_page_cf7-submissions' !== $hook) {
            return;
        }
        wp_enqueue_script(
            'cf7db-admin',
            CF7DB_PLUGIN_URL . 'assets/admin.js',
            ['jquery'],
            CF7DB_VERSION,
            true
        );
        wp_enqueue_style(
            'cf7db-admin',
            CF7DB_PLUGIN_URL . 'assets/admin.css',
            [],
            CF7DB_VERSION
        );

        wp_localize_script('cf7db-admin', 'cf7dbAdmin', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('cf7db_nonce'),
            'forms' => $this->get_cf7_forms(),
            'strings' => [
                'confirmDelete' => __('Are you sure you want to delete this submission?', 'cf7-db-storage'),
                'deleteSuccess' => __('Submission deleted successfully', 'cf7-db-storage'),
                'deleteFailed' => __('Failed to delete submission', 'cf7-db-storage'),
                'loadFailed' => __('Failed to load submissions', 'cf7-db-storage')
            ]
        ]);
    }

    /**
     * Get all CF7 forms
     *
     * @return array
     */
    private function get_cf7_forms()
    {
        $forms = get_posts([
            'post_type' => 'wpcf7_contact_form',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ]);

        $forms_array = [];
        foreach ($forms as $form) {
            $forms_array[] = [
                'id' => $form->ID,
                'title' => $form->post_title
            ];
        }

        return $forms_array;
    }

    /**
     * Summary of render_submissions_page
     * @return void
     */
    public function render_submissions_page()
    {
?>
        <div class="wrap cf7db-wrap">
            <h1><?php _e('Contact Form 7 Submissions', 'cf7-db-storage'); ?></h1>

            <div id="cf7db-app">
                <div class="cf7db-filters">
                    <div class="cf7db-filter-group">
                        <label><?php _e('Filter by Form:', 'cf7-db-storage'); ?></label>
                        <select id="cf7db-form-filter">
                            <option value="0"><?php _e('All Forms', 'cf7-db-storage'); ?></option>
                            <?php foreach ($this->get_cf7_forms() as $form): ?>
                                <option value="<?php echo esc_attr($form['id']); ?>">
                                    <?php echo esc_html($form['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="cf7db-filter-group">
                        <label><?php _e('Search:', 'cf7-db-storage'); ?></label>
                        <input
                            type="text"
                            id="cf7db-search"
                            placeholder="<?php _e('Search submissions...', 'cf7-db-storage'); ?>">
                    </div>

                    <div class="cf7db-filter-group">
                        <button id="cf7db-export-btn" class="button button-secondary">
                            <span class="dashicons dashicons-download"></span>
                            <?php _e('Export CSV', 'cf7-db-storage'); ?>
                        </button>
                    </div>
                </div>

                <div id="cf7db-loading" class="cf7db-loading" style="display:none;">
                    <span class="spinner is-active"></span>
                    <?php _e('Loading...', 'cf7-db-storage'); ?>
                </div>

                <div id="cf7db-no-data" class="cf7db-no-data" style="display:none;">
                    <span class="dashicons dashicons-info"></span>
                    <p><?php _e('No submissions found.', 'cf7-db-storage'); ?></p>
                </div>

                <div id="cf7db-table-container" class="cf7db-table-container" style="display:none;">
                    <table class="wp-list-table widefat fixed striped cf7db-table">
                        <thead>
                            <tr>
                                <th class="cf7db-col-id"><?php _e('ID', 'cf7-db-storage'); ?></th>
                                <th class="cf7db-col-form"><?php _e('Form', 'cf7-db-storage'); ?></th>
                                <th class="cf7db-col-data"><?php _e('Data', 'cf7-db-storage'); ?></th>
                                <th class="cf7db-col-date"><?php _e('Date', 'cf7-db-storage'); ?></th>
                                <th class="cf7db-col-actions"><?php _e('Actions', 'cf7-db-storage'); ?></th>
                            </tr>
                        </thead>
                        <tbody id="cf7db-submissions-body">
                            <!-- Submissions will be loaded here via JavaScript -->
                        </tbody>
                    </table>

                    <div id="cf7db-pagination" class="cf7db-pagination">
                        <button id="cf7db-prev-btn" class="button">
                            <?php _e('Previous', 'cf7-db-storage'); ?>
                        </button>

                        <span id="cf7db-page-info" class="cf7db-page-info"></span>

                        <button id="cf7db-next-btn" class="button">
                            <?php _e('Next', 'cf7-db-storage'); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
<?php
    }

    /**
     * Summary of ajax_get_submissions
     * @return void
     */
    public function ajax_get_submissions()
    {
        check_ajax_referer('cf7db_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        $form_id = intval($_POST['form_id'] ?? 0);
        $page = intval($_POST['page'] ?? 1);
        $search = sanitize_text_field($_POST['search'] ?? '');
        $per_page = 20;

        $submissions = $this->database->get_submissions($form_id, $per_page, $page, $search);
        $total = $this->database->get_submissions_count($form_id, $search);

        wp_send_json_success([
            'submissions' => $submissions,
            'total' => $total,
            'total_pages' => ceil($total / $per_page)
        ]);
    }

    /**
     * Summary of ajax_delete_submission
     * @return void
     */
    public function ajax_delete_submission()
    {
        check_ajax_referer('cf7db_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        $id = intval($_POST['id'] ?? 0);

        if ($this->database->delete_submission($id)) {
            wp_send_json_success('Deleted successfully');
        } else {
            wp_send_json_error('Failed to delete');
        }
    }

    /**
     * Summary of ajax_export_csv
     * @return never
     */
    public function ajax_export_csv()
    {
        check_ajax_referer('cf7db_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }

        $form_id = intval($_GET['form_id'] ?? 0);
        $search = sanitize_text_field($_GET['search'] ?? '');

        $submissions = $this->database->get_submissions($form_id, 9999, 1, $search);

        if (empty($submissions)) {
            wp_die('No data to export');
        }

        // Set headers for CSV download
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=cf7-submissions-' . date('Y-m-d') . '.csv');

        $output = fopen('php://output', 'w');

        // Get all possible field names
        $fields = ['ID', 'Form', 'Date', 'IP Address'];
        $data_fields = [];

        foreach ($submissions as $submission) {
            $form_data = json_decode($submission['form_data'], true);
            if (is_array($form_data)) {
                foreach ($form_data as $key => $value) {
                    if (!in_array($key, $data_fields)) {
                        $data_fields[] = $key;
                    }
                }
            }
        }

        $fields = array_merge($fields, $data_fields);

        // Write header
        fputcsv($output, $fields);

        // Write data
        foreach ($submissions as $submission) {
            $form_data = json_decode($submission['form_data'], true);
            $row = [
                $submission['id'],
                $submission['form_title'],
                $submission['submitted_at'],
                $submission['user_ip']
            ];

            foreach ($data_fields as $field) {
                $value = isset($form_data[$field]) ? $form_data[$field] : '';
                if (is_array($value)) {
                    $value = implode(', ', $value);
                }
                $row[] = $value;
            }

            fputcsv($output, $row);
        }

        fclose($output);
        exit;
    }
}
