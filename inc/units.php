<?php

class Taes_Units
{

    private $unit_capability = 'taes_units';

    public function __construct()
    {
        // Units Listing Page Shortcode.

        add_shortcode('taes_units', [$this, 'taes_units_shortcode_callback']);
        add_shortcode('unit_file_share', [$this, 'taes_unit_file_share_shortcode_callback']);


        // Ajax Units Search
        add_action('wp_ajax_taes_search_units', [$this, 'taes_search_units_callback']);
        // Units Pagination 
        add_action('wp_ajax_units_pagination', [$this, 'units_pagination_callback']);
        // Download Selected Items
        add_action('wp_ajax_download_multiple_files', [$this, 'download_multiple_reports_callback']);

        // Open popup with content
        add_action('wp_ajax_popup_content', [$this, 'popup_content_callback']);
    }

    public function taes_unit_file_share_shortcode_callback()
    {

        $unit_id = !empty($_GET['unit_id']) ? $_GET['unit_id'] : 0;
        $ajax_url = TAES_Utils::ajax_url([
            'action' => 'taes_fileshare',
            'post_id' => $unit_id
        ]);
        $loader_icon = TAES_Utils::loader_spinner('popup');
        $content = TAES_Utils::get_template('popup-content', ['ajax_url' => $ajax_url, 'loader_icon' => $loader_icon, 'unit_id' => $unit_id]);
        ob_start();
        // Header
        echo $content;
        return ob_get_clean();
    }


    public function taes_units_shortcode_callback()
    {
        ob_start();

       if ( 
        ! current_user_can($this->unit_capability) 
        && ! current_user_can('account_manager') 
        && ! current_user_can('administrator') // always allow admin
    ) {
        echo TAES_Utils::get_template('not-found', [
            'content' => 'You are not allowed to access this page!'
        ]);   }
        
        else {
            $unit_id = !empty($_GET['unit_id']) ? $_GET['unit_id'] : 0;
            // Header
            echo $this->units_title_wrap($unit_id);

            if ($unit_id) {
                echo TAES_Utils::get_template('single-unite-final', [
                    'unit_id' => $unit_id
                ]);
            } else {
                $attrs = [
                    'placeholder' => 'Search by Unit Name or Unit Code',
                    'button_text' => 'Search',
                    'hx_action' => [
                        'url' => TAES_Utils::ajax_url([
                            'action' => 'taes_search_units',
                        ]),
                        'trigger' => 'submit',
                        'target' => '.units_table_wrap',
                        'indicator' => '#loader-units'
                    ],
                ];
                echo TAES_Utils::search_form('units', true, $attrs);
                echo $this->get_units_table_html();
            }
        }

        return ob_get_clean();
    }

    private function units_title_wrap($unit_id = 0)
    {
        ob_start();
        if ($unit_id > 0) {
           $post_title = get_the_title($unit_id);
            // $post_title =  get_field('unit_name',$unit_id);
            ?>
            <div class="title-wrap units">
                <h1 class="dashboard-title"><?php echo esc_html($post_title) ?></h1>
                <div class="breadcrumb">
                    <a href="/dashboard">Customer Portal</a> > <a href="/dashboard/units">Units</a> > <?php echo esc_html($post_title) ?>
                </div>
            </div>
        <?php
        } else { ?>
            <div class="title-wrap units">
                <h1 class="dashboard-title">Units</h1>
                <div class="breadcrumb">
                    <a href="/dashboard">Customer Portal</a> > Units
                </div>
            </div>

<?php }
        return ob_get_clean();
    }


    // public function get_units_table_html($search_query = '', $paged = 1)
    // {
    //     $html = '';
    //     $search_data = $this->get_units_table_data($search_query, $paged);
    //     $pagination_search = $search_data['pagination'];
    //     $total_posts_count = $pagination_search['total_posts']; 
    //     // echo '<pre>';
    //     // print_r($search_data);
    //     // echo '</pre>';
    //     // Table Data
    //     $header = [
    //         'Unit Name',
    //         // 'Unit Code',
    //         ''
    //     ];
    //     $data = [];
    //     if (count($search_data['posts']) > 0) {
    //         foreach ($search_data['posts'] as $post) {
    //             $title =  get_field('unit_name',$post->ID);

    //             $row = [
    //                 htmlspecialchars($title),
    //                     // htmlspecialchars($post->post_title),
    //                 // htmlspecialchars(get_post_meta($post->ID, 'unit_code', true)),
    //                 '<a href="?unit_id=' . htmlspecialchars($post->ID) . '">View</a>'
    //             ];
    //             $data[] = $row;
    //         }

    //         $attributes = [
    //             'class' => 'units units-table',
    //             'wrapper_class' => 'units_table_wrap',
    //             'type' => 'units'
    //         ];
    //         $html .= TAES_Utils::create_table($header, $data, $attributes, $search_data['pagination']);
    //     } elseif($search_query !='') {
    //         $html .= TAES_Utils::get_template(
    //             'not-found',
    //             ['content' => 'We couldn’t find a match for ‘' . $search_query . '’. Please try another search.']
    //         );
    //     }
    //     else {
    //      echo '<h4 class="unit not assigned" style="text-align:center;margin-top:20px;">Units are not assigned to this User.</h2>';

    //     }
    //     return $html;

        
    // }





public function get_units_table_html($search_query = '')
{
    $html = '';
    $search_data = $this->get_units_table_data($search_query);

    $header = [
        'Unit Name',
        ''
    ];

    $data = [];
    if (count($search_data['posts']) > 0) {
        foreach ($search_data['posts'] as $post) {
            $title = get_field('unit_name', $post->ID);

            $row = [
                htmlspecialchars($title),
                '<a href="?unit_id=' . htmlspecialchars($post->ID) . '">View</a>'
            ];
            $data[] = $row;
        }

        $attributes = [
            'class' => 'units units-table unit_new_pagination',
            'wrapper_class' => 'units_table_wrap',
            'type' => 'units'
        ];
        $html .= TAES_Utils::create_table($header, $data, $attributes);

    } elseif ($search_query != '') {
        $html .= TAES_Utils::get_template(
            'not-found',
            ['content' => 'We couldn’t find a match for ‘' . $search_query . '’. Try again.']
        );
    } else {
        $html .= '<h4 class="unit-not-assigned" style="text-align:center;margin-top:20px;">Units are not assigned to this User.</h4>';
    }

    return $html;
}




// private function get_units_table_data($search_query = '', $paged = 1, $meta_key = 'assigned_units')
// {
//     global $wpdb;
//     $user_id = get_current_user_id();
//     $posts_per_page = 10;
//     $offset = ($paged - 1) * $posts_per_page;
    
//     // Check if current user is admin
//     $is_admin = current_user_can('administrator');
    
//     // Base SQL query
//     $sql = "
//     SELECT SQL_CALC_FOUND_ROWS p.ID, p.post_title, pm_code.meta_value AS unit_code
//     FROM {$wpdb->prefix}posts p
//     LEFT JOIN {$wpdb->prefix}postmeta pm_code ON p.ID = pm_code.post_id AND pm_code.meta_key = 'unit_code'
//     LEFT JOIN {$wpdb->prefix}postmeta pm_status ON p.ID = pm_status.post_id AND pm_status.meta_key = 'status'
//     WHERE p.post_type = %s
//     AND p.post_status = 'publish'
//     AND pm_status.meta_value = 1
//     ";
    
//     // Initialize query parameers
//     $query_params = array('taes_units');
    
   
//     $user = get_userdata($user_id);
// $is_customer = in_array('customer', $user->roles);

// if ($is_customer) {
//         // Get ALL assigned unit IDs from usermeta (without the third parameter to get all entries)
//         $assigned_units_meta = get_user_meta($user_id, $meta_key);
        
        
//         // Handle case where no units are assigned
//         if (empty($assigned_units_meta)) {
//             return array(
//                 'posts' => array(),
//                 'pagination' => array(
//                     'total_posts' => 0,
//                     'search_query' => $search_query,
//                     'total_pages' => 0,
//                     'current_page' => $paged,
//                     'posts_per_page' => $posts_per_page,
//                     'action' => 'units_pagination'
//                 )
//             );
//         }
        
//         // Flatten the array if it's multidimensional and process all assigned units
//         $assigned_unit_ids = array();
//         foreach ($assigned_units_meta as $unit_value) {
//             if (is_string($unit_value) && strpos($unit_value, ',') !== false) {
//                 // Handle comma-separated values
//                 $unit_ids = array_map('trim', explode(',', $unit_value));
//                 $assigned_unit_ids = array_merge($assigned_unit_ids, $unit_ids);
//             } else {
//                 $assigned_unit_ids[] = $unit_value;
//             }
//         }
        
//         // Remove empty values and ensure all are integers
//         $assigned_unit_ids = array_filter(array_map('intval', $assigned_unit_ids));
        
//         if (empty($assigned_unit_ids)) {
//             return array(
//                 'posts' => array(),
//                 'pagination' => array(
//                     'total_posts' => 0,
//                     'search_query' => $search_query,
//                     'total_pages' => 0,
//                     'current_page' => $paged,
//                     'posts_per_page' => $posts_per_page,
//                     'action' => 'units_pagination'
//                 )
//             );
//         }
        
//         // Create placeholders for IN clause
//         $placeholders = implode(',', array_fill(0, count($assigned_unit_ids), '%d'));
        
//         // Add unit filtering for non-admin users
//         $sql .= " AND p.ID IN ({$placeholders})";
//         $query_params = array_merge($query_params, $assigned_unit_ids);
//     }
    
//     // Add search functionality
//     if (!empty($search_query)) {
//         $sql .= " AND (p.post_title LIKE %s OR pm_code.meta_value LIKE %s)";
//         $search_pattern = '%' . $wpdb->esc_like($search_query) . '%';
//         $query_params[] = $search_pattern;
//         $query_params[] = $search_pattern;
//     }
    
//     // Add pagination
//     $sql .= " LIMIT %d OFFSET %d";
    
//     $query_params[] = $posts_per_page;
//     $query_params[] = $offset;
    
//     // Execute the SQL query
//     $posts = $wpdb->get_results($wpdb->prepare($sql, $query_params));
    
//     $total_posts = $wpdb->get_var("SELECT FOUND_ROWS()");
//     $total_pages = ceil($total_posts / $posts_per_page);
    
//     $result = array(
//         'posts' => $posts,
//         'pagination' => array(
//             'total_posts' => $total_posts,
//             'search_query' => $search_query,
//             'total_pages' => $total_pages,
//             'current_page' => $paged,
//             'posts_per_page' => $posts_per_page,
//             'action' => 'units_pagination'
//         )
//     );
    
//     return $result;
// }
// private function get_units_table_data($search_query = '', $paged = 1, $meta_key = 'assigned_units')
// {
//     global $wpdb;
//     $user_id = get_current_user_id();
//     $posts_per_page = 10;
//     $offset = ($paged - 1) * $posts_per_page;

//     // Base SQL query (without LIMIT)
//     $base_sql = "
//         FROM {$wpdb->prefix}posts p
//         LEFT JOIN {$wpdb->prefix}postmeta pm_code 
//             ON p.ID = pm_code.post_id AND pm_code.meta_key = 'unit_code'
//         LEFT JOIN {$wpdb->prefix}postmeta pm_status 
//             ON p.ID = pm_status.post_id AND pm_status.meta_key = 'status'
//         WHERE p.post_type = %s
//         AND p.post_status = 'publish'
//         AND pm_status.meta_value = 1
//     ";

//     $query_params = ['taes_units'];

//     $user = get_userdata($user_id);
//     $is_customer = in_array('customer', $user->roles);

//     if ($is_customer) {
//         $assigned_units_meta = get_user_meta($user_id, $meta_key);

//         if (empty($assigned_units_meta)) {
//             return [
//                 'posts' => [],
//                 'pagination' => [
//                     'total_posts'   => 0,
//                     'search_query'  => $search_query,
//                     'total_pages'   => 0,
//                     'current_page'  => $paged,
//                     'posts_per_page'=> $posts_per_page,
//                     'action'        => 'units_pagination'
//                 ]
//             ];
//         }
//         // Flatten IDs
//         $assigned_unit_ids = [];
//         foreach ($assigned_units_meta as $unit_value) {
//             if (is_string($unit_value) && strpos($unit_value, ',') !== false) {
//                 $unit_ids = array_map('trim', explode(',', $unit_value));
//                 $assigned_unit_ids = array_merge($assigned_unit_ids, $unit_ids);
//             } else {
//                 $assigned_unit_ids[] = $unit_value;
//             }
//         }
//         $assigned_unit_ids = array_filter(array_map('intval', $assigned_unit_ids));

//         if (empty($assigned_unit_ids)) {
//             return [
//                 'posts' => [],
//                 'pagination' => [
//                     'total_posts'   => 0,
//                     'search_query'  => $search_query,
//                     'total_pages'   => 0,
//                     'current_page'  => $paged,
//                     'posts_per_page'=> $posts_per_page,
//                     'action'        => 'units_pagination'
//                 ]
//             ];
//         }

//         // Add IN condition
//         $placeholders = implode(',', array_fill(0, count($assigned_unit_ids), '%d'));
//         $base_sql .= " AND p.ID IN ({$placeholders})";
//         $query_params = array_merge($query_params, $assigned_unit_ids);
//     }

//     // Search filter
//     if (!empty($search_query)) {
//         $base_sql .= " AND (p.post_title LIKE %s OR pm_code.meta_value LIKE %s)";
//         $search_pattern = '%' . $wpdb->esc_like($search_query) . '%';
//         $query_params[] = $search_pattern;
//         $query_params[] = $search_pattern;
//     }

//     // ✅ Get total count (for pagination)
//     $count_sql = "SELECT COUNT(DISTINCT p.ID) " . $base_sql;
//     $total_posts = $wpdb->get_var($wpdb->prepare($count_sql, $query_params));

//     // ✅ Fetch actual results with limit & order
//     $data_sql = "
//         SELECT p.ID, p.post_title, pm_code.meta_value AS unit_code
//         " . $base_sql . "
//         ORDER BY p.post_title ASC
//         LIMIT %d OFFSET %d
//     ";

//     $data_params = array_merge($query_params, [$posts_per_page, $offset]);
//     $posts = $wpdb->get_results($wpdb->prepare($data_sql, $data_params));

//     $total_pages = ceil($total_posts / $posts_per_page);

//     return [
//         'posts' => $posts,
//         'pagination' => [
//             'total_posts'   => $total_posts,
//             'search_query'  => $search_query,
//             'total_pages'   => $total_pages,
//             'current_page'  => $paged,
//             'posts_per_page'=> $posts_per_page,
//             'action'        => 'units_pagination'
//         ]
//     ];
// }




// private function get_units_table_data($search_query = '', $paged = 1, $meta_key = 'assigned_units')
// {
//     global $wpdb;

//     $user_id = get_current_user_id();
//     $posts_per_page = 10;
//     $offset = ($paged - 1) * $posts_per_page;

//     // Base SQL query
//     $base_sql = "
//         FROM {$wpdb->prefix}posts p
//         LEFT JOIN {$wpdb->prefix}postmeta pm_code 
//             ON p.ID = pm_code.post_id AND pm_code.meta_key = 'unit_code'
//         LEFT JOIN {$wpdb->prefix}postmeta pm_status 
//             ON p.ID = pm_status.post_id AND pm_status.meta_key = 'status'
//         WHERE p.post_type = %s
//         AND p.post_status = 'publish'
//         AND pm_status.meta_value = 1
//     ";

//     $query_params = ['taes_units'];

//     // Get user info
//     $user = get_userdata($user_id);
//     // $is_customer = in_array('customer', (array) $user->roles, true);
//     $is_customer_or_manager = array_intersect(['customer', 'account_manager'], (array) $user->roles);


//     // if ($is_customer) {
//     if (!empty($is_customer_or_manager)) {

//         // ✅ Get all assigned units meta (all rows, not just first)
//         $assigned_units_meta = get_user_meta($user_id, $meta_key, false);

//         // ✅ Flatten and clean up IDs
//         $assigned_unit_ids = [];
//         foreach ($assigned_units_meta as $entry) {
//             if (is_array($entry)) {
//                 foreach ($entry as $v) {
//                     $assigned_unit_ids[] = intval($v);
//                 }
//             } elseif (is_string($entry) && strpos($entry, ',') !== false) {
//                 $unit_ids = array_map('trim', explode(',', $entry));
//                 $assigned_unit_ids = array_merge($assigned_unit_ids, array_map('intval', $unit_ids));
//             } else {
//                 $assigned_unit_ids[] = intval($entry);
//             }
//         }

//         $assigned_unit_ids = array_filter(array_unique($assigned_unit_ids));
//         if (empty($assigned_unit_ids)) {
//             return [
//                 'posts' => [],
//                 'pagination' => [
//                     'total_posts'   => 0,
//                     'search_query'  => $search_query,
//                     'total_pages'   => 0,
//                     'current_page'  => $paged,
//                     'posts_per_page'=> $posts_per_page,
//                     'action'        => 'units_pagination'
//                 ]
//             ];
//         }

//         // ✅ Add WHERE condition for assigned units
//         $placeholders = implode(',', array_fill(0, count($assigned_unit_ids), '%d'));
//         $base_sql .= " AND p.ID IN ({$placeholders})";
//         $query_params = array_merge($query_params, $assigned_unit_ids);
//     }

//     // ✅ Apply search filter
//     if (!empty($search_query)) {
//         $base_sql .= " AND (p.post_title LIKE %s OR pm_code.meta_value LIKE %s)";
//         $search_pattern = '%' . $wpdb->esc_like($search_query) . '%';
//         $query_params[] = $search_pattern;
//         $query_params[] = $search_pattern;
//     }

//     // ✅ Get total count
//     $count_sql = "SELECT COUNT(DISTINCT p.ID) " . $base_sql;
//     $total_posts = (int) $wpdb->get_var($wpdb->prepare($count_sql, $query_params));

//     // ✅ Fetch results with pagination
//     $data_sql = "
//         SELECT p.ID, p.post_title, pm_code.meta_value AS unit_code
//         " . $base_sql . "
//         ORDER BY p.post_title ASC
//         LIMIT %d OFFSET %d
//     ";

//     $data_params = array_merge($query_params, [$posts_per_page, $offset]);
//     $posts = $wpdb->get_results($wpdb->prepare($data_sql, $data_params));

//     $total_pages = ($total_posts > 0) ? ceil($total_posts / $posts_per_page) : 0;

//     // ✅ Return structured data
//     return [
//         'posts' => $posts,
//         'pagination' => [
//             'total_posts'   => $total_posts,
//             'search_query'  => $search_query,
//             'total_pages'   => $total_pages,
//             'current_page'  => $paged,
//             'posts_per_page'=> $posts_per_page,
//             'action'        => 'units_pagination'
//         ]
//     ];
// }




private function get_units_table_data($search_query = '', $meta_key = 'assigned_units')
{
    global $wpdb;

    $user_id = get_current_user_id();

    $base_sql = "
        SELECT DISTINCT p.ID, p.post_title, pm_code.meta_value AS unit_code
        FROM {$wpdb->prefix}posts p
        LEFT JOIN {$wpdb->prefix}postmeta pm_code 
            ON p.ID = pm_code.post_id AND pm_code.meta_key = 'unit_code'
        LEFT JOIN {$wpdb->prefix}postmeta pm_status 
            ON p.ID = pm_status.post_id AND pm_status.meta_key = 'status'
        WHERE p.post_type = %s
        AND p.post_status = 'publish'
        AND pm_status.meta_value = 1
    ";

    $query_params = ['taes_units'];

    $user = get_userdata($user_id);
    $is_customer_or_manager = array_intersect(['customer', 'account_manager'], (array)$user->roles);

    if (!empty($is_customer_or_manager)) {
        $assigned_units_meta = get_user_meta($user_id, $meta_key, false);
        $assigned_unit_ids = [];

        foreach ($assigned_units_meta as $entry) {
            if (is_array($entry)) {
                $assigned_unit_ids = array_merge($assigned_unit_ids, array_map('intval', $entry));
            } elseif (is_string($entry) && strpos($entry, ',') !== false) {
                $assigned_unit_ids = array_merge($assigned_unit_ids, array_map('intval', explode(',', $entry)));
            } else {
                $assigned_unit_ids[] = intval($entry);
            }
        }

        $assigned_unit_ids = array_filter(array_unique($assigned_unit_ids));

        if (!empty($assigned_unit_ids)) {
            $placeholders = implode(',', array_fill(0, count($assigned_unit_ids), '%d'));
            $base_sql .= " AND p.ID IN ($placeholders)";
            $query_params = array_merge($query_params, $assigned_unit_ids);
        } else {
            return ['posts' => []];
        }
    }

    // Search support
    if (!empty($search_query)) {
        $base_sql .= " AND (p.post_title LIKE %s OR pm_code.meta_value LIKE %s)";
        $like = '%' . $wpdb->esc_like($search_query) . '%';
        $query_params[] = $like;
        $query_params[] = $like;
    }

    $base_sql .= " ORDER BY p.post_title ASC";

    $posts = $wpdb->get_results($wpdb->prepare($base_sql, $query_params));

    return [
        'posts' => $posts
    ];
}

    public function taes_search_units_callback()
    {
        // Check Nonce
        check_ajax_referer('taes_customer_portal', 'nonce');
        $ts = !empty($_POST['ts']) ? $_POST['ts'] : "";
        $data = $this->get_units_table_html($ts, 1);
        echo $data;
        wp_die();
    }
    public function units_pagination_callback()
    {
        // Check Nonce
        check_ajax_referer('taes_customer_portal', 'nonce');
        $request = $_REQUEST;
        if ($request['type'] == 'units') {
            $ts = !empty($request['search_query']) ? $request['search_query'] : "";
            $paged = !empty($request['paged']) ? (int) $request['paged'] : 1;
            $data = $this->get_units_table_html($ts, $paged);
            echo $data;
        }
        wp_die();
    }
    public function download_multiple_reports_callback()
    {
        // Check Nonce
        // check_ajax_referer('taes_customer_portal', 'nonce');
        // $request = $_REQUEST;
        // $type = $request['type'];
        // $urls_str = $request["$type"];

        // $urls = explode(',', $urls_str);
        // if (empty($urls)) {
        //     wp_send_json_error('No files selected.', 400);
        // }
        // // Create a unique name for the zip file
        // $zip_file_name = 'reports_' . time() . '.zip';
        // $zip_file_path = wp_upload_dir()['basedir'] . '/' . $zip_file_name;

        // // Initialize ZipArchive
        // $zip = new ZipArchive();
        // if ($zip->open($zip_file_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        //     wp_send_json_success('Could not create zip file.');
        // }

        // // Add each file to the zip
        // foreach ($urls as $file_url) {
        //     $file_path = ABSPATH . $file_url; // Modify based on your file storage path
        //     if (file_exists($file_path)) {
        //         $zip->addFile($file_path, basename($file_path));
        //     }
        // }

        // $zip->close();
        // wp_send_json_error($zip_file_path);
        // // Send the file for download
        // if (file_exists($zip_file_path)) {
        //     header('Content-Type: application/zip');
        //     header('Content-Disposition: attachment; filename=' . basename($zip_file_name));
        //     header('Content-Length: ' . filesize($zip_file_path));
        //     flush();
        //     readfile($zip_file_path);

        //     // Clean up the temporary zip file
        //     unlink($zip_file_path);
        // } else {
        //     wp_send_json_error('Zip file not found.', 500);
        // }
        echo "Download Selected";

        wp_die();
    }

    function popup_content_callback()
    {
        $ajax_url = TAES_Utils::ajax_url([
            'action' => 'taes_fileshare',
            'post_id' => 553
        ]);
        // $post_id = 553;
        $loader_icon = TAES_Utils::loader_spinner('popup');


        $content = TAES_Utils::get_template('popup-content', ['ajax_url' => $ajax_url, 'loader_icon' => $loader_icon]);
        wp_send_json_success($content);
        wp_die();
    }
}
new Taes_Units();
