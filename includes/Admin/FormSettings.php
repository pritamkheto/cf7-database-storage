<?php

/**
 * Form-specific settings
 *
 * @package CF7DB\Admin
 */

namespace CF7DB\Admin;

class FormSettings
{

    /**
     * Summary of __construct
     */
    public function __construct()
    {
        $this->init_hooks();
    }

    /**
     * Summary of init_hooks
     * @return void
     */
    private function init_hooks()
    {
        add_filter('wpcf7_editor_panels', [$this, 'add_settings_panel']);
        add_action('wpcf7_save_contact_form', [$this, 'save_form_settings']);
    }

    /**
     * Add settings panel to CF7 form editor
     *
     * @param array $panels Existing panels
     * @return array Modified panels
     */
    public function add_settings_panel($panels)
    {
        $panels['cf7db-panel'] = [
            'title' => __('Database Storage', 'cf7-db-storage'),
            'callback' => [$this, 'render_settings_panel']
        ];

        return $panels;
    }

    /**
     * Render settings panel
     *
     * @param object $contact_form CF7 contact form object
     */
    public function render_settings_panel($contact_form)
    {
        $form_id = $contact_form->id();
        $enabled_forms = get_option('cf7db_enabled_forms', []);
        $is_enabled = in_array($form_id, $enabled_forms);

?>
        <h2><?php _e('Database Storage Settings', 'cf7-db-storage'); ?></h2>

        <fieldset>
            <legend><?php _e('Save form submissions to database', 'cf7-db-storage'); ?></legend>

            <label for="cf7db-enable-storage">
                <input
                    type="checkbox"
                    id="cf7db-enable-storage"
                    name="cf7db_enable_storage"
                    value="1"
                    <?php checked($is_enabled, true); ?>>
                <?php _e('Enable database storage for this form', 'cf7-db-storage'); ?>
            </label>

            <p class="description">
                <?php _e('When enabled, all submissions from this form will be stored in the database and accessible from the CF7 Submissions menu.', 'cf7-db-storage'); ?>
            </p>
        </fieldset>

        <?php if ($is_enabled): ?>
            <fieldset style="margin-top: 20px;">
                <legend><?php _e('Storage Information', 'cf7-db-storage'); ?></legend>

                <?php
                global $wpdb;
                $table_name = $wpdb->prefix . 'cf7_db_submissions';
                $count = $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM {$table_name} WHERE form_id = %d",
                    $form_id
                ));
                ?>

                <p>
                    <strong><?php _e('Total Submissions:', 'cf7-db-storage'); ?></strong>
                    <?php echo number_format($count); ?>
                </p>

                <p>
                    <a href="<?php echo admin_url('admin.php?page=cf7-submissions'); ?>" class="button button-secondary">
                        <?php _e('View All Submissions', 'cf7-db-storage'); ?>
                    </a>
                </p>
            </fieldset>
        <?php endif; ?>
<?php
    }

    /**
     * Save form settings
     *
     * @param object $contact_form CF7 contact form object
     */
    public function save_form_settings($contact_form)
    {
        $form_id = $contact_form->id();
        $enabled_forms = get_option('cf7db_enabled_forms', []);

        $enable_storage = isset($_POST['cf7db_enable_storage']) && $_POST['cf7db_enable_storage'] == '1';

        if ($enable_storage) {
            if (!in_array($form_id, $enabled_forms)) {
                $enabled_forms[] = $form_id;
            }
        } else {
            $enabled_forms = array_diff($enabled_forms, [$form_id]);
        }

        update_option('cf7db_enabled_forms', array_values($enabled_forms));
    }
}
