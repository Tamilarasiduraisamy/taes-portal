<?php

class TaesTechnicalBulletins
{
    public $per_page = 20;

    /**
     * Flag to determine if we need to handle bidirectional relationships manually
     * @var bool
     */
    private $handle_bidirectional_manually = true;

    public function __construct()
    {
        add_action('wp_ajax_load_technical_bulletins_contents', [$this, 'load_technical_bulletins_contents_callback']);
        add_action('wp_after_insert_post', [$this, 'set_bulletin_name_as_title']);
        add_action('redirect_post_location', [$this, 'redirect_to_location']);
        add_action('admin_footer', [$this, 'redirect_in_parent_window']);
        add_action('wp_ajax_delete_bulletin', [$this, 'delete_bulletin_callback']);

        // Add hooks for custom units metabox - Higher priority to override ACF
        add_action('acf/input/admin_enqueue_scripts', [$this, 'enqueue_metabox_styles']);
        add_action('add_meta_boxes', [$this, 'add_unit_ids_metabox'], 11); // Higher priority
        add_action('save_post_technical-bulletin', [$this, 'save_unit_ids_metabox'], 20, 2); // Higher priority than ACF

        // Add debugging endpoint
        add_action('wp_ajax_debug_technical_bulletin_relationships', [$this, 'debug_relationships']);

        // Debugging - log when a bulletin is saved
        add_action('save_post_technical-bulletin', function ($post_id) {
            error_log('Technical-bulletin saved: ' . $post_id . ' | POST data: ' . (isset($_POST['unit_ids']) ? 'Has unit_ids' : 'No unit_ids'));
        }, 999);
    }

    /**
     * Check if ACF is handling bidirectional relationships for our fields
     * Note: Currently not used as we're forcing manual handling
     */
    private function check_acf_bidirectional()
    {
        // Force manual handling for now to ensure it works
        $this->handle_bidirectional_manually = true;
        error_log('Forcing manual handling of bidirectional relationships for technical bulletins');
        return;

        // The code below would be used if we want to detect ACF's bidirectional setting
        // Only run this check if ACF is active
        if (!function_exists('acf_get_field')) {
            // ACF not active, so we must handle it manually
            $this->handle_bidirectional_manually = true;
            return;
        }

        // Check if the technical_bulletins field in taes_units is set up for bidirectional
        $field = acf_get_field('technical_bulletins', 'taes_units');
        if (
            !empty($field) && is_array($field) &&
            isset($field['bidirectional']) &&
            isset($field['bidirectional_target']) &&
            $field['bidirectional_target'] == 'unit_ids'
        ) {

            // ACF is handling bidirectional updates for us
            $this->handle_bidirectional_manually = false;
            error_log('ACF is handling bidirectional relationships for technical bulletins');
        } else {
            // We need to handle it manually
            $this->handle_bidirectional_manually = true;
            error_log('Manual handling of bidirectional relationships required for technical bulletins');
        }
    }

    /**
     * Enqueue styles for the unit IDs metabox
     */
    public function enqueue_metabox_styles()
    {
        // Make sure we're on the technical-bulletin edit screen
        $screen = get_current_screen();
        if (!$screen || 'technical-bulletin' !== $screen->post_type || !in_array($screen->base, ['post', 'post-new'])) {
            return;
        }

        // Add inline styles
        wp_add_inline_style('acf-input', '
            .unit-ids-metabox {
                padding: 10px;
            }
            .unit-search-wrapper {
                margin-bottom: 15px;
                position: relative;
            }
            .unit-search-wrapper input {
                padding: 8px 10px;
                box-shadow: 0 1px 2px rgba(0, 0, 0, 0.07);
            }
            .unit-checkbox-list {
                overflow-y: auto;
                max-height: 500px;
                margin-top: 5px;
                border-radius: 4px;
                border: 1px solid #ddd;
                background: #fff;
            }
            .units-table {
                width: 100%;
                border-collapse: collapse;
            }
            .units-table th {
                background-color: #f0f0f1;
                padding: 8px;
                text-align: left;
                font-weight: 600;
                border-bottom: 1px solid #c3c4c7;
                position: sticky;
                top: 0;
                z-index: 1;
            }
            .units-table td {
                padding: 8px;
                border-bottom: 1px solid #f0f0f1;
                vertical-align: middle;
            }
            .units-table tbody tr:hover {
                background-color: #f6f7f7;
            }
            .units-table tr.selected {
                background-color: #f0f6fc;
            }
            .units-table .checkbox-column {
                width: 30px;
                text-align: center;
            }
            .units-table .checkbox-column input[type="checkbox"] {
                margin: 0;
            }
            .units-table .unit-name-column {
                width: 40%;
            }
            .units-table .cod-date-column, .units-table .post-date-column {
                width: 30%;
            }
            .no-results-message {
                padding: 10px;
                color: #666;
                text-align: center;
                display: none;
            }
            .unit-name-column label {
                cursor: pointer;
                display: block;
            }
        ');

        // Add jQuery script for search functionality and row highlighting
        wp_add_inline_script('acf-input', '
            jQuery(document).ready(function($) {
                // Highlight selected rows
                $(".units-table input[type=checkbox]").on("change", function() {
                    var $row = $(this).closest("tr");
                    if ($(this).is(":checked")) {
                        $row.addClass("selected");
                    } else {
                        $row.removeClass("selected");
                    }
                });
                
                // Initialize selected rows
                $(".units-table input[type=checkbox]:checked").closest("tr").addClass("selected");
                
                // Make unit name labels also toggle the checkboxes
                $(".unit-name-column label").on("click", function(e) {
                    e.preventDefault();
                    var $checkbox = $("#" + $(this).attr("for"));
                    $checkbox.prop("checked", !$checkbox.prop("checked")).trigger("change");
                });
                
                // Row click toggles checkbox
                $(".units-table tbody tr").on("click", function(e) {
                    // Only toggle if the click was not on the checkbox itself or on a link
                    if (!$(e.target).is("input[type=checkbox], a")) {
                        var $checkbox = $(this).find("input[type=checkbox]");
                        $checkbox.prop("checked", !$checkbox.prop("checked")).trigger("change");
                    }
                });
                
                // Filter units by search input
                $("#unit-search").on("input", function() {
                    var searchTerm = $(this).val().toLowerCase().trim();
                    var $noResultsMessage = $(".no-results-message");
                    var resultsFound = false;
                    
                    if (!$noResultsMessage.length) {
                        $noResultsMessage = $("<div class=\'no-results-message\'>No units found matching your search.</div>");
                        $(".unit-checkbox-list").append($noResultsMessage);
                    }
                    
                    $(".units-table tbody tr").each(function() {
                        var unitName = $(this).data("unit-name");
                        
                        if (unitName.indexOf(searchTerm) !== -1) {
                            $(this).show();
                            resultsFound = true;
                        } else {
                            $(this).hide();
                        }
                    });
                    
                    if (resultsFound) {
                        $noResultsMessage.hide();
                    } else {
                        $noResultsMessage.show();
                    }
                });
                
                // Select all checkbox functionality
                $("#select-all-units").on("change", function() {
                    var isChecked = $(this).is(":checked");
                    $(".units-table tbody input[type=checkbox]").prop("checked", isChecked).trigger("change");
                });
            });
        ');
    }

    /**
     * Add the custom unit_ids metabox
     */
    public function add_unit_ids_metabox()
    {
        // Make sure we're on the right screen
        $screen = get_current_screen();
        if (!$screen || 'technical-bulletin' !== $screen->post_type) {
            return;
        }

        // Remove ACF's default field rendering for this field - this is crucial
        add_filter('acf/prepare_field/name=unit_ids', '__return_false');

        // Add our custom metabox
        add_meta_box(
            'unit_ids_metabox',            // Unique ID
            'Unit Ids',                    // Box title
            [$this, 'render_unit_ids_metabox'], // Callback to render content
            'technical-bulletin',          // Post type
            'normal',                      // Context (normal, side, advanced)
            'high'                         // Priority
        );
    }

    /**
     * Render the custom unit_ids metabox
     */
    public function render_unit_ids_metabox($post)
    {
        // Get currently selected units for this bulletin
        $selected_units = get_field('unit_ids', $post->ID);

        // Fallback to post meta if ACF field is empty
        if (empty($selected_units) || !is_array($selected_units)) {
            $selected_units = get_post_meta($post->ID, 'unit_ids', true);
        }

        // Ensure we have an array
        if (!is_array($selected_units)) {
            $selected_units = [];
        }

        // Get all units with additional data
        $units = get_posts([
            'post_type' => 'taes_units',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ]);

        // Get nonce for security
        wp_nonce_field('unit_ids_metabox_nonce', 'unit_ids_metabox_nonce');

        echo '<div class="unit-ids-metabox">';

        // Add search input for filtering units
        echo '<div class="unit-search-wrapper">';
        echo '<input type="text" id="unit-search" placeholder="Search units by Code..." class="widefat">';
        echo '</div>';

        // Check if we have units
        if (empty($units)) {
            echo '<p>No units found.</p>';
        } else {
            echo '<div class="unit-checkbox-list">';
            echo '<table class="units-table widefat">';
            echo '<thead>';
            echo '<tr>';
            echo '<th class="checkbox-column"><input type="checkbox" id="select-all-units"></th>';
            echo '<th class="unit-name-column">Unit Code</th>';
            echo '<th class="cod-date-column">COD Date</th>';
            // echo '<th class="post-date-column">Posted Date</th>';
            echo '</tr>';
            echo '</thead>';
            echo '<tbody>';

            foreach ($units as $unit) {
                $is_checked = in_array($unit->ID, $selected_units);
                $checked = $is_checked ? 'checked="checked"' : '';
                $cod_date = get_field('cod_date', $unit->ID);
                $post_date = get_the_date('F j, Y', $unit->ID);

                // Format COD date if it exists
                $formatted_cod_date = '';
                if (!empty($cod_date)) {
                    // Check if it's already a formatted date or a timestamp
                    if (is_numeric($cod_date)) {
                        $formatted_cod_date = date('F j, Y', $cod_date);
                    } else {
                        $formatted_cod_date = $cod_date;
                    }
                }

          
                    $unit_code = get_post_meta($unit->ID, 'unit_code', true); // Fetch 'unit_code' from postmeta
                    // Skip units with empty or dash titles
                    if (empty($unit_code) || trim($unit_code) === '-') {
                    continue;
                    }



                // echo '<tr data-unit-name="' . esc_attr(strtolower($unit->post_title)) . '" class="' . ($is_checked ? 'selected' : '') . '">';
                echo '<tr data-unit-name="' . esc_attr(strtolower($unit_code)) . '" class="' . ($is_checked ? 'selected' : '') . '">';
                echo '<td class="checkbox-column">';
                echo '<input type="checkbox" id="unit_' . esc_attr($unit->ID) . '" name="unit_ids[]" value="' . esc_attr($unit->ID) . '" ' . $checked . '>';
                echo '</td>';
                echo '<td class="unit-name-column">';
                // echo '<label for="unit_' . esc_attr($unit->ID) . '">' . esc_html($unit->post_title) . '</label>';
                echo '<label for="unit_' . esc_attr($unit->ID) . '">' . esc_html($unit_code) . '</label>';
                echo '</td>';
                echo '<td class="cod-date-column">' . esc_html($formatted_cod_date) . '</td>';
                // echo '<td class="post-date-column">' . esc_html($post_date) . '</td>';
                echo '</tr>';
            }

            echo '</tbody>';
            echo '</table>';
            echo '</div>'; // .unit-checkbox-list

            // Print out the selected units for debugging
            echo '<div class="debug-info" style="margin-top: 10px; padding: 5px; border-top: 1px solid #ddd;">';
            echo '<p style="font-size: 12px; color: #666;">Selected Units: ';
            if (!empty($selected_units)) {
                echo implode(', ', $selected_units);
            } else {
                echo 'None';
            }
            echo '</p>';
            echo '</div>';
        }

        echo '</div>'; // .unit-ids-metabox
    }

    /**
     * Save the custom unit_ids metabox data
     */
    public function save_unit_ids_metabox($post_id, $post)
    {
        // Security checks
        if (!isset($_POST['unit_ids_metabox_nonce']) || !wp_verify_nonce($_POST['unit_ids_metabox_nonce'], 'unit_ids_metabox_nonce')) {
            error_log("Technical Bulletin: Nonce verification failed for post $post_id");
            return;
        }

        // Check if this is an autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Check if this is a revision
        if (wp_is_post_revision($post_id)) {
            return;
        }

        // Make sure we're saving the correct post type
        if ('technical-bulletin' !== get_post_type($post_id)) {
            return;
        }

        // Check the user's permissions
        if (!current_user_can('edit_post', $post_id)) {
            error_log("Technical Bulletin: User doesn't have permission to edit post $post_id");
            return;
        }

        // Save the unit IDs
        if (isset($_POST['unit_ids']) && is_array($_POST['unit_ids'])) {
            $selected_units = array_map('intval', $_POST['unit_ids']);

            // Use ACF's update_field function which handles bidirectional relationships automatically
            // when fields are configured properly in ACF
            if (function_exists('update_field')) {
                $result = update_field('unit_ids', $selected_units, $post_id);

                if (!$result) {
                    error_log("Technical Bulletin: ACF update_field failed for unit_ids on post $post_id - falling back to update_post_meta");
                    // Fallback to direct meta update if ACF update fails
                    update_post_meta($post_id, 'unit_ids', $selected_units);
                }
            } else {
                // If ACF functions aren't available, fall back to standard WP function
                update_post_meta($post_id, 'unit_ids', $selected_units);
            }
        } else {
            // If no units selected, save an empty array
            if (function_exists('update_field')) {
                update_field('unit_ids', [], $post_id);
            } else {
                update_post_meta($post_id, 'unit_ids', []);
            }
        }
    }

    /**
     * Clean up bidirectional relationships when a technical bulletin is deleted
     * 
     * @param int $post_id The post ID being deleted
     */
    public function cleanup_bidirectional_relationships($post_id)
    {
        // Only run for technical bulletins
        if (get_post_type($post_id) !== 'technical-bulletin') {
            return;
        }

        error_log("Cleaning up bidirectional relationships for deleted bulletin $post_id");

        // Get the units associated with this bulletin
        $units = get_post_meta($post_id, 'unit_ids', true);
        if (!is_array($units)) {
            $units = [];
        }

        error_log("Bulletin $post_id was associated with units: " . implode(', ', $units));

        // Remove this bulletin from each unit's technical_bulletins field
        foreach ($units as $unit_id) {
            $this->remove_bulletin_from_unit($post_id, $unit_id);
        }
    }

    public function remove_bulletin_from_unit($post_id, $unit_id)
    {
        $technical_bulletins = get_field('technical_bulletins', $unit_id);
        if (is_array($technical_bulletins)) {
            $technical_bulletins = array_diff($technical_bulletins, [$post_id]);
        }
        update_field('technical_bulletins', $technical_bulletins, $unit_id);
    }

    public function delete_bulletin_callback()
    {
        // check_ajax_referer('taes_nonce', 'nonce');

        $bulletin_id = (int) $_REQUEST['bulletin_id'];

        $bulletin = get_post($bulletin_id);
        if ($bulletin) {
            wp_delete_post($bulletin_id, true);
            wp_send_json_success([
                'message' => 'Technical Bulletin deleted successfully.',
                'bulletinId' => $bulletin_id
            ]);
        } else {
            wp_send_json_error(['message' => 'Failed to delete technical bulletin.']);
        }
    }

    public function redirect_in_parent_window()
    { ?>
        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', function() {
                const urlParams = new URLSearchParams(window.location.search);
                if (urlParams.get('redirect_parent') === 'true') {
                    if (window.self !== window.top) {
                        window.top.location.href = "<?php echo admin_url('admin.php?page=taes-tb'); ?>";
                    } else {
                        window.location.href = "<?php echo admin_url('admin.php?page=taes-tb'); ?>";
                    }
                }
            });
                                    jQuery("#title").prop("required", true);
        </script>
<?php
    }

    public function redirect_to_location($location)
    {
        if ('technical-bulletin' == get_post_type()) {
            if (isset($_POST['save']) || isset($_POST['publish'])) {
                return $location;
            }
        }
        return $location;
    }

    public function set_bulletin_name_as_title($post_id)
    {
        global $wpdb;

        $post_type = get_post_type($post_id);
        if ($post_type !== 'technical-bulletin') {
            return;
        }

        $bulletin_number = get_field('bulletin_number', $post_id);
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

    public function load_technical_bulletins_contents_callback()
    {
        // check_ajax_referer('taes_nonce', 'nonce');

        $key = $_REQUEST['key'];
        $response = '';

        if ($key === 'technical-bulletin') {
            $paged = isset($_REQUEST['page']) ? intval($_REQUEST['page']) : 1;

            // Get filter parameters
            $filters = [
                'search' => isset($_REQUEST['search']) ? sanitize_text_field($_REQUEST['search']) : '',
                'unit' => isset($_REQUEST['unit']) ? intval($_REQUEST['unit']) : '',
                'status' => isset($_REQUEST['status']) ? sanitize_text_field($_REQUEST['status']) : '',
                'date_from' => isset($_REQUEST['date_from']) ? sanitize_text_field($_REQUEST['date_from']) : '',
                'date_to' => isset($_REQUEST['date_to']) ? sanitize_text_field($_REQUEST['date_to']) : ''
            ];

            $bulletins_data = $this->get_bulletins_data($paged, $this->per_page, $filters);
            $data = [
                'bulletins' => $bulletins_data['bulletins'],
                'total_pages' => $bulletins_data['total_pages'],
                'current_page' => $bulletins_data['current_page'],
                'total_bulletins' => $bulletins_data['total_bulletins'],
            ];
            $response = Utils::get_template('technical-bulletins/technical-bulletins', $data);
        } elseif ($key === 'edit_bulletin' || $key === 'new_bulletin') {
            $bulletin_id = isset($_REQUEST['bulletin_id']) ? intval($_REQUEST['bulletin_id']) : null;
            $editor_url = $bulletin_id
                ? admin_url("post.php?post={$bulletin_id}&action=edit&is_iframe=true")
                : admin_url("post-new.php?post_type=technical-bulletin&is_iframe=true");

            $response = Utils::render_iframe_editor($editor_url, 'bulletin-editor-iframe');
        }

        echo $response;
        wp_die();
    }

    public function get_bulletins_data($paged = 1, $per_page = 20, $filters = [])
    {
        global $wpdb;

        // Base query arguments
        $args = [
            'post_type' => 'technical-bulletin',
            // 'posts_per_page' => $per_page,
             'posts_per_page' => -1, // 👈 fetch ALL posts
            // 'paged' => $paged,
            'orderby' => 'date',
            'order' => 'DESC',
            'meta_query' => []
        ];

        // Add search filter
        if (!empty($filters['search'])) {
            $search_term = $filters['search'];

            // Add filter to modify search query
            add_filter('posts_where', function ($where) use ($wpdb, $search_term) {
                $search_term = '%' . $wpdb->esc_like($search_term) . '%';
                $where .= $wpdb->prepare(
                    " AND (
                        {$wpdb->posts}.post_title LIKE %s 
                        OR EXISTS (
                            SELECT 1 FROM {$wpdb->postmeta} 
                            WHERE {$wpdb->postmeta}.post_id = {$wpdb->posts}.ID 
                            AND {$wpdb->postmeta}.meta_key = 'bulletin_number'
                            AND {$wpdb->postmeta}.meta_value LIKE %s
                        )
                    )",
                    $search_term,
                    $search_term
                );
                return $where;
            });
        }

        // Add unit filter
        if (!empty($filters['unit'])) {
            $args['meta_query'][] = [
                'key' => 'unit_ids',
                'value' => '"' . $filters['unit'] . '"',
                'compare' => 'LIKE'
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
        $bulletins = [];

        while ($query->have_posts()) {
            $query->the_post();
            $post_id = get_the_ID();

            // Get the file URL and ensure it's properly handled
            $file_url = get_field('file_url', $post_id);

            // Make sure we don't return invalid data types for file_url
            if (!empty($file_url) && !is_array($file_url) && !is_string($file_url)) {
                // Convert to string if it's not an array or string but is not empty
                $file_url = (string)$file_url;
            }

            $bulletin = [
                'id' => $post_id,
                'title' => get_the_title(),
                'unit_ids' => get_field('unit_ids', $post_id),
                'file_url' => $file_url,
                'status' => get_field('status', $post_id),
                'date' => get_the_date()
            ];
            $bulletins[] = $bulletin;
        }

        // Remove the search filter
        if (!empty($filters['search'])) {
            remove_all_filters('posts_where');
        }

        wp_reset_postdata();

        // return [
        //     'bulletins' => $bulletins,
        //     'total_pages' => $query->max_num_pages,
        //     'current_page' => $paged,
        //     'total_bulletins' => $query->found_posts,
        // ];
          return [
        'bulletins'       => $bulletins,
        'total_bulletins' => count($bulletins),
    ];
    }


    /**
     * Debug endpoint to check field configurations and relationships
     */
    public function debug_relationships()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Permission denied']);
            return;
        }

        $bulletin_id = isset($_REQUEST['bulletin_id']) ? intval($_REQUEST['bulletin_id']) : 0;
        $unit_id = isset($_REQUEST['unit_id']) ? intval($_REQUEST['unit_id']) : 0;

        $response = [
            'acf_active' => function_exists('acf_get_field'),
            'field_info' => [],
            'data' => []
        ];

        // Check the technical_bulletins field configuration in taes_units
        if (function_exists('acf_get_field')) {
            $tb_field = acf_get_field('technical_bulletins');
            $ui_field = acf_get_field('unit_ids');

            $response['field_info']['technical_bulletins'] = $tb_field ? [
                'type' => isset($tb_field['type']) ? $tb_field['type'] : 'unknown',
                'multiple' => isset($tb_field['multiple']) ? $tb_field['multiple'] : false,
                'bidirectional' => isset($tb_field['bidirectional']) ? $tb_field['bidirectional'] : false,
                'target' => isset($tb_field['bidirectional_target']) ? $tb_field['bidirectional_target'] : 'none'
            ] : 'Field not found';

            $response['field_info']['unit_ids'] = $ui_field ? [
                'type' => isset($ui_field['type']) ? $ui_field['type'] : 'unknown',
                'multiple' => isset($ui_field['multiple']) ? $ui_field['multiple'] : false,
                'bidirectional' => isset($ui_field['bidirectional']) ? $ui_field['bidirectional'] : false,
                'target' => isset($ui_field['bidirectional_target']) ? $ui_field['bidirectional_target'] : 'none'
            ] : 'Field not found';
        } else {
            $response['field_info'] = 'ACF not active';
        }

        // If bulletin ID is provided, check its units
        if ($bulletin_id > 0) {
            $response['data']['bulletin'] = [
                'id' => $bulletin_id,
                'title' => get_the_title($bulletin_id),
                'post_type' => get_post_type($bulletin_id),
                'unit_ids_acf' => get_field('unit_ids', $bulletin_id),
                'unit_ids_meta' => get_post_meta($bulletin_id, 'unit_ids', true)
            ];
        }

        // If unit ID is provided, check its technical bulletins
        if ($unit_id > 0) {
            $response['data']['unit'] = [
                'id' => $unit_id,
                'title' => get_the_title($unit_id),
                'post_type' => get_post_type($unit_id),
                'technical_bulletins_acf' => get_field('technical_bulletins', $unit_id),
                'technical_bulletins_meta' => get_post_meta($unit_id, 'technical_bulletins', true)
            ];
        }

        // If both are provided, attempt to create a relationship
        if ($bulletin_id > 0 && $unit_id > 0) {
            // Get current unit IDs
            $current_units = get_field('unit_ids', $bulletin_id);
            if (!is_array($current_units)) {
                $current_units = [];
            }

            if (!in_array($unit_id, $current_units)) {
                // Add the relationship
                $current_units[] = $unit_id;

                // Use ACF's update_field function which handles bidirectional relationships
                if (function_exists('update_field')) {
                    $result = update_field('unit_ids', $current_units, $bulletin_id);
                    $response['action'] = "Added relationship between bulletin $bulletin_id and unit $unit_id using ACF update_field";
                } else {
                    update_post_meta($bulletin_id, 'unit_ids', $current_units);
                    $response['action'] = "Added relationship between bulletin $bulletin_id and unit $unit_id using update_post_meta";
                }
            } else {
                $response['action'] = "Relationship already exists between bulletin $bulletin_id and unit $unit_id";
            }

            // Refresh data after change
            $response['data']['bulletin']['unit_ids_acf_after'] = get_field('unit_ids', $bulletin_id);
            $response['data']['bulletin']['unit_ids_meta_after'] = get_post_meta($bulletin_id, 'unit_ids', true);
            $response['data']['unit']['technical_bulletins_acf_after'] = get_field('technical_bulletins', $unit_id);
            $response['data']['unit']['technical_bulletins_meta_after'] = get_post_meta($unit_id, 'technical_bulletins', true);
        }

        wp_send_json_success($response);
    }

    /**
     * Get the ACF field key for a given field name
     * 
     * @param string $field_name The field name
     * @param string $post_type The post type (optional)
     * @return string|bool The field key or false if not found
     */
    private function get_acf_field_key($field_name, $post_type = '')
    {
        global $wpdb;

        if (!function_exists('acf_get_field_groups')) {
            return false;
        }

        // Get all field groups
        $field_groups = acf_get_field_groups();

        if (empty($field_groups)) {
            return false;
        }

        $field_key = false;

        // Loop through all field groups
        foreach ($field_groups as $field_group) {
            // If post type is specified, check if this group applies
            if (!empty($post_type)) {
                $applies = false;

                if (isset($field_group['location'])) {
                    foreach ($field_group['location'] as $location_group) {
                        foreach ($location_group as $location_rule) {
                            if ($location_rule['param'] == 'post_type' && $location_rule['operator'] == '==' && $location_rule['value'] == $post_type) {
                                $applies = true;
                                break 2;
                            }
                        }
                    }
                }

                if (!$applies) {
                    continue;
                }
            }

            // Get all fields in this group
            $fields = acf_get_fields($field_group);

            if (empty($fields)) {
                continue;
            }

            // Find the field we're looking for
            foreach ($fields as $field) {
                if ($field['name'] == $field_name) {
                    return $field['key'];
                }
            }
        }

        // If we still haven't found it, try a direct database query
        $query = $wpdb->prepare(
            "SELECT post_name FROM {$wpdb->posts} 
             WHERE post_excerpt = %s 
             AND post_type = 'acf-field'",
            $field_name
        );

        $result = $wpdb->get_var($query);

        if ($result) {
            return $result;
        }

        return false;
    }
}
