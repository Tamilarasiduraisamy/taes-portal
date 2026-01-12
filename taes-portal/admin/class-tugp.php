<?php

class TaesTugp
{
    /**
     * @var int
     */
    public $per_page = 20;

    public function __construct()
    {
        add_action('wp_ajax_load_presentation_contents', [$this, 'load_presentation_contents_callback']);
        add_action('wp_ajax_save_presentation_year', [$this, 'save_presentation_year_callback']);
        add_action('wp_ajax_save_presentation', [$this, 'save_presentation_callback']);
        add_action('wp_ajax_delete_presentation', [$this, 'delete_presentation_callback']);
        add_action('wp_ajax_delete_presentation_year', [$this, 'delete_presentation_year_callback']);

        // Ensure WordPress media library is loaded
        add_action('admin_enqueue_scripts', function () {
            wp_enqueue_media();
        });
    }



    /**
     * @param array $filters
     * @param $paged
     */
    public function get_presentations($filters = [], $paged = 1)
    {
        global $wpdb;
        $presentations_table = $wpdb->prefix . 'presentations';
        $years_table         = $wpdb->prefix . 'presentation_years';

        // Base query with JOIN
        $query = "SELECT p.*, py.year, py.description, py.city
                 FROM $presentations_table p
                 JOIN $years_table py ON p.year_id = py.year_id
                 WHERE 1=1";

        $query_params = [];

        // Apply filters
        if (!empty($filters['year'])) {
            $query .= " AND py.year = %d";
            $query_params[] = intval($filters['year']);
        }

        if (!empty($filters['status'])) {
            $query .= " AND p.status = %s";
            $query_params[] = sanitize_text_field($filters['status']);
        }
        if (!empty($filters['search'])) {
            $query .= " AND (p.name LIKE %s OR p.documentid LIKE %s)";
            $search_term = '%' . $wpdb->esc_like(sanitize_text_field($filters['search'])) . '%';
            $query_params[] = $search_term;
            $query_params[] = $search_term;
        }

        // Get total count for pagination
        $count_query = str_replace("SELECT p.*, py.year, py.description, py.city", "SELECT COUNT(*)", $query);
        $total_items = $wpdb->get_var($wpdb->prepare($count_query, $query_params));

        // Add sorting
        $query .= " ORDER BY p.effectivedate DESC, p.name ASC";

        // Add pagination
        $offset = ($paged - 1) * $this->per_page;
        $query .= " LIMIT %d OFFSET %d";
        $query_params[] = $this->per_page;
        $query_params[] = $offset;

        // Get results
        $results = $wpdb->get_results(
            $wpdb->prepare($query, $query_params)
        );

        return [
            'items' => $results,
            'total' => $total_items,
            'pages' => ceil($total_items / $this->per_page),
            'current_page' => $paged,
        ];
    }

    /**
     * @return mixed
     */
    public function get_presentation_years()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'presentation_years';

        $results = $wpdb->get_results("SELECT * FROM $table_name ORDER BY year DESC");

        // Add image URLs to the results
        foreach ($results as $year) {
            if (!empty($year->bg_img)) {
                $year->bg_img_url = wp_get_attachment_image_url($year->bg_img, 'thumbnail');
            }
        }

        return $results;
    }

    /**
     * @param $id
     * @return mixed
     */
    public function get_presentation_by_id($id)
    {
        global $wpdb;
        $presentations_table = $wpdb->prefix . 'presentations';
        $years_table         = $wpdb->prefix . 'presentation_years';

        return $wpdb->get_row($wpdb->prepare(
            "SELECT p.*, py.year, py.description, py.city
             FROM $presentations_table p
             JOIN $years_table py ON p.year_id = py.year_id
             WHERE p.id = %d",
            $id
        ));
    }

    /**
     * @param $year_id
     * @return mixed
     */
    public function get_presentation_year_by_id($year_id)
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'presentation_years';

        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE year_id = %d",
            $year_id
        ));
    }

    public function save_presentation_callback()
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'presentations';

        // Get and sanitize data
        $id         = isset($_REQUEST['id']) ? intval($_REQUEST['id']) : null;
        $documentid = sanitize_text_field($_REQUEST['documentid']);
        $name       = sanitize_text_field($_REQUEST['name']);
        $url        = esc_url_raw($_REQUEST['url']);
        $status     = sanitize_text_field($_REQUEST['status']);
        $year_id    = intval($_REQUEST['year_id']);

        // Prepare data for database
        $data = [
            'documentid' => $documentid,
            'name' => $name,
            'url' => $url,
            'status' => $status,
            'year_id' => $year_id,
        ];

        // wp_send_json( $data );

        if ($id) {
            // Update existing presentation
            $result = $wpdb->update(
                $table_name,
                $data,
                ['id' => $id],
                ['%s', '%s', '%s', '%s', '%d'],
                ['%d']
            );
        } else {
            // Insert new presentation
            $data['effectivedate'] = current_time('mysql');
            $result                = $wpdb->insert(
                $table_name,
                $data,
                ['%s', '%s', '%s', '%s', '%d', '%s']
            );
            if ($result) {
                $id = $wpdb->insert_id;
            }
        }
        // error_log(print_r($result, true));

        if ($result !== false) {
            $presentation = $this->get_presentation_by_id($id);
            wp_send_json_success([
                'message' => ($id ? 'Presentation updated' : 'Presentation created') . ' successfully',
                'data' => $presentation,
            ]);
        } else {
            wp_send_json_error(['message' => 'Failed to save presentation']);
        }
    }

    public function save_presentation_year_callback()
    {
        global $wpdb;

        // Verify nonce
        check_ajax_referer('taes_portal', 'nonce');

        $year        = intval($_REQUEST['year']);
        $description = sanitize_text_field($_REQUEST['description']);
        $city        = !empty($_REQUEST['city']) ? sanitize_text_field($_REQUEST['city']) : null;
        $bg_img      = !empty($_REQUEST['bg_img']) ? absint($_REQUEST['bg_img']) : null;
        $year_id     = isset($_REQUEST['year_id']) ? intval($_REQUEST['year_id']) : null;

        $table_name = $wpdb->prefix . 'presentation_years';

        // Prepare data array
        $data = [
            'year' => $year,
            'description' => $description,
            'city' => $city,
            'bg_img' => $bg_img,
        ];

        // Remove bg_img if it's null to avoid overwriting with NULL
        if (is_null($bg_img)) {
            unset($data['bg_img']);
        }

        // Prepare format array
        $formats = ['%d', '%s', '%s'];
        if (isset($data['bg_img'])) {
            $formats[] = '%d';
        }

        if ($year_id) {
            // Update existing year
            $updated = $wpdb->update(
                $table_name,
                $data,
                ['year_id' => $year_id],
                $formats,
                ['%d']
            );

            if ($updated !== false) {
                $year_data = $this->get_presentation_year_by_id($year_id);
                if ($year_data && !empty($year_data->bg_img)) {
                    $year_data->bg_img_url = wp_get_attachment_image_url($year_data->bg_img, 'thumbnail');
                }
                wp_send_json_success([
                    'message' => 'Presentation year updated successfully',
                    'data' => $year_data
                ]);
            }
        } else {
            // Insert new year
            $inserted = $wpdb->insert(
                $table_name,
                $data,
                $formats
            );

            if ($inserted) {
                $year_id = $wpdb->insert_id;
                $year_data = $this->get_presentation_year_by_id($year_id);
                if ($year_data && !empty($year_data->bg_img)) {
                    $year_data->bg_img_url = wp_get_attachment_image_url($year_data->bg_img, 'thumbnail');
                }
                wp_send_json_success([
                    'message' => 'Presentation year created successfully',
                    'data' => $year_data
                ]);
            }
        }

        wp_send_json_error(['message' => 'Failed to save presentation year']);
    }

    public function delete_presentation_callback()
    {
        global $wpdb;

        $id         = intval($_REQUEST['id']);
        $table_name = $wpdb->prefix . 'presentations';

        if ($wpdb->delete($table_name, ['id' => $id], ['%d'])) {
            wp_send_json_success(['message' => 'Presentation deleted successfully']);
        }

        wp_send_json_error(['message' => 'Failed to delete presentation']);
    }

    /**
     * @return null
     */
    public function delete_presentation_year_callback()
    {
        global $wpdb;

        $year_id    = intval($_REQUEST['year_id']);
        $table_name = $wpdb->prefix . 'presentation_years';

        // Check if there are any presentations for this year
        $presentations_table = $wpdb->prefix . 'presentations';
        $has_presentations   = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $presentations_table WHERE year_id = %d",
            $year_id
        ));

        if ($has_presentations) {
            wp_send_json_error([
                'message' => 'Cannot delete year - there are presentations associated with it',
            ]);
            return;
        }

        if ($wpdb->delete($table_name, ['year_id' => $year_id], ['%d'])) {
            wp_send_json_success(['message' => 'Presentation year deleted successfully']);
        }
                $response = Utils::get_template('presentations/presentations-list', $data);

        wp_send_json_error(['message' => 'Failed to delete presentation year']);
    }

    /**
     * @return null
     */
    public function load_presentation_contents_callback()
    {
        global $wpdb;
        // // error_log( "Starting load_presentation_contents_callback" );

        // Get the requested view key
        $key = isset($_REQUEST['key']) ? sanitize_text_field($_REQUEST['key']) : 'years'; // Default to years view
        $id  = isset($_REQUEST['id']) ? intval($_REQUEST['id']) : null;

        // error_log("Request parameters: " . print_r($_REQUEST, true));

        $response = '';

        switch ($key) {
            case 'list':
                // Get filter parameters
                $filters = [];
                if (!empty($_REQUEST['year_filter'])) {
                    $filters['year'] = intval($_REQUEST['year_filter']);
                }
                if (!empty($_REQUEST['status_filter'])) {
                    $filters['status'] = sanitize_text_field($_REQUEST['status_filter']);
                }
                if (!empty($_REQUEST['search_filter'])) {
                    $filters['search'] = sanitize_text_field($_REQUEST['search_filter']);
                }

                // error_log("Getting presentations with filters: " . print_r($filters, true));

                // Get page number
                $page = isset($_REQUEST['page']) ? max(1, intval($_REQUEST['page'])) : 1;

                // Get presentations with pagination
                $presentations_data = $this->get_presentations($filters, $page);
                $years              = $this->get_presentation_years();

                // error_log("Retrieved presentations data: " . print_r($presentations_data, true));
                // error_log("Retrieved years: " . print_r($years, true));

                $data = [
                    'presentations' => $presentations_data['items'],
                    'years' => $years,
                    'pagination' => [
                        'total' => $presentations_data['total'],
                        'pages' => $presentations_data['pages'],
                        'current_page' => $presentations_data['current_page'],
                    ],
                    'filter' => $filters,
                ];

                // Load the presentations list template
                $response = Utils::get_template('presentations/presentations-list', $data);
                break;

            case 'new':
                $data = [
                    'years' => $this->get_presentation_years(),
                ];

                if ($id) {
                    $data['presentation'] = $this->get_presentation_by_id($id);
                    if (!$data['presentation']) {
                        wp_send_json_error(['message' => 'Presentation not found']);
                        return;
                    }
                }

                // Load the presentation form template
                $response = Utils::get_template('presentations/presentation-form', $data);
                break;

            case 'years':
                // Get years with presentation counts
                $years_table         = $wpdb->prefix . 'presentation_years';
                $presentations_table = $wpdb->prefix . 'presentations';

                $years = $wpdb->get_results("
                    SELECT py.*, COUNT(p.id) as presentation_count
                    FROM $years_table py
                    LEFT JOIN $presentations_table p ON py.year_id = p.year_id
                    GROUP BY py.year_id
                    ORDER BY py.year DESC
                ");

                // Add image URLs to the results
                foreach ($years as $year) {
                    if (!empty($year->bg_img)) {
                        $year->bg_img_url = wp_get_attachment_image_url($year->bg_img, 'thumbnail');
                    }
                }

                $data = ['years' => $years];

                // Load the presentation years template
                $response = Utils::get_template('presentations/presentation-years', $data);
                break;

            default:
                wp_send_json_error(['message' => 'Invalid view key']);
                return;
        }

        echo $response;
        wp_die();
    }

    public function load_presentations($filters = [], $page = 1)
    {
        // Get presentations with pagination
        $presentations_data = $this->get_presentations($filters, $page);
        $years              = $this->get_presentation_years();

        // error_log("Retrieved presentations data: " . print_r($presentations_data, true));
        // error_log("Retrieved years: " . print_r($years, true));

        $data = [
            'presentations' => $presentations_data['items'],
            'years' => $years,
            'pagination' => [
                'total' => $presentations_data['total'],
                'pages' => $presentations_data['pages'],
                'current_page' => $presentations_data['current_page'],
            ],
            'filter' => $filters,
        ];
        return Utils::get_template('presentations/presentations-list', $data);
    }
}
