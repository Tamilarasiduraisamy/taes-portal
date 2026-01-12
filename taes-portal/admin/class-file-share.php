<?php

class TaesFileShare
{
    public $per_page = 20;

    public function __construct()
    {
        add_action('wp_ajax_load_file_share_contents', [$this, 'load_file_share_contents_callback']);
        add_action('wp_ajax_delete_file_share', [$this, 'delete_file_share_callback']);
        add_action('init', [$this, 'schedule_file_share_cleanup']);
        add_action('file_share_cleanup', [$this, 'cleanup_expired_file_shares']);
    }

    /**
     * Schedule the cleanup event for file shares if not already scheduled
     */
    public function schedule_file_share_cleanup()
    {
        if (!wp_next_scheduled('file_share_cleanup')) {
            wp_schedule_event(time(), 'daily', 'file_share_cleanup');
        }
    }

    /**
     * Clean up file shares older than 90 days
     */
    public function cleanup_expired_file_shares()
    {
        $args = [
            'post_type' => 'file-share',
            'posts_per_page' => -1,
            'meta_query' => [
                [
                    'key' => '_wp_date_created',
                    'value' => date('Y-m-d', strtotime('-90 days')),
                    'compare' => '<',
                    'type' => 'DATE'
                ]
            ]
        ];

        $expired_shares = get_posts($args);

        foreach ($expired_shares as $share) {
            wp_delete_post($share->ID, true);
        }
    }

    /**
     * Delete a file share
     */
    public function delete_file_share_callback()
    {
        // check_ajax_referer('taes_nonce', 'nonce');

        $share_id = isset($_REQUEST['share_id']) ? intval($_REQUEST['share_id']) : 0;

        if (!$share_id) {
            wp_send_json_error(['message' => 'Invalid share ID.']);
            return;
        }

        $share = get_post($share_id);
        if ($share) {
            wp_delete_post($share_id, true);
            wp_send_json_success([
                'message' => 'File share deleted successfully.',
                'shareId' => $share_id
            ]);
        } else {
            wp_send_json_error(['message' => 'Failed to delete file share.']);
        }
    }

    /**
     * Handle AJAX requests for loading file share content
     */
    public function load_file_share_contents_callback()
    {
        // check_ajax_referer('taes_nonce', 'nonce');

        $key = isset($_REQUEST['key']) ? sanitize_text_field($_REQUEST['key']) : '';
        $response = '';

        if ($key === 'file-share') {
            $paged = isset($_REQUEST['page']) ? intval($_REQUEST['page']) : 1;

            // Get filter parameters
            $filters = [
                'search' => isset($_REQUEST['search']) ? sanitize_text_field($_REQUEST['search']) : '',
                'unit' => isset($_REQUEST['unit']) ? intval($_REQUEST['unit']) : '',
                'category' => isset($_REQUEST['category']) ? sanitize_text_field($_REQUEST['category']) : '',
                'date_from' => isset($_REQUEST['date_from']) ? sanitize_text_field($_REQUEST['date_from']) : '',
                'date_to' => isset($_REQUEST['date_to']) ? sanitize_text_field($_REQUEST['date_to']) : ''
            ];

            $shares_data = $this->get_file_shares_data($paged, $this->per_page, $filters);
            $data = [
                'shares' => $shares_data['shares'],
                'total_pages' => $shares_data['total_pages'],
                'current_page' => $shares_data['current_page'],
                'total_shares' => $shares_data['total_shares'],
                'filters' => $filters,
            ];
            $response = Utils::get_template('file-shares/file-shares', $data);
        }

        echo $response;
        wp_die();
    }

    /**
     * Get file shares data based on filters and pagination
     */

public function get_file_shares_data($paged = 1, $per_page = 20, $filters = [])
{
    global $wpdb;

    $args = [
        'post_type' => 'file-share',
        // 'posts_per_page' => $per_page,
        // 'paged' => $paged,
   'posts_per_page' => -1, // 👈 fetch ALL posts

        'orderby' => 'date',
        'order' => 'DESC',
        'meta_query' => []
    ];

    // Add search filter for post titles
    if (!empty($filters['search'])) {
        $args['s'] = $filters['search'];
    }

    // Add unit filter - try multiple approaches
    if (!empty($filters['unit'])) {
        $unit_filter = $filters['unit'];
        
        // Create a complex meta query to search in different unit-related fields
        $unit_meta_query = [
            'relation' => 'OR',
            // Search in unit_name_new field (direct match)
            [
                'key' => 'unit_name_new',
                'value' => $unit_filter,
                'compare' => 'LIKE'
            ],
            // Search in unit_name_new field (with quotes for serialized data)
            [
                'key' => 'unit_name_new',
                'value' => '"' . $unit_filter . '"',
                'compare' => 'LIKE'
            ],
            // Search in unit_id field if it stores unit names
            [
                'key' => 'unit_id',
                'value' => $unit_filter,
                'compare' => 'LIKE'
            ]
        ];
        
        $args['meta_query'][] = $unit_meta_query;
    }

    // Add category filter
    if (!empty($filters['category'])) {
        $args['meta_query'][] = [
            'key' => 'category',
            'value' => $filters['category'],
            'compare' => '='
        ];
    }

    // Add date range filter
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

    // Set relation for meta_query if multiple filters
    if (count($args['meta_query']) > 1) {
        $args['meta_query']['relation'] = 'AND';
    }

    // Execute query
    $query = new WP_Query($args);
    $shares = [];

    while ($query->have_posts()) {
        $query->the_post();
        $post_id = get_the_ID();

        // Get unit data
        $unit_ids = get_field('unit_id', $post_id);
        $unit_code = get_field('unit_code', $unit_ids);
        $unit_name_new = get_field('unit_name', $unit_ids);
        $unit = get_post($unit_ids);
        $unit_names = $unit_code ? $unit_code : ($unit ? $unit->post_title : '');

        $category = get_field('category', $post_id);
        $user_id = get_field('user_id', $post_id);
        $user = get_userdata($user_id);
        $username = $user ? $user->display_name : 'Unknown User';

        $file_url = get_field('file_url', $post_id);

        // Handle different file URL formats
        if (is_array($file_url)) {
            $file_url = isset($file_url['url']) ? $file_url['url'] : '';
        } elseif (is_numeric($file_url)) {
            $file_url = wp_get_attachment_url($file_url);
        }

        $share = [
            'id' => $post_id,
            'title' => get_the_title(),
            'unit_ids' => $unit_ids,
            'unit_names' => !empty($unit_names) ? $unit_names : 'No units assigned',
            'category' => $category,
            'category_name' => $this->get_category_name($category),
            'file_url' => $file_url,
            'shared_by' => $username,
            'unit_name_new' => $unit_name_new,
            'date' => get_the_date()
        ];
        $shares[] = $share;
    }

    wp_reset_postdata();

    // return [
    //     'shares' => $shares,
    //     'total_pages' => $query->max_num_pages,
    //     'current_page' => $paged,
    //     'total_shares' => $query->found_posts,
    // ];

      return [
        'shares'       => $shares,
        'total_shares' => count($shares),
    ];
}


    /**
     * Helper function to get a human-readable category name
     */
    private function get_category_name($category)
    {
        $category_names = [
            'outage-report' => 'Outage Reports',
            'oemmanual' => 'O&M Manuals',
            'technical-bulletin' => 'Technical Bulletins',
            'unit-parts-list' => 'Unit Part Lists'
        ];

        return isset($category_names[$category]) ? $category_names[$category] : $category;
    }
}
