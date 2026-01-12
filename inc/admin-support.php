<?php

class Taes_Admin_Support
{

    public function __construct()
    {
        add_action('add_meta_boxes', [$this, 'taes_support_messages_meta_box']);
        add_action('add_meta_boxes', [$this, 'taes_add_custom_publish_metabox']);
        add_action('wp_ajax_upload_attachment', [$this, 'ajax_upload_attachment']);
        add_action('wp_ajax_delete_attachment', [$this, 'ajax_delete_attachment']);
        add_action('wp_ajax_send_support_message', [$this, 'ajax_send_support_message']);

        add_filter('manage_taes_support_posts_columns', [$this, 'add_status_column_to_taes_support']);
        add_action('manage_taes_support_posts_custom_column', [$this, 'add_status_column_data_to_taes_support'], 10, 2);
        add_filter('manage_edit-taes_support_sortable_columns', [$this, 'taes_make_columns_sortable']);
        // Delete messages on post deleted successfully
        add_action('delete_post', [$this, 'delete_messages_on_post_deleted'], 10, 3);
        add_action('pre_get_posts', [$this, 'taes_sort_support_ticket_columns']);
        add_filter('post_row_actions', [$this, 'taes_modify_taes_support_row_actions'], 10, 2);
        add_filter('views_edit-taes_support', [$this, 'modify_taes_support_subsub_menu']);
        add_action('restrict_manage_posts', [$this, 'taes_add_ticket_filter_to_tablenav']);

        add_action('edit_form_after_title', [$this, 'taes_support_text_after_slug_box']);
        add_action('wp_ajax_delete_ticket_new', [$this, 'delete_ticket_new_callback']);
        add_action('add_meta_boxes', [$this, 'taes_add_custom_assigned_user_metabox']);
        add_action('edit_form_after_title', [$this, 'taes_display_unit_name_before_title']);
        add_action('admin_footer', [$this, 'taes_move_unit_name_above_title']);
        add_action('add_meta_boxes', [$this, 'taes_support_author_meta_box']);
        add_action('wp_ajax_taes_async_email', [$this,'taes_async_email_callback']);
add_action('wp_ajax_nopriv_taes_async_email', [$this,'taes_async_email_callback']);
        

    }
    public function delete_messages_on_post_deleted($post_id)
    {
        return TAES_Utils::delete_message($post_id);
    }
    public function add_status_column_to_taes_support($columns)
    {
        unset($columns['date']);
        unset($columns['title']);

        $columns['ticket_id'] = __('Ticket ID');
        $columns['ticket_title'] = __('Ticket Title');
        $columns['ticket_type'] = __('Ticket Type');
        $columns['user'] = __('User');
        $columns['unit_code'] = __('Unit Code');
        $columns['support_member'] = __('Support Member');
        $columns['status'] = __('Status');
        $columns['created_date'] = __('Created Date');
        $columns['last_message'] = __('Last Message');

        return $columns;
    }

    // Fill custom column with data (ACF field for status)
    public function add_status_column_data_to_taes_support($column, $post_id)
    {
        switch ($column) {
            case 'ticket_id':
                echo "<a href='" . get_edit_post_link($post_id) . "'>{$post_id}</a>"; // Display the ticket ID
                break;
            case 'ticket_title':
                echo get_the_title($post_id); // Display the ticket title
                break;
            case 'ticket_type':
                // get current taes_tt taxonomy term 
                $terms = get_the_terms($post_id, 'taes_tt');
                echo $terms[0]->name; // Display the ticket type
                break;
            case 'user':
                $author_id = get_post_field('post_author', $post_id);
                echo TAES_Utils::userDisplayName($author_id);
                break;
            case 'unit_code':
                echo get_field('unit_code', get_post_meta($post_id, 'unit_code', true));
                break;
            case 'support_member':
                $support_member_id = get_field('support_member', $post_id);
                echo TAES_Utils::userDisplayName($support_member_id);
                break;
            case 'status':
                echo TAES_Utils::get_status_text(get_field('status', $post_id));
                break;
            case 'created_date':
                echo get_the_date('m/d/Y', $post_id); // Display created date
                break;
            case 'last_message':
                echo TAES_Utils::get_last_message_date($post_id);
                break;
        }
    }

    public function taes_make_columns_sortable($columns)
    {
        $columns['ticket_id'] = 'ticket_id';
        $columns['ticket_title'] = 'ticket_title';
        // $columns['ticket_type'] = 'ticket_type';
        $columns['user'] = 'author';
        // $columns['unit_code'] = 'unit_code';
        $columns['support_member'] = 'support_member';
        $columns['status'] = 'status';
        $columns['created_date'] = 'created_date';
        $columns['last_message'] = 'last_message';
        return $columns;
    }
    public function modify_taes_support_subsub_menu($views)
    {
        global $post_type, $wpdb;

        // Check if the current post type is 'taes_support'
        if ($post_type == 'taes_support') {
            $views = array();
            $views['all'] = '<a href="edit.php?post_type=taes_support">All</a>';

            $open_count = count(TAES_Utils::get_posts_by_status('open', '='));
            $views['open'] = '<a href="edit.php?support_status=open&post_type=taes_support">Open Tickets (' . $open_count . ')</a>';

            $closed_count =  count(TAES_Utils::get_posts_by_status('closed', '='));
            $views['closed'] = '<a href="edit.php?support_status=closed&post_type=taes_support">Closed Tickets (' . $closed_count . ')</a>';

            $resolved_count = count(TAES_Utils::get_posts_by_status('resolved', '='));
            $views['draft'] = '<a href="edit.php?support_status=resolved&post_type=taes_support">Resolved (' . $resolved_count . ')</a>';

            $trash_count = wp_count_posts('taes_support')->trash;
            $views['trash'] = '<a href="edit.php?post_status=trash&post_type=taes_support">Trash (' . $trash_count . ')</a>';
        }

        return $views;
    }

    public function taes_add_ticket_filter_to_tablenav()
    {
        global $typenow;
        if ($typenow === 'taes_support') {
            $current_user = wp_get_current_user();
            $selected_filter = isset($_GET['ticket_filter']) ? $_GET['ticket_filter'] : '';

?>
            <select name="ticket_filter" id="ticket_filter">
                <option value=""><?php _e('Show Tickets', 'your-text-domain'); ?></option>
                <option value="my_tickets" <?php selected($selected_filter, 'my_tickets'); ?>><?php _e('My Tickets', 'your-text-domain'); ?></option>
                <option value="all_tickets" <?php selected($selected_filter, 'all_tickets'); ?>><?php _e('All Tickets', 'your-text-domain'); ?></option>
            </select>
        <?php
        }
    }
    

       public function taes_support_text_after_slug_box()
    {
        global $post;
        $post_type = get_post_type($post);
        if ($post_type == 'taes_support') {
            echo '<div class="taes-slug-message">';
            echo '<span class="taes_post_id">Ticket ID #' . __($post->ID) . '</span>';
            echo '</div>';
        }
    }

/* creating the data before */
public function taes_display_unit_name_before_title()
{
    global $post;
    if ($post->post_type !== 'taes_support') return;

    $unit_id = get_field('unit_code', $post->ID);
    $ticket_id = get_the_ID();
    $ticket_title = get_the_title($ticket_id);
                // $support_member_id = get_field('support_member', $ticket_id);
   $support_member_id = get_field('support_member', $ticket_id);
    $status = get_field('status', $ticket_id);
     $created_date = get_the_date('m/d/Y', $ticket_id);


 if (!empty($support_member_id)) {
                    $support_member_data = get_userdata($support_member_id);
                    if ($support_member_data && !is_wp_error($support_member_data)) {
                        $support_member_display_name = $support_member_data->display_name;
                        $full_name = get_user_meta($support_member_data->ID, 'first_name', true) . ' ' . get_user_meta($support_member_data->ID, 'last_name', true);

                    }
                }
    if (is_array($unit_id)) {
        $unit_id = $unit_id[0]; // First if multiple
    }

    $unit_name = $unit_id ? get_the_title($unit_id) : 'No Unit Assigned';

    echo '<div class="units-info ticket_details" id="taes-unit-name-box">';
    echo '<div class="unit-company">';
        echo '<div class="unit-name-wrap">';
        echo '<div class="unit-name ticket_details">Ticket Details</div>';
        echo '</div>';
        echo '<div class="company-info-wrap">';
        echo '<div class="info-row-1">';

            echo '<div class="info-details support_user">';
            echo '<div class="info-details-head">Ticket Id:</div>';
            echo '<div class="info-details-value">' . esc_html($post->ID) . '</div>';
            echo '</div>';

            echo '<div class="info-details support_user">';
            echo '<div class="info-details-head">Unit Name:</div>';
            echo '<div class="info-details-value">' . esc_html($unit_name) . '</div>';
            echo '</div>';

            echo '<div class="info-details support_user">';
            echo '<div class="info-details-head">Support Member:</div>';
            echo '<div class="info-details-value">' . esc_html($full_name) . '</div>';
            echo '</div>';

            echo '<div class="info-details support_user">';
            echo '<div class="info-details-head">Status:</div>';
            echo '<div class="info-details-value">' . esc_html($status) . '</div>';
            echo '</div>';

            echo '<div class="info-details support_user">';
            echo '<div class="info-details-head">Created Date:</div>';
            echo '<div class="info-details-value">' . esc_html($created_date) . '</div>';
            echo '</div>';

        echo '</div>'; // info-row-1
        echo '</div>'; // company-info-wrap
    echo '</div>'; // unit-company
    echo '</div>'; // taes-unit-name-box


    // echo '<div id="taes-unit-name-box" style="margin:15px 0; padding:10px; background:#f8f8f8;border: 2px solid #00000017;">';
    // // echo '<strong>Unit Name:</strong> ' . esc_html($unit_nCCame); echo '<br>';
    // echo '<p class="ticket_details" style="text-align:center;font-size: 18px;";><strong>Ticket Details</strong></p>';
    // echo '<p class="support_user" style="font-size: 16px;"><strong>Ticket Id:</strong> ' . esc_html($post->ID);'</p>';
    // echo '<p class="support_user" style="font-size: 16px;"><strong>Unit Name:</strong> ' . esc_html($unit_name);'</p>';
    // echo '<p class="support_user" style="font-size: 16px;"><strong>Support User:</strong> ' . esc_html($full_name);'</p>';
    // echo '<p class="support_user" style="font-size: 16px;"><strong>Status:</strong> ' . esc_html($status);'</p>';
    // echo '<p class="support_user" style="font-size: 16px;"><strong>Created Date.:</strong> ' . esc_html($created_date);'</p>';
    // echo '</div>';
  
}
public function taes_move_unit_name_above_title() {
    global $post;
    if (!is_admin() || get_post_type($post) !== 'taes_support') return;
    ?>
    <script>
        jQuery(document).ready(function($) {
            var unitBox = $('#taes-unit-name-box');
            var titleDiv = $('#titlediv');
            if (unitBox.length && titleDiv.length) {
                unitBox.insertBefore(titleDiv);
            }
        });
    </script>
    <?php
}

/* end data creation*/



    public function taes_sort_support_ticket_columns($query)
    {
        // Check if we're in the admin area, on the main query, and for the 'taes_support' post type
        if (is_admin() && $query->is_main_query() && $query->get('post_type') === 'taes_support') {

            // Add meta query to filter by status
            $status = isset($_GET['support_status']) ? $_GET['support_status'] : '';
            if (!empty($status)) {
                $query->set('meta_key', 'status');
                $query->set('meta_value', $status);
                $query->set('meta_compare', '=');
            }

            // Ticket Filter 
            $ticket_filter = isset($_GET['ticket_filter']) ? $_GET['ticket_filter'] : '';
            if ($ticket_filter == 'my_tickets') {
                $query->set('author', get_current_user_id());
            }


            // Get the orderby and order parameters
            $orderby = $query->get('orderby');
            $order = $query->get('order');

            // Define the mapping of column keys to meta fields or database columns
            $sortable_columns = array(
                'ticket_id' => 'ID',
                'ticket_title' => 'post_title',
                'created_date' => 'meta_value',
                'status' => 'meta_value',
                'author' => 'post_author',
                'support_member' => 'meta_value',
            );

            // Check if the 'orderby' parameter is in the list of sortable columns
            if (array_key_exists($orderby, $sortable_columns)) {
                // Set the orderby parameter to the appropriate column or meta key
                $query->set('orderby', $sortable_columns[$orderby]);
                $query->set('order', $order);
            } elseif ($orderby == 'last_message') {
                $ticket_ids = TAES_Utils::get_sorting_message_ticket_ids($order);
                if (!empty($ticket_ids)) {
                    $query->set('post__in', $ticket_ids);
                    $query->set('orderby', 'post__in');
                }
            }
        }
    }

    public function taes_modify_taes_support_row_actions($actions, $post)
    {
        // Check if the post type is 'taes_support'
        if ($post->post_type == 'taes_support') {
            // Unset all actions
            $actions = array();

            // Add only 'Edit' and 'Trash'
            $actions['edit'] = '<a href="' . get_edit_post_link($post->ID) . '">Edit</a>';
            $actions['trash'] = '<a class="delete-link" href="' . get_delete_post_link($post->ID) . '">Delete</a>';
        }

        return $actions;
    }

    public function taes_support_messages_meta_box()
    {
        add_meta_box(
            'taes_support_messages',
            __('Support Messages', 'textdomain'),
            [$this, 'taes_support_messages_meta_box_cb'],
            'taes_support',
            'normal',
            'high',
            'required'
        );




    }


    public function taes_support_author_meta_box()
    {
    

        
 add_meta_box(
            'Author_assiging',
            __('Author', 'taes'),
            [$this, 'author_assigning'],
            'taes_support',
            'side',
            'core'
        );
    }
  public function author_assigning($post) {
    $current_user = wp_get_current_user();

    // 🔹 Helper: Get full name with fallback
    $get_full_name = function($user_id) {
        $first_name = get_user_meta($user_id, 'first_name', true);
        $last_name  = get_user_meta($user_id, 'last_name', true);

        if (!empty($first_name) || !empty($last_name)) {
            return trim($first_name . ' ' . $last_name);
        }

        $user = get_userdata($user_id);
        return $user ? $user->display_name : 'Unknown';
    };

    // Ticket creator (post author) → always full name
    $ticket_author = $get_full_name($post->post_author);

    // ACF fields
    $author_field   = get_field('author', $post->ID); // ACF author field
    $customer_field = get_field('field_6890702889f8f', $post->ID); // ACF customer field
    $is_add_new = (!isset($_REQUEST['action']) && isset($_REQUEST['post_type']));

    if ($is_add_new) {
        // ADD TICKET
        $default_display = $get_full_name($current_user->ID);

        echo '<p id="Author_assiging_display">' . esc_html($default_display) . '</p>';

        // JS: update if customer selected
        ?>
        <script>
        (function($){
            acf.addAction("ready", function(){
                var customerField = $("[data-key='field_6890702889f8f'] select");
                var displayBox = $("#Author_assiging_display");

                function updateAuthorAssiging() {
                    var selectedText = customerField.find("option:selected").text();
                    if (selectedText && selectedText.trim() !== "") {
                        displayBox.text(selectedText); // show customer name
                    } else {
                        displayBox.text("<?php echo esc_js($default_display); ?>"); // fallback
                    }
                }

                updateAuthorAssiging();
                customerField.on("change", updateAuthorAssiging);
            });
        })(jQuery);
        </script>
        <?php

    } else {
        // EDIT TICKET
        if ($author_field) {
            // If ACF author field has value → full name
            echo '<p id="Author_assiging_display">' . esc_html($get_full_name($author_field->ID)) . '</p>';
        } elseif ($customer_field) {
            // If customer selected in field
            $customer_user = get_userdata($customer_field);
            if ($customer_user && in_array('customer', (array) $customer_user->roles)) {
                echo '<p id="Author_assiging_display">' . esc_html($get_full_name($customer_user->ID)) . '</p>';
            } else {
                echo '<p id="Author_assiging_display">' . esc_html($ticket_author) . '</p>';
            }
        } else {
            // Fallback: ticket creator full name
            echo '<p id="Author_assiging_display">' . esc_html($ticket_author) . '</p>';
        }
    }

    // Force visibility of field
    echo '<style>
        div#authordiv { display: none !important; }
        div#acf-group_689c73a175c1e { display: block !important; }
        div#Author_assiging { display: block !important; }
    </style>';
}



    public function taes_support_messages_meta_box_cb($post)
    {
        global $wpdb;
        $ticket_id = $post->ID;
        $table_name = $wpdb->prefix . 'support_messages';

        $support_member_id = get_field('support_member', $ticket_id);
        $status = get_field('status', $ticket_id);
        $unit_id = get_field('unit_code', $ticket_id);
        $user_id = get_post_field('post_author', $ticket_id);
        $terms = get_the_terms($ticket_id, 'taes_tt');
        // Retrieve all messages for this ticket
        $messages = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table_name WHERE ticket_id = %d", $ticket_id)); 
                // print_r($status);
                 if($status == 'closed') { ?>
                    <style>
#taes_support_message_form {
    display:none;
}
a.delete-link.deletion {
    margin-right: 25px;
}
                    </style>
               <?php   } 
        ?>


        <div class="support-ticket-box">
            <div id="messageBox" class="messages">
                <?php if ($messages) :
                    foreach ($messages as $message) :
                        echo TAES_Utils::message_box($message, $support_member_id);
                    endforeach;
                else :
                    echo "No messages found for this ticket.";
                endif; ?>
            </div>
            <?php echo TAES_Utils::message_input_box($ticket_id); ?>
        </div>
        <script>
            jQuery(document).ready(function() {
                jQuery('.dtPopup').magnificPopup();
            });

            jQuery("#taes_support_message_form").prop("required", true);
                        jQuery("#title").prop("required", true);
         



        </script>
       
<?php
    }

    public function taes_add_custom_publish_metabox()
    {
        add_meta_box(
            'support_publish_metabox',
            __('Ticket Action', 'taes'),
            [$this, 'taes_ticket_publish_metabox_content'],
            'taes_support',
            'side',
            'core'
        );
    }
     public function taes_add_custom_assigned_user_metabox()
    {
        add_meta_box(
            'unit_assiging_customer_metabox',
            __('Assigned User', 'taes'),
            [$this, 'taes_get_usernames_assigned_to_unit'],
            'taes_units',
            'side',
            'core'
        );
    }

function taes_get_usernames_assigned_to_unit() {
    global $wpdb;
      $unit_id = get_the_ID();
    if (empty($unit_id) || !is_numeric($unit_id)) {
        return [];
    }   
    
    $user_query = $wpdb->prepare(
        "SELECT * FROM `{$wpdb->usermeta}` WHERE `meta_key` LIKE %s AND `meta_value` LIKE %s",
        '%assigned_units%',
        '%' . $unit_id . '%'
    );
    
    $results = $wpdb->get_results($user_query);
 
    $usernames = [];
    
    if (!empty($results)) {
       foreach ($results as $user_meta) {
    $user_id = $user_meta->user_id;
    
    // Check if user has 'customer' role
    $user = get_userdata($user_id);
    if (!$user || !in_array('customer', $user->roles)) {
        continue; // Skip if not a customer
    }
    
    $first_name = get_user_meta($user_id, 'first_name', true);
    $last_name = get_user_meta($user_id, 'last_name', true);

    $full_name = trim($first_name . ' ' . $last_name);
    
    if (empty($full_name)) {
        $full_name = $user->display_name ?: $user->user_login;
    }

    if (!empty($full_name)) {
        $usernames[] = $full_name;
    }
}
    }
    
    $usernames = array_unique($usernames);   
        $count = count($usernames);
 
    if (!empty($usernames)) {
        echo '<ul style="margin-left:20px;">';
                        //    echo '<li> <strong>Total Number user Assigned: </strong> ' . esc_html($count) . '</li>';

        foreach ($usernames as $name) {
            
            // print_r($name);
            // echo '<li>' . esc_html($name) . '</li>';
           echo sprintf(
    '<li><a href="javascript:void(0)" style="color: black;
    text-decoration: none;" hx-get="%s" hx-swap="innerHTML" hx-target=".taes-content-main" >%s</a></li>',
    esc_url(Utils::htmx_ajax_url([
        'action' => 'edit_user',
        'id'     => $user_id
    ])),
    esc_html($name)
); 
            
        }
        echo '</ul>';
    } else {
        echo '<p><em>No users assigned to this unit.</em></p>';
    }


    
}


    public function delete_ticket_new_callback()
    {
        // Verify nonce for security
        // // check_ajax_referer('taes_nonce', 'nonce');

        $data = $_REQUEST;
        $ticket_id = !empty($data['id']) ? intval($data['id']) : 0;

// Example to permanently delete a post
wp_delete_post($ticket_id, true);
       
            wp_send_json_success(array('message' => 'Tickets Deleted successfully', 'deleted' => $deleted));
        exit;
 
        // wp_send_json_success(['deleted' => $deleted]);
    }

    function taes_ticket_publish_metabox_content($post)
    {
        // Nonce field for security
        wp_nonce_field('custom_publish_nonce', 'custom_publish_nonce_field');
        // Add hidden input for post status to ensure it's set to 'publish'
        echo '<input type="hidden" name="post_status" value="publish" />';

        echo '<p>Delete Or Update Current Ticket <br> </p>';
        echo '<p>To Update <b> <code>Support Member</code>, <code>Unit</code>, <code>Status</code> and <code>Ticket Type</code> need to Update the ticket</p>';

        // Display the "Delete Ticket" button with confirmation
        if (current_user_can('delete_post', $post->ID)) {
            $delete_link = esc_url(get_delete_post_link($post->ID));
           
            echo '<p>
                     <a href="#" class="delete-link deletion" onclick="return confirmDelete(\'' . $delete_link . '\');">' . __('Delete Ticket', 'taes') . '</a>
                    <input type="submit" name="save" id = "update_file" class="button button-primary" value="' . __('Update Ticket', 'taes') . '" />
                </p>';

                
        }

echo '<script>
function confirmDelete(url) {
    if (confirm("Are you sure you want to delete this ticket?")) {
        fetch(url, { method: "GET", credentials: "same-origin" })
            .then(function(response) {
                if (response.ok) {
                    // Redirect to tickets list with forced reload
                    const listUrl = "' . esc_url(admin_url('admin.php?page=taes-tickets')) . '";
                    // Add a dummy query param to force reload
                    window.top.location.href = listUrl + (listUrl.includes("?") ? "&" : "?") + "refresh=1";
                } else {
                    alert("Failed to delete ticket. Please try again.");
                }
            })
            .catch(function() {
                alert("Error while deleting ticket.");
            });
    }
    return false;
}
</script>';

    
    }  

    
    public function ajax_upload_attachment()
    {
        // Check if a file was uploaded
        if (isset($_FILES['taes_new_attachment']) && !empty($_FILES['taes_new_attachment']['name'])) {
            $file = $_FILES['taes_new_attachment'];

            // Call the static function to handle file upload
            $upload_result = TAES_Utils::upload_file($file);

            if (isset($upload_result['error'])) {
                // If there was an error during file upload, return the error message
                wp_send_json_error(['message' => $upload_result['error']]);
            } else {
                // Get the attachment details from the result
                $attachment_id = $upload_result['attachment_id'];
                $attachment_url = $upload_result['attachment_url'];
                $is_image = $upload_result['is_image'];

                // Set preview URL based on whether it's an image
                $attachment_preview_url = $is_image ? $attachment_url : get_stylesheet_directory_uri() . '/assets/images/file.png';

                // Generate the HTML response
                ob_start();
                echo '<div class="attachment-preview" data-attId="' . $attachment_id . '">';
                echo '<span class="attachment-close" onclick="removeAttachment(' . $attachment_id . ')">&times;</span>';
                echo '<a href="' . esc_url($attachment_url) . '" target="_blank"><img src="' . esc_url($attachment_preview_url) . '" alt="Image Preview"></a>';
                echo '</div>';

                // Return the generated HTML and attachment ID to the front-end
                wp_send_json_success(['html' => ob_get_clean(), 'attachment_id' => $attachment_id]);
            }
        } else {
            // Return an error if no file was uploaded
            wp_send_json_error(['message' => 'No file was uploaded.']);
        }

        wp_die(); // Properly terminate the Ajax request
    }

    public function ajax_delete_attachment()
    {
        // check_ajax_referer('htmx-upload', 'nonce');
        $attachment_id = intval($_POST['attachment_id']);
        if ($attachment_id) {
            if (wp_delete_attachment($attachment_id)) {
                wp_send_json_success('deleted');
            } else {
                wp_send_json_error(['message' => 'Failed to delete attachment.']);
            }
        } else {
            wp_send_json_error(['message' => 'Invalid attachment ID.']);
        }
    }

// public function ajax_send_support_message() {
//     $ticket_id       = intval($_POST['ticket_id']);
//     $message_content = sanitize_textarea_field($_POST['message']);
//     $attachment_id   = isset($_POST['attachment_id']) ? intval($_POST['attachment_id']) : null;
//     $sender_id       = get_current_user_id();

//     if (empty($sender_id)) {
//         wp_send_json_error(['message' => 'Please select a Support Member to send messages']);
//         return;
//     }

//     // Save the message
//     $message_id = TAES_Utils::add_message($ticket_id, $message_content, $sender_id, $attachment_id);

//     if ($message_id) {
//         // Render new message box
//         ob_start();
//         $message_obj = (object)[
//             'sender_id'     => $sender_id,
//             'message'       => $message_content,
//             'attachment_id' => $attachment_id,
//             'timestamps'    => current_time('mysql')
//         ];
//         echo TAES_Utils::message_box($message_obj, $sender_id);
//         $message_html = ob_get_clean();

//         // ---------------- EMAIL NOTIFICATIONS ----------------

//         $ticket_post  = get_post($ticket_id);
//         $ticket_title = $ticket_post ? $ticket_post->post_title : '';

//         // 1️ Ticket creator
//         $creator_id    = $ticket_post ? $ticket_post->post_author : 0;
//         $creator_user  = $creator_id ? get_userdata($creator_id) : null;
//         $creator_email = ($creator_user && !empty($creator_user->user_email)) ? $creator_user->user_email : '';

//         // 2️ Assigned support members
//         $support_members_ids = get_post_meta($ticket_id, 'support_member', false);
//         $support_emails      = [];

//         foreach ($support_members_ids as $member_id) {
//             $support_user = get_userdata($member_id);
//             if ($support_user && !empty($support_user->user_email)) {
//                 $support_emails[] = $support_user->user_email;
//             }
//         }

//         // 3️ All administrators
//         $admin_users  = get_users(['role' => 'administrator', 'fields' => ['user_email']]);
//         $admin_emails = wp_list_pluck($admin_users, 'user_email');

//         // Merge recipients (creator + support + admins)
//         $all_recipients = array_unique(array_filter(array_merge(
//             [$creator_email],
//             $support_emails,
//              $admin_emails
//         )));

//         // Email subject and body
//         $subject = "New Message on Ticket #{$ticket_id} - {$ticket_title}";
//         $body  = "Hello,\n\n";
//         $body .= "A new message has been posted on ticket #{$ticket_id} ({$ticket_title}).\n\n";
//         $body .= "Message:\n{$message_content}\n\n";
//         $body .= "Sent by: " . get_userdata($sender_id)->display_name . "\n\n";
//         $body .= "You can view the ticket in the dashboard.\n\n";
//         $body .= "Regards,\n" . get_bloginfo('name');

//         $headers = ['Content-Type: text/plain; charset=UTF-8'];

//         // Send email to each recipient
//         foreach ($all_recipients as $recipient_email) {
//             wp_mail($recipient_email, $subject, $body, $headers);
//         }

//         wp_send_json_success(['html' => $message_html]);
//     } else {
//         wp_send_json_error(['message' => 'Failed to send message.']);
//     }

//     wp_die();
// }
public function ajax_send_support_message() {
    $ticket_id       = intval($_POST['ticket_id']);
    $message_content = sanitize_textarea_field($_POST['message']);
    $attachment_id   = isset($_POST['attachment_id']) ? intval($_POST['attachment_id']) : null;
    $sender_id       = get_current_user_id();



    
    if (empty($sender_id)) {
        wp_send_json_error(['message' => 'Please select a Support Member to send messages']);
        return;
    }

    // Save the message
    $message_id = TAES_Utils::add_message($ticket_id, $message_content, $sender_id, $attachment_id);

    if ($message_id) {
        // Render new message box
        ob_start();
        $message_obj = (object)[
            'sender_id'     => $sender_id,
            'message'       => $message_content,
            'attachment_id' => $attachment_id,
            'timestamps'    => current_time('mysql')
        ];
        echo TAES_Utils::message_box($message_obj, $sender_id);
        $message_html = ob_get_clean();

        // 🔹 Trigger background email send (non-blocking)
        wp_remote_post(admin_url('admin-ajax.php'), [
            'timeout'   => 0.01,
            'blocking'  => false,
            'body'      => [
                'action'          => 'taes_async_email',
                'ticket_id'       => $ticket_id,
                'sender_id'       => $sender_id,
                'message_content' => $message_content,
            ]
        ]);

        // Respond instantly (no waiting for email sending)
        wp_send_json_success(['html' => $message_html]);
    } else {
        wp_send_json_error(['message' => 'Failed to send message.']);
    }

    wp_die();
}


// function taes_async_email_callback() {
//     $ticket_id       = intval($_POST['ticket_id']);
//     $sender_id       = intval($_POST['sender_id']);
//     $message_content = sanitize_textarea_field($_POST['message_content']);

//     $ticket_post  = get_post($ticket_id);
//     $ticket_title = $ticket_post ? $ticket_post->post_title : '';

//     // Ticket creator
//     $creator_id    = $ticket_post ? $ticket_post->post_author : 0;
//     $creator_user  = $creator_id ? get_userdata($creator_id) : null;
//     $creator_email = ($creator_user && !empty($creator_user->user_email)) ? $creator_user->user_email : '';

//     // Support members
//     $support_members_ids = get_post_meta($ticket_id, 'support_member', false);
//     $support_emails      = [];
//     foreach ($support_members_ids as $member_id) {
//         $support_user = get_userdata($member_id);
//         if ($support_user && !empty($support_user->user_email)) {
//             $support_emails[] = $support_user->user_email;
//         }
//     }

//     // Admins
//     $admin_users  = get_users(['role' => 'administrator', 'fields' => ['user_email']]);
//     $admin_emails = wp_list_pluck($admin_users, 'user_email');

//     $all_recipients = array_unique(array_filter(array_merge(
//         [$creator_email],
//         $support_emails,
//         $admin_emails
//     )));

//     // Full name (first + last)
//     $first_name = get_user_meta($sender_id, 'first_name', true);
//     $last_name  = get_user_meta($sender_id, 'last_name', true);
//     $full_name  = trim($first_name . ' ' . $last_name);
//     if (empty($full_name)) {
//         $full_name = get_userdata($sender_id)->display_name;
//     }

//     $subject = "New Message on Ticket #{$ticket_id} - {$ticket_title}";
//     $body  = "Hello,\n\n";
//     $body .= "A new message has been posted on ticket #{$ticket_id} ({$ticket_title}).\n\n";
//     $body .= "Message:\n{$message_content}\n\n";
//     $body .= "Sent by: " . $full_name . "\n\n";
//     $body .= "You can view the ticket in the dashboard.\n\n";
//     $body .= "Regards,\n" . get_bloginfo('name');

//     $headers = ['Content-Type: text/plain; charset=UTF-8'];

//     foreach ($all_recipients as $recipient_email) {
//         wp_mail($recipient_email, $subject, $body, $headers);
//     }

//     wp_die();
// }

function taes_async_email_callback() {
    $ticket_id       = intval($_POST['ticket_id']);
    $sender_id       = intval($_POST['sender_id']);
    $message_content = sanitize_textarea_field($_POST['message_content']);

    $ticket_post  = get_post($ticket_id);
    $ticket_title = $ticket_post ? $ticket_post->post_title : '';

    // Ticket creator
    $creator_id    = $ticket_post ? $ticket_post->post_author : 0;
    $creator_user  = $creator_id ? get_userdata($creator_id) : null;
    $creator_email = ($creator_user && !empty($creator_user->user_email)) ? $creator_user->user_email : '';

    // Support members
    $support_members_ids = get_post_meta($ticket_id, 'support_member', false);
    $support_emails      = [];
    foreach ($support_members_ids as $member_id) {
        $support_user = get_userdata($member_id);
        if ($support_user && !empty($support_user->user_email)) {
            $support_emails[] = $support_user->user_email;
        }
    }

    // Admins
    $admin_users  = get_users(['role' => 'administrator', 'fields' => ['user_email']]);
    $admin_emails = wp_list_pluck($admin_users, 'user_email');

    $all_recipients = array_unique(array_filter(array_merge(
        [$creator_email],
        $support_emails,
        $admin_emails
    )));

    // Full name (first + last)
    $first_name = get_user_meta($sender_id, 'first_name', true);
    $last_name  = get_user_meta($sender_id, 'last_name', true);
    $full_name  = trim($first_name . ' ' . $last_name);
    if (empty($full_name)) {
        $full_name = get_userdata($sender_id)->display_name;
    }

    // ✅ Email subject
    $subject = "New Message on Ticket #{$ticket_id} - {$ticket_title}";

    // ✅ HTML Email Body with Toshiba logo
    $body  = "<html><body style='font-family: Arial, sans-serif; font-size:14px; color:#333;'>";

    // Toshiba logo at the top
    $body .= "<div style='margin-bottom:20px;'>
                <img src='https://taesportalprod.wpenginepowered.com/wp-content/uploads/2024/08/Toshiba_logo.png' 
                     alt='Toshiba Logo' style='max-width:200px; height:auto;display: block;
  margin-left: auto;
  margin-right: auto;
  width: 50%; ' />
              </div>";

    $body .= "<p>Hello,</p>";
    $body .= "<p>A new message has been posted on ticket <strong>#{$ticket_id} ({$ticket_title})</strong>.</p>";

    $body .= "<p><strong>Message:</strong><br/>" . nl2br($message_content) . "</p>";
    $body .= "<p><strong>Sent by:</strong> {$full_name}</p>";

    $body .= "<p>You can view the ticket in the dashboard.</p>";
    $body .= "<p>Regards,<br/>" . get_bloginfo('name') . "</p>";
   

    $body .= "</body></html>";

    // ✅ Set headers for HTML
    $headers = ['Content-Type: text/html; charset=UTF-8'];

    // Send to all recipients
    foreach ($all_recipients as $recipient_email) {
        wp_mail($recipient_email, $subject, $body, $headers);
    }

    wp_die();
}



function get_support_member_callback() {
    if (!isset($_POST['unit_ids']) || !is_array($_POST['unit_ids'])) {
        wp_send_json_error('Missing unit IDs');
    }

    $unit_ids = array_map('intval', $_POST['unit_ids']);
    $user_ids = [];

    foreach ($unit_ids as $unit_id) {
        $support_data = get_post_meta($unit_id, 'technical_support_engineer', true);

        if (is_array($support_data)) {
            $user_ids = array_merge($user_ids, $support_data);
        } elseif (!empty($support_data)) {
            $user_ids[] = $support_data;
        }
    }

    $unique_user_ids = array_unique(array_filter($user_ids));
    $response = [];

    foreach ($unique_user_ids as $uid) {
        $user = get_userdata($uid);
        if ($user) {
            $response[] = [
                'id'   => $user->ID,
                'name' => $user->display_name,
            ];
        }
    }

    wp_send_json_success($response);
}







}

new Taes_Admin_Support();
