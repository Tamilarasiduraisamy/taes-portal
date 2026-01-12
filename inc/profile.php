
<?php
/** 
 * TODO: Implement Email Address Verification every 30 days
 * 
 */


class Taes_Profile {
    private $user_id = null;

    public function __construct() {
        $this->user_id = get_current_user_id();

        add_shortcode('taes_profile', [$this, 'taes_profile_shortcode']);

        // Ajax Actions
        add_action('wp_ajax_profile_update', [$this, 'profile_update_callback']);
        add_action('wp_ajax_update_notifications', [$this, 'update_notifications_callback']);
        add_action('wp_ajax_send_reset_password_email', [$this, 'send_reset_password_email_callback']);
        add_action('wp_ajax_nopriv_approve_email_change', [$this, 'handle_approve_email_change']);
        add_action('wp_ajax_decline_email_change', [$this, 'handle_decline_email_change']);
        add_action('wp_ajax_nopriv_decline_email_change', [$this, 'handle_decline_email_change']);

    }




public function send_email_change_confirmation($user_id, $old_email, $new_email, $user_display_name, $approved = true) {
    //  $admin_email = 'tamila@savior.im';
//    $admin_email = 'developer@hyperlinksmedia.com';
$admin_users = get_users([
    'role'   => 'administrator',
    'fields' => ['user_email']
]);


 $admin_emails = wp_list_pluck($admin_users, 'user_email'); // Extract just emails
    
    // Email to user
    $user_subject = '✅ Email Address Successfully Changed - ' . get_bloginfo('name');
    $user_message = "Hello " . $user_display_name . ",\n\n";
    $user_message .= "Great news! Your email address has been successfully updated.\n\n";
    $user_message .= "Previous Email: " . $old_email . "\n";
    $user_message .= "New Email: " . $new_email . "\n";
    $user_message .= "Updated On: " . current_time('F j, Y \a\t g:i A') . "\n\n";
    $user_message .= "You can now use your new email address to log in.\n\n";
    $user_message .= "Best regards,\n";
    $user_message .= get_bloginfo('name') . " Team";
    
    wp_mail($new_email, $user_subject, $user_message);
    
    // Email to admin
    $admin_subject = '✅ Email Change Completed - ' . get_bloginfo('name');
    $admin_message = "Hello Admin,\n\n";
    $admin_message .= "The email change request has been successfully completed.\n\n";
    $admin_message .= "User: " . $user_display_name . " (ID: " . $user_id . ")\n";
    $admin_message .= "Previous Email: " . $old_email . "\n";
    $admin_message .= "New Email: " . $new_email . "\n";
    $admin_message .= "Status: Approved and Updated\n";
    $admin_message .= "Completed On: " . current_time('F j, Y \a\t g:i A') . "\n\n";
    $admin_message .= "Best regards,\n";
    $admin_message .= get_bloginfo('name') . " System";
    
    // wp_mail($admin_email, $admin_subject, $admin_message);
        if (!empty($admin_emails)) {
    foreach ($admin_emails as $admin_email) {
        wp_mail($admin_email, $admin_subject, $admin_message, $headers);
    }
}
}


    public function taes_profile_shortcode() {
        ob_start();

        // if (!current_user_can('taes_edit_profile')) {
        //     return 'You are not allowed to access this page!';
        //     die();
        // }
        if ( 
    ! current_user_can('taes_edit_profile') 
    && ! current_user_can('account_manager') 
    && ! current_user_can('administrator')  
) {
    echo 'You are not allowed to access this page!';
}


        
        $user_id = get_current_user_id();
        $user = get_userdata($user_id);
        echo TAES_Utils::get_template('my-profile', [
            'user_id' => $user_id,
            'user' => $user,
            'unit_ids' => $this->get_units_by_user_id($user_id),
        ]);
        return ob_get_clean();
    }

    public function profile_update_callback() {
        check_ajax_referer('taes_customer_portal', 'nonce');
        $response = [];
        $slug = sanitize_text_field($_REQUEST['slug']);
        $formData = $_POST;
        if ($slug === 'profile') {
            $response =  $this->update_profile($formData);
        } elseif ($slug === 'contact') {
            $response = $this->update_contact($formData);
        } elseif ($slug === 'address') {
            $response = $this->update_address($formData);
        } elseif ($slug === 'notifications') {
            $response = $this->update_notifications($formData);
        } elseif ($slug === 'security') {
            $response = $this->update_security($formData);
        }
        wp_send_json(array_merge($response, ['slug' => $slug]));
    }

    private function update_profile($formData) {
    
        $display_name = sanitize_text_field($formData['display_name']);
        $company = sanitize_text_field($formData['company']);
        $job_title = sanitize_text_field($formData['job_title']);
         $last_name = sanitize_text_field($formData['last_name']);
        // Update User Meta 
        $user_id = get_current_user_id();
        $userData = [
            'ID' => $user_id,
            'display_name' => $display_name,
        ];
        $user_data = wp_update_user($userData);
        $meta_data = [
            'company' => $company,
            'job_title' => $job_title,
            'first_name' => $display_name,/* newly added the username in to post meta on june 13 by tamil*/
            'last_name' => $last_name,/* newly added the username in to post meta on june 13 by tamil*/
        ];
        $this->update_user_meta($user_id, $meta_data);
        if (is_wp_error($user_data)) {
            return [
                'success' => false,
                'message' => 'Something went wrong',
            ];
        } else {
            $notification_id =   add_notification('Profile Updated', 'You Have Updated your Profile', 'profile_updated', [$user_id]);
            return [
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => [
                    'display_name' => $display_name,
                    'job_title' => "$job_title as $company",
                ],
                'notification' => $notification_id,
            ];
        }
    }
 
// private function update_contact($formData) {
//     $user_id      = get_current_user_id();
//     $phone_number = sanitize_text_field($formData['phone_number']);
//     $new_email    = sanitize_email($formData['user_email']);

//     // Get current user email
//     $current_user   = get_userdata($user_id);
//     $current_email  = $current_user->user_email;
//     $user_display_name = $current_user->display_name ?: $current_user->user_login;

//     $meta_data = [
//         'phone_number' => $phone_number,
//     ];

//     // Update user meta
//     $this->update_user_meta($user_id, $meta_data);

//     $email_changed = false;
//     $message       = 'Contact details updated successfully';
//     $notify        = [
//         'title' => 'Contact Information Update',
//         'body'  => 'You have updated your profile contact information.'
//     ];

//     // Check if email is being changed
//     if ($current_email !== $new_email) {
//         $pending_email      = get_user_meta($user_id, 'pending_email_change', true);
//         $email_change_status = get_user_meta($user_id, 'email_change_status', true);

//         if ($pending_email === $new_email && $email_change_status === 'pending') {
//             add_notification(
//                 'Email Change Request Already Pending',
//                 'Your request to change email to ' . $new_email . ' is already submitted and waiting for approval.',
//                 'email_change_already_pending',
//                 [$user_id]
//             );

//             $message = 'Contact details updated. Email change request is already pending approval.';
//             $notify  = [
//                 'title' => 'Email Change Pending',
//                 'body'  => 'Your email change request to ' . $new_email . ' is already waiting for approval.'
//             ];
//             $email_changed = true;

//         } else {
//             if (empty($pending_email) || $email_change_status === 'approved' || $email_change_status === 'declined') {
//                 update_user_meta($user_id, 'pending_email_change', $new_email);
//                 update_user_meta($user_id, 'email_change_request_date', current_time('mysql'));
//                 update_user_meta($user_id, 'email_change_status', 'pending');

//                 // Queue email send (optional improvement: move to shutdown to reduce delay)
//                 $this->send_email_change_approval_request($user_id, $current_email, $new_email, $user_display_name);

//                 add_notification(
//                     'Email Change Request Submitted',
//                     'Your request to change email from ' . $current_email . ' to ' . $new_email . ' has been submitted for approval.',
//                     'email_change_pending',
//                     [$user_id]
//                 );

//                 $message = 'Contact details updated. Email change request submitted for admin approval.';
//                 $notify  = [
//                     'title' => 'Email Change Request Submitted',
//                     'body'  => 'Your request to change email from ' . $current_email . ' to ' . $new_email . ' has been submitted.'
//                 ];
//                 $email_changed = true;

//             } else {
//                 add_notification(
//                     'Email Change Request Already Pending',
//                     'You already have a pending email change request. Please wait for approval or contact admin.',
//                     'email_change_already_pending',
//                     [$user_id]
//                 );

//                 $message = 'Contact details updated. You already have a pending email change request.';
//                 $notify  = [
//                     'title' => 'Email Change Already Pending',
//                     'body'  => 'You already have another email change request pending approval.'
//                 ];
//             }
//         }
//     }

//     // Always log standard contact update
//     add_notification(
//         'Contact Information Update',
//         'You have updated your profile contact information.',
//         'contact_update',
//         [$user_id]
//     );

//     return [
//         'success' => true,
//         'message' => $message,
//         'notify'  => $notify, // 👈 instant UI notification
//         'data'    => [
//             'phone_number'        => $phone_number,
//             'email_address'       => $current_email,
//             'email_change_pending'=> $email_changed,
//             'pending_email'       => $email_changed ? $new_email : null
//         ]
//     ];
// }


private function update_contact($formData) {
    $user_id      = get_current_user_id();
    $phone_number = sanitize_text_field($formData['phone_number']);
    $new_email    = sanitize_email($formData['user_email']);

    $current_user       = get_userdata($user_id);
    $current_email      = $current_user->user_email;
    $user_display_name  = $current_user->display_name ?: $current_user->user_login;

    $meta_data = [
        'phone_number' => $phone_number,
    ];

    $this->update_user_meta($user_id, $meta_data);

    $email_changed = false;
    $message       = 'Contact details updated successfully';
    $notify        = [
        'title' => 'Contact Information Update',
        'body'  => 'You have updated your profile contact information.'
    ];

    if ($current_email !== $new_email) {
        $pending_email       = get_user_meta($user_id, 'pending_email_change', true);
        $email_change_status = get_user_meta($user_id, 'email_change_status', true);

        if ($pending_email === $new_email && $email_change_status === 'pending') {
            add_notification(
                'Email Change Request Already Pending',
                'Your request to change email to ' . $new_email . ' is already submitted and waiting for approval.',
                'email_change_already_pending',
                [$user_id]
            );

            $message = 'Contact details updated. Email change request is already pending approval.';
            $notify  = [
                'title' => 'Email Change Pending',
                'body'  => 'Your email change request to ' . $new_email . ' is already waiting for approval.'
            ];
            $email_changed = true;

        } else {
            if (empty($pending_email) || $email_change_status === 'approved' || $email_change_status === 'declined') {
                update_user_meta($user_id, 'pending_email_change', $new_email);
                update_user_meta($user_id, 'email_change_request_date', current_time('mysql'));
                update_user_meta($user_id, 'email_change_status', 'pending');

                // 👉 Notification FIRST (so UI updates instantly)
                add_notification(
                    'Email Change Request Submitted',
                    'Your request to change email from ' . $current_email . ' to ' . $new_email . ' has been submitted for approval.',
                    'email_change_pending',
                    [$user_id]
                );

                $message = 'Contact details updated. Email change request submitted for admin approval.';
                $notify  = [
                    'title' => 'Email Change Request Submitted',
                    'body'  => 'Your request to change email from ' . $current_email . ' to ' . $new_email . ' has been submitted.'
                ];
                $email_changed = true;

                // 👉 Send email LATER (after response is returned)
                add_action('shutdown', function() use ($user_id, $current_email, $new_email, $user_display_name) {
                    $this->send_email_change_approval_request($user_id, $current_email, $new_email, $user_display_name);
                });

            } else {
                add_notification(
                    'Email Change Request Already Pending',
                    'You already have a pending email change request. Please wait for approval or contact admin.',
                    'email_change_already_pending',
                    [$user_id]
                );

                $message = 'Contact details updated. You already have a pending email change request.';
                $notify  = [
                    'title' => 'Email Change Already Pending',
                    'body'  => 'You already have another email change request pending approval.'
                ];
            }
        }
    }

    // Always log standard contact update
    add_notification(
        'Contact Information Update',
        'You have updated your profile contact information.',
        'contact_update',
        [$user_id]
    );

    // 👉 Return response immediately
    return [
        'success' => true,
        'message' => $message,
        'notify'  => $notify,
        'data'    => [
            'phone_number'         => $phone_number,
            'email_address'        => $current_email,
            'email_change_pending' => $email_changed,
            'pending_email'        => $email_changed ? $new_email : null
        ]
    ];
}

// Helper function to handle email change approval/decline
private function handle_email_change_decision($user_id, $decision) {
    // $decision should be 'approved' or 'declined'
    $pending_email = get_user_meta($user_id, 'pending_email_change', true);
    $current_user = get_userdata($user_id);
    
    if ($decision === 'approved' && $pending_email) {
        // Update user email
        wp_update_user([
            'ID' => $user_id,
            'user_email' => $pending_email
        ]);
        
        // Clean up pending request data
        delete_user_meta($user_id, 'pending_email_change');
        update_user_meta($user_id, 'email_change_status', 'approved');
        update_user_meta($user_id, 'email_change_approved_date', current_time('mysql'));
        
        // Notify user of approval
        add_notification(
            'Email Change Approved', 
            'Your email change request has been approved. Your email has been updated to ' . $pending_email, 
            'email_change_approved', 
            [$user_id]
        );
        
    } elseif ($decision === 'declined') {
        // Clean up pending request data
        delete_user_meta($user_id, 'pending_email_change');
        update_user_meta($user_id, 'email_change_status', 'declined');
        update_user_meta($user_id, 'email_change_declined_date', current_time('mysql'));
        
        // Notify user of decline
        add_notification(
            'Email Change Request Declined', 
            'Your email change request has been declined. Please contact admin for more information.', 
            'email_change_declined', 
            [$user_id]
        );
    }
}
private function send_email_change_approval_request($user_id, $current_email, $new_email, $user_display_name) {
//   $admin_email = 'tamila@savior.im';
//   $admin_email = 'developer@hyperlinksmedia.com';
$admin_users = get_users([
    'role'   => 'administrator',
    'fields' => ['user_email']
]);


 $admin_emails = wp_list_pluck($admin_users, 'user_email'); // Extract just emails

    $site_url = get_site_url();
    

  //  Step 1: Remove any previous email change data if exists
    if (metadata_exists('user', $user_id, 'email_change_status')) {
        delete_user_meta($user_id, 'email_change_status');
    }
    delete_user_meta($user_id, 'email_approval_token');
    delete_user_meta($user_id, 'email_decline_token');
    delete_user_meta($user_id, 'email_tokens_expire');
    delete_user_meta($user_id, 'new_email_request');

    // Generate unique tokens for approval/decline actions
    $approval_token = wp_generate_password(32, false);
    $decline_token = wp_generate_password(32, false);
    
    // Store tokens in user meta with expiration (7 days)
    update_user_meta($user_id, 'email_approval_token', $approval_token);
    update_user_meta($user_id, 'email_decline_token', $decline_token);
    update_user_meta($user_id, 'email_tokens_expire', time() + (7 * 24 * 60 * 60));
    update_user_meta($user_id, 'new_email_request', $new_email);
    
    // Create approval and decline URLs (simplified, no nonce for email links)
    $approve_url = add_query_arg([
        'action' => 'approve_email_change',
        'user_id' => $user_id,
        'token' => $approval_token
    ], $site_url . '/wp-admin/admin-ajax.php');
    
    $decline_url = add_query_arg([
        'action' => 'decline_email_change',
        'user_id' => $user_id,
        'token' => $decline_token
    ], $site_url . '/wp-admin/admin-ajax.php');
    
    // HTML Email Template for Admin
    $admin_subject = 'Email Change Approval Required - ' . get_bloginfo('name');
    
    $admin_message = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Email Change Approval Required</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; }
            .header { background: #0064D2; color: white; padding: 20px; text-align: center; }
           
            .content { padding: 20px; }
            .alert-box { background: #ff000033; border: 1px solid #ff000033; padding: 15px; border-radius: 5px; margin: 15px 0; }
            .info-box { background: #e3f2fd; border: 1px solid #2196f3; padding: 15px; border-radius: 5px; margin: 15px 0; }
            .user-details { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0; }
            .action-section { text-align: center; margin: 30px 0; }
            .btn { display: inline-block; padding: 12px 25px; margin: 10px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 16px; }
            .btn-approve { background: #28a745; color: white !important; }
            .btn-decline { background: #dc3545; color: white !important; }
            .btn:hover { opacity: 0.9; }
            .footer { background: #f8f9fa; padding: 15px; text-align: center; color: #666; }
            .direct-links { background: #f1f3f4; padding: 15px; border-radius: 5px; margin: 20px 0; }
            .direct-links small { font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1> Email Change Approval Required</h1>
            <p>Action needed from Administrator</p>
        </div>
        
        <div class="content">
            <div class="alert-box">
                <strong> IMMEDIATE ACTION REQUIRED</strong><br>
                A user has requested to change their email address and needs your approval.
            </div>
            
            <div class="info-box">
                <h3> User Information:</h3>
                <div class="user-details">
                    <strong>Name:</strong> ' . esc_html($user_display_name) . '<br>
                    <strong>User ID:</strong> #' . $user_id . '<br>
                    <strong>Current Email:</strong> <a href="mailto:' . $current_email . '">' . $current_email . '</a><br>
                    <strong>Requested Email:</strong> <a href="mailto:' . $new_email . '">' . $new_email . '</a><br>
                    <strong>Request Time:</strong> ' . current_time('F j, Y \a\t g:i A') . '<br>
                    <strong>IP Address:</strong> ' . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown') . '
                </div>
            </div>
            
            <div class="info-box">
                <h3> Required Action:</h3>
                <p>Please review this request carefully and click one of the buttons below:</p>
                
                <div class="action-section">
                    <a href="' . $approve_url . '" class="btn btn-approve"><style="color:#fff;"> APPROVE CHANGE</style></a>
                    <a href="' . $decline_url . '" class="btn btn-decline"><style="color:#fff;"> REJECT CHANGE </style></a>
                </div>
            </div>
            
            <div class="alert-box">
                <h4> What happens when you click:</h4>
                <p><strong> APPROVE:</strong> User\'s email immediately changes to ' . $new_email . ', user is notified</p>
                <p><strong> REJECT:</strong> Request is cancelled, user is notified</p>
                <p><strong> No Action:</strong> Request expires in 7 days</p>
            </div>
            
            <div class="direct-links">
                <h4>Direct URLs (if buttons don\'t work):</h4>
                <p><strong>Approve:</strong><br><small>' . $approve_url . '</small></p>
                <p><strong>Reject:</strong><br><small>' . $decline_url . '</small></p>
            </div>
        </div>
        
        <div class="footer">
            <strong>Administrator Email Change System</strong><br>
            ' . get_bloginfo('name') . ' - Automated System<br>
            <small>This email was sent automatically. Please do not reply to this email.</small>
        </div>
    </body>
    </html>';
    
    // Email headers for HTML
    $headers = [
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . get_bloginfo('name') . ' <noreply@' . $_SERVER['HTTP_HOST'] . '>'
    ];
    
    // wp_mail($admin_email, $admin_subject, $admin_message, $headers);
    if (!empty($admin_emails)) {
    foreach ($admin_emails as $admin_email) {
        wp_mail($admin_email, $admin_subject, $admin_message, $headers);
    }
}
        //   wp_mail($admin_email, $admin_subject, $admin_message, $headers);

    
    // // Simple text email to user
    $user_subject = 'Email Change Request Submitted - ' . get_bloginfo('name');
    // $user_message = "Hello " . $user_display_name . ",\n\n";
    // $user_message .= "Your request to change your email address has been submitted for approval.\n\n";
    // $user_message .= "Current Email: " . $current_email . "\n";
    // $user_message .= "Requested Email: " . $new_email . "\n";
    // $user_message .= "Request Date: " . current_time('F j, Y \a\t g:i A') . "\n\n";
    // $user_message .= "You will receive a notification once the admin approves or declines your request.\n\n";
    // $user_message .= "Best regards,\n";
    // $user_message .= get_bloginfo('name') . " Team";
    
    // $user_headers = ['Content-Type: text/plain; charset=UTF-8'];
    $user_message = '
<div style="font-family: Arial, sans-serif; color:#333; max-width:600px; margin:0 auto;">
    <!-- Logo at the top -->
    <div style="text-align:center; margin-bottom:20px;">
        <img src="https://taesportalprod.wpenginepowered.com/wp-content/uploads/2024/08/Toshiba_logo.png" 
             alt="Toshiba Logo" style="max-width:200px; height:auto;" />
    </div>

    <p>Hello ' . esc_html($user_display_name) . ',</p>

    <p>Your request to change your email address has been submitted for approval.</p>

    <p>
        <strong>Current Email:</strong> ' . esc_html($current_email) . '<br>
        <strong>Requested Email:</strong> ' . esc_html($new_email) . '<br>
        <strong>Request Date:</strong> ' . current_time('F j, Y \a\t g:i A') . '
    </p>

    <p>You will receive a notification once the admin approves or declines your request.</p>

    <p>Best regards,<br>' . get_bloginfo('name') . ' Team</p>
</div>
';

// Send as HTML
$user_headers = ['Content-Type: text/html; charset=UTF-8'];
    wp_mail($current_email, $user_subject, $user_message, $user_headers);
}

// AJAX handler for email approval (Fixed)


function handle_approve_email_change() {
    // Get parameters
    $user_id = intval($_GET['user_id']);
    $token = sanitize_text_field($_GET['token']);
    
    // Basic validation
    if (!$user_id || !$token) {
        wp_die('Invalid request parameters.');
    }
    
    // Check if tokens have expired
    $token_expiry = get_user_meta($user_id, 'email_tokens_expire', true);
    if ($token_expiry && time() > $token_expiry) {
        wp_die('This approval link has expired. Please ask the user to submit a new email change request.');
    }
    
    // Verify token
    $stored_token = get_user_meta($user_id, 'email_approval_token', true);
    if ($token !== $stored_token) {
        wp_die('Invalid or expired approval token.');
    }
    
    // Get pending email and user data
    $new_email = get_user_meta($user_id, 'pending_email_change', true);
    $user = get_userdata($user_id);
    
    if (!$user || !$new_email) {
        wp_die('No pending email change found for this user.');
    }
    
    $current_email = $user->user_email;
    $user_display_name = $user->display_name ?: $user->user_login;
    
    // Update user email
    $user_data = [
        'ID' => $user_id,
        'user_email' => $new_email
    ];
    $update_result = wp_update_user($user_data);
    if (!is_wp_error($update_result)) {
        // Update status
        update_user_meta($user_id, 'email_change_status', 'approved');

        // Clear pending request
        delete_user_meta($user_id, 'pending_email_change');

        // Optional: log date
        update_user_meta($user_id, 'email_change_approved_date', current_time('mysql'));
    }

    
    if (is_wp_error($update_result)) {
        wp_die('Failed to update user email: ' . $update_result->get_error_message());
    }
    
    // Clean up meta data
    delete_user_meta($user_id, 'pending_email_change');
    delete_user_meta($user_id, 'email_approval_token');
    delete_user_meta($user_id, 'email_decline_token');
    delete_user_meta($user_id, 'email_change_request_date');
    delete_user_meta($user_id, 'email_tokens_expire');
    
    // Send notifications
    add_notification(
        'Email Change Approved', 
        'Your email change request has been approved. Your email has been updated from ' . $current_email . ' to ' . $new_email, 
        'email_change_approved', 
        [$user_id]
    );
    
    // Send confirmation emails

    if (function_exists('send_email_change_confirmation')) {
    send_email_change_confirmation($user_id, $current_email, $new_email, $user_display_name, true);
} else {
    error_log('send_email_change_confirmation function is not loaded!');
}


    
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
    <a href="' . admin_url('users.php') . '" class="btn">← Back to Users</a>
    </body></html>';
    
    echo $success_html;
    exit;
}

public function handle_decline_email_change() {
    // Get parameters
    $user_id = intval($_GET['user_id']);
    $token   = sanitize_text_field($_GET['token']);
    
    // Basic validation
    if (!$user_id || !$token) {
        wp_die('Invalid request parameters.');
    }
    
    // Check if tokens have expired
    $token_expiry = get_user_meta($user_id, 'email_tokens_expire', true);
    if ($token_expiry && time() > $token_expiry) {
        wp_die('This decline link has expired.');
    }
    
    // Verify token
    $stored_token = get_user_meta($user_id, 'email_decline_token', true);
    if ($token !== $stored_token) {
        wp_die('Invalid or expired decline token.');
    }
    
    // Get pending email and user data
    $new_email = get_user_meta($user_id, 'pending_email_change', true);
    $user      = get_userdata($user_id);
    
    if (!$user) {
        wp_die('User not found.');
    }

    // ✅ Save decline status
    update_user_meta($user_id, 'email_change_status', 'declined');

    $current_email      = $user->user_email;
    $user_display_name  = $user->display_name ?: $user->user_login;
    
    // Clean up only tokens (leave status in place)
    delete_user_meta($user_id, 'email_approval_token');
    delete_user_meta($user_id, 'email_decline_token');
    delete_user_meta($user_id, 'email_change_request_date');
    delete_user_meta($user_id, 'email_tokens_expire');
    // ⚠ keep pending_email_change if you want to display what was declined
    // delete_user_meta($user_id, 'pending_email_change');
    
    // Send notification to user
    add_notification(
        'Email Change Declined', 
        'Your email change request from ' . $current_email . ' to ' . $new_email . ' has been declined by the administrator.', 
        'email_change_declined', 
        [$user_id]
    );
    
    // Send emails about decline
    if (function_exists('send_decline_notifications')) {
        send_decline_notifications($user_id, $current_email, $new_email, $user_display_name);
    } else {
        error_log('send_decline_notifications function is not loaded!');
    }
    
    // Success page
    $decline_html = '
    <!DOCTYPE html>
    <html><head><title>Email Change Declined</title>
    <style>body{font-family:Arial,sans-serif;max-width:600px;margin:50px auto;padding:20px;text-align:center;}
    .decline{background:#f8d7da;border:1px solid #f5c6cb;color:#721c24;padding:20px;border-radius:5px;margin:20px 0;}
    .btn{background:#007cba;color:white;padding:10px 20px;text-decoration:none;border-radius:3px;}</style>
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
    <a href="' . admin_url('users.php') . '" class="btn">← Back to Users</a>
    </body></html>';
    
    echo $decline_html;
    exit;
}
public function send_decline_notifications($user_id, $current_email, $requested_email, $user_display_name) {
    // Email to user
    $user_subject = 'Email Change Request Declined - ' . get_bloginfo('name');
    $user_message = "Hello " . $user_display_name . ",\n\n";
    $user_message .= "Your request to change your email address has been declined by the administrator.\n\n";
    $user_message .= "Current Email: " . $current_email . "\n";
    $user_message .= "Requested Email: " . $requested_email . "\n";
    $user_message .= "Status: Declined\n";
    $user_message .= "Date: " . current_time('F j, Y \a\t g:i A') . "\n\n";
    $user_message .= "If you have questions about this decision, please contact support.\n\n";
    $user_message .= "Best regards,\n";
    $user_message .= get_bloginfo('name') . " Team";
    
    wp_mail($current_email, $user_subject, $user_message);
    
    // Email to admin
    // $admin_email = 'tamila@savior.im';
    // $admin_email = 'developer@hyperlinksmedia.com';
    $admin_users = get_users([
    'role'   => 'administrator',
    'fields' => ['user_email']
]);


 $admin_emails = wp_list_pluck($admin_users, 'user_email'); // Extract just emails
    $admin_subject = 'Email Change Request Declined - ' . get_bloginfo('name');
    $admin_message = "Hello Admin,\n\n";
    $admin_message .= "You have declined the email change request for:\n\n";
    $admin_message .= "User: " . $user_display_name . " (ID: " . $user_id . ")\n";
    $admin_message .= "Current Email: " . $current_email . "\n";
    $admin_message .= "Requested Email: " . $requested_email . "\n";
    $admin_message .= "Action: Declined\n";
    $admin_message .= "Date: " . current_time('F j, Y \a\t g:i A') . "\n\n";
    $admin_message .= "The user has been notified about this decision.\n\n";
    $admin_message .= "Best regards,\n";
    $admin_message .= get_bloginfo('name') . " System";
    
    // wp_mail($admin_email, $admin_subject, $admin_message);

       // wp_mail($admin_email, $admin_subject, $admin_message, $headers);
    if (!empty($admin_emails)) {
    foreach ($admin_emails as $admin_email) {
        wp_mail($admin_email, $admin_subject, $admin_message, $headers);
    }
}
}

/*end update contact */




    private function update_address($formData) {
        $user_id = get_current_user_id();
        $this->update_user_meta($user_id, $formData);
        add_notification('Address Update', 'You Have Updated your Address Information', 'add_update', [$user_id]);
        return [
            'success' => true,
            'message' => 'Address updated successfully',
            'data' => $formData
        ];
    }
    // public function update_notifications_callback() {
    //     check_ajax_referer('taes_customer_portal', 'nonce');
    //     $notifications = $_POST['notifications'];
    //     $user_id = get_current_user_id();
    //     update_field('notifications', $notifications, 'user_' . $user_id);
    //     wp_send_json_success();
    // }
//     public function update_notifications_callback() {
//     check_ajax_referer('taes_customer_portal', 'nonce');

//     // Get data
//     $notifications = isset($_POST['notifications']) ? (array) $_POST['notifications'] : [];
//     $user_id = get_current_user_id();

//     // Update ACF field
//     update_field('notifications', $notifications, 'user_' . $user_id);

//     // Notification labels
//     $notification_labels = [
//         'ord'  => 'Outage Report Documents',
//         'tb'   => 'Technical Bulletins (Required)',
//         'ommd' => 'O&M Manual Documents',
//         'gp'   => 'Group Presentations',
//         'up'   => 'Unit Parts'
//     ];

//     // Always include TB for email/logging, even if not in ACF
//     $email_notifications = $notifications;
//     if (!in_array('tb', $email_notifications)) {
//         $email_notifications[] = 'tb';
//     }

//     // Build human-readable labels
//     $selected_labels = [];
//     foreach ($email_notifications as $n) {
//         if (isset($notification_labels[$n])) {
//             $selected_labels[] = $notification_labels[$n];
//         }
//     }

//     // --- Add notification in system ---
//     $message = !empty($selected_labels) 
//         ? 'You have updated your notifications: ' . implode(', ', $selected_labels) 
//         : 'You have cleared all notifications.';
//     add_notification('Notifications Updated', $message, 'notifications_updated', [$user_id]);

//     // --- Send email to user ---
//     $user = get_userdata($user_id);
//     if ($user && $user->user_email) {
//         $subject = 'Your Notification Preferences Have Been Updated';
//         $headers = ['Content-Type: text/html; charset=UTF-8'];
//         $body  = '<p>Hello ' . esc_html($user->display_name) . ',</p>';
//         $body .= '<p>Your notification preferences were recently updated.</p>';

//         if (!empty($selected_labels)) {
//             $body .= '<p><strong>Current selections:</strong></p><ul>';
//             foreach ($selected_labels as $label) {
//                 $body .= '<li>' . esc_html($label) . '</li>';
//             }
//             $body .= '</ul>';
//         } else {
//             $body .= '<p>You have no notifications selected.</p>';
//         }

//         $body .= '<p>Thank you,<br>Toshibha Team</p>';

//         wp_mail($user->user_email, $subject, $body, $headers);
//     }

//     wp_send_json_success(['message' => 'Notifications updated and email sent.']);
// }
public function update_notifications_callback() {
    check_ajax_referer('taes_customer_portal', 'nonce');

    $user_id = get_current_user_id();

    // 🔹 Check if user already has notifications in DB
    $existing_notifications = get_field('notifications', 'user_' . $user_id);

    if (empty($existing_notifications)) {
        // First time → default all notifications
        $notifications = ['ord', 'tb', 'ommd', 'gp', 'up'];
    } else {
        // Otherwise → use posted values
        $notifications = isset($_POST['notifications']) ? (array) $_POST['notifications'] : [];
    }

    // Save ACF field
    update_field('notifications', $notifications, 'user_' . $user_id);

    // Labels
    $notification_labels = [
        'ord'  => 'Outage Report Documents',
        'tb'   => 'Technical Bulletins (Required)',
        'ommd' => 'O&M Manual Documents',
        'gp'   => 'Group Presentations',
        'up'   => 'Unit Parts'
    ];

    // Always include TB for email/logging
    $email_notifications = $notifications;
    if (!in_array('tb', $email_notifications)) {
        $email_notifications[] = 'tb';
    }

    // Build human-readable list
    $selected_labels = [];
    foreach ($email_notifications as $n) {
        if (isset($notification_labels[$n])) {
            $selected_labels[] = $notification_labels[$n];
        }
    }

    // Log notification
    $message = !empty($selected_labels) 
        ? 'You have updated your notifications: ' . implode(', ', $selected_labels) 
        : 'You have cleared all notifications.';
    add_notification('Notifications Updated', $message, 'notifications_updated', [$user_id]);

    // Email
    $user = get_userdata($user_id);
    if ($user && $user->user_email) {
        $subject = 'Your Notification Preferences Have Been Updated';
        $headers = ['Content-Type: text/html; charset=UTF-8'];
        $body  = '<p>Hello ' . esc_html($user->display_name) . ',</p>';
        $body .= '<p>Your notification preferences were recently updated.</p>';

        if (!empty($selected_labels)) {
            $body .= '<p><strong>Current selections:</strong></p><ul>';
            foreach ($selected_labels as $label) {
                $body .= '<li>' . esc_html($label) . '</li>';
            }
            $body .= '</ul>';
        } else {
            $body .= '<p>You have no notifications selected.</p>';
        }

        $body .= '<p>Thank you,<br>Toshiba Team</p>';

        wp_mail($user->user_email, $subject, $body, $headers);
    }

    wp_send_json_success(['message' => 'Notifications updated and email sent.']);
}

    private function update_security($formData) {
        $current_password = sanitize_text_field($formData['current_password']);
        $new_password = sanitize_text_field($formData['password']);
        $confirm_password = sanitize_text_field($formData['repeat_password']);
        $user_id = get_current_user_id();

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            return [
                'success' => false,
                'message' => 'All fields are required.',
            ];
        } else {
            $is_updated = $this->taes_update_user_password($user_id, $current_password, $new_password, $confirm_password);
            if (!is_wp_error($is_updated)) {
                add_notification('Password Changed', 'You Have Changed Your Profile Password', 'pwd_changed', [$user_id]);
                return [
                    'success' => true,
                    'message' => 'Password updated successfully',
                    'type' => 'reload'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => $is_updated->get_error_message() ? $is_updated->get_error_message() : 'Passwords do not match or current password is incorrect.',
                ];
            }
        }
    }

    public function send_reset_password_email_callback() {
        check_ajax_referer('taes_customer_portal', 'nonce');
        $user_id = get_current_user_id();
        $user = get_userdata($user_id);
        $response = [];
        if ($user) {
            // Use the WordPress function to send the reset password email
            $reset_mail = retrieve_password($user->user_login);

            if (!is_wp_error($reset_mail)) {
                $response = [
                    'success' => true,
                    'message' => 'Password reset email sent successfully.',
                ];                
                add_notification('Password Reset', 'You Have Made Password Reset Request, Please Check your E-Mail for more Details', 'pwd_reset', [$user_id]);
            } else {
                $response = [
                    'success' => false,
                    'message' => 'Error sending password reset email.',
                ];
            }
        } else {
            $response = [
                'success' => false,
                'message' => 'No user found.',
            ];
        }
        wp_send_json($response);
    }

    private function update_user_meta($user_id, $data = []) {
        foreach ($data as $key => $value) {
            update_field($key, $value, 'user_' . $user_id);
        }
    }

    public function taes_update_user_password($user_id, $current_password, $new_password, $confirm_password) {
        $user = get_userdata($user_id);

        if (!$user) {
            return new WP_Error('user_not_found', __('User not found.'));
        }
        if (!wp_check_password($current_password, $user->user_pass, $user_id)) {
            return new WP_Error('incorrect_password', __('Current password is incorrect.'));
        }
        if ($new_password !== $confirm_password) {
            return new WP_Error('password_mismatch', __('New password and confirm password do not match.'));
        }
        $password_strength_error = $this->validate_password_strength($new_password);
        if (is_wp_error($password_strength_error)) {
            return $password_strength_error;
        }
        wp_set_password($new_password, $user_id);
        // wp_password_change_notification($user);
        // Re-authenticate the user automatically after password update
        $creds = array(
            'user_login'    => $user->user_login,
            'user_password' => $new_password,
        );

        $signon = wp_signon($creds, false);
        if (is_wp_error($signon)) {
            return new WP_Error('not_login ', __('Password Reset Successful but not logged with current password, please reload the page and login again.'));
        }
        return true;
    }

    // Get Units by User ID.
    public function get_units_by_user_id($user_id) {
        global $wpdb;

        // Prepare SQL query to fetch post IDs
        $query = $wpdb->prepare(
            "
        SELECT DISTINCT p.ID 
        FROM {$wpdb->posts} p
        INNER JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id
        INNER JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id
        WHERE (pm1.meta_key = 'account_manager' AND pm1.meta_value = %d)
        OR (pm2.meta_key = 'technical_support_engineer' AND pm2.meta_value = %d)
        AND p.post_status = 'publish'
        AND p.post_type = 'taes_units'
        ",
            $user_id,
            $user_id
        );

        // Execute the query and get the results
        $post_ids = $wpdb->get_col($query);

        return $post_ids;
    }

    /**
     * Validate password strength.
     */
    private function validate_password_strength($password) {
        if (strlen($password) < 8) {
            return new WP_Error('weak_password', __('Password must be at least 8 characters long.'));
        }
        // if (!preg_match('/[0-9]/', $password)) {
        //     return new WP_Error('weak_password', __('Password must contain at least one number.'));
        // }
        // if (!preg_match('/[\W]/', $password)) {
        //     return new WP_Error('weak_password', __('Password must contain at least one special character.'));
        // }

        return true;
    }
}

new Taes_Profile();
