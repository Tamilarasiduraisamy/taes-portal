<?php

class Taes_Support
{
    private $support_capability;
    public function __construct()
    {
        // Create a new Database table if not already created
        $this->create_db();

        // Create Support Page Shortcode 
        add_shortcode('taes_support', [$this, 'support_shortcode_callback']);

        add_action('wp_ajax_get_support_messages', [$this, 'get_support_messages_callback']);
        add_action('wp_ajax_ticket_image_upload', [$this, 'ticket_image_upload_callback']);
        add_action('wp_ajax_ticket_image_delete', [$this, 'ticket_ticket_image_delete_callback']);
        add_action('wp_ajax_create_support_ticket_frontend', [$this, 'create_support_ticket_callback']);
        add_action('wp_ajax_taes_async_ticket_email', [$this,'taes_async_ticket_email_callback']);
add_action('wp_ajax_nopriv_taes_async_ticket_email', [$this,'taes_async_ticket_email_callback']);

        $this->support_capability = "taes_support";
    }

    public function support_shortcode_callback()
    {
        $user_id = get_current_user_id();
        // if (!current_user_can($this->support_capability)) {
        //     return "Sorry, You are not allowed to use";
        // }
        if ( 
    ! current_user_can($this->support_capability) 
    && ! current_user_can('account_manager') 
    && ! current_user_can('administrator')  
) {
    echo 'You are not allowed to access this page!';
}

        ob_start();
        echo $this->support_title_wrap();

        if (isset($_GET['new-ticket'])) {
            echo TAES_Utils::get_template(
                'new-ticket',
                [
                    'file_upload' => Taes_Utils::ajax_url(['action' => 'ticket_image_upload']),
                    'file_delete_url' => Taes_Utils::ajax_url(['action' => 'ticket_image_delete']),
                ]
            );
        } else {
            $open_tickets = $this->get_all_support_tickets($user_id, 'open');
            $closed_tickets = $this->get_all_support_tickets($user_id, 'closed');
            echo TAES_Utils::get_template('my-ticket', [
                'open_tickets' => $open_tickets,
                'closed_tickets' => $closed_tickets,
            ]);
        }
        return ob_get_clean();
    }

    public function get_support_messages_callback()
    {
        $support_id = sanitize_text_field($_POST['support_id']);
        if ($support_id > 0) {
            $messages = $this->get_messages($support_id);
            $support_member_id = get_field('support_member', $support_id);
            $message_html = '<div id="messageBox" class="messages">';
            foreach ($messages as $message) {
                $message_html .= TAES_Utils::message_box($message, $support_member_id);
            }
            $message_html .= '</div>';
            $message_html .= TAES_Utils::message_input_box($support_id);
            wp_send_json_success($message_html);
        } else {
            wp_send_json_error('Support ID is Not Valid');
        }
    }

    public function ticket_image_upload_callback()
    {
        if (isset($_FILES['file']) && !empty($_FILES['file']['name'])) {
            $file = $_FILES['file'];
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
            wp_send_json_error(['message' => 'No file was uploaded.']);
        }
    }

    public function ticket_ticket_image_delete_callback()
    {
        if (!current_user_can($this->support_capability)) {
            wp_send_json_error(['message' => 'You are not allowed to delete attachments.']);
        }
        $attachment_id = sanitize_text_field($_POST['file_id']);
        $attachment_url = get_attached_file($attachment_id);
        if (wp_delete_attachment($attachment_id)) {
            unlink($attachment_url);
            wp_send_json_success(['message' => 'Attachment deleted successfully.']);
        } else {
            wp_send_json_error(['message' => 'Failed to delete the attachment.']);
        }
    }

public function create_support_ticket_callback() {
    if (!current_user_can($this->support_capability)) {
        wp_send_json_error(['message' => 'You are not allowed to create new ticket.']);
    }

    $user_id        = get_current_user_id();
    $ticket_title   = sanitize_text_field($_POST['ticket-title']);
    $unit_code      = sanitize_text_field($_POST['unit-code']);
    $message        = sanitize_textarea_field($_POST['message']);
    $attachments    = sanitize_text_field($_POST['attachments']);
    $support_members = isset($_POST['support_user']) ? array_map('intval', (array) $_POST['support_user']) : [];   

    $status = 'Open';
    $ticket_id = $this->create_new_support($user_id, $ticket_title, $ticket_type);


$first_name = get_user_meta($user_id, 'first_name', true);
$last_name  = get_user_meta($user_id, 'last_name', true);

// Combine if you want full name
$full_name = trim($first_name . ' ' . $last_name);



    if ($ticket_id) {
        update_post_meta($ticket_id, 'unit_code', $unit_code);
        update_post_meta($ticket_id, 'status', $status);
        update_post_meta($ticket_id, 'username', $full_name);

        // Save support members
        if (!empty($support_members)) {
            delete_post_meta($ticket_id, 'support_member');
            foreach ($support_members as $member_id) {
                if ($member_id > 0) {
                    add_post_meta($ticket_id, 'support_member', $member_id);
                }
            }
        }

        // Add initial message
        TAES_Utils::add_message($ticket_id, $message, $user_id, $attachments);
         add_notification(
            'New Ticket Created',
            'You have created a new support ticket: ' . esc_html($ticket_title),
            'new-ticket',
            [$user_id]
        );

//         add_notification(
//     'New Ticket Created',
//     'You have created a new support ticket: ' . esc_html($ticket_title),
//     'new-ticket',
//     [$user_id]
// );

// 🔹 Add notification for admin(s)
$admin_users = get_users([
    'role__in' => ['administrator'],
    'fields'   => 'ID'
]);

if (!empty($admin_users)) {
    add_notification(
        'New Ticket Created by ' . esc_html($full_name),
        'A new support ticket "' . esc_html($ticket_title) . '" has been created by ' . esc_html($full_name) . '.',
        'new-ticket',
        $admin_users
    );
}
        // 🔹 Trigger async email sender (non-blocking request)
        wp_remote_post(admin_url('admin-ajax.php'), [
            'timeout'  => 0.01,
            'blocking' => false,
            'body'     => [
                'action'        => 'taes_async_ticket_email',
                'ticket_id'     => $ticket_id,
                'user_id'       => $user_id,
                'ticket_title'  => $ticket_title,
                'unit_code'     => $unit_code,
                'message'       => $message,
                'status'        => $status,
                'support_users' => implode(',', $support_members),
            ]
        ]);
    }

    // 🔹 Respond immediately (no waiting for emails)
    // header("HX-Redirect: /dashboard/my-tickets/?ticket_id=$ticket_id");
    header("HX-Redirect: " . home_url("/dashboard/my-tickets/?ticket_id=$ticket_id"));

    exit;
}


function taes_async_ticket_email_callback() {
    $ticket_id     = intval($_POST['ticket_id']);
    $user_id       = intval($_POST['user_id']);
    $ticket_title  = sanitize_text_field($_POST['ticket_title']);
    // $unit_code     = sanitize_text_field($_POST['unit_code']);
    $message       = sanitize_textarea_field($_POST['message']);
    $status        = sanitize_text_field($_POST['status']);
    $support_ids   = array_filter(array_map('intval', explode(',', $_POST['support_users'])));



    $unit_code = isset($_POST['unit_code']) ? intval($_POST['unit_code']) : 0;

if ($unit_code > 0) {
    // Get the post object using ID
    $unit_post = get_post($unit_code);

    if ($unit_post && $unit_post->post_type === 'taes_units') {
        $unit_name = $unit_post->post_title; // ✅ The Unit Name
    } else {
        $unit_name = 'Unknown Unit';
    }
} else {
    $unit_name = 'No Unit Code Provided';
}

// Example usage
echo 'Unit Code: ' . esc_html($unit_code) . ' | Unit Name: ' . esc_html($unit_name);


    // 1️ Ticket creator
    $user       = get_userdata($user_id);
    $user_email = $user ? $user->user_email : '';

    // 2️ Support members
    $support_emails = [];
    foreach ($support_ids as $member_id) {
        $support_user = get_userdata($member_id);
        if ($support_user && !empty($support_user->user_email)) {
            $support_emails[] = sanitize_email($support_user->user_email);
        }
    }

    // 3️ All administrators
    $admin_users = get_users([
        'role'   => 'administrator',
        'fields' => ['user_email']
    ]);

    $admin_emails = [];
    foreach ($admin_users as $admin) {
        if (!empty($admin->user_email)) {
            $admin_emails[] = sanitize_email($admin->user_email);
        }
    }

    // ✅ Merge all recipients (admins + support)
    $all_recipients = array_unique(array_merge($support_emails, $admin_emails));

    // 🔹 Full name
    $first_name = get_user_meta($user_id, 'first_name', true);
    $last_name  = get_user_meta($user_id, 'last_name', true);
    $full_name  = trim($first_name . ' ' . $last_name);
    if (empty($full_name)) {
        $full_name = $user ? $user->display_name : 'Unknown User';
    }

    // ✅ Email subject + body
    $subject = "New Support Ticket Created: #{$ticket_id} - {$ticket_title}";
    $body = "
    <html><body style='font-family: Arial, sans-serif; font-size: 14px; color: #333;'>
        <div style='margin-bottom:20px; text-align:center;'>
            <img src='https://taesportalprod.wpenginepowered.com/wp-content/uploads/2024/08/Toshiba_logo.png'
                 alt='Toshiba Logo' style='max-width:200px; height:auto;' />
        </div>
        <p>Hello,</p>
        <p>A new support ticket has been created.</p>
        <p>
            <strong>Ticket ID:</strong> #{$ticket_id}<br/>
            <strong>Title:</strong> {$ticket_title}<br/>
            <strong>Message:</strong> {$message}<br/>
            <strong>Created by:</strong> {$full_name} ({$user_email})<br/>
            <strong>Unit Name:</strong> {$unit_name}<br/>
            <strong>Status:</strong> {$status}
        </p>
        <p>You can view the ticket in the dashboard.</p>
        <p>Regards,<br/>" . get_bloginfo('name') . "</p>
    </body></html>";

    // ✅ Always use HTML headers
    $headers = [
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . get_bloginfo('name') . ' <noreply@' . parse_url(home_url(), PHP_URL_HOST) . '>'
    ];

    // ✅ Send to ticket creator
    if (!empty($user_email)) {
        wp_mail($user_email, $subject, $body, $headers);
    }

    // ✅ Send to all admins and support users
    if (!empty($all_recipients)) {
        foreach ($all_recipients as $email) {
            wp_mail($email, $subject, $body, $headers);
        }
    }

    wp_die();
}








    private function create_new_support($user_id, $ticket_title = '', $support_type = 'general-issues')
    {
        $term = get_term_by('slug', $support_type, 'taes_tt');
        $term_name = $term ? $term->name : ucfirst($support_type);
        $post_title = $ticket_title != '' ? $ticket_title :  "New {$term_name} #{$user_id}";
        $ticket_id = wp_insert_post(
            [
                'post_type'   => 'taes_support',
                'post_title'  => $post_title,
                'post_status' => 'publish',
                'post_author' => $user_id,
            ]
        );
        // Check if the post was successfully created
        if (!is_wp_error($ticket_id)) {
            // Assign the taxonomy term to the newly created post
            wp_set_object_terms($ticket_id, $support_type, 'taes_tt', false);
        }
        return $ticket_id;
    }

    public function get_support_by_id($support_id)
    {
        $support = get_post($support_id);
        return $support;
    }
    public function get_support_by_user($user_id) {}



public function get_all_support_tickets($user_id = 0, $support_type = 'open')
{
    $user = get_userdata($user_id);
    $is_customer = in_array('customer', $user->roles);
    $is_admin = in_array('administrator', $user->roles);
    $is_account_manager = in_array('account_manager', $user->roles);

    $args_common = [
        'post_type'      => 'taes_support',
        'posts_per_page' => -1,
        'order'          => 'DESC',
        'orderby'        => 'ID',
        'post_status'    => 'publish',
        'meta_query'     => [
            [
                'key'     => 'status',
                'value'   => 'closed',
                'compare' => ($support_type == 'closed') ? '=' : '!=',
            ],
        ],
    ];

    if ($is_customer || $is_account_manager) {
        // 1️ Authored by the customer
        $args_author = $args_common;
        $args_author['author'] = $user_id;
        $author_posts = get_posts($args_author);

        // 2️ Directly assigned via ACF "customer" field
        $args_customer = $args_common;
        $args_customer['meta_query'][] = [
            'key'     => 'customer',
            'value'   => $user_id,
            'compare' => '=',
        ];
        $customer_posts = get_posts($args_customer);

        // 3️ Tickets for units assigned to this customer
        $assigned_units = get_user_meta($user_id, 'assigned_units', false);
        $unit_posts = [];
        if (!empty($assigned_units)) {
            $args_units = $args_common;
            $args_units['meta_query'][] = [
                'key'     => 'unit_code',
                'value'   => $assigned_units,
                'compare' => 'IN',
            ];
            $unit_posts = get_posts($args_units);
        }

        // Merge all (remove duplicates)
        $all_posts = array_unique(array_merge($author_posts, $customer_posts, $unit_posts), SORT_REGULAR);

    } elseif ($is_admin) {
        // Admin → see all
        $all_posts = get_posts($args_common);

    } else {
        // Support member → authored + assigned via support_member field
        $args_author = $args_common;
        $args_author['author'] = $user_id;
        $author_posts = get_posts($args_author);

        $args_support = $args_common;
        $args_support['meta_query'][] = [
            'key'     => 'support_member',
            'value'   => $user_id,
            'compare' => '=',
        ];
        $support_posts = get_posts($args_support);

        $all_posts = array_unique(array_merge($author_posts, $support_posts), SORT_REGULAR);
    }

    // ---------------- TABLE RENDER ----------------
    $html = "";

    foreach ($all_posts as $support) {
        $ticket_author_id = (int) get_post_field('post_author', $support->ID);
        $unit_code = get_field('unit_code', $support->ID);
        $unit_name = '';

        if (!empty($unit_code)) {
            $unit_name = get_field('unit_name', $unit_code);
        }

        //  Hide if no unit name — unless admin or ticket author
        if (empty($unit_name) && !$is_admin && $ticket_author_id !== $user_id) {
            continue;
        }

        $status = TAES_Utils::get_status_text(get_field('status', $support->ID));
        $created_date = get_the_date('m/d/Y', $support->ID);
        $last_message = TAES_Utils::get_last_message_date($support->ID);
        $support_member_id = get_field('support_member', $support->ID);
        $support_member = $support_member_id > 0 ? get_userdata($support_member_id)->display_name : 'Not assigned yet';

        $html .= '<tr>';
        $html .= "<td data-supportId='{$support->ID}' class='support-action id'>{$support->ID}</td>";
        $html .= "<td class='unit_code'>" . (!empty($unit_name) ? esc_html($unit_name) : '-') . "</td>";
        $html .= "<td class='support_member'>{$support_member}</td>";
        $html .= "<td class='support_status'>{$status}</td>";
        $html .= "<td class='created_date'>{$created_date}</td>";
        $html .= "<td class='support_status'>" . date('m/d/Y', strtotime($last_message)) . "</td>";
        $html .= "<td data-supportId='{$support->ID}' class='support-action closed'><span><i class='fa fa-angle-down' aria-hidden='true'></i></span></td>";
        $html .= '</tr>';
    }

    return $html;
}









    public function delete_support($support_id) {}
    public function search_supports($search_term) {}
    public function update_support($support_id) {}
    public function update_support_status($user_id, $status) {}

    private function get_messages($support_id)
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'support_messages';
        $results = $wpdb->get_results("SELECT * FROM $table_name WHERE ticket_id = $support_id ORDER BY timestamps ASC");
        return $results;
    }

    // Get Single Message
    public function get_single_message($message_id)
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'support_messages';
        $result = $wpdb->get_row("SELECT * FROM $table_name WHERE id = $message_id");
        return $result;
    }
    // Update Message
    public function update_message($message_id, $message)
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'support_messages';
        $escaped_message = esc_sql($message);
        $wpdb->update(
            $table_name,
            [
                'message' => $escaped_message,
            ],
            ['id' => $message_id]
        );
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



    private function support_title_wrap($support_id = 0)
    {
        ob_start();
        if ($support_id > 0) {
            $post_title = get_the_title($support_id) ? get_the_title($support_id)  : "My Tickets"; ?>
            <div class="title-wrap units">
                <h1 class="dashboard-title"><?php echo esc_html($post_title) ?></h1>
                <div class="breadcrumb">
                    <a href="/dashboard">Customer Portal</a> > <a href="/dashboard/portal-support">Support</a> > My Tickets
                </div>
            </div>
        <?php
        } else { ?>
            <div class="title-wrap units">
                <h1 class="dashboard-title">My Tickets</h1>
                <div class="breadcrumb">
                    <a href="/dashboard">Customer Portal</a> > <a href="/dashboard/portal-support">Support</a> > My Tickets
                </div>
            </div>
<?php }
        return ob_get_clean();
    }
}

new Taes_Support();
