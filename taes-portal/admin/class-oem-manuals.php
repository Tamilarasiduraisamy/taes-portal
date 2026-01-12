<?php

class TaesOEMManuals
{
    public $per_page = 20;

    public function __construct()
    {
        add_action('wp_ajax_load_oem_manuals_contents', [$this, 'load_oem_manuals_contents_callback']);
        add_action('admin_footer', [$this, 'redirect_in_parent_window']);
        add_action('wp_ajax_delete_manual', [$this, 'delete_manual_callback']);
    }

    public function delete_manual_callback()
    {
        // check_ajax_referer('taes_nonce', 'nonce');

        $manual_id = (int) $_REQUEST['manual_id'];

        $manual = get_post($manual_id);
        if ($manual) {
            wp_delete_post($manual_id, true);
            wp_send_json_success([
                'message' => 'Manual deleted successfully.',
                'manualId' => $manual_id
            ]);
        } else {
            wp_send_json_error(['message' => 'Failed to delete manual.']);
        }
    }

    public function redirect_in_parent_window()
    { ?>
        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', function() {
                const urlParams = new URLSearchParams(window.location.search);
                if (urlParams.get('redirect_parent') === 'true') {
                    if (window.self !== window.top) {
                        window.top.location.href = "<?php echo admin_url('admin.php?page=taes-oem-manuals'); ?>";
                    } else {
                        window.location.href = "<?php echo admin_url('admin.php?page=taes-oem-manuals'); ?>";
                    }
                }
            });
                                    jQuery("#title").prop("required", true);
        </script>
<?php
    }

    public function get_oem_manuals_data($paged = 1, $per_page = 20, $filters = [])
    {
        return $this->get_manuals_data($paged, $per_page, $filters);
    }

    public function load_oem_manuals_contents_callback()
    {
        // check_ajax_referer('taes_nonce', 'nonce');

        $key = $_REQUEST['key'];
        $response = '';

        if ($key === 'oemmanual') {
            $paged = isset($_REQUEST['page']) ? intval($_REQUEST['page']) : 1;

            // Get filter parameters
            $filters = [
                'search' => isset($_REQUEST['search']) ? sanitize_text_field($_REQUEST['search']) : '',
                'unit' => isset($_REQUEST['unit']) ? intval($_REQUEST['unit']) : '',
                'status' => isset($_REQUEST['status']) ? sanitize_text_field($_REQUEST['status']) : '',
                'date_from' => isset($_REQUEST['date_from']) ? sanitize_text_field($_REQUEST['date_from']) : '',
                'date_to' => isset($_REQUEST['date_to']) ? sanitize_text_field($_REQUEST['date_to']) : ''
            ];

            $manuals_data = $this->get_manuals_data($paged, $this->per_page, $filters);
            $data = [
                'manuals' => $manuals_data['manuals'],
                'total_pages' => $manuals_data['total_pages'],
                'current_page' => $manuals_data['current_page'],
                'total_manuals' => $manuals_data['total_manuals'],
            ];
            $response = Utils::get_template('oem-manuals/oem-manuals', $data);
        } elseif ($key === 'edit_manual' || $key === 'new_manual') {
            $manual_id = isset($_REQUEST['manual_id']) ? intval($_REQUEST['manual_id']) : null;
            $editor_url = $manual_id
                ? admin_url("post.php?post={$manual_id}&action=edit&is_iframe=true")
                : admin_url("post-new.php?post_type=oemmanual&is_iframe=true");

            $response = Utils::render_iframe_editor($editor_url, 'manual-editor-iframe');
        }

        echo $response;
        wp_die();
    }



private function get_manuals_data($paged = 1, $per_page = 20, $filters = [])
{
    $args = [
        'post_type'      => 'oemmanual',
        'posts_per_page' => -1, // fetch ALL posts for DataTable pagination
        'orderby'        => 'date',
        'order'          => 'asc',
        'meta_query'     => []
    ];

    // Add search filter
    if (!empty($filters['search'])) {
        $args['s'] = sanitize_text_field($filters['search']);
    }

   

if (!empty($filters['unit'])) {
    $unit_id = sanitize_text_field($filters['unit']);
    $args['meta_query'][] = [
        'relation' => 'OR',
        [
            'key'     => 'unit_ids',
            'value'   => '"' . $unit_id . '"', // matches serialized array
            'compare' => 'LIKE',
        ],
        [
            'key'     => 'unit_ids',
            'value'   => $unit_id, // matches plain saved value
            'compare' => '=',
        ],
    ];
}






    // Add status filter
    if (!empty($filters['status'])) {
        $args['meta_query'][] = [
            'key' => 'status',
            'value' => sanitize_text_field($filters['status']),
            'compare' => '='
        ];
    }

    // Add date range filter
    if (!empty($filters['date_from']) || !empty($filters['date_to'])) {
        $date_query = [];

        if (!empty($filters['date_from'])) {
            $date_query['after'] = sanitize_text_field($filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $date_query['before'] = sanitize_text_field($filters['date_to']);
        }

        $date_query['inclusive'] = true;
        $args['date_query'] = [$date_query];
    }

    // Execute query
    $query = new WP_Query($args);
    $manuals = [];

    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $post_id = get_the_ID();

            $unit_ids = get_field('unit_ids', $post_id);
            $file_url = get_field('file_url', $post_id);

            $manual = [
                'id' => $post_id,
                'title' => get_the_title(),
                'unit_ids' => $unit_ids ? $unit_ids : '', // Handle null/false
                'file_url' => $file_url ? $file_url : '', // Handle null/false
                'date' => get_the_date()
            ];
            $manuals[] = $manual;
        }
    }

    wp_reset_postdata();

    return [
        'manuals'       => $manuals,
        'total_manuals' => count($manuals),
    ];
}
}
