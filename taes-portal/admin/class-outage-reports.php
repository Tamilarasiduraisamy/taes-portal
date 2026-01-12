<?php

class TaesOutageReports
{
    public $per_page = 20;

    public function __construct()
    {
        add_action('wp_ajax_load_outage_reports_contents', [$this, 'load_outage_reports_contents_callback']);
        add_action('wp_after_insert_post', [$this, 'set_report_name_as_title']);
        add_action('redirect_post_location', [$this, 'redirect_to_location']);
        add_action('admin_footer', [$this, 'redirect_in_parent_window']);
        add_action('wp_ajax_delete_outage_report', [$this, 'delete_outage_report_callback']);
    }

    public function get_outage_reports_data($paged = 1, $per_page = 20, $filters = [])
    {
        return $this->get_reports_data($paged, $per_page, $filters);
    }

    public function delete_outage_report_callback()
    {
        // check_ajax_referer('taes_nonce', 'nonce');

        $report_id = (int) $_REQUEST['report_id'];

        $report = get_post($report_id);
        if ($report) {
            wp_delete_post($report_id, true);
            wp_send_json_success([
                'message' => 'Report deleted successfully.',
                'reportId' => $report_id
            ]);
        } else {
            wp_send_json_error(['message' => 'Failed to delete report.']);
        }
    }

    public function redirect_in_parent_window()
    { ?>
        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', function() {
                const urlParams = new URLSearchParams(window.location.search);
                if (urlParams.get('redirect_parent') === 'true') {
                    if (window.self !== window.top) {
                        window.top.location.href = "<?php echo admin_url('admin.php?page=taes-outage-reports'); ?>";
                    } else {
                        window.location.href = "<?php echo admin_url('admin.php?page=taes-outage-reports'); ?>";
                    }
                }
            });
        </script>
<?php
    }

    public function redirect_to_location($location)
    {
        if ('outage-report' == get_post_type()) {
            if (isset($_POST['save']) || isset($_POST['publish'])) {
                return $location;
            }
        }
        return $location;
    }

    public function set_report_name_as_title($post_id)
    {
        global $wpdb;

        $post_type = get_post_type($post_id);
        if ($post_type !== 'outage-report') {
            return;
        }

        $new_title = get_the_title($post_id);
        $new_slug = sanitize_title($new_title);

        $wpdb->update(
            $wpdb->posts,
            [
                'post_title' => $new_title,
                'post_name' => $new_slug,
            ],
            ['ID' => $post_id],
            ['%s', '%s'],
            ['%d']
        );
        clean_post_cache($post_id);
    }

    public function load_outage_reports_contents_callback()
    {
        // check_ajax_referer('taes_nonce', 'nonce');

        $key = $_REQUEST['key'];
        $response = '';

        if ($key === 'outage-report') {
            $paged = isset($_REQUEST['page']) ? intval($_REQUEST['page']) : 1;

            // Get filter parameters
            $filters = [
                'search' => isset($_REQUEST['search']) ? sanitize_text_field($_REQUEST['search']) : '',
                'unit' => isset($_REQUEST['unit']) ? intval($_REQUEST['unit']) : '',
                'status' => isset($_REQUEST['status']) ? sanitize_text_field($_REQUEST['status']) : '',
                'date_from' => isset($_REQUEST['date_from']) ? sanitize_text_field($_REQUEST['date_from']) : '',
                'date_to' => isset($_REQUEST['date_to']) ? sanitize_text_field($_REQUEST['date_to']) : ''
            ];

            $reports_data = $this->get_reports_data($paged, $this->per_page, $filters);
            $data = [
                'reports' => $reports_data['reports'],
                'total_pages' => $reports_data['total_pages'],
                'current_page' => $reports_data['current_page'],
                'total_reports' => $reports_data['total_reports'],
            ];
            $response = Utils::get_template('outage-reports/outage-reports', $data);
        } elseif ($key === 'edit_report' || $key === 'new_report') {
            $report_id = isset($_REQUEST['report_id']) ? intval($_REQUEST['report_id']) : null;
            $editor_url = $report_id
                ? admin_url("post.php?post={$report_id}&action=edit&is_iframe=true")
                : admin_url("post-new.php?post_type=outage-report&is_iframe=true");

            $response = Utils::render_iframe_editor($editor_url, 'report-editor-iframe');
        }

        echo $response;
        wp_die();
    }

    // private function get_reports_data($paged = 1, $per_page = 20, $filters = [])
    // {
    //     global $wpdb;

    //     $args = [
    //         'post_type' => 'outage-report',
    //         'posts_per_page' => $per_page,
    //         'paged' => $paged,
    //         'orderby' => 'date',
    //         'order' => 'DESC',
    //         'meta_query' => []
    //     ];

    //     // Add search filter
    //     if (!empty($filters['search'])) {
    //         $search_term = $filters['search'];
    //         add_filter('posts_where', function ($where) use ($wpdb, $search_term) {
    //             $search_term = '%' . $wpdb->esc_like($search_term) . '%';
    //             $where .= $wpdb->prepare(
    //                 " AND {$wpdb->posts}.post_title LIKE %s",
    //                 $search_term
    //             );
    //             return $where;
    //         });
    //     }

    //     // Add unit filter
    //     // if (!empty($filters['unit'])) {
    //     //     $args['meta_query'][] = [
    //     //         'key' => 'unit_ids',
    //     //         'value' => '"' . $filters['unit'] . '"',
    //     //         'compare' => 'LIKE'
    //     //     ];
    //     // }

    //     // 🔹 Add unit filter
    // if (!empty($filters['unit'])) {
    //     $args['meta_query'][] = [
    //         'key'     => 'unit_ids',
    //         'value'   => $filters['unit'],
    //         'compare' => 'LIKE',  // works for serialized arrays (ACF) and CSV values
    //     ];
    // }

    //     // Add status filter
    //     if (!empty($filters['status'])) {
    //         $args['meta_query'][] = [
    //             'key' => 'status',
    //             'value' => $filters['status'],
    //             'compare' => '='
    //         ];
    //     }

    //     // Add date range filter
    //     if (!empty($filters['date_from']) || !empty($filters['date_to'])) {
    //         $date_query = [];

    //         if (!empty($filters['date_from'])) {
    //             $date_query['after'] = $filters['date_from'];
    //         }

    //         if (!empty($filters['date_to'])) {
    //             $date_query['before'] = $filters['date_to'];
    //         }

    //         $date_query['inclusive'] = true;
    //         $args['date_query'] = [$date_query];
    //     }

    //     // Execute query
    //     $query = new WP_Query($args);
    //     $reports = [];

    //     while ($query->have_posts()) {
    //         $query->the_post();
    //         $post_id = get_the_ID();

    //         $report = [
    //             'id' => $post_id,
    //             'title' => get_the_title(),
    //             'unit_ids' => get_field('unit_ids', $post_id),
    //             'file_url' => get_field('file_url', $post_id),
    //             'status' => get_field('status', $post_id),
    //             'date' => get_the_date()
    //         ];
    //         $reports[] = $report;
    //     }

    //     // Remove the search filter
    //     if (!empty($filters['search'])) {
    //         remove_all_filters('posts_where');
    //     }

    //     wp_reset_postdata();

    //     return [
    //         'reports' => $reports,
    //         'total_pages' => $query->max_num_pages,
    //         'current_page' => $paged,
    //         'total_reports' => $query->found_posts,
    //     ];
    // }



private function get_reports_data($paged = 1, $per_page = 20, $filters = [])
{
    global $wpdb;

    $args = [
        'post_type'      => 'outage-report',
        'posts_per_page' => -1, // 👈 fetch ALL posts
        'orderby'        => 'date',
        'order'          => 'DESC',
        'meta_query'     => []
    ];

    // 🔹 Keep your search, unit, status, date filters
    if (!empty($filters['search'])) {
        $search_term = $filters['search'];
        add_filter('posts_where', function ($where) use ($wpdb, $search_term) {
            $search_term = '%' . $wpdb->esc_like($search_term) . '%';
            $where .= $wpdb->prepare(
                " AND {$wpdb->posts}.post_title LIKE %s",
                $search_term
            );
            return $where;
        });
    }

    if (!empty($filters['unit'])) {
        $args['meta_query'][] = [
            'key'     => 'unit_ids',
            'value'   => $filters['unit'],
            'compare' => 'LIKE',
        ];
    }

    if (!empty($filters['status'])) {
        $args['meta_query'][] = [
            'key'     => 'status',
            'value'   => $filters['status'],
            'compare' => '=',
        ];
    }

    if (!empty($filters['date_from']) || !empty($filters['date_to'])) {
        $date_query = [];

        if (!empty($filters['date_from'])) {
            $date_query['after'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $date_query['before'] = $filters['date_to'];
        }

        $date_query['inclusive'] = true;
        $args['date_query'] = [$date_query];
    }

    // Execute query
    $query   = new WP_Query($args);
    $reports = [];

    while ($query->have_posts()) {
        $query->the_post();
        $post_id = get_the_ID();

        $reports[] = [
            'id'       => $post_id,
            'title'    => get_the_title(),
            'unit_ids' => get_field('unit_ids', $post_id),
            'file_url' => get_field('file_url', $post_id),
            'status'   => get_field('status', $post_id),
            'date'     => get_the_date('Y-m-d'), // ISO format for sorting
        ];
    }

    if (!empty($filters['search'])) {
        remove_all_filters('posts_where');
    }

    wp_reset_postdata();

    return [
        'reports'       => $reports,
        'total_reports' => count($reports),
    ];
}











}
