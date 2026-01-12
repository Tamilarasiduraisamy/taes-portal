<?php

class TaesTickets
{
    public $support_tickets = null;
    public function __construct()
    {
        $this->support_tickets = TaesSupport::getInstance();
        add_action('wp_ajax_load_ticket_contents', [$this, 'load_ticket_contents_callback']);
        add_action('wp_ajax_ticket_action', [$this, 'ticket_action_callback']);
        add_action('wp_ajax_create_support_ticket', [$this, 'create_support_ticket_callback']);
        add_action('wp_ajax_create_taes_tt_term', [$this, 'create_taes_tt_term']);
        add_action('wp_ajax_term_action', [$this, 'term_action_callback']);
        add_action('wp_ajax_update_ticket_status', [$this, 'update_ticket_status_callback']);
        // Create Message Table if not already created
        $this->create_db();
    }

    public function update_ticket_status_callback()
    {
        // Validate nonce
        check_ajax_referer('taes_nonce', 'nonce');
        $payload = $_REQUEST;
        $ticket_id = isset($payload['ticket_id']) ? absint($payload['ticket_id']) : 0;
        $status = isset($payload['ticket_status']) ? sanitize_text_field($payload['ticket_status']) : '';
        // Validate input data
        if (empty($ticket_id) || empty($status)) {
            wp_send_json_error(['message' => 'Invalid request']);
            wp_die();
        }
        // Update ticket status
        update_field('status', $status, $ticket_id);
        // Return success message
        wp_send_json_success([
            'message' => 'Status has been updated successfully'
        ]);
        wp_die();
    }

    public function term_action_callback()
    {
        // Validate nonce
        check_ajax_referer('taes_nonce', 'nonce');
        $payload = $_REQUEST;
        $term_id = isset($payload['term_id']) ? absint($payload['term_id']) : 0;
        $action = isset($payload['key']) ? sanitize_text_field($payload['key']) : '';

        // Validate input data
        if (empty($term_id) || empty($action)) {
            wp_send_json_error(['message' => 'Invalid request']);
            wp_die();
        }
        // Perform action based on the key
        if ($action == 'edit_term') {
            // Get Term Name and Description and send back to json handler
            $term = get_term($term_id, 'taes_tt');
            wp_send_json_success(['term_name' => $term->name, 'description' => $term->description]);
        } elseif ($action == 'delete_term') {
            $deleted = wp_delete_term($term_id, 'taes_tt');
            if (is_wp_error($deleted)) {
                wp_send_json_error(['message' => 'Error deleting term: ' . $deleted->get_error_message()]);
            } else {
                wp_send_json_success(['message' => 'Term deleted successfully']);
            }
        } else {
            wp_send_json_error(['message' => 'Invalid action']);
        }

        wp_die();
    }

    public function create_taes_tt_term()
    {
        // Validate nonce
        check_ajax_referer('taes_nonce', 'nonce');
        $payload = $_REQUEST;
        $term_name = isset($payload['taxonomy_name']) ? sanitize_text_field($payload['taxonomy_name']) : '';
        $description = isset($payload['taxonomy_description']) ? sanitize_text_field($payload['taxonomy_description']) : '';

        // Validate input data
        if (empty($term_name)) {
            wp_send_json_error(['message' => 'Term name is required']);
            wp_die();
        }

        // Check if term already exists in 'taes_tt' taxonomy
        $term = term_exists($term_name, 'taes_tt');

        if ($term && !is_wp_error($term)) {
            // Term exists, update it
            $term_id = $term['term_id'];
            $updated_term = wp_update_term($term_id, 'taes_tt', [
                'name' => $term_name,
                'description' => $description
            ]);

            if (is_wp_error($updated_term)) {
                wp_send_json_error(['message' => 'Error updating term: ' . $updated_term->get_error_message()]);
                wp_die();
            }
        } else {
            // Term does not exist, create a new one
            $new_term = wp_insert_term($term_name, 'taes_tt', ['description' => $description]);

            if (is_wp_error($new_term)) {
                wp_send_json_error(['message' => 'Error creating term: ' . $new_term->get_error_message()]);
                wp_die();
            }

            $term_id = $new_term['term_id'];
        }

        // Load the updated terms table
        $term_html = $this->load_taes_tt_table();
        echo $term_html;
        wp_die();
    }


    public function create_support_ticket_callback()
    {
        // Validate nonce
        check_ajax_referer('taes_nonce', 'nonce');
        $payload = $_REQUEST;
//         echo '<pre>';
// print_r($_REQUEST);
//         echo '</pre>';
        // Sanitize input data
        $ticket_id = isset($payload['ticket_id']) ? sanitize_text_field($payload['ticket_id']) : '';
        $taes_tt_term = isset($payload['taes_tt_term']) ? sanitize_text_field($payload['taes_tt_term']) : '';
        $title = isset($payload['ticket_title']) ? sanitize_text_field($payload['ticket_title']) : '';
        $ticket_type = isset($payload['ticket_type']) ? sanitize_text_field($payload['ticket_type']) : '';
        $unit_code = isset($payload['unit_code']) ? sanitize_text_field($payload['unit_code']) : '';
        $support_member = isset($payload['support_member']) ? sanitize_text_field($payload['support_member']) : '';
        $user = isset($payload['user']) ? sanitize_text_field($payload['user']) : '';
        $ticket_status = isset($payload['ticket_status']) ? sanitize_text_field($payload['ticket_status']) : '';

        // Define post data for new or updated post
        $post_data = [
            'post_title'   => $title,
            'post_type'    => 'taes_support',
            'post_status'  => 'publish',
            'post_author'  => $user, // Assumes user ID is passed correctly
        ];
        // Check if Ticket ID exists - Update or Create accordingly
        if (!empty($ticket_id)) {
            $post_data['ID'] = $ticket_id;
            $new_ticket_id = wp_update_post($post_data, true);
            if (is_wp_error($new_ticket_id)) {
                wp_send_json_error(['message' => 'Error updating ticket: ' . $new_ticket_id->get_error_message()]);
                wp_die();
            }
        } else {
            $new_ticket_id = wp_insert_post($post_data, true);

            // if (is_wp_error($new_ticket_id)) {
            //     wp_send_json_error(['message' => 'Error creating ticket: ' . $new_ticket_id->get_error_message()]);
            //     wp_die();
            // }
        }

        // Update or set the taxonomy term
        if (!empty($taes_tt_term) || !empty($ticket_type)) {
            $ticket_type = $ticket_type ?: $taes_tt_term;
            wp_set_object_terms($new_ticket_id, intval($ticket_type), 'taes_tt');
        }

        // Update custom fields
        update_post_meta($new_ticket_id, 'ticket_type', $ticket_type);
        update_post_meta($new_ticket_id, 'unit_code', $unit_code);
        update_post_meta($new_ticket_id, 'support_member', $support_member);
        update_post_meta($new_ticket_id, 'status', $ticket_status);

        // Respond with success and ticket ID
        wp_send_json_success([
            'message' => 'Ticket ' . (!empty($ticket_id) ? 'updated' : 'created') . ' successfully.',
            'ticket_id' => $new_ticket_id,
        ]);
        wp_die();
    }




    public function ticket_action_callback()
    {
        // validate nonce
        check_ajax_referer('taes_nonce', 'nonce');
        $key = $_REQUEST['key'];
        $ticket_id = $_REQUEST['ticket_id'];
        // wp_send_json($ticket_id);
        if (empty($key)) {
            wp_send_json_error(array('message' => 'Invalid key'));
            wp_die();
        }

        if ($key == 'view_ticket') {

            $ticket_data = get_post($ticket_id);
            if (empty($ticket_data)) {
                wp_send_json_error(array('message' => 'Ticket not found'));
                wp_die();
            }
            $ticket_id = $ticket_data->ID;
            $ticket_title = $ticket_data->post_title;
            $support_member_id = get_field('support_member', $ticket_id);
            $status = get_field('status', $ticket_id);
            $unit_id = get_field('unit_code', $ticket_id);
            $user_id = get_post_field('post_author', $ticket_id);
            $created_date = get_the_date('m/d/Y', $ticket_id);
            $ticket_data = [
                'ticket_id' => $ticket_id,
                'title' => $ticket_title,
                'created_date' => $created_date,
                'user_id' => $user_id,
                'unit_id' => $unit_id,
                'status' => $status,
                'messages' => $this->support_tickets->get_messages($ticket_id),
                'taxonomy' => Utils::get_ticket_type($ticket_id),
                'support_member_id' => $support_member_id
            ];
            // Render view-ticket template 
            $response =  Utils::get_template('tickets/view-ticket', $ticket_data);
        } elseif ($key == 'edit_ticket') {
            $ticket_data = get_post($ticket_id);
            if (empty($ticket_data)) {
                wp_send_json_error(array('message' => 'Ticket not found'));
                wp_die();
            }
            $ticket_id = $ticket_data->ID;
            $ticket_title = $ticket_data->post_title;
            $support_member_id = get_field('support_member', $ticket_id);
            $status = get_field('status', $ticket_id);
            $unit_id = get_field('unit_code', $ticket_id);
            $user_id = get_post_field('post_author', $ticket_id);
            $created_date = get_the_date('m/d/Y', $ticket_id);
            $ticket_data = [
                'ticket_id' => $ticket_id,
                'title' => $ticket_title,
                'created_date' => $created_date,
                'user_id' => $user_id,
                'unit_id' => $unit_id,
                'status' => $status,
                'taxonomy' => Utils::get_ticket_type($ticket_id),
                'support_member_id' => $support_member_id
            ];
            // Render edit-ticket template
            $response =  Utils::get_template('tickets/ticket-form', $ticket_data);
        } elseif ($key == 'delete_ticket') {
            $deleted = wp_delete_post($ticket_id, true);

            if ($deleted) {
                wp_send_json_success(['message' => 'Ticket deleted successfully']);
            } else {
                wp_send_json_error(['message' => 'Failed to delete the ticket. Please try again or check permissions.']);
            }

            wp_die();
        }

        echo $response;
        wp_die();
    }

    function load_ticket_contents_callback()
    {
        //validate nonce 
        check_ajax_referer('taes_nonce', 'nonce');

        $key = !empty($_REQUEST['key']) ? $_REQUEST['key'] : false;
        $filters = !empty($_REQUEST['filter']) ? $_REQUEST['filter'] : false;
        $status = !empty($_REQUEST['status']) ? $_REQUEST['status'] : false;
        if ($key == 'tickets') {
            $response = $this->load_ticket_table($filters, $status);
        } elseif ($key == 'new_ticket' || $key == 'edit_ticket') {
            $unit_id    = isset($_REQUEST['ticket_id']) ? intval($_REQUEST['ticket_id']) : null;
            $editor_url = $unit_id
                ? admin_url("post.php?post={$unit_id}&action=edit&is_iframe=true")
                : admin_url("post-new.php?post_type=taes_support&is_iframe=true");

            ob_start();
            echo '<style>html, body, #wpcontent, #custom-unit-editor-iframe {
                            height: 100%;
                            overflow: auto;
                            margin: 0;
                        }
                    </style>';
            echo '<iframe
                    src="' . esc_url($editor_url) . '"
                    style="width: 100%; height: 100%; border:none;"
                    id="unit-editor-iframe"
                    onload="resizeIframe(this)"
                    ></iframe>';
                      echo '<script>
            function resizeIframe(iframe) {
                iframe.style.height = iframe.contentWindow.document.documentElement.scrollHeight + "px";
            }
        </script>';
            $response = ob_get_clean();
            // $response = Utils::get_template('tickets/ticket-form');
        } elseif ($key == 'ticket_type') {
            $types = $this->load_taes_tt_table();
            $data = [
                'types' => $types
            ];
            $response = Utils::get_template('tickets/ticket-type', $data);
        }
        echo $response;
        wp_die(); // exit immediately after the response
    }

//     public function load_ticket_table($filters = array(), $status = '')
//     {
//                  global $wpdb;  //validate nonce 

//         $args = array(
//             'post_type' => 'taes_support',
//             'posts_per_page' => -1,
//             'order' => 'ASC',
//         );

//         // Apply status filter if it's not 'all'
//         if (!empty($status) && $status != 'all') {
//             $args['meta_query'] = array(
//                 array(
//                     'key' => 'status',
//                     'value' => $status,
//                     'compare' => '='
//                 )
//             );
//         }
//         if (!empty($filters)) {
//             $query_items = [];
//             foreach ($filters as $key => $value) {
//                 $query_items[] = array(
//                     'key' => $key,
//                     'value' => $filters[$value],
//                     'compare' => '='
//                 );
//             }
//             $args['meta_query'] = array($query_items);
//         }
//         $query = new WP_Query($args);



// // inside while ($query->have_posts())
// $messages = $wpdb->get_col(
//     $wpdb->prepare("SELECT message_content FROM wp_ticket_messages WHERE ticket_id = %d", $ticket_id)
// );
// $all_messages = !empty($messages) ? implode(" || ", $messages) : '';




//         if ($query->have_posts()) {
//             $table_headers = [
//                 'id' => 'Ticket ID',
//                 'title' => 'Ticket Title',
//                 // 'type' => 'Ticket Type',
//                 'user' => 'User',
//                 'unit-code' => 'Unit',
//                 'support-member' => 'Support Member',
//                 'status' => 'Status',
//                 'cd' => 'Created Date',
//                 'lmd' => 'Last Message',
//                 'messages' => 'Messages' // 🔹 add this (we’ll hide it in DataTables)
//                 // 'action' => 'Action'
//             ];
//             $table_data = [];
//             while ($query->have_posts()) {
//                 $query->the_post();
//                 $ticket_id = get_the_ID();
//                 $ticket_title = get_the_title($ticket_id);
//                 $support_member_id = get_field('support_member', $ticket_id);
//                 $status = get_field('status', $ticket_id);
               
//                 $unit_id = get_field('unit_code', $ticket_id);
//                 $unit_name = get_field('unit_name', $ticket_id);
//                 $unit_id = is_array($unit_id) ? implode(',', $unit_id) : $unit_id;
//                 $unit_name_new = get_field('unit_name', $unit_id);
//                 $user_id = get_post_field('post_author', $ticket_id);
//                 $created_date = get_the_date('m/d/Y', $ticket_id);
                
//                 // Safely get ticket type with error handling
//                 $ticket_type_terms = Utils::get_ticket_type($ticket_id);
//                 $ticket_type = (!empty($ticket_type_terms) && isset($ticket_type_terms[0])) ? $ticket_type_terms[0]->name : 'N/A';
//                   if( $status == '' ) {
// $status = 'Open';

//                     }
//                     else {
// $status = get_field('status', $ticket_id);


//                     }
//                 // Safely get user display names with error handling
//                 $user_display_name = 'N/A';
//                 if (!empty($user_id)) {
//                     $user_data = get_userdata($user_id);
//                     $full_name = get_user_meta($user_id, 'first_name', true) . ' ' . get_user_meta($user_id, 'last_name', true);

//                     if ($user_data && !is_wp_error($user_data)) {
//                         // $user_display_name = $user_data->display_name;
//                         $user_display_name = $full_name;
//                     }
//                 }
                
//                 // Safely get support member display name with error handling
//                 $support_member_display_name = 'N/A';
//                 if (!empty($support_member_id)) {
//                        $user_data = get_userdata($support_member_id);
//                     $full_name = get_user_meta($support_member_id, 'first_name', true) . ' ' . get_user_meta($support_member_id, 'last_name', true);

//                     if ($user_data && !is_wp_error($user_data)) {
//                         // $user_display_name = $user_data->display_name;
//                         $support_member_username = $full_name;
//                     }
//                     $support_member_data = get_userdata($support_member_id);
//                     if ($support_member_data && !is_wp_error($support_member_data)) {
//                         $support_member_display_name = $support_member_data->support_member_username;
//                     }
//                 }

//                 $last_message = $this->support_tickets->get_last_message_date($ticket_id);
//                 $last_date_format = date("m/d/Y", strtotime($last_message));
//                 $table_data[] = [
//                     'ticket_id' => sprintf(
//                         '<a href="javascript:void(0)" class="saviorclasstest"  data-supportid="' . esc_attr($ticket_id) . '"  hx-get="%s" hx-swap="innerHTML" hx-target=".taes-content-main" hx-trigger="click">%s</a>',

//                         Utils::htmx_ajax_url([
//                             'action' => 'load_ticket_contents',
//                             'key' => 'edit_ticket',
//                             'ticket_id' => $ticket_id
//                         ]),
//                         $ticket_id
//                     ),
//                     'ticket_title' => $ticket_title,
//                     // 'ticket_type' => $ticket_type,
//                     'user' => $user_display_name,
//                     // 'unit_code' => !empty($unit_id) ? sprintf(
//                     //     '<a href="javascript:void(0)" hx-get="%s" hx-swap="innerHTML" hx-target=".taes-content-main" hx-trigger="click">%s</a>',
//                     //     Utils::htmx_ajax_url([
//                     //         'action' => 'load_units_contents',
//                     //         'key' => 'edit_unit',
//                     //         'unit_id' => $unit_id
//                     //     ]),
//                     //     !empty(get_field('unit_name', $unit_name_new)) ? get_field('unit_name', $unit_name_new) : $unit_name_new
//                     // ) : 'N/A',
//                      'unit_code' => !empty($unit_id) ? sprintf(
//                         '<a href="javascript:void(0)" hx-get="%s" hx-swap="innerHTML" hx-target=".taes-content-main" hx-trigger="click">%s</a>',
//                         Utils::htmx_ajax_url([
//                             'action' => 'load_units_contents',
//                             'key' => 'edit_unit',
//                             'unit_id' => $unit_id
//                         ]),
//                         !empty(get_field('unit_code', $unit_id)) ? get_field('unit_code', $unit_id) : $unit_id
//                     ) : 'N/A',
//                     'Support Member Assigned' => $support_member_username,
                  
//                     // 'status' => Utils::ticket_status($ticket_id, $status, 'ticket_status', false),
//                     'status' =>$status,
//                     'created_date' => $created_date,
//                     // 'Last Message' => $this->support_tickets->get_last_message_date($ticket_id),
//                       'Last Message' =>$last_date_format,
//                        'messages' => $all_messages, // 🔹 hidden but searchable

//                     // 'Action' => $this->ticket_action($ticket_id, $status),
//                 ];
//             }
//             $data = [
//                 'headers' => $table_headers,
//                 'table_data' => $table_data,

//             ];
//             return Utils::get_template('tickets/tickets', $data);
//         } else {
//             return Utils::get_template('tickets/tickets', []);
//         }
//     }


public function load_ticket_table($filters = array(), $status = '')
{
    global $wpdb;

    $args = array(
        'post_type'      => 'taes_support',
        'posts_per_page' => -1,
        'order'          => 'ASC',
    );

    // Apply status filter if it's not 'all'
    if (!empty($status) && $status != 'all') {
        $args['meta_query'] = array(
            array(
                'key'     => 'status',
                'value'   => $status,
                'compare' => '='
            )
        );
    }

    if (!empty($filters)) {
        $query_items = [];
        foreach ($filters as $key => $value) {
            $query_items[] = array(
                'key'     => $key,
                'value'   => $filters[$value],
                'compare' => '='
            );
        }
        $args['meta_query'] = array($query_items);
    }

    $query = new WP_Query($args);

    if ($query->have_posts()) {
        $table_headers = [
            'id'     => 'Ticket ID',
            'title'  => 'Ticket Title',
            'user'   => 'User',
            'unit'   => 'Unit',
            'support-member' => 'Support Member',
            'status' => 'Status',
            'cd'     => 'Created Date',
            'lmd'    => 'Last Message',
            'messages' => 'Messages' // 🔹 new hidden column
        ];

        $table_data = [];

        while ($query->have_posts()) {
            $query->the_post();
            $ticket_id = get_the_ID();
            $ticket_title = get_the_title($ticket_id);
            $support_member_id = get_field('support_member', $ticket_id);
            $status = get_field('status', $ticket_id);

            $unit_id   = get_field('unit_code', $ticket_id);
            $unit_name = get_field('unit_name', $ticket_id);
            $unit_id   = is_array($unit_id) ? implode(',', $unit_id) : $unit_id;
            $unit_name_new = get_field('unit_name', $unit_id);
            $user_id   = get_post_field('post_author', $ticket_id);
            $created_date = get_the_date('m/d/Y', $ticket_id);

            if ($status == '') {
                $status = 'Open';
            } else {
                $status = get_field('status', $ticket_id);
            }

            // User display name
            $user_display_name = 'N/A';
            if (!empty($user_id)) {
                $user_data = get_userdata($user_id);
                $full_name = get_user_meta($user_id, 'first_name', true) . ' ' . get_user_meta($user_id, 'last_name', true);

                if ($user_data && !is_wp_error($user_data)) {
                    $user_display_name = $full_name;
                }
            }

            // Support member display name
            $support_member_username = 'N/A';
            if (!empty($support_member_id)) {
                $user_data = get_userdata($support_member_id);
                $full_name = get_user_meta($support_member_id, 'first_name', true) . ' ' . get_user_meta($support_member_id, 'last_name', true);

                if ($user_data && !is_wp_error($user_data)) {
                    $support_member_username = $full_name;
                }
            }

            // Last message date
            $last_message = $this->support_tickets->get_last_message_date($ticket_id);
            $last_date_format = $last_message ? date("m/d/Y", strtotime($last_message)) : 'N/A';

            // // 🔹 Fetch all ticket messages from comments
            // $messages = get_comments([
            //     'post_id' => $ticket_id,
            //     'orderby' => 'comment_date_gmt',
            //     'order'   => 'ASC',
            //     'fields'  => 'comment_content'
            // ]);
            // $all_messages = !empty($messages) ? implode(" || ", wp_list_pluck($messages, 'comment_content')) : '';
$messages = $wpdb->get_col(
    $wpdb->prepare(
        "SELECT message FROM {$wpdb->prefix}support_messages WHERE ticket_id = %d",
        $ticket_id
    )
);

$all_messages = !empty($messages) ? implode(" || ", $messages) : '';
            // Add row
            $table_data[] = [
                'ticket_id'   => sprintf(
                    '<a href="javascript:void(0)" class="saviorclasstest"  data-supportid="%s"  hx-get="%s" hx-swap="innerHTML" hx-target=".taes-content-main" hx-trigger="click">%s</a>',
                    esc_attr($ticket_id),
                    Utils::htmx_ajax_url([
                        'action'    => 'load_ticket_contents',
                        'key'       => 'edit_ticket',
                        'ticket_id' => $ticket_id
                    ]),
                    $ticket_id
                ),
                'ticket_title'=> $ticket_title,
                'user'        => $user_display_name,
                'unit_code'   => !empty($unit_id) ? sprintf(
                    '<a href="javascript:void(0)" hx-get="%s" hx-swap="innerHTML" hx-target=".taes-content-main" hx-trigger="click">%s</a>',
                    Utils::htmx_ajax_url([
                        'action'  => 'load_units_contents',
                        'key'     => 'edit_unit',
                        'unit_id' => $unit_id
                    ]),
                    !empty(get_field('unit_code', $unit_id)) ? get_field('unit_code', $unit_id) : $unit_id
                ) : 'N/A',
                'Support Member Assigned' => $support_member_username,
                'status'       => $status,
                'created_date' => $created_date,
                'Last Message' => $last_date_format,
                'messages'     => $all_messages // 🔹 searchable hidden column
            ];
        }

        $data = [
            'headers'    => $table_headers,
            'table_data' => $table_data,
        ];

        return Utils::get_template('tickets/tickets', $data);

    } else {
        return Utils::get_template('tickets/tickets', []);
    }
}


    

    public function load_taes_tt_table()
    {
        // Get all terms in the 'taes_tt' taxonomy
        $terms = get_terms([
            'taxonomy' => 'taes_tt',
            'hide_empty' => false,  // Show all terms, including empty ones
        ]);

        if (empty($terms) || is_wp_error($terms)) {
            return '<p>No ticket types found.</p>';
        }

        // Begin building the table HTML
        ob_start();
?>
        <div class="ticket-type-table-wrap">
            <h2>All Ticket Types</h2>
            <table class="ticket-type-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Ticket Type Name</th>
                        <th>Description</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($terms as $term): ?>
                        <tr>
                            <td><?php echo esc_html($term->term_id); ?></td>
                            <td><?php echo esc_html($term->name); ?></td>
                            <td><?php echo esc_html($term->description); ?></td>
                            <td><?php echo $this->term_action($term->term_id); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
<?php
        return ob_get_clean();
    }


    public function term_action($term_id)
    {
        $actions = [
            'edit' => [
                'title' => 'Edit',
                'attributes' => [
                    'hx-get' => Utils::htmx_ajax_url([
                        'action' => 'term_action',
                        'key' => 'edit_term',
                        'term_id' => $term_id
                    ]),
                    'hx-trigger' => 'click',
                    'hx-swap' => 'none',
                    'hx-on::after-request' => 'editFromValues(event)',
                ]
            ],
            'delete' => [
                'title' => 'Delete',
                'attributes' => [
                    'hx-post' => Utils::htmx_ajax_url([
                        'action' => 'term_action',
                        'key' => 'delete_term',
                        'term_id' => $term_id
                    ]),
                    'hx-trigger' => 'click',
                    'hx-confirm' => 'Are you sure you want to delete this ticket type?',
                    'hx-swap' => 'none',
                    'hx-on::after-request' => 'removeRow(event)',
                ]
            ]
        ];
        $output = '';
        foreach ($actions as $action_key => $action_details) {
            $attributes = Utils::render_attributes($action_details['attributes']);
            $output .= '<a class="type-action" href="#" ' . $attributes . ' >' . $action_details['title'] . '</a>';
        }
        return $output;
    }

    public function ticket_action($ticket_id, $status)
    {
        if (empty($ticket_id)) {
            return 'No Action';
        }
        $output = '';
        // TODO: check ticket status
        // TODO: Return action based on status  $status == 'open' || empty($status)
        if (true) {
            $actions = [
                'view' => [
                    'title' => 'Messages',
                    'attributes' => [
                        'hx-get' => Utils::htmx_ajax_url([
                            'action' => 'ticket_action',
                            'key' => 'view_ticket',
                            'ticket_id' => $ticket_id
                        ]),
                        'hx-target' => '.modal-body',
                        'hx-trigger' => 'click',
                        'hx-swap' => 'innerHTML',
                        'onclick' => 'openModal()'
                    ]
                ],
                'edit' => [
                    'title' => 'Edit',
                    'attributes' => [
                        'hx-get' => Utils::htmx_ajax_url([
                            'action' => 'ticket_action',
                            'key' => 'edit_ticket',
                            'ticket_id' => $ticket_id
                        ]),
                        'hx-target' => '.modal-body',
                        'hx-trigger' => 'click',
                        'hx-swap' => 'innerHTML',
                        'onclick' => 'openModal()'
                    ]
                ],
                'delete' => [
                    'title' => 'Delete',
                    'attributes' => [
                        'hx-get' => Utils::htmx_ajax_url([
                            'action' => 'ticket_action',
                            'key' => 'delete_ticket',
                            'id' => $ticket_id
                        ]),
                        'hx-confirm' => 'Are you sure you want to delete this ticket?',
                        'hx-method' => 'delete',
                        'hx-swap' => 'none',
                        'hx-on::after-request' => 'removeRow(event)',
                    ]
                ]
            ];
        }
        foreach ($actions as $action) {
            $output .= sprintf(
                '<a href="#" %s >%s</a>',
                Utils::render_attributes($action['attributes']),
                $action['title']
            );
        }
        return $output;
    }


    function create_db()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'support_messages';

        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        ticket_id bigint(20) NOT NULL,
        message text DEFAULT NULL,
        attachment_id bigint(20) DEFAULT NULL,
        sender_id bigint(20) NOT NULL,
        timestamps datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        PRIMARY KEY  (id) ) $charset_collate;";
        // Use dbDelta to create the table
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
}
