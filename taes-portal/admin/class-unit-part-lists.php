<?php

class TaesUnitPartLists
{
    public $per_page = 20;

    public function __construct()
    {
        add_action('wp_ajax_load_unit_part_lists_contents', [$this, 'load_unit_part_lists_contents_callback']);
        add_action('wp_after_insert_post', [$this, 'set_part_list_name_as_title']);
        add_action('redirect_post_location', [$this, 'redirect_to_location']);
        add_action('admin_footer', [$this, 'redirect_in_parent_window']);
        add_action('wp_ajax_delete_part_list', [$this, 'delete_part_list_callback']);
    }

    public function get_unit_part_lists_data($paged = 1, $per_page = 20, $filters = [])
    {
        return $this->get_lists_data($paged, $per_page, $filters);
    }

    public function delete_part_list_callback()
    {
        // check_ajax_referer('taes_nonce', 'nonce');

        $list_id = (int) $_REQUEST['list_id'];

        $list = get_post($list_id);
        if ($list) {
            wp_delete_post($list_id, true);
            wp_send_json_success([
                'message' => 'Part List deleted successfully.',
                'listId' => $list_id
            ]);
        } else {
            wp_send_json_error(['message' => 'Failed to delete part list.']);
        }
    }

    public function redirect_in_parent_window()
    { ?>
        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', function() {
                const urlParams = new URLSearchParams(window.location.search);
                if (urlParams.get('redirect_parent') === 'true') {
                    if (window.self !== window.top) {
                        window.top.location.href = "<?php echo admin_url('admin.php?page=taes-upl'); ?>";
                    } else {
                        window.location.href = "<?php echo admin_url('admin.php?page=taes-upl'); ?>";
                    }
                }
            });
        </script>
<?php
    }

    public function redirect_to_location($location)
    {
        if ('unit-parts-list' == get_post_type()) {
            if (isset($_POST['save']) || isset($_POST['publish'])) {
                return $location;
            }
        }
        return $location;
    }

    public function set_part_list_name_as_title($post_id)
    {
        global $wpdb;

        $post_type = get_post_type($post_id);
        if ($post_type !== 'unit-parts-list') {
            return;
        }

        $unit = get_field('unit', $post_id);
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

    public function load_unit_part_lists_contents_callback()
    {
        // check_ajax_referer('taes_nonce', 'nonce');

        $key = isset($_REQUEST['key']) ? sanitize_text_field($_REQUEST['key']) : '';
        $response = '';

        if ($key === 'unit-parts-list') {
            $paged = isset($_REQUEST['page']) ? intval($_REQUEST['page']) : 1;

            // Get filter parameters
            $filters = [
                'search' => isset($_REQUEST['search']) ? sanitize_text_field($_REQUEST['search']) : '',
                'unit' => isset($_REQUEST['unit']) ? intval($_REQUEST['unit']) : '',
                'status' => isset($_REQUEST['status']) ? sanitize_text_field($_REQUEST['status']) : '',
                'date_from' => isset($_REQUEST['date_from']) ? sanitize_text_field($_REQUEST['date_from']) : '',
                'date_to' => isset($_REQUEST['date_to']) ? sanitize_text_field($_REQUEST['date_to']) : ''
            ];

            $lists_data = $this->get_lists_data($paged, $this->per_page, $filters);
            $data = [
                'lists' => $lists_data['lists'],
                'total_pages' => $lists_data['total_pages'],
                'current_page' => $lists_data['current_page'],
                'total_lists' => $lists_data['total_lists'],
                'filters' => $filters,
            ];
            $response = Utils::get_template('unit-part-lists/unit-part-lists', $data);
        } elseif ($key === 'edit_list' || $key === 'new_list') {
            $list_id = isset($_REQUEST['list_id']) ? intval($_REQUEST['list_id']) : null;
            $editor_url = $list_id
                ? admin_url("post.php?post={$list_id}&action=edit&is_iframe=true")
                : admin_url("post-new.php?post_type=unit-parts-list&is_iframe=true");

            $response = Utils::render_iframe_editor($editor_url, 'list-editor-iframe');
        } elseif ($key === 'view_list') {
            $list_id = isset($_REQUEST['list_id']) ? intval($_REQUEST['list_id']) : 0;
            $data = ['list_id' => $list_id];
            $response = Utils::get_template('unit-part-lists/view-unit-part', $data);
        }

        echo $response;
        wp_die();
    }

    private function get_lists_data($paged = 1, $per_page = 20, $filters = [])
    {
        global $wpdb;

        // $args = [
        //     'post_type' => 'unit-parts-list',
        //     'posts_per_page' => $per_page,
        //     'paged' => $paged,
        //     'orderby' => 'date',
        //     'order' => 'DESC',
        //     'meta_query' => []
        // ];



$args = [
        'post_type'      => 'unit-parts-list',
        'posts_per_page' => -1, // 👈 fetch ALL posts
        'orderby'        => 'date',
        'order'          => 'DESC',
        'meta_query'     => []
    ];


        // Add search filter
        if (!empty($filters['search'])) {
            $search_term = $filters['search'];
            $search_filter = function ($where) use ($wpdb, $search_term) {
                $search_term = '%' . $wpdb->esc_like($search_term) . '%';
                $where .= $wpdb->prepare(
                    " AND {$wpdb->posts}.post_title LIKE %s",
                    $search_term
                );
                return $where;
            };
            add_filter('posts_where', $search_filter);
        }

        // Add unit filter
        // if (!empty($filters['unit'])) {
        //     $args['meta_query'][] = [
        //         'key' => 'unit_ids',
        //         'value' => '"' . $filters['unit'] . '"',
        //         'compare' => 'LIKE'
        //     ];
        // }

        
        // 🔹 Add unit filter
    if (!empty($filters['unit'])) {
        $args['meta_query'][] = [
            'key'     => 'unit_ids',
            'value'   => $filters['unit'],
            'compare' => 'LIKE',  // works for serialized arrays (ACF) and CSV values
        ];
    }

        // Add status filter
        if (!empty($filters['status'])) {
            $args['meta_query'][] = [
                'key' => 'status',
                'value' => $filters['status'],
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

        // Execute query
        $query = new WP_Query($args);
        $lists = [];

        while ($query->have_posts()) {
            $query->the_post();
            $post_id = get_the_ID();

            $list = [
                'id' => $post_id,
                'title' => get_the_title(),
                'unit_ids' => get_field('unit_ids', $post_id),
                'file_url' => get_field('file_url', $post_id),
                'status' => get_field('status', $post_id),
                'date' => get_the_date()
            ];
            $lists[] = $list;
        }

        // Remove the search filter
        if (!empty($filters['search'])) {
            remove_filter('posts_where', $search_filter);
        }

        wp_reset_postdata();

        // return [
        //     'lists' => $lists,
        //     'total_pages' => $query->max_num_pages,
        //     'current_page' => $paged,
        //     'total_lists' => $query->found_posts,
        // ];

         return [
        'lists'       => $lists,
        'total_lists' => count($lists),
    ];
    }
}
