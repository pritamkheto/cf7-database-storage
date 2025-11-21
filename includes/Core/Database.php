<?php
/**
 * Database handler class
 *
 * @package CF7DB\Core
 */

namespace CF7DB\Core;

class Database {

    /**
     * Table name for submissions
     *
     * @var string
     */
    private $table_name;

    /**
     * Constructor
     */
    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'cf7_db_submissions';
    }

    /**
     * Create database tables
     */
    public function create_tables() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$this->table_name} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            form_id bigint(20) NOT NULL,
            form_title varchar(255) NOT NULL,
            form_data longtext NOT NULL,
            submitted_at datetime DEFAULT CURRENT_TIMESTAMP,
            user_ip varchar(100) DEFAULT NULL,
            user_agent text DEFAULT NULL,
            PRIMARY KEY  (id),
            KEY form_id (form_id),
            KEY submitted_at (submitted_at)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * Insert submission
     *
     * @param array $data Submission data
     * @return int|false Inserted ID or false on failure
     */
    public function insert_submission($data) {
        global $wpdb;

        $result = $wpdb->insert(
            $this->table_name,
            [
                'form_id' => $data['form_id'],
                'form_title' => $data['form_title'],
                'form_data' => $data['form_data'],
                'user_ip' => $data['user_ip'],
                'user_agent' => $data['user_agent'],
                'submitted_at' => current_time('mysql')
            ],
            ['%d', '%s', '%s', '%s', '%s', '%s']
        );

        return $result ? $wpdb->insert_id : false;
    }

    /**
     * Get submissions by form ID
     *
     * @param int $form_id Form ID
     * @param int $per_page Items per page
     * @param int $page_number Current page
     * @param string $search Search term
     * @return array Submissions
     */
    public function get_submissions($form_id = 0, $per_page = 20, $page_number = 1, $search = '') {
        global $wpdb;

        $offset = ($page_number - 1) * $per_page;

        $where = '1=1';

        if ($form_id > 0) {
            $where .= $wpdb->prepare(' AND form_id = %d', $form_id);
        }

        if (!empty($search)) {
            $where .= $wpdb->prepare(' AND (form_title LIKE %s OR form_data LIKE %s)',
                '%' . $wpdb->esc_like($search) . '%',
                '%' . $wpdb->esc_like($search) . '%'
            );
        }

        $sql = "SELECT * FROM {$this->table_name}
                WHERE {$where}
                ORDER BY submitted_at DESC
                LIMIT %d OFFSET %d";

        return $wpdb->get_results(
            $wpdb->prepare($sql, $per_page, $offset),
            ARRAY_A
        );
    }

    /**
     * Get total submissions count
     *
     * @param int $form_id Form ID
     * @param string $search Search term
     * @return int Total count
     */
    public function get_submissions_count($form_id = 0, $search = '') {
        global $wpdb;

        $where = '1=1';

        if ($form_id > 0) {
            $where .= $wpdb->prepare(' AND form_id = %d', $form_id);
        }

        if (!empty($search)) {
            $where .= $wpdb->prepare(' AND (form_title LIKE %s OR form_data LIKE %s)',
                '%' . $wpdb->esc_like($search) . '%',
                '%' . $wpdb->esc_like($search) . '%'
            );
        }

        $sql = "SELECT COUNT(*) FROM {$this->table_name} WHERE {$where}";

        return (int) $wpdb->get_var($sql);
    }

    /**
     * Delete submission
     *
     * @param int $id Submission ID
     * @return bool Success status
     */
    public function delete_submission($id) {
        global $wpdb;

        return $wpdb->delete(
            $this->table_name,
            ['id' => $id],
            ['%d']
        );
    }

    /**
     * Get submission by ID
     *
     * @param int $id Submission ID
     * @return array|null Submission data
     */
    public function get_submission($id) {
        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$this->table_name} WHERE id = %d", $id),
            ARRAY_A
        );
    }

    /**
     * Get table name
     *
     * @return string Table name
     */
    public function get_table_name() {
        return $this->table_name;
    }
}