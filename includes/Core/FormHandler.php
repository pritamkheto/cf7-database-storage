<?php
/**
 * Contact Form 7 submission handler
 *
 * @package CF7DB\Core
 */

namespace CF7DB\Core;

class FormHandler {

    /**
     * Database instance
     *
     * @var Database
     */
    private $database;

    /**
     * Constructor
     */
    public function __construct() {
        $this->database = new Database();
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('wpcf7_before_send_mail', [$this, 'save_submission'], 10, 1);
    }

    /**
     * Save form submission
     *
     * @param object $contact_form CF7 contact form object
     */
    public function save_submission($contact_form) {
        // Check if storage is enabled for this form
        $form_id = $contact_form->id();

        if (!$this->is_storage_enabled($form_id)) {
            return;
        }

        // Get submission data
        $submission = \WPCF7_Submission::get_instance();

        if (!$submission) {
            return;
        }

        $posted_data = $submission->get_posted_data();

        // Prepare data
        $data = [
            'form_id' => $form_id,
            'form_title' => $contact_form->title(),
            'form_data' => json_encode($posted_data),
            'user_ip' => $this->get_user_ip(),
            'user_agent' => $this->get_user_agent()
        ];

        // Insert to database
        $this->database->insert_submission($data);
    }

    /**
     * Check if storage is enabled for form
     *
     * @param int $form_id Form ID
     * @return bool
     */
    private function is_storage_enabled($form_id) {
        $enabled_forms = get_option('cf7db_enabled_forms', []);

        // If no settings exist, enable for all forms by default
        if (empty($enabled_forms)) {
            return true;
        }

        return in_array($form_id, $enabled_forms);
    }

    /**
     * Get user IP address
     *
     * @return string
     */
    private function get_user_ip() {
        $ip = '';

        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        }

        return sanitize_text_field($ip);
    }

    /**
     * Get user agent
     *
     * @return string
     */
    private function get_user_agent() {
        return sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? '');
    }
}