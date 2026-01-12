<?php

class TaesUnits
{
    /**
     * @var int
     */
    public $per_page = 20;

    public function __construct()
    {
        add_action('wp_ajax_load_units_contents', [$this, 'load_units_contents_callback']);
        add_action('admin_footer', [$this, 'redirect_in_parent_window']);
        add_action('wp_ajax_delete_unit', [$this, 'delete_unit_callback']);
        add_action('wp_ajax_delete_unit_new', [$this, 'delete_unit_new_callback']);
        // add_filter('acf/load_field/name=technical_bulletins', 'append_post_title_to_acf_field');

    }

    public function delete_unit_callback()
    {
        // // check_ajax_referer('taes_nonce', 'nonce');
        // $unit_id = (int) $_REQUEST['unit_id'];
          $data = $_REQUEST;
        $unit_id = !empty($data['id']) ? intval($data['id']) : 0;

        // $unit = get_post($unit_id);
        if ($unit_id) {
            wp_delete_post($unit_id, true);
            wp_send_json_success([
                'message' => 'Unit deleted successfully.',
                'unitId' => $unit_id,
            ]);
        } else {
            wp_send_json_error(['message' => 'Failed to delete unit.']);
        }
    }
 public function delete_unit_new_callback()
    {
        // Verify nonce for security
        // // check_ajax_referer('taes_nonce', 'nonce');

        $data = $_REQUEST;
        $unit_id = !empty($data['id']) ? intval($data['id']) : 0;

// Example to permanently delete a post
wp_delete_post($unit_id, true);
       
            wp_send_json_success(array('message' => 'Units Deleted successfully', 'deleted' => $deleted));
        exit;
 
        // wp_send_json_success(['deleted' => $deleted]);
    }

   

    public function redirect_in_parent_window()
    { ?>
        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', function() {
                const urlParams = new URLSearchParams(window.location.search);
                if (urlParams.get('redirect_parent') === 'true') {
                    if (window.self !== window.top) {
                        window.top.location.href = "<?php echo admin_url('admin.php?page=taes-units'); ?>";
                    } else {
                        window.location.href = "<?php echo admin_url('admin.php?page=taes-units'); ?>";
                    }
                }
            });
        </script>
<?php
    }

    public function load_units_contents_callback()
    {
        // // check_ajax_referer('taes_nonce', 'nonce');

        $key      = $_REQUEST['key'];
        $response = '';
        if ($key === 'units') {
            $paged = isset($_REQUEST['page']) ? intval($_REQUEST['page']) : 1;

            // Get filter parameters
            $filters = [
                'search' => isset($_REQUEST['search']) ? sanitize_text_field($_REQUEST['search']) : '',
                'account_manager' => isset($_REQUEST['account_manager']) ? intval($_REQUEST['account_manager']) : '',
                'tse' => isset($_REQUEST['tse']) ? intval($_REQUEST['tse']) : '',
            ];

            $units_data = $this->get_units_data($paged, $this->per_page, $filters);

            $data       = [
                'units' => $units_data['units'],
                'total_pages' => $units_data['total_pages'],
                'current_page' => $units_data['current_page'],
                'total_units' => $units_data['total_units'],
            ];

            $response = Utils::get_template('units/units', $data);
            error_log(print_r(Utils::get_template('units/units', []), true));
        } elseif ($key === 'edit_unit' || $key === 'new_unit') {
            $unit_id    = isset($_REQUEST['unit_id']) ? intval($_REQUEST['unit_id']) : null;
            $editor_url = $unit_id
                ? admin_url("post.php?post={$unit_id}&action=edit&is_iframe=true")
                : admin_url("post-new.php?post_type=taes_units&is_iframe=true");

            $response = Utils::render_iframe_editor($editor_url, 'unit-editor-iframe');
        }

        echo $response;
        wp_die();
    }

    /**
     * @param $paged
     * @param $per_page
     * @param array $filters
     */
    


public function get_units_data($paged = 1, $per_page = 20, $filters = [])
{
    global $wpdb;

    // $args = [
    //     'post_type'      => 'taes_units',
    //     'posts_per_page' => $per_page,
    //     'paged'          => $paged,
    //     'orderby'        => 'title',
    //     'order'          => 'ASC',
    //     'meta_query'     => [],
    // ];
    $args = [
    'post_type'      => 'taes_units',
    'posts_per_page' => -1, // 👈 get ALL rows
    'orderby'        => 'title',
    'order'          => 'ASC',
    'meta_query'     => [],
];

    $search_where = '';
    if (!empty($filters['search'])) {
        $search_input = sanitize_text_field($filters['search']);
        $search_words = preg_split('/\s+/', $search_input);
        $search_conditions = [];

        foreach ($search_words as $word) {
            if (trim($word) === '') {
                continue;
            }
            $like = '%' . $wpdb->esc_like($word) . '%';

            // Get matching user IDs for this word - search in user fields + first/last name
            $matching_user_ids = $wpdb->get_col($wpdb->prepare(
                "SELECT DISTINCT u.ID FROM {$wpdb->users} u
                 LEFT JOIN {$wpdb->usermeta} um_first ON (u.ID = um_first.user_id AND um_first.meta_key = 'first_name')
                 LEFT JOIN {$wpdb->usermeta} um_last ON (u.ID = um_last.user_id AND um_last.meta_key = 'last_name')
                 WHERE u.display_name LIKE %s 
                 OR u.user_login LIKE %s 
                 OR u.user_nicename LIKE %s
                 OR u.user_email LIKE %s
                 OR um_first.meta_value LIKE %s
                 OR um_last.meta_value LIKE %s
                 OR CONCAT(IFNULL(um_first.meta_value, ''), ' ', IFNULL(um_last.meta_value, '')) LIKE %s",
                $like, $like, $like, $like, $like, $like, $like
            ));

            $user_search_conditions = '';
            if (!empty($matching_user_ids)) {
                // Create individual conditions for each user ID to handle serialized data properly
                $user_conditions = [];
                
                foreach ($matching_user_ids as $user_id) {
                    // Multiple patterns to match different serialization formats
                    $user_conditions[] = $wpdb->prepare(
                        "pm_users.meta_value LIKE %s OR pm_users.meta_value LIKE %s OR pm_users.meta_value LIKE %s",
                        '%"' . $user_id . '"%',  // Serialized array format
                        '%:' . $user_id . ';%',  // PHP serialized format
                        '%' . $user_id . '%'     // Simple format
                    );
                }
                
                $user_search_conditions = "
                    OR EXISTS (
                        SELECT 1 FROM {$wpdb->postmeta} pm_users
                        WHERE pm_users.post_id = {$wpdb->posts}.ID
                        AND pm_users.meta_key IN ('account_manager', 'technical_support_engineer')
                        AND (" . implode(' OR ', $user_conditions) . ")
                    )";
            }

            // Build the per-word search condition
            $search_conditions[] = $wpdb->prepare(
                "({$wpdb->posts}.post_title LIKE %s
                  OR EXISTS (
                      SELECT 1 FROM {$wpdb->postmeta} pm1
                      WHERE pm1.post_id = {$wpdb->posts}.ID
                      AND pm1.meta_key = 'unit_id'
                      AND pm1.meta_value LIKE %s
                  )
                  OR EXISTS (
                      SELECT 1 FROM {$wpdb->postmeta} pm2
                      WHERE pm2.post_id = {$wpdb->posts}.ID
                      AND pm2.meta_key = 'unit_code'
                      AND pm2.meta_value LIKE %s
                  )
                  {$user_search_conditions})",
                $like, $like, $like
            );
        }
        
        if (!empty($search_conditions)) {
            $search_where = ' AND (' . implode(' OR ', $search_conditions) . ')';
        }
    }

    // Account Manager filter
    if (!empty($filters['account_manager'])) {
        $account_manager_id = sanitize_text_field($filters['account_manager']);
        $args['meta_query'][] = [
            'key'     => 'account_manager',
            'value'   => $account_manager_id,
            'compare' => 'LIKE',
        ];
    }

    // TSE filter  
    if (!empty($filters['tse'])) {
        $tse_id = sanitize_text_field($filters['tse']);
        $args['meta_query'][] = [
            'key'     => 'technical_support_engineer',
            'value'   => $tse_id,
            'compare' => 'LIKE',
        ];
    }

    // Inject search conditions
    if (!empty($search_where)) {
        add_filter('posts_where', function ($where) use ($search_where) {
            return $where . $search_where;
        }, 10, 1);
    }

    $query = new WP_Query($args);
    $units = [];

    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $post_id = get_the_ID();

            // Get field data
            $account_manager = get_field('account_manager', $post_id);
            $tse             = get_field('technical_support_engineer', $post_id);
            $status          = get_field('status', $post_id);

            // Process Account Manager names
            $account_manager_names = [];
            if ($account_manager) {
                if (is_array($account_manager)) {
                    foreach ($account_manager as $manager) {
                        $user_name = $this->get_user_full_name($manager);
                        if ($user_name) {
                            $account_manager_names[] = $user_name;
                        }
                    }
                } else {
                    $user_name = $this->get_user_full_name($account_manager);
                    if ($user_name) {
                        $account_manager_names[] = $user_name;
                    }
                }
            }

            // Process TSE names
            $tse_names = [];
            if ($tse) {
                if (is_array($tse)) {
                    foreach ($tse as $tse_user) {
                        $user_name = $this->get_user_full_name($tse_user);
                        if ($user_name) {
                            $tse_names[] = $user_name;
                        }
                    }
                } else {
                    $user_name = $this->get_user_full_name($tse);
                    if ($user_name) {
                        $tse_names[] = $user_name;
                    }
                }
            }

            $user_count = count($account_manager_names) + count($tse_names);

            $users_link = sprintf(
                '<a hx-get="%s" hx-target=".taes-content-main" href="javascript:void(0)">%d %s</a>',
                esc_url(Utils::htmx_ajax_url([
                    'action'  => 'load_units_contents',
                    'key'     => 'assigned_access',
                    'unit_id' => $post_id
                ])),
                $user_count,
                $user_count === 1 ? 'User' : 'Users'
            );

            $title = sprintf(
                '<a hx-get="%s" hx-target=".taes-content-main" href="javascript:void(0)">%s</a>',
                esc_url(Utils::htmx_ajax_url([
                    'action'  => 'load_units_contents',
                    'key'     => 'edit_unit',
                    'unit_id' => $post_id
                ])),
                esc_html(get_the_title())
            );

            $units[] = [
                'id'             => $post_id,
                'title'          => $title,
                'unit_code'      => get_field('unit_code', $post_id),
                'account_manager'=> $account_manager_names[0] ?? '',
                'tse'            => implode(', ', $tse_names),
                'total_user'     => $user_count . ($user_count === 1 ? ' User' : ' Users'),
                'status'         => $status,
                'users_link'     => $users_link
            ];
        }
    }

    // Clean up the filter
    if (!empty($search_where)) {
        remove_all_filters('posts_where');
    }

    wp_reset_postdata();

    return [
        'units'        => $units,
        'total_pages'  => $query->max_num_pages,
        'current_page' => $paged,
        'total_units'  => $query->found_posts,
    ];
}

/**
 * Get user's full name from first_name and last_name meta fields
 * Falls back to display_name if meta fields are empty
 */
private function get_user_full_name($user_data)
{
    $user_id = null;
    
    // Determine user ID from different data types
    if (is_object($user_data) && isset($user_data->ID)) {
        $user_id = $user_data->ID;
    } elseif (is_numeric($user_data)) {
        $user_id = $user_data;
    } elseif (is_object($user_data) && isset($user_data->data->ID)) {
        $user_id = $user_data->data->ID;
    }
    
    if (!$user_id) {
        return null;
    }
    
    // Get first name and last name from user meta
    $first_name = get_user_meta($user_id, 'first_name', true);
    $last_name = get_user_meta($user_id, 'last_name', true);
    
    // Build full name
    $full_name = '';
    if (!empty($first_name) && !empty($last_name)) {
        $full_name = trim($first_name . ' ' . $last_name);
    } elseif (!empty($first_name)) {
        $full_name = $first_name;
    } elseif (!empty($last_name)) {
        $full_name = $last_name;
    }
    
    // If no first/last name, fall back to display_name
    if (empty($full_name)) {
        $user = get_user_by('id', $user_id);
        if ($user) {
            $full_name = $user->display_name;
        }
    }
    
    return $full_name;
}













}
