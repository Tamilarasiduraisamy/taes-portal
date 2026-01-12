<?php
class TaesUser
{
    public $per_page = 20;
    public function __construct()
    {
        add_action('wp_ajax_load_user_contents', [$this, 'load_user_contents_callback']);
        add_action('wp_ajax_load_users', [$this, 'load_users_callback']);
        add_action('wp_ajax_edit_user', [$this, 'edit_user_callback']);
        add_action('wp_ajax_save_user', [$this, 'save_user_callback']);
        add_action('wp_ajax_delete_user', [$this, 'delete_user_callback']);
        add_action('wp_ajax_edit_user_unit', [$this, 'edit_user_unit_callback']);
        add_action('wp_ajax_active_pending_user', [$this, 'active_pending_user_callback']);
        add_action('wp_ajax_delete_pending_user', [$this, 'delete_pending_user_callback']);
        add_action('wp_ajax_add_units_user', [$this, 'add_units_user_callback']);
        add_action('wp_ajax_process_pending_user', [$this, 'process_pending_user_callback']);
        add_action('wp_ajax_send_password_reset', [$this, 'send_password_reset_callback']);
        // add_filter('wp_authenticate_user', [$this,'my_block_deactivated_users']);
        add_action('wp_ajax_toggle_user_status',[$this, 'my_toggle_user_status']);



        // get all units by user id


        add_action('admin_footer', [$this, 'add_iframe_script_to_specific_page']);

        // get all units and make checked to current user assigned units
        add_action('wp_ajax_get_units_for_user', [$this, 'get_units_for_user_callback']);

        // update user units
        add_action('wp_ajax_update_units_user', [$this, 'update_units_user_callback']);
                add_action('wp_ajax_load_users_units', [$this, 'load_users_units_callback']);
                add_action('wp_ajax_get_pending_email_change_requests', [$this, 'get_pending_email_change_requests_callback']);

add_action('wp_ajax_approve_email_change',  [$this,'handle_email_change_approval']);
add_action('wp_ajax_nopriv_approve_email_change',  [$this,'handle_email_change_approval']);
add_action('wp_ajax_decline_email_change', [$this, 'handle_email_change_decline']);
add_action('wp_ajax_nopriv_decline_email_change',  [$this,'handle_email_change_decline']);
add_action('wp_ajax_delete_assigned_unit',  [$this,'delete_assigned_unit_callback']);
add_action('wp_ajax_nopriv_delete_assigned_unit',  [$this,'delete_assigned_unit_callback']); // if needed for non-logged-in

    }


public function delete_assigned_unit_callback() {
    $user_id = intval($_POST['user_id'] ?? 0);
    $unit_id = intval($_POST['unit_id'] ?? 0);

    if (!$user_id || !$unit_id) {
        wp_send_json_error(['message' => 'Invalid request']);
    }

    // Get all assigned units
    $user_unit_ids_raw = get_user_meta($user_id, 'assigned_units', false);

    $flat_unit_ids = [];
    foreach ($user_unit_ids_raw as $entry) {
        if (is_array($entry)) {
            foreach ($entry as $v) {
                $flat_unit_ids[] = intval($v);
            }
        } else {
            $flat_unit_ids[] = intval($entry);
        }
    }

    // Remove duplicates
    $user_unit_ids = array_values(array_unique($flat_unit_ids));

    // Remove the selected unit
    $updated_units = array_diff($user_unit_ids, [$unit_id]);

    // Delete all old metas
    delete_user_meta($user_id, 'assigned_units');

    // Re-insert updated values
    foreach ($updated_units as $uid) {
        add_user_meta($user_id, 'assigned_units', $uid);
    }

    wp_send_json_success(['message' => 'Unit removed successfully', 'unit_id' => $unit_id]);
}
    public function get_email_change_notification_users() {
    $notification_users = [];
    
    // Method 1: If you want to use the same admin email from your function
     $admin_email = 'TAES-CustomerPortal@toshiba.com'; // Same as in your function
    // $admin_email = 'tamila@savior.im'; // Same as in your function
    
    // Get user by email if they exist in WordPress
    $admin_user = get_user_by('email', $admin_email);
    
    if ($admin_user) {
        $notification_users[] = [
            'id' => $admin_user->ID,
            'email' => $admin_user->user_email,
            'display_name' => $admin_user->display_name,
            'user_login' => $admin_user->user_login,
            'role' => 'admin'
        ];
    } else {
        // If admin email doesn't correspond to a WordPress user
        $notification_users[] = [
            'id' => 0,
            'email' => $admin_email,
            'display_name' => 'System Administrator',
            'user_login' => 'system_admin',
            'role' => 'admin'
        ];
    }
    
    return $notification_users;
}

public function get_email_change_notification_admins() {
    // Get all users with administrator role
    $admin_users = get_users([
        'role' => 'administrator',
        'fields' => ['ID', 'user_email', 'display_name', 'user_login']
    ]);
    
    $notification_users = [];
    
    foreach ($admin_users as $admin) {
        $notification_users[] = [
            'id' => $admin->ID,
            'email' => $admin->user_email,
            'display_name' => $admin->display_name,
            'user_login' => $admin->user_login,
            'role' => 'administrator'
        ];
    }
    
    return $notification_users;
}


public function get_custom_email_change_notification_users() {
    // Get users who have been marked to receive email change notifications
    $notification_users = get_users([
        'meta_key' => 'receive_email_change_notifications',
        'meta_value' => '1',
        'fields' => ['ID', 'user_email', 'display_name', 'user_login']
    ]);
    
    $users_list = [];
    
    foreach ($notification_users as $user) {
        $user_roles = get_userdata($user->ID)->roles;
        
        $users_list[] = [
            'id' => $user->ID,
            'email' => $user->user_email,
            'display_name' => $user->display_name,
            'user_login' => $user->user_login,
            'role' => !empty($user_roles) ? $user_roles[0] : 'subscriber'
        ];
    }
    
    // Fallback to default admin if no custom users set
    if (empty($users_list)) {
        return get_email_change_notification_users();
    }
    
    return $users_list;
}



public function get_email_notification_user_data($user_data) {
    if (!$user_data || !isset($user_data->ID)) {
        return [];
    }
    
    return [
        'ID' => $user_data->ID,
        'user_login' => $user_data->user_login,
        'user_email' => $user_data->user_email,
        'display_name' => $user_data->display_name,
        'user_nicename' => $user_data->user_nicename,
        'user_registered' => $user_data->user_registered,
    ];
}

/**
 * Display email notification users list with pagination and search*/
 

public function display_email_notification_users_list($id = 0, $role = '', $page = 1, $per_page = 20, $search = '') {
    $args = [
        'number' => $per_page,
        'offset' => ($page - 1) * $per_page,
        'count_total' => true,
        'fields' => 'all'
    ];

    // Get current role from REQUEST for template use
    $current_role = isset($_REQUEST['role']) ? $_REQUEST['role'] : $role;

    // Filter users who have pending_email_change meta key
    $meta_query = [
        'relation' => 'AND',
        [
            'key' => 'pending_email_change',
            'value' => '',
            'compare' => '!='
        ],
        [
            'key' => 'pending_email_change',
            'compare' => 'EXISTS'
        ]
    ];

    // Role filter
    if (!empty($role) && $role != 'all') {
        $args['role'] = $role;
    }

    // Search filter
    if (!empty($search)) {
        $args['search'] = '*' . esc_attr($search) . '*';
        $args['search_columns'] = ['user_login', 'user_email', 'user_nicename', 'display_name'];
    }

    // Handle specific user ID
    if (!empty($id)) {
        $user = get_user_by('ID', $id);
        if ($user && get_user_meta($user->ID, 'pending_email_change', true)) {
            $user_data = [$user];
            $total_users = 1;
        } else {
            $user_data = [];
            $total_users = 0;
        }
    } else {
        $args['meta_query'] = $meta_query;
        $user_query = new WP_User_Query($args);
        $user_data = $user_query->get_results();
        $total_users = $user_query->get_total();
    }

    $refined_users = [];

    foreach ($user_data as $user) {
        if (!$user || !isset($user->ID)) continue;

        $user_info = $this->get_user_data($user->data);
        $user_meta = get_userdata($user->ID);

        // Standard user meta
        $user_info['company']     = get_user_meta($user->ID, 'company', true);
        $user_info['roles']       = $user_meta ? $user_meta->roles : [];
        $user_info['first_name']  = get_user_meta($user->ID, 'first_name', true);
        $user_info['last_name']   = get_user_meta($user->ID, 'last_name', true);
        $user_info['phone_number']= get_user_meta($user->ID, 'phone_number', true);

        // Email change request data
        $user_info['current_email']        = $user->user_email;
        $user_info['pending_email_change'] = get_user_meta($user->ID, 'pending_email_change', true);

        // Add tokens & meta if you already have them in DB
        $user_info['email_approval_token']  = get_user_meta($user->ID, 'email_approval_token', true);
        $user_info['email_decline_token']   = get_user_meta($user->ID, 'email_decline_token', true);
        $user_info['email_tokens_expire']   = get_user_meta($user->ID, 'email_tokens_expire', true);
        $user_info['email_change_request_date'] = get_user_meta($user->ID, 'email_change_request_date', true);
        $user_info['email_change_request_ip']   = get_user_meta($user->ID, 'email_change_request_ip', true);

        $user_info['has_pending_request'] = !empty($user_info['pending_email_change']);

        // Generate action URLs
        $site_url = get_site_url();
        if (!empty($user_info['email_approval_token']) && !empty($user_info['email_decline_token'])) {
            $user_info['approve_url'] = add_query_arg([
                'action' => 'approve_email_change',
                'user_id' => $user->ID,
                'token'   => $user_info['email_approval_token']
            ], $site_url . '/wp-admin/admin-ajax.php');

            $user_info['decline_url'] = add_query_arg([
                'action' => 'decline_email_change',
                'user_id' => $user->ID,
                'token'   => $user_info['email_decline_token']
            ], $site_url . '/wp-admin/admin-ajax.php');
        } else {
            $user_info['approve_url'] = '';
            $user_info['decline_url'] = '';
        }

        if ($user_info['has_pending_request']) {
            $refined_users[] = $user_info;
        }
    }

    return [
        'results'      => $refined_users,
        'count'        => count($refined_users),
        'total_pages'  => ceil($total_users / $per_page),
        'total_users'  => $total_users,
        'current_role' => $current_role,
        'current_page' => $page
    ];
}

   public  function get_pending_email_change_requests_callback() {
    $pending_requests = [];

    // Get all users who have an approval token
    $users = get_users([
        'meta_key'     => 'email_approval_token',
        'meta_compare' => 'EXISTS'
    ]);

    foreach ($users as $user) {
        $expire = get_user_meta($user->ID, 'email_tokens_expire', true);
        $new_email = get_user_meta($user->ID, 'requested_new_email', true);

        // Only include if token is still valid
        if ($expire && $expire > time()) {
            $pending_requests[] = [
                'id'        => $user->ID,
                'name'      => $user->display_name,
                'current'   => $user->user_email,
                'requested' => $new_email ?: 'Unknown',
                'expires'   => date('F j, Y g:i A', $expire),
            ];
        }
    }

    if (empty($pending_requests)) {
        echo "<p>No pending email change requests found.</p>";
        return;
    }

    echo '<h3> Pending Email Change Requests</h3>';
    echo '<table border="1" cellpadding="8" cellspacing="0">';
    echo '<tr><th>User ID</th><th>Name</th><th>Current Email</th><th>Requested Email</th><th>Expires</th></tr>';

    foreach ($pending_requests as $req) {
        echo '<tr>';
        echo '<td>' . esc_html($req['id']) . '</td>';
        echo '<td>' . esc_html($req['name']) . '</td>';
        echo '<td><a href="mailto:' . esc_attr($req['current']) . '">' . esc_html($req['current']) . '</a></td>';
        echo '<td><a href="mailto:' . esc_attr($req['requested']) . '">' . esc_html($req['requested']) . '</a></td>';
        echo '<td>' . esc_html($req['expires']) . '</td>';
        echo '</tr>';
    }

    echo '</table>';
}


public function update_units_user_callback()
{
    $data = $_REQUEST;

    $user_id = !empty($data['user_id']) ? intval($data['user_id']) : 0;
    
    if (!$user_id) {
        wp_send_json_error(['message' => 'Invalid user ID']);
        wp_die();
    }

    // Handle both empty units and selected units
    if (empty($data['user_units']) || !is_array($data['user_units'])) {
        // NO UNITS SELECTED - Clear all assigned units
        delete_user_meta($user_id, 'account_manager');
        delete_user_meta($user_id, 'assigned_units');
        
        // Clear the ACF field as well
        update_field('assigned_units', '', $user_id);
        
    } else {
        // UNITS ARE SELECTED - Process normally
        $user_units = array_map('intval', $data['user_units']);
        
        // First, delete existing entries
        delete_user_meta($user_id, 'account_manager');
        delete_user_meta($user_id, 'assigned_units');
        
        // Add new units
        foreach ($user_units as $unit_id) {
            if ($unit_id > 0) {
                add_user_meta($user_id, 'assigned_units', $unit_id);
                update_field('assigned_units', $unit_id, $user_id); // Requires ACF
            }
        }
    }

    // Always return updated user form (whether units are selected or not)
    $this->edit_user_callback($user_id);
    wp_die();
}

    public function get_units_for_user_callback()
    {
        $data = $_REQUEST;
        $user_id = ! empty($_REQUEST['user_id']) ? intval($_REQUEST['user_id']) : 0;
        $units   = $this->get_units_list_by_user_id('account_manager', $user_id);
        wp_send_json_success(['units' => $units]);
    }

  

public function get_units_list_by_user_id($type, $user_id) {
    // Get all units
    $all_units = get_posts([
        'post_type'      => 'taes_units',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'orderby'        => 'title',
        'order'          => 'ASC',
    ]);

    // Get user data and role
    $user_role = '';
    if (!empty($user_id)) {
        $user_data = get_userdata($user_id);
        $user_roles = $user_data ? $user_data->roles : [];
        $user_role = !empty($user_roles) ? $user_roles[0] : '';
    }

    // Get assigned units from user meta
    $assigned_unit_ids = [];
    if (!empty($user_id)) {
        $user_unit_ids_raw = get_user_meta($user_id, 'assigned_units', false);
        $flat_unit_ids = [];

        foreach ($user_unit_ids_raw as $entry) {
            if (is_array($entry)) {
                foreach ($entry as $v) {
                    $flat_unit_ids[] = intval($v);
                }
            } else {
                $flat_unit_ids[] = intval($entry);
            }
        }
        $assigned_unit_ids = array_values(array_unique($flat_unit_ids));

        // Include ACF units where user is account_manager or technical_support_engineer
        $acf_units_query = [
            'post_type'      => 'taes_units',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'meta_query' => [
                'relation' => 'OR',
                [
                    'key'     => 'account_manager',
                    'value'   => '"' . $user_id . '"',
                    'compare' => 'LIKE'
                ],
                [
                    'key'     => 'technical_support_engineer',
                    'value'   => '"' . $user_id . '"',
                    'compare' => 'LIKE'
                ]
            ]
        ];
        $acf_units_posts = get_posts($acf_units_query);
        $acf_unit_ids = wp_list_pluck($acf_units_posts, 'ID');

        $assigned_unit_ids = array_unique(array_merge($assigned_unit_ids, $acf_unit_ids));
    }

    // Generate HTML
    $html = '<ul class="units_managed" id="units_managed">';
    foreach ($all_units as $unit) {
        $checked = '';

        if (empty($user_id)) {
            // New users: nothing checked
            $checked = '';
        } elseif (in_array($user_role, ['employee', 'administrator'])) {
            // Employee/admin: all units checked
            $checked = 'checked';
        } elseif (in_array($user_role, ['account_manager', 'customer'])) {
            // Account manager or customer: only assigned units checked
            $checked = in_array($unit->ID, $assigned_unit_ids) ? 'checked' : '';
        } else {
            // Other roles: fallback to assigned units
            $checked = in_array($unit->ID, $assigned_unit_ids) ? 'checked' : '';
        }

        $html .= '<li><label><input type="checkbox" class="user-units-checkbox" name="user_units[]" value="' . $unit->ID . '" ' . $checked . '> ' . $unit->post_title . '</label></li>';
    }
    $html .= '</ul>';

    // Hidden input for user_id
    $html .= '<input type="hidden" name="user_id" value="' . $user_id . '">';

    // Update button with htmx attributes
    $htmx_action = [
        'hx-post'    => Utils::htmx_ajax_url(['action' => 'update_units_user', 'user_id' => $user_id]),
        'hx-target'  => '.taes-content-main',
        'hx-swap'    => 'innerHTML',
        'hx-include' => '.user-units-checkbox',
    ];
    $htmx_attributes = Utils::htmx_attributes($htmx_action);
    $html .= '<button ' . $htmx_attributes . ' type="button" class="button button-primary sticky-button" id="update_units">Update</button>';

    echo $html;
    wp_die(); // required for AJAX
}




    public function get_users_data()
    {
        return $this->get_users();
    }

    public function add_units_user_callback()
    {
        // Verify nonce for security
        // // check_ajax_referer('taes_nonce', 'nonce');
        $data = $_REQUEST;
        $user_id = !empty($data['user_id']) ? $data['user_id'] : 0;
        if (empty($user_id)) {
            wp_send_json_error(array('message' => 'Invalid user ID'));
            return;
        }

        // Update ACF fields for account_manager and technical_support_engineer
        if (!empty($data['account_manager'])) {
            foreach ($data['account_manager'] as $unit_id) {
                update_field(
                    'account_manager',
                    $user_id,
                    intval($unit_id)
                );
            }
        }

        if (!empty($data['technical_support_engineer'])) {
            foreach ($data['technical_support_engineer'] as $unit_id) {
                update_field('technical_support_engineer', $user_id, intval($unit_id));
            }
        }
        wp_send_json_success(['message' => 'Assigned successfully, redirecting to users...']);
    }

    public function delete_pending_user_callback()
    {
        // Verify nonce for security
        // // check_ajax_referer('taes_nonce', 'nonce');
        $data = $_REQUEST;
        $signup_id = !empty($data['signup_id']) ? $data['signup_id'] : 0;
        if (empty($signup_id)) {
            wp_send_json_error(array('message' => 'Invalid signup ID'));
            return;
        }
        $response = $this->delete_signup_by_id($signup_id);
        if ($response) {
            wp_send_json_success();
        } else {
            wp_send_json_error(array('message' => 'Failed to delete pending user'));
        }
    }

  
public function process_pending_user_callback() {
    $form_action = $_REQUEST['form_action'];

    if ($form_action === 'approve') {
        // Get activation key
        $activation_key = !empty($_REQUEST['activation_key']) ? $_REQUEST['activation_key'] : $_REQUEST['key'];

        // Attempt to activate the pending user
        $active_user = $this->active_pending_user($activation_key, $_REQUEST);

        if (is_wp_error($active_user)) {
            wp_send_json_error(['message' => 'Failed to activate user']);
        }

        // Extract user ID from returned data
        $user_id = null;
        if (is_object($active_user) && isset($active_user->ID)) {
            $user_id = $active_user->ID;
        } elseif (is_numeric($active_user)) {
            $user_id = intval($active_user);
        } elseif (is_array($active_user) && isset($active_user['user_id'])) {
            $user_id = intval($active_user['user_id']);
        }

        if (!$user_id) {
            wp_send_json_error(['message' => 'Could not retrieve user ID']);
        }

        // Load user object
        $user = new WP_User($user_id);
        if (!$user->exists()) {
            wp_send_json_error(['message' => 'User not found']);
        }

        // Update role if provided
        if (!empty($_REQUEST['user_role'])) {
            $user->set_role(sanitize_text_field($_REQUEST['user_role']));
        }

        // Assign units if provided
        if (!empty($_REQUEST['assigned_units']) && is_array($_REQUEST['assigned_units'])) {
            delete_user_meta($user_id, 'assigned_units');

            foreach ($_REQUEST['assigned_units'] as $unit_id) {
                $unit_id = intval($unit_id);
                if ($unit_id > 0) {
                    add_user_meta($user_id, 'assigned_units', $unit_id);

                    // If ACF is used, update ACF field
                    if (function_exists('update_field')) {
                        update_field('assigned_units', $user_id, $unit_id);
                    }
                }
            }
        }

        // Get user info for email
        $user_data = get_userdata($user_id);
        $user_email = $user_data->user_email;
        $user_name  = $user_data->display_name;

        // Send approval email
        $this->send_account_activation_email($user_id, $user_email, $user_name);

        // Redirect & respond
        header("HX-Redirect: /wp-admin/admin.php?page=taes-users");
        wp_send_json_success([
            'message' => 'User activated successfully',
            'user_id' => $user_id
        ]);
    }

    elseif ($form_action === 'delete') {
        $activation_key = !empty($_REQUEST['activation_key']) ? $_REQUEST['activation_key'] : $_REQUEST['key'];

        if (!empty($activation_key)) {
            $deleted = $this->delete_pending_user($activation_key);
            if ($deleted) {
                wp_send_json_success(['message' => 'User deleted successfully']);
            } else {
                wp_send_json_error(['message' => 'Failed to delete user']);
            }
        } else {
            wp_send_json_error(['message' => 'No activation key provided']);
        }

        header("HX-Redirect: /wp-admin/admin.php?page=taes-users");
    }

    exit;
}
private function send_account_activation_email($user_id, $user_email, $user_name) {
    // Generate a secure, unique token
    $token = wp_generate_password(32, false); // 32 chars, no special chars
    update_user_meta($user_id, 'password_reset_token', $token);
    update_user_meta($user_id, 'password_reset_expiry', time() + HOUR_IN_SECONDS); // 1 hour validity

    // Email subject
    $subject = 'Account Activated - Welcome to ' . get_bloginfo('name');

    // Site info
    $site_name = get_bloginfo('name');
    $site_url  = home_url();

    // Create password page with token
    $create_password_url = add_query_arg(array(
        'token'   => $token,
        'user_id' => $user_id
    ), home_url('/create-password/'));

    // Get user role
    $user       = get_userdata($user_id);
    $user_roles = $user->roles;
    $user_role  = !empty($user_roles) ? ucfirst($user_roles[0]) : 'User';

    // Email HTML
    ob_start();
    ?>
    <html>
    <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
        <div style="max-width: 600px; margin: 0 auto; padding: 20px;">

            <!-- Logo at the top -->
            <div style="text-align:center; margin-bottom:20px;">
                <!-- <img src="https://taesportalprod.wpenginepowered.com//wp-content/uploads/2024/08/Toshiba_logo.png" 
                     alt="Toshiba Logo" style="max-width:200px; height:auto;" /> -->
                     <img src="https://taesportalprod.wpenginepowered.com/wp-content/uploads/2024/08/Toshiba_logo.png"
     alt="Toshiba Logo"
     style="max-width:200px; height:auto;" />
            </div>

            <h2 style="color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 10px;">
                Account Activation Confirmation
            </h2>

            <p>Dear <?php echo esc_html($user_name); ?>,</p>

            <p>Your account has been successfully activated on <strong><?php echo esc_html($site_name); ?></strong>.</p>

            <div style="background-color: #e61e1e1c; padding: 15px; border-left: 4px solid #E61E1E; margin: 20px 0;">
                <h3 style="margin-top: 0; color: #E61E1E;">Account Details:</h3>
                <ul style="margin: 10px 0;">
                    <li><strong>Username:</strong> <?php echo esc_html($user->user_login); ?></li>
                    <li><strong>Email:</strong> <?php echo esc_html($user_email); ?></li>
                    <li><strong>Role:</strong> <?php echo esc_html($user_role); ?></li>
                    <li><strong>Activation Date:</strong> <?php echo date('F j, Y g:i A'); ?></li>
                </ul>
            </div>

            <p>Click below to create your password:</p>
            <div style="text-align: center; margin: 30px 0;">
                <a href="<?php echo esc_url($create_password_url); ?>"
                   style="background-color: #3498db; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;">
                   Create Your Password
                </a>
            </div>

            <p>This link will expire in 1 hour for your security.</p>

            <p style="font-size: 12px; color: #666;">
                This is an automated message from <?php echo esc_html($site_name); ?>.<br>
                Website: <a href="<?php echo esc_url($site_url); ?>"><?php echo esc_html($site_url); ?></a>
            </p>
        </div>
    </body>
    </html>
    <?php
    $message = ob_get_clean();

    // Headers
    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . $site_name . ' <noreply@' . parse_url($site_url, PHP_URL_HOST) . '>'
    );

    // Send email
    $email_sent = wp_mail($user_email, $subject, $message, $headers);

    if ($email_sent) {
        error_log("Account activation email sent to: " . $user_email);
    } else {
        error_log("Failed to send activation email to: " . $user_email);
    }

    return $email_sent;
}

    public function active_pending_user($key)
    {
        if (empty($key)) return false;
        // Load Gravity Forms User Registration signups functionality
        require_once gf_user_registration()->get_base_path() . '/includes/signups.php';
        GFUserSignups::prep_signups_functionality();
        // Attempt to activate the signup
        $userdata = GFUserSignups::activate_signup($key);
        // Handle errors
        if (is_wp_error($userdata)) {
            return false;
        }

        $user = get_userdata($userdata['user_id']); // Get the user object
        return $user;
    }

    function delete_pending_user($key)
    {
        if (empty($key)) return false;
        // Load Gravity Forms User Registration signups functionality
        require_once gf_user_registration()->get_base_path() . '/includes/signups.php';
        GFUserSignups::prep_signups_functionality();
        // Attempt to activate the signup
        $userdata = GFUserSignups::delete_signup($key);
        // Handle errors
        if (is_wp_error($userdata)) {
            return false;
        }
        return true;
    }

    public function active_pending_user_callback()
    {
        // Verify nonce for security
        // // check_ajax_referer('taes_nonce', 'nonce');

        // Get the activation key from the request
        $data = $_REQUEST;
        $key = !empty($data['key']) ? $data['key'] : 0;
        // wp_send_json($key);
        // Load Gravity Forms User Registration signups functionality
        require_once gf_user_registration()->get_base_path() . '/includes/signups.php';
        GFUserSignups::prep_signups_functionality();

        // Attempt to activate the signup
        $userdata = GFUserSignups::activate_signup($key);
        // Handle errors
        if (is_wp_error($userdata)) {
            wp_send_json_error(['message' => $userdata->get_error_message()]);
            wp_die();
        }
        $user = get_userdata($userdata['user_id']);
        $data = [
            'user' => !empty($user) ? $user->data : $userdata,
            'user_id' => $userdata['user_id'],
            'account_manager' => $this->get_units_dropdown_by_user_id('account_manager'),
            'technical_support_engineer' => $this->get_units_dropdown_by_user_id('technical_support_engineer'),
        ];
        // get add units template 
        $html = Utils::get_template('users/add-units', $data);
        // Send success response
        wp_send_json_success(['message' => 'User activated successfully', 'html' => $html, 'user' => $userdata]);
        wp_die();
    }



    public function edit_user_unit_callback()
    {
        // Verify nonce for security
        // // check_ajax_referer('taes_nonce', 'nonce');
        $data = $_REQUEST;
        $unit_id = !empty($data['id']) ? intval($data['id']) : 0;
        $response = $this->get_units_form($unit_id);
        echo $response;
        wp_die();
    }
    public function add_iframe_script_to_specific_page()
    {
        // Check if we're on the specific admin page
        $current_screen = get_current_screen();
        if ($current_screen && $current_screen->id === 'users_page_gf-pending-activations') {
?>
            <script>
                let link = document.querySelector('.row-actions span:nth-child(2) a');
                link.addEventListener('click', function(event) {
                    event.preventDefault(); // Prevent the default action
                    const href = link.getAttribute('href'); // Get the link URL

                    // Open the link in a new window/tab
                    window.open(href, '_blank');
                });
            </script>
        <?php
        }
    }
    public function delete_user_callback()
    {
        // Verify nonce for security
        // // check_ajax_referer('taes_nonce', 'nonce');

        $data = $_REQUEST;
        $user_id = !empty($data['id']) ? intval($data['id']) : 0;
        $deleted = false;

        // check if user id exists 
        if ($user_id <= 0) {
            wp_send_json_error(['error' => 'Invalid user ID']);
            return;
        }

        // Delete user
        if (current_user_can('delete_user')) {
            wp_delete_user($user_id);
            $deleted = true;
        }
        header("HX-Redirect: /wp-admin/admin.php?page=taes-users");

        wp_send_json_success(['deleted' => $deleted]);

    }

    public function edit_user_callback($id = 0)
    {
        // Verify nonce for security
        // // check_ajax_referer('taes_nonce', 'nonce');

        $data = $_REQUEST;
        $user_id = !empty($data['id']) ? intval($data['id']) : $id;
        $user_data = [];

        // Retrieve user data if ID exists
        if ($user_id) {
            $user = get_userdata($user_id);
            // print_r($user);
            if ($user) {
                $user_data = [
                    'id' => $user_id,
                    // 'username' => $user->user_login,
                    'username' => get_user_meta($user_id, 'username', true),

                    'email' => $user->user_email,
                    'first_name' => get_user_meta($user_id, 'first_name', true),
                    'last_name' => get_user_meta($user_id, 'last_name', true),
                    'website' => $user->user_url,
                    'role' => $user->roles[0] ?? '',
                    'company' => get_user_meta($user_id, 'company', true),
                    'job_title' => get_user_meta($user_id, 'job_title', true),
                    'phone_number' => get_user_meta($user_id, 'phone_number', true),
                    'address' => get_user_meta($user_id, 'address', true),
                    'address2' => get_user_meta($user_id, 'address2', true),
                    'city' => get_user_meta($user_id, 'city', true),
                    'state' => get_user_meta($user_id, 'state', true),
                    'country' => get_user_meta($user_id, 'country', true),
                    'postal' => get_user_meta($user_id, 'postal', true),
                    'notifications' => get_user_meta($user_id, 'notifications', true) ?: [],
                ];
            }
        }
        $data = [
            'user_data' => $user_data,
            'account_manager' => $this->get_units_dropdown_by_user_id('account_manager', $user_id),
            'technical_support_engineer' => $this->get_units_dropdown_by_user_id('technical_support_engineer', $user_id),
        ];

        $html = Utils::get_template('users/user-form', $data);
        echo $html;
        wp_die();
    }

 
    public function get_units_dropdown_by_user_id($type, $user_id = null,)
    {
        // Validate type
        $valid_types = ['account_manager', 'technical_support_engineer'];
        if (!in_array($type, $valid_types)) {
            return 'Invalid type provided.';
        }

        // Fetch all units
        $args = array(
            'post_type' => 'taes_units',
            'posts_per_page' => -1, // Get all posts
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
        );

        $units = get_posts($args);

        if (empty($units)) {
            return 'No units found.';
        }

        // Build the dropdown multiselect
        $dropdown = '<select class="taes_select2" name="' . $type . '[]" multiple="multiple" id="' . $type . '" style="width:100%;">';

        foreach ($units as $unit) {
            // Check if the user is assigned based on the selected type
            $is_selected = '';
            if ($user_id) {
                //return user object
                $assigned_user = get_field($type, $unit->ID);
                if ($assigned_user && $assigned_user->id == $user_id) {
                    $is_selected = 'selected';
                }

                
            }

            // Add the unit to the dropdown
            $dropdown .= sprintf(
                '<option value="%d" %s>%s</option>',
                $unit->ID,
                $is_selected,
                esc_html($unit->post_title)
            );
        }

        $dropdown .= '</select>';

        return $dropdown;
    }

public function check_existing_user( $username, $email ) {
    if ( username_exists( $username ) ) {
        return new WP_Error( 'username_exists', 'That username is already taken.' );
    }
    if ( email_exists( $email ) ) {
        return new WP_Error( 'email_exists', 'That email is already registered.' );
    }
    return true;
}



// public function save_user_callback()
// {
//     // Verify nonce for security
//     // check_ajax_referer('taes_nonce', 'nonce');

//     $data    = $_REQUEST;
//     $user_id = !empty($data['id']) ? intval($data['id']) : 0;

//     // Sanitize input data
//     $username   = sanitize_user($data['first_name']);
//     $email      = sanitize_email($data['email']);
//     $first_name = sanitize_text_field($data['first_name']);
//     $last_name  = sanitize_text_field($data['last_name']);
//     $role       = sanitize_text_field($data['role']);

//     // Check for existing user when creating new user
//     if ($user_id === 0) {
//         if (username_exists($username)) {
//             wp_send_json_error(['message' => 'Username already exists. Please choose a different username.']);
//             return;
//         }

//         if (email_exists($email)) {
//             wp_send_json_error(['message' => 'Email address already exists. Please use a different email.']);
//             return;
//         }

//         if (empty($data['password'])) {
//             wp_send_json_error(['message' => 'Password is required for new users.']);
//             return;
//         }
//     } else {
//         $existing_user = get_user_by('ID', $user_id);
//         if (!$existing_user) {
//             wp_send_json_error(['message' => 'User not found.']);
//             return;
//         }

//         if ($existing_user->user_login !== $username && username_exists($username)) {
//             wp_send_json_error(['message' => 'Username already exists. Please choose a different username.']);
//             return;
//         }

//         if ($existing_user->user_email !== $email && email_exists($email)) {
//             wp_send_json_error(['message' => 'Email address already exists. Please use a different email.']);
//             return;
//         }
//     }

//     // Prepare the user data
//     $user_data = [
//         'user_login' => $username,
//         'user_name'  => $username,
//         'user_email' => $email,
//         'first_name' => $first_name,
//         'last_name'  => $last_name,
//         'role'       => $role,
//     ];

//     // Add password if provided
//     if (!empty($data['password'])) {
//         $user_data['user_pass'] = $data['password'];
//     }

//     // Create or update user
//     if ($user_id > 0) {
//         $user_data['ID'] = $user_id;
//         $result = wp_update_user($user_data);
//         if (is_wp_error($result)) {
//             wp_send_json_error([
//                 'message' => 'Failed to update user.',
//                 'error'   => $result->get_error_message(),
//             ]);
//             return;
//         }
//         $user_id = $result;
//     } else {
//         $result = wp_insert_user($user_data);
//         if (is_wp_error($result)) {
//             wp_send_json_error([
//                 'message' => 'Failed to create user.',
//                 'error'   => $result->get_error_message(),
//             ]);
//             return;
//         }
//         $user_id = $result;
//     }

//     // Update custom meta fields
//     $meta_fields = [
//         'username', 'first_name', 'last_name', 'company', 'job_title',
//         'phone_number', 'address', 'address2', 'city', 'state', 'country', 'postal',
//     ];

//     foreach ($meta_fields as $field) {
//         if (isset($data[$field])) {
//             update_user_meta($user_id, $field, sanitize_text_field($data[$field]));
//         }
//     }

//     // Save assigned_units as multiple rows in usermeta
//     if (isset($data['assigned_units']) && is_array($data['assigned_units'])) {
//         delete_user_meta($user_id, 'assigned_units');
//         foreach ($data['assigned_units'] as $unit_id) {
//             add_user_meta($user_id, 'assigned_units', intval($unit_id));
//         }
//     }

//     // Update ACF fields
//     if (!empty($data['account_manager']) && is_array($data['account_manager'])) {
//         $account_managers = array_map('intval', $data['account_manager']);
//         update_field('account_manager', $user_id, $account_managers);
//     }

//     if (!empty($data['technical_support_engineer']) && is_array($data['technical_support_engineer'])) {
//         $tech_engineers = array_map('intval', $data['technical_support_engineer']);
//         update_field('technical_support_engineer', $user_id, $tech_engineers);
//     }

//     // Handle notifications
//     if ($user_id > 0 && isset($existing_user)) {
//         if (isset($data['notifications']) && is_array($data['notifications'])) {
//             update_field('notifications', array_map('sanitize_text_field', $data['notifications']), 'user_' . $user_id);
//         }
//     } else {
//         $default_notifications = ['ord', 'tb', 'ommd', 'gp', 'up'];
//         update_field('notifications', $default_notifications, 'user_' . $user_id);
//     }

//     // Optionally, send a notification email
//     if (!empty($data['send_user_notification']) && $data['send_user_notification'] === 'on') {
//         wp_new_user_notification($user_id, null, 'user');
//     }

//     // Final response
//     $message = ($user_id > 0 && isset($existing_user)) ? 'User updated successfully' : 'User created successfully';
//     wp_send_json_success([
//         'message' => $message,
//         'user_id' => $user_id,
//     ]);
// }




public function save_user_callback()
{
    // Get request data
    $data    = $_REQUEST;
    $user_id = !empty($data['id']) ? intval($data['id']) : 0;

    // Sanitize input data
    $username   = sanitize_user($data['first_name']);
    $email      = sanitize_email($data['email']);
    $first_name = sanitize_text_field($data['first_name']);
    $last_name  = sanitize_text_field($data['last_name']);
    $role       = sanitize_text_field($data['role']);

    // If creating a new user
    if ($user_id === 0) {

        // Check only for email duplication
        if (email_exists($email)) {
            wp_send_json_error(['message' => 'Email address already exists. Please use a different email.']);
            return;
        }

        // Require password for new users
        if (empty($data['password'])) {
            wp_send_json_error(['message' => 'Password is required for new users.']);
            return;
        }

        // If username already exists, append unique suffix
        $original_username = $username;
        $counter = 1;
        while (username_exists($username)) {
            $username = $original_username . '_' . wp_generate_password(4, false);
        }
    } else {
        // Updating an existing user
        $existing_user = get_user_by('ID', $user_id);
        if (!$existing_user) {
            wp_send_json_error(['message' => 'User not found.']);
            return;
        }

        // Check email duplication for updates
        if ($existing_user->user_email !== $email && email_exists($email)) {
            wp_send_json_error(['message' => 'Email address already exists. Please use a different email.']);
            return;
        }

        // Keep the same username for update
        $username = $existing_user->user_login;
    }

    // Prepare user data
    $user_data = [
        'user_login' => $username,
        'user_email' => $email,
        'first_name' => $first_name,
        'last_name'  => $last_name,
        'role'       => $role,
    ];

    // Add password if provided
    if (!empty($data['password'])) {
        $user_data['user_pass'] = $data['password'];
    }

    // Create or update user
    if ($user_id > 0) {
        $user_data['ID'] = $user_id;
        $result = wp_update_user($user_data);
        if (is_wp_error($result)) {
            wp_send_json_error([
                'message' => 'Failed to update user.',
                'error'   => $result->get_error_message(),
            ]);
            return;
        }
        $user_id = $result;
    } else {
        $result = wp_insert_user($user_data);
        if (is_wp_error($result)) {
            wp_send_json_error([
                'message' => 'Failed to create user.',
                'error'   => $result->get_error_message(),
            ]);
            return;
        }
        $user_id = $result;
    }

    // Save original username for display in admin
    update_user_meta($user_id, 'display_username', sanitize_text_field($data['first_name']));

    // Update custom meta fields
    $meta_fields = [
        'username', 'first_name', 'last_name', 'company', 'job_title',
        'phone_number', 'address', 'address2', 'city', 'state', 'country', 'postal',
    ];

    foreach ($meta_fields as $field) {
        if (isset($data[$field])) {
            update_user_meta($user_id, $field, sanitize_text_field($data[$field]));
        }
    }

    // Save assigned_units
    if (isset($data['assigned_units']) && is_array($data['assigned_units'])) {
        delete_user_meta($user_id, 'assigned_units');
        foreach ($data['assigned_units'] as $unit_id) {
            add_user_meta($user_id, 'assigned_units', intval($unit_id));
        }
    }

    // Update ACF fields
    if (!empty($data['account_manager']) && is_array($data['account_manager'])) {
        $account_managers = array_map('intval', $data['account_manager']);
        update_field('account_manager', $account_managers, 'user_' . $user_id);
    }

    if (!empty($data['technical_support_engineer']) && is_array($data['technical_support_engineer'])) {
        $tech_engineers = array_map('intval', $data['technical_support_engineer']);
        update_field('technical_support_engineer', $tech_engineers, 'user_' . $user_id);
    }

    // Handle notifications
    if ($user_id > 0 && isset($existing_user)) {
        if (isset($data['notifications']) && is_array($data['notifications'])) {
            update_field('notifications', array_map('sanitize_text_field', $data['notifications']), 'user_' . $user_id);
        }
    } else {
        $default_notifications = ['ord', 'tb', 'ommd', 'gp', 'up'];
        update_field('notifications', $default_notifications, 'user_' . $user_id);
    }

    // Send notification email if checked
    if (!empty($data['send_user_notification']) && $data['send_user_notification'] === 'on') {
        wp_new_user_notification($user_id, null, 'user');
    }

    // Final response
    $message = ($user_id > 0 && isset($existing_user)) ? 'User updated successfully' : 'User created successfully';
    wp_send_json_success([
        'message' => $message,
        'user_id' => $user_id,
    ]);
}



    public function load_users_callback()
    {
        // check_ajax_referer('taes_nonce', 'nonce');
        $role = $_REQUEST['role'];
        $page = !empty($_REQUEST['page']) ? $_REQUEST['page'] : 1;
        $search = !empty($_REQUEST['search']) ? $_REQUEST['search'] : false;
        $users = $this->get_users(0, $role, $page, $this->per_page, $search);

        $data = [
            'users' => $users['results'],
            
            'count' => $users['count'],
            'total_pages' => $users['total_pages'],
            'current_page' => $page,
            'current_role' => $role,
            'search'  => $search
        ];
        $response = Utils::get_template('users/users', $data);

        echo $response;
        wp_die();
    }
 public function load_users_units_callback()
    {
        // check_ajax_referer('taes_nonce', 'nonce');
        $role = $_REQUEST['role'];
        $page = !empty($_REQUEST['page']) ? $_REQUEST['page'] : 1;
        $search = !empty($_REQUEST['search']) ? $_REQUEST['search'] : false;
        $users = $this->get_users(0, $role, $page, $this->per_page, $search);
        $data = [
            'users' => $users['results'],
            'count' => $users['count'],
            'total_pages' => $users['total_pages'],
            'current_page' => $page,
            'current_role' => $role,
            'search'  => $search
        ];
        // print_r($data);
        $response = Utils::get_template('users/user-form', $data);

        echo $response;
        wp_die();
    }
    public function prepare_tr_for_user_table($users)
    {
        ob_start();
        ?>
        <?php foreach ($users as $user): ?>
            <tr>
                <td><?php echo htmlspecialchars($user['display_name']); ?></td>
                <td><?php echo htmlspecialchars($user['company']); ?></td>
                <td><?php echo htmlspecialchars($user['email']); ?></td>
                <td><?php echo $user['units']; ?></td>
                <td><?php echo htmlspecialchars(implode(', ', $user['roles'])); ?></td>
                <td>
                    <a href="#" hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'edit_user', 'id' => $user['id']]); ?>" hx-target=".taes-content-main" hx-swap="innerHTML">Edit</a> |
                    <a href="#" hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'delete_user', 'id' => $user['id']]); ?>">Delete</a>
                </td>
            </tr>
<?php
        endforeach;
        return ob_get_clean();
    }

    public function load_user_contents_callback()
    {
        // check_ajax_referer('taes_nonce', 'nonce');
        $key = $_REQUEST['key'];
        $id = !empty($_REQUEST['id']) ? $_REQUEST['id'] : false;
        $page = !empty($_REQUEST['page']) ? intval($_REQUEST['page']) : 1;
        $role = !empty($_REQUEST['role']) ? sanitize_text_field($_REQUEST['role']) : '';
        if ($key == 'users') {
            $users = $this->get_users($id, $role, $page, $this->per_page);
            $data = [
                'users' => $users['results'],
                'count' => $users['count'],
                'total_pages' => $users['total_pages'],
                'current_page' => $page,
                'current_role' => $role,
            ];
            $response = Utils::get_template('users/users', $data);
        } elseif ($key == 'new_user') {
            $data = [
                'account_manager' => $this->get_units_dropdown_by_user_id('account_manager'),
                'technical_support_engineer' => $this->get_units_dropdown_by_user_id('technical_support_engineer'),
            ];
            $response = Utils::get_template('users/user-form', $data);
        } elseif ('pending_user' == $key) {
            $all_users = $this->get_all_pending_users($page, $this->per_page);
            $response = Utils::get_template('users/pending-users', $all_users);
        } elseif ('pending_user_details' == $key) {
            $userData = [
                'user' => !empty($_REQUEST['user']) ? $_REQUEST['user'] : false,
                'signup_meta' => !empty($_REQUEST['signup_meta']) ? $_REQUEST['signup_meta'] : false,
            ];
            $response = Utils::get_template('users/pending-user-details', $userData);
            // $response = 'Hello';
        }
         elseif ('email_change_users' == $key) {
           
    $all_users = $this->display_email_notification_users_list($id = 0, $role = '', $page = 1, $per_page = 20, $search = '');

            $response = Utils::get_template('users/email_change_users', $all_users);
        }
        echo $response;
        wp_die();
    }

   

public function get_users($id = 0, $role = '', $page = 1, $per_page = 20, $search = '')
{
    $args = [
        'number' => -1, // fetch ALL users
        'count_total' => false,
        'orderby'    => 'meta_value',
        'meta_key'   => 'last_name', // sort by last name
        'order'      => 'ASC',
   
    ];

    if (!empty($role) && $role != 'all') {
        $args['role'] = $role;
    }
    if (!empty($search)) {
        $args['search'] = '*' . esc_attr($search) . '*';
        $args['search_columns'] = ['user_login', 'user_email', 'user_nicename', 'display_name'];
    }
    if (!empty($id)) {
        $user_data = [get_user_by('ID', $id)];
    } else {
        $user_query = new WP_User_Query($args);
        $user_data = $user_query->get_results();
    }

    $refined_user = [];
    foreach ($user_data as $user) {
        $user_info = $this->get_user_data($user->data);
        $user_info['company'] = get_user_meta($user->ID, 'company', true);
        $user_info['units'] = $this->get_user_units($user->ID);
        $user_info['roles'] = $user->roles;
        $user_info['first_name'] = get_user_meta($user->ID, 'first_name', true);
        $user_info['last_name'] = get_user_meta($user->ID, 'last_name', true);
        $refined_user[] = $user_info;
    }

    return [
        'results' => $refined_user,
        'count' => count($refined_user),
    ];
}


    public function get_all_pending_users($page = 1, $per_page = 10)
    {
        global $wpdb;

        // Sanitize and ensure valid pagination values
        $page = max(1, intval($page));
        $per_page = max(1, intval($per_page));

        // Calculate the offset
        $offset = ($page - 1) * $per_page;

        // Table name
        $table = $wpdb->prefix . 'signups';

        // Query to fetch pending users
        $query = $wpdb->prepare(
            "SELECT * FROM $table WHERE 1=1 AND active = 0 LIMIT %d OFFSET %d", // active=0 
            $per_page,
            $offset
        );

        // Execute query and get results
        $results = $wpdb->get_results($query);
       
        $total_count_page =  count($results);

        // Count total pending users for pagination
        $count_query = $wpdb->prepare("SELECT COUNT(*) FROM $table WHERE active = %d", 1);
        $total_results = $wpdb->get_var($count_query);

        // Calculate total pages
        $total_pages = ceil($total_results / $per_page);

        // Return results along with pagination data
        return [
            'results' => $results,
            'total_results' => $total_results,
            'total_pages' => $total_pages,
            'current_page' => $page,
            'per_page' => $per_page,
        ];
    }

    public function delete_signup_by_id($signup_id)
    {
        global $wpdb;

        // Sanitize input to ensure it's a valid integer
        $signup_id = intval($signup_id);

        if ($signup_id <= 0) {
            return false; // Invalid signup_id
        }

        // Table name
        $table = $wpdb->prefix . 'signups';

        // Prepare the DELETE query
        $result = $wpdb->delete(
            $table, // Table name
            ['signup_id' => $signup_id], // WHERE condition
            ['%d'] // Data type for signup_id (integer)
        );

        // Check if the deletion was successful
        if ($result === false) {
            return false; // Error during deletion
        }

        return true; // Successful deletion
    }


    public function get_user_data($user)
    {
        if (empty($user)) return false;
        return [
            'id' => $user->ID,
            'email' => $user->user_email,
            'first_name' => !empty($user->first_name) ? $user->first_name : '',
            'last_name' => !empty($user->last_name) ? $user->last_name : '',
            'nicename' => $user->user_nicename,
            'status' => $user->user_status,
            'display_name' => $user->display_name,
        ];
    }

    public function get_user_units($user_id)
    {
        $args = [
            'post_type' => 'taes_units',
            'meta_query' => [
                'relation' => 'OR',
                [
                    'key' => 'account_manager',
                    'value' => $user_id,
                    'compare' => '='
                ],
                [
                    'key' => 'technical_support_engineer',
                    'value' => $user_id,
                    'compare' => '='
                ]
            ],
            'fields' => 'ids',
        ];

        // Get posts that match the author or support_member criteria
        $unit_posts = get_posts($args);
        // Return list of units with edit links
        return implode(', ', array_map(function ($post_id) {
            $title = get_the_title($post_id);
            $edit_link = get_edit_post_link($post_id);
            $edit_attributes = Utils::htmx_attributes([
                'hx-get' => Utils::htmx_ajax_url([
                    'action' => 'edit_user_unit',
                    'id' => $post_id,
                ]),
                'hx-target' => '.taes-content-main',
                'hx-swap' => 'innerHTML',
                'class' => 'edit-unit-link',
            ]);
            return "<a " . $edit_attributes . " href='javascript:void(0)'>" . esc_html($title) . "</a>";
        }, $unit_posts));
    }

    public function get_pending_users()
    {
        if (! class_exists('GF_Pending_Activations_List')) {
            require_once WP_PLUGIN_DIR . '/gravityformsuserregistration/includes/class-gf-pending-activations-list.php'; // Adjust the path
        }
    }

    public function get_units_form($unit_id = 0)
    {
        $editor_url = $unit_id
            ? admin_url("post.php?post={$unit_id}&action=edit&is_iframe=true")
            : admin_url("post-new.php?post_type=taes_units&is_iframe=true");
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
        return ob_get_clean();
    }

    public function build_html($data)
    {
        $html = '<div class="user-table-container">';

        // Role Filter Dropdown
        $roles = [
            '' => 'All Users',
            'subscriber' => 'General',
            'administrator' => 'Administrator',
            'toshiba-user' => 'Toshiba User'
        ];
        $html .= '<select id="user-role-filter">';
        foreach ($roles as $role => $label) {
            $selected = ($data['selected_role'] === $role) ? 'selected' : '';
            $html .= "<option value='$role' $selected>$label</option>";
        }
        $html .= '</select>';

        // User Table
        $html .= '<table class="user-table">';
        $html .= '
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Company</th>
                    <th>Email</th>
                    <th>Units</th>
                    <th>Roles</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>';

        foreach ($data['users'] as $user) {
            $html .= '<tr>';
            $html .= "<td>{$user['display_name']}</td>";
            $html .= "<td>{$user['company']}</td>";
            $html .= "<td>{$user['email']}</td>";
            $html .= "<td>{$user['units']}</td>";
            $html .= '<td>' . implode(', ', $user['roles']) . '</td>';
            $html .= "<td><button class='edit-user' data-id='{$user['id']}'>Edit</button>
                          <button class='delete-user' data-id='{$user['id']}'>Delete</button></td>";
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';

        // Pagination
        $html .= '<div class="pagination">';
        for ($i = 1; $i <= $data['total_pages']; $i++) {
            $active_class = ($i === $data['current_page']) ? 'active' : '';
            $html .= "<button class='pagination-btn $active_class' data-page='$i'>$i</button>";
        }
        $html .= '</div>';

        $html .= '</div>';
        return $html;
    }

    

public function send_password_reset_callback() {
    // Verify user has appropriate permissions
    if (!current_user_can('edit_users')) {
        wp_send_json_error(['message' => 'You do not have permission to perform this action.']);
        wp_die();
    }

    // Get user ID from request
    $user_id = isset($_REQUEST['user_id']) ? intval($_REQUEST['user_id']) : 0;

    // Validate user ID
    if ($user_id <= 0) {
        wp_send_json_error(['message' => 'Invalid user ID.']);
        wp_die();
    }

    // Get user object
    $user = get_userdata($user_id);
    if (!$user) {
        wp_send_json_error(['message' => 'User not found.']);
        wp_die();
    }

    // Generate the password reset key
    $key = get_password_reset_key($user);
    if (is_wp_error($key)) {
        wp_send_json_error(['message' => 'Error generating password reset key: ' . $key->get_error_message()]);
        wp_die();
    }

    // Site info
    $site_name = wp_specialchars_decode(get_option('blogname'), ENT_QUOTES);
    $admin_email = get_option('admin_email');
    $reset_url = network_site_url("wp-login.php?action=rp&key=$key&login=" . rawurlencode($user->user_login), 'login');

    // Email subject
    $subject = sprintf('[%s] Password Reset Request', $site_name);

    // Email HTML
    ob_start();
    ?>
    <html>
    <body style="font-family: Arial, sans-serif; line-height:1.6; color:#333;">
        <div style="max-width:600px; margin:0 auto; padding:20px;">

            <!-- Logo -->
            <div style="text-align:center; margin-bottom:20px;">
                <img src="https://taesportalprod.wpenginepowered.com/wp-content/uploads/2024/08/Toshiba_logo.png"
                     alt="Toshiba Logo" style="max-width:200px; height:auto;" />
            </div>

            <h2 style="color:#2c3e50; border-bottom:2px solid #3498db; padding-bottom:10px;">
                Password Reset Request
            </h2>

            <p>Hello <?php echo esc_html($user->display_name); ?>,</p>

            <p>A password reset has been requested for your account on <strong><?php echo esc_html($site_name); ?></strong>.</p>

            <p>If you did not request this change, please ignore this email or contact the site administrator at: <a href="mailto:<?php echo esc_html($admin_email); ?>"><?php echo esc_html($admin_email); ?></a>
        </p>
        

            <p>To reset your password, click the button below:</p>
            <div style="text-align:center; margin:30px 0;">
                <a href="<?php echo esc_url($reset_url); ?>"
                   style="background-color:#3498db; color:white; padding:12px 30px; text-decoration:none; border-radius:5px; font-weight:bold; display:inline-block;">
                   Reset Your Password
                </a>
            </div>

            <p>This link will expire in <?php echo esc_html($this->get_password_reset_expiration_string()); ?>.</p>

            <p style="font-size:12px; color:#666;">
                Regards,<br>
                <?php echo esc_html($site_name); ?>
            </p>
        </div>
    </body>
    </html>
    <?php
    $message = ob_get_clean();

    // Headers for HTML email
    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . $site_name . ' <noreply@' . parse_url(home_url(), PHP_URL_HOST) . '>'
    );

    // Send the email
    $mail_sent = wp_mail($user->user_email, $subject, $message, $headers);

    // Return response
    if ($mail_sent) {
        wp_send_json_success(['message' => 'Password reset link sent to ' . $user->user_email]);
    } else {
        wp_send_json_error(['message' => 'Failed to send password reset email. Please try again.']);
    }

    wp_die();
}












    /**
     * Get a human-readable string for password reset expiration
     * 
     * @return string Expiration time in human-readable format
     */
    private function get_password_reset_expiration_string()
    {
        // WordPress default is 24 hours
        $expiration = apply_filters('password_reset_expiration', DAY_IN_SECONDS);

        if ($expiration < HOUR_IN_SECONDS) {
            return sprintf(__('%d minutes'), floor($expiration / MINUTE_IN_SECONDS));
        } elseif ($expiration < DAY_IN_SECONDS) {
            return sprintf(__('%d hours'), floor($expiration / HOUR_IN_SECONDS));
        } else {
            return sprintf(__('%d days'), floor($expiration / DAY_IN_SECONDS));
        }
    }



function handle_email_change_approval() {
    $user_id = intval($_GET['user_id'] ?? 0);
    $token   = sanitize_text_field($_GET['token'] ?? '');

    if (!$user_id || empty($token)) {
        wp_die('Invalid request.');
    }

    $stored_token = get_user_meta($user_id, 'email_approval_token', true);
    $expire       = get_user_meta($user_id, 'email_tokens_expire', true);
    $new_email    = get_user_meta($user_id, 'new_email_request', true);

    if ($token !== $stored_token || time() > $expire) {
        wp_die('Approval link expired or invalid.');
    }

    // Update email
    $update = wp_update_user([
        'ID'         => $user_id,
        'user_email' => $new_email
    ]);

    if (is_wp_error($update)) {
        wp_die('Error updating email: ' . $update->get_error_message());
    }
    update_user_meta($user_id, 'email_change_status', 'approved');

    // Cleanup tokens
    delete_user_meta($user_id, 'email_approval_token');
    delete_user_meta($user_id, 'email_decline_token');
    delete_user_meta($user_id, 'email_tokens_expire');
    delete_user_meta($user_id, 'new_email_request');

    // Notify user
    $user = get_userdata($user_id);
    $subject_user = " Your Email Change Request Approved - " . get_bloginfo('name');
    // $message_user = "Hello {$user->display_name},\n\nYour email change request has been approved.\nYour account email is now: {$user->user_email}\n\nRegards,\n" . get_bloginfo('name');
    // wp_mail($user->user_email, $subject_user, $message_user);

    $message_user = '
    <div style="font-family: Arial, sans-serif; color:#333; line-height:1.6;">
        <!-- Logo at the top -->
        <div style="text-align:center; margin-bottom:20px;">
            <img src="https://taesportalprod.wpenginepowered.com/wp-content/uploads/2024/08/Toshiba_logo.png" 
                 alt="Toshiba Logo" style="max-width:200px; height:auto;" />
        </div>
        
        <p>Hello ' . esc_html($user->display_name) . ',</p>
        
        <p>Your email change request has been <strong>approved</strong>.</p>
        <p>Your account email is now: <strong>' . esc_html($user->user_email) . '</strong></p>
        
        <p>Regards,<br>' . get_bloginfo('name') . '</p>
    </div>
';

// Send as HTML email
$headers = array('Content-Type: text/html; charset=UTF-8');

wp_mail($user->user_email, $subject_user, $message_user, $headers);

    // Notify admin
    // $admin_email = 'tamila@savior.im';
    $admin_email = 'developer@hyperlinksmedia.com';
    $subject_admin = " Email Change Approved for {$user->display_name}";
    $message_admin = "The email change request for user {$user->display_name} (ID #{$user_id}) has been approved.\nNew email: {$user->user_email}";
    wp_mail($admin_email, $subject_admin, $message_admin);

    // wp_die('Email change request has been approved successfully.');
    
    // Success page
    $success_html = '
    <!DOCTYPE html>
    <html><head><title>Email Change Approved</title>
    <style>body{font-family:Arial,sans-serif;max-width:600px;margin:50px auto;padding:20px;text-align:center;}
    .success{background:#d4edda;border:1px solid #c3e6cb;color:#155724;padding:20px;border-radius:5px;margin:20px 0;}
    .btn{background:#007cba;color:white;padding:10px 20px;text-decoration:none;border-radius:3px;}</style>
    </head><body>
    <h1> Email Change Approved</h1>
    <div class="success">
    <h3>Successfully Updated!</h3>
    <p><strong>User:</strong> ' . esc_html($user_display_name) . ' (ID: ' . $user_id . ')</p>
    <p><strong>Previous Email:</strong> ' . esc_html($current_email) . '</p>
    <p><strong>New Email:</strong> ' . esc_html($new_email) . '</p>
    <p><strong>Updated:</strong> ' . current_time('F j, Y \a\t g:i A') . '</p>
    </div>
    <p>Both the user and admin have been notified of this change.</p>
<a href="' . admin_url('admin.php?page=taes-users') . '" class="btn">← Back to Users</a>
    </body></html>';
    
    echo $success_html;
    exit;
}

// function handle_email_change_decline() {
//     $user_id = intval($_GET['user_id'] ?? 0);
//     $token   = sanitize_text_field($_GET['token'] ?? '');

//     if (!$user_id || empty($token)) {
//         wp_die('Invalid request.');
//     }

//     $stored_token = get_user_meta($user_id, 'email_decline_token', true);
//     $expire       = get_user_meta($user_id, 'email_tokens_expire', true);
//     $new_email    = get_user_meta($user_id, 'new_email_request', true);

//     if ($token !== $stored_token || time() > $expire) {
//         wp_die('Decline link expired or invalid.');
//     }

//     // Cleanup tokens
//     delete_user_meta($user_id, 'email_approval_token');
//     delete_user_meta($user_id, 'email_decline_token');
//     delete_user_meta($user_id, 'email_tokens_expire');
//     delete_user_meta($user_id, 'new_email_request');

//     // Notify user
//     $user = get_userdata($user_id);
//     $subject_user = "❌ Your Email Change Request Declined - " . get_bloginfo('name');
//     $message_user = "Hello {$user->display_name},\n\nUnfortunately, your request to change your email to {$new_email} has been declined by the administrator.\n\nRegards,\n" . get_bloginfo('name');
//     wp_mail($user->user_email, $subject_user, $message_user);

//     // Notify admin
//     // $admin_email = 'tamila@savior.im';
//     $admin_email = 'developer@hyperlinksmedia.com';
//     $subject_admin = "❌ Email Change Declined for {$user->display_name}";
//     $message_admin = "The email change request for user {$user->display_name} (ID #{$user_id}) has been declined.\nRequested new email was: {$new_email}";
//     wp_mail($admin_email, $subject_admin, $message_admin);

// //   wp_die('Email change request has been declined.');
//   // Success page
//     $decline_html = '
//     <!DOCTYPE html>
//     <html><head><title>Email Change Declined</title>
//     <style>body{font-family:Arial,sans-serif;max-width:600px;margin:50px auto;padding:20px;text-align:center;}
//     .decline{background:#f8d7da;border:1px solid #f5c6cb;color:#721c24;padding:20px;border-radius:5px;margin:20px 0;}
//     .btn{background:#007cba;color:white;padding:10px 20px;text-decoration:none;border-radius:3px;}</style>
//     </head><body>
//     <h1>❌ Email Change Declined</h1>
//     <div class="decline">
//     <h3>Request Declined</h3>
//     <p><strong>User:</strong> ' . esc_html($user_display_name) . ' (ID: ' . $user_id . ')</p>
//     <p><strong>Current Email:</strong> ' . esc_html($current_email) . '</p>
//     <p><strong>Requested Email:</strong> ' . esc_html($new_email) . '</p>
//     <p><strong>Status:</strong> Declined</p>
//     </div>
//     <p>The user has been notified about this decision.</p>
// <a href="' . admin_url('admin.php?page=taes-users') . '" class="btn">← Back to Users</a>

//     </body></html>';
    
//     echo $decline_html;
//     exit;
// }

function handle_email_change_decline() {
    $user_id = intval($_GET['user_id'] ?? 0);
    $token   = sanitize_text_field($_GET['token'] ?? '');

    if (!$user_id || empty($token)) {
        wp_die('Invalid request.');
    }

    $stored_token = get_user_meta($user_id, 'email_decline_token', true);
    $expire       = get_user_meta($user_id, 'email_tokens_expire', true);
    $new_email    = get_user_meta($user_id, 'new_email_request', true);

    if ($token !== $stored_token || time() > $expire) {
        wp_die('Decline link expired or invalid.');
    }

    // ✅ Update status before cleanup
     update_user_meta($user_id, 'email_change_status', 'declined');

    // Cleanup tokens
    delete_user_meta($user_id, 'email_approval_token');
    delete_user_meta($user_id, 'email_decline_token');
    delete_user_meta($user_id, 'email_tokens_expire');
    delete_user_meta($user_id, 'new_email_request');

    // Get user data
    $user             = get_userdata($user_id);
    $user_display_name = $user->display_name;
    $current_email     = $user->user_email;

    // Notify user
    $subject_user = "Your Email Change Request Declined - " . get_bloginfo('name');
    // $message_user = "Hello {$user_display_name},\n\nUnfortunately, your request to change your email to {$new_email} has been declined by the administrator.\n\nRegards,\n" . get_bloginfo('name');


    
    // wp_mail($current_email, $subject_user, $message_user);



    $message_user = '
    <div style="font-family: Arial, sans-serif; color:#333; line-height:1.6;">
        <!-- Logo at the top -->
        <div style="text-align:center; margin-bottom:20px;">
            <img src="https://taesportalprod.wpenginepowered.com/wp-content/uploads/2024/08/Toshiba_logo.png" 
                 alt="Toshiba Logo" style="max-width:200px; height:auto;" />
        </div>
        
        <p>Hello ' . esc_html($user_display_name) . ',</p>
        
        <p>Unfortunately, your request to change your email to 
           <strong>' . esc_html($new_email) . '</strong> has been 
           <span style="color:#c00; font-weight:bold;">declined</span> by the administrator.</p>
        
        <p>Regards,<br>' . get_bloginfo('name') . '</p>
    </div>
';

// Important: set headers for HTML
$headers = array('Content-Type: text/html; charset=UTF-8');

// Send mail
wp_mail($current_email, $subject_user, $message_user, $headers);

    // Notify admin
    $admin_email  = 'developer@hyperlinksmedia.com';
    $subject_admin = " Email Change Declined for {$user_display_name}";
    $message_admin = "The email change request for user {$user_display_name} (ID #{$user_id}) has been declined.\nRequested new email was: {$new_email}";
    wp_mail($admin_email, $subject_admin, $message_admin);

    // Success page
    $decline_html = '
    <!DOCTYPE html>
    <html><head><title>Email Change Declined</title>
    <style>
        body{font-family:Arial,sans-serif;max-width:600px;margin:50px auto;padding:20px;text-align:center;}
        .decline{background:#f8d7da;border:1px solid #f5c6cb;color:#721c24;padding:20px;border-radius:5px;margin:20px 0;}
        .btn{background:#007cba;color:white;padding:10px 20px;text-decoration:none;border-radius:3px;}
    </style>
    </head><body>
    <h1> Email Change Declined</h1>
    <div class="decline">
        <h3>Request Declined</h3>
        <p><strong>User:</strong> ' . esc_html($user_display_name) . ' (ID: ' . $user_id . ')</p>
        <p><strong>Current Email:</strong> ' . esc_html($current_email) . '</p>
        <p><strong>Requested Email:</strong> ' . esc_html($new_email) . '</p>
        <p><strong>Status:</strong> Declined</p>
    </div>
    <p>The user has been notified about this decision.</p>
    <a href="' . admin_url('admin.php?page=taes-users') . '" class="btn">← Back to Users</a>
    </body></html>';

    echo $decline_html;
    exit;
}

function my_toggle_user_status() {
    global $wpdb;

    // Sanitize input
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if (!$id) {
        wp_send_json_error(['message' => 'Invalid user ID']);
    }

    // Get current status
    $current_status = $wpdb->get_var(
        $wpdb->prepare("SELECT user_status FROM {$wpdb->users} WHERE ID = %d", $id)
    );

    // Toggle status
    $new_status = ($current_status == 1) ? 0 : 1;

    $wpdb->update(
        $wpdb->users,
        ['user_status' => $new_status],
        ['ID' => $id],
        ['%d'],
        ['%d']
    );

    // Prepare button text + confirmation message
    $button_text  = ($new_status == 1) ? 'Activate User' : 'Deactivate User';
    $confirm_text = "Are you sure you want to " . strtolower($button_text) . "?";

    // Return updated button HTML (htmx will replace automatically)
    echo '<a href="#"
        hx-get="' . esc_url(Utils::htmx_ajax_url(['action' => 'toggle_user_status', 'id' => $id])) . '"
        hx-confirm="' . esc_attr($confirm_text) . '"
        hx-target="this"
        hx-swap="outerHTML"
        class="button button-secondary">' . esc_html($button_text) . '</a>';

    wp_die();
}

/**
 * Block login if user is deactivated (user_status = 1)
 */
function my_block_deactivated_users($user, $password) {
    if ($user && $user->user_status == 1) {
        return new WP_Error(
            'inactive_user',
            __('Your account has been deactivated. Please contact the administrator.', 'textdomain')
        );
    }
    return $user;
}



}
