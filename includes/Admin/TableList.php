<?php
namespace CF7DBS\Admin;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class TableList extends \WP_List_Table {

    public function __construct() {
        parent::__construct( [
            'singular' => 'submission',
            'plural'   => 'submissions',
            'ajax'     => false
        ] );
    }

    public function get_columns() {
        return [
            'cb' => '<input type="checkbox" />',
            'id' => 'ID',
            'form_title' => 'Form Title',
            'submitted_at' => 'Date',
            'submitted_data' => 'Data'
        ];
    }

    protected function column_cb( $item ) {
        return sprintf( '<input type="checkbox" name="bulk[]\" value="%s" />', $item['id'] );
    }

    public function prepare_items() {
        global $wpdb;
        $table = $wpdb->prefix . 'cf7_db_submissions';

        $per_page = 20;
        $current_page = $this->get_pagenum();
        $offset = ( $current_page - 1 ) * $per_page;

        $search = isset( $_REQUEST['s'] ) ? sanitize_text_field( $_REQUEST['s'] ) : '';
        $from   = isset( $_GET['from'] ) ? sanitize_text_field( $_GET['from'] ) : '';
        $to     = isset( $_GET['to'] ) ? sanitize_text_field( $_GET['to'] ) : '';
        $form_id= isset( $_GET['form_id'] ) ? intval( $_GET['form_id'] ) : '';

        $where_clauses = [];
        $params = [];

        if ( $search ) {
            $where_clauses[] = "submitted_data LIKE %s";
            $params[] = '%' . $wpdb->esc_like( $search ) . '%';
        }
        if ( $from ) {
            $where_clauses[] = "submitted_at >= %s";
            $params[] = $from . ' 00:00:00';
        }
        if ( $to ) {
            $where_clauses[] = "submitted_at <= %s";
            $params[] = $to . ' 23:59:59';
        }
        if ( $form_id ) {
            $where_clauses[] = "form_id = %d";
            $params[] = $form_id;
        }

        $where_sql = '';
        if ( ! empty( $where_clauses ) ) {
            $where_sql = 'WHERE ' . implode( ' AND ', $where_clauses );
        }

        // total
        if ( ! empty( $params ) ) {
            $total = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} {$where_sql}", $params ) );
        } else {
            $total = $wpdb->get_var( "SELECT COUNT(*) FROM {$table} {$where_sql}" );
        }

        // items
        if ( ! empty( $params ) ) {
            $query = $wpdb->prepare( "SELECT * FROM {$table} {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d", array_merge( $params, [ $per_page, $offset ] ) );
        } else {
            $query = $wpdb->prepare( "SELECT * FROM {$table} {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d", $per_page, $offset );
        }

        $items = $wpdb->get_results( $query, ARRAY_A );

        $this->items = $items;

        $this->set_pagination_args( [
            'total_items' => $total,
            'per_page'    => $per_page,
            'total_pages' => ceil( $total / $per_page )
        ] );
    }

    public function column_default( $item, $column_name ) {
        switch ( $column_name ) {
            case 'id':
            case 'form_title':
            case 'submitted_at':
                return esc_html( $item[ $column_name ] );
            case 'submitted_data':
                $data = @maybe_unserialize( $item['submitted_data'] );
                if ( is_array( $data ) ) {
                    $out = '<div style="max-height:90px; overflow:auto;"><pre>' . esc_html( print_r( $data, true ) ) . '</pre></div>';
                } else {
                    $out = '<div><pre>' . esc_html( $data ) . '</pre></div>';
                }
                return $out;
            default:
                return print_r( $item, true );
        }
    }

    // build query used for export (no limit)
    public function get_filtered_query( $limited = true ) {
        global $wpdb;
        $table = $wpdb->prefix . 'cf7_db_submissions';

        $search = isset( $_REQUEST['s'] ) ? sanitize_text_field( $_REQUEST['s'] ) : '';
        $from   = isset( $_GET['from'] ) ? sanitize_text_field( $_GET['from'] ) : '';
        $to     = isset( $_GET['to'] ) ? sanitize_text_field( $_GET['to'] ) : '';
        $form_id= isset( $_GET['form_id'] ) ? intval( $_GET['form_id'] ) : '';

        $where_clauses = [];
        $params = [];

        if ( $search ) {
            $where_clauses[] = "submitted_data LIKE %s";
            $params[] = '%' . $wpdb->esc_like( $search ) . '%';
        }
        if ( $from ) {
            $where_clauses[] = "submitted_at >= %s";
            $params[] = $from . ' 00:00:00';
        }
        if ( $to ) {
            $where_clauses[] = "submitted_at <= %s";
            $params[] = $to . ' 23:59:59';
        }
        if ( $form_id ) {
            $where_clauses[] = "form_id = %d";
            $params[] = $form_id;
        }

        $where_sql = '';
        if ( ! empty( $where_clauses ) ) {
            $where_sql = 'WHERE ' . implode( ' AND ', $where_clauses );
        }

        if ( $limited ) {
            $per_page = 20;
            $current_page = isset($_GET['paged']) ? max(1,intval($_GET['paged'])) : 1;
            $offset = ($current_page - 1) * $per_page;
            if ( ! empty( $params ) ) {
                return $wpdb->prepare( "SELECT * FROM {$table} {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d", array_merge( $params, [ $per_page, $offset ] ) );
            }
            return $wpdb->prepare( "SELECT * FROM {$table} {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d", $per_page, $offset );
        } else {
            if ( ! empty( $params ) ) {
                return $wpdb->prepare( "SELECT * FROM {$table} {$where_sql} ORDER BY id DESC", $params );
            }
            return "SELECT * FROM {$table} {$where_sql} ORDER BY id DESC";
        }
    }
}
