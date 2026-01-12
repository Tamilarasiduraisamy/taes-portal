<?php

class TaesNotifications
{

    private static $_instance = null;

    public function __construct()
    {
        // Create Tables if not exist
        $this->create_notifications_tables();
        add_shortcode('taes_notifications', [$this, 'taes_notifications_shortcode']);

        // Add AJAX action to update notifications
        add_action('wp_ajax_notification_mark_read', [$this, 'notification_mark_read_callback']);
        add_action('wp_ajax_get_unread_notifications_count', [$this, 'get_unread_notifications_count_callback']);
        add_action('wp_ajax_get_more_notifications', [$this, 'handle_get_more_notifications']);
    }

    public static function get_instance()
    {
        if (is_null(self::$_instance)) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    // Shortcode to display notifications
    public function taes_notifications_shortcode()
    {
        ob_start();

        echo '<div class="notification-wrap">';
        // Notifications
        echo $this->get_notification_html();
        echo '</div>';

        return ob_get_clean();
    }

    public function notification_mark_read_callback()
    {
        // Check nonce
        check_ajax_referer('taes_customer_portal', 'nonce');
        $user_id = get_current_user_id();
        $notification_id = (int) $_REQUEST['id'];
        // Mark the notification as read
        $response = [];
        $result = $this->mark_notification_as_read($notification_id, $user_id);
        if (!$result == 0) {
            // Get Unread Count 
            $unread_count = $this->get_unread_notifications_count($user_id);
            $response = [
                'success' => true,
                'unread_count' => $unread_count,
            ];
        } else {
            $response = [
                'success' => false,
            ];
        }
        wp_send_json($response);
        wp_die();
    }

    public function get_unread_notifications_count_callback()
    {
        $user_id = get_current_user_id();
        $unread_count = $this->get_unread_notifications_count($user_id);
        wp_send_json_success($unread_count);
        wp_die();
    }

    public function handle_get_more_notifications()
    {
        // Check nonce
        check_ajax_referer('taes_customer_portal', 'nonce');

        $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
        $per_page = isset($_GET['per_page']) ? intval($_GET['per_page']) : 3;
        $user_id = get_current_user_id();

        $notifications = $this->get_notifications($user_id, $page, $per_page);

        if (empty($notifications)) {
            echo '<p>No more notifications found.</p>';
            wp_die();
        }

        // Build the HTML response for the new notifications
        $html = '';
        foreach ($notifications as $notification) {
            $time = human_time_diff(strtotime($notification['timestamps']), current_time('timestamp')) . ' ago';
            $is_read = $notification['is_read'] == 1 ? 'read' : 'unread';
            $event_name = $this->get_event_names($notification['event']);

            // HTMX Message Read (mark notification as read)
            $htmx_url = TAES_Utils::ajax_url(['action' => 'notification_mark_read', 'id' => $notification['ID']]);
            $htmx_attributes = '
                hx-get="' . $htmx_url . '" 
                hx-trigger="click"
                hx-swap="none"
                hx-on::after-request="messageRead(event)"';

            // Generate the list item HTML
            $html .= '<li ' . $htmx_attributes . ' data-id="' . esc_attr($notification['ID']) . '" class="notification-wrap-li ' . esc_attr($is_read) . '">';
            $html .= '    <div class="min-sec">' . esc_html($time) . '</div>';
            $html .= '    <div class="details-sec">';
            $html .= '        <span class="file-name">' . esc_html($notification['title']) . '</span>';
            $html .= '        <span class="unit-name">' . esc_html($event_name) . '</span>';
            $html .= '    </div>';
            $html .= '</li>';
        }

        // Send both the HTML and next page information
        // echo $html;
        // next page on sessions
        // echo json_encode([
        //     'next_page' => $page + 1,
        //     'per_page' => $per_page
        // ]);
        // add this data on session so that we will destroy it on page load


        wp_die(); // Properly end the request
    }



    /**
     * 
     */
    public function create_notification($title, $message, $event, $user_ids = [])
    {
        global $wpdb;
        $notifications_table = $wpdb->prefix . 'notifications';
        $user_notifications_table = $wpdb->prefix . 'user_notifications';

        // Check and verify input
        if (empty($title) || empty($message) || empty($event)) {
            return new WP_Error('invalid_input', __('Title, Message, and Event are required'));
        }

        // Insert the notification into the notifications table (only once)
        $wpdb->insert($notifications_table, [
            'title' => $title,
            'message' => $message,
            'event' => $event
        ]);

        $notification_id = $wpdb->insert_id;

        // Link the notification to users
        if (!empty($user_ids)) {
            foreach ($user_ids as $user_id) {
                // Verify if the user exists
                $user = get_user_by('id', $user_id);
                if (!$user) continue; // Skip invalid user ID

                // Insert into user_notifications table
                $wpdb->insert($user_notifications_table, [
                    'notification_id' => $notification_id,
                    'user_id' => $user_id,
                ]);
            }
        }

        return $notification_id;
    }

    public function get_notification_html()
    {
        $user_id = get_current_user_id();
        $per_page = 20;
        $page = 1;

        // Fetch initial notifications
        $notifications = $this->get_notifications($user_id, $page, $per_page);
        $html = '';

        if (!empty($notifications)) {
            // HTMX for load more
            $url = TAES_Utils::ajax_url(['action' => 'get_more_notifications']);
            $attributes = '
            data-page="' . $page . '" 
            data-per-page="' . $per_page . '"
            hx-get="' . $url . '&page=' . $page . '&per_page=' . $per_page . '"
            hx-trigger="intersect once"
            hx-swap="beforeend"
            hx-target=".notification-wrap-ul"
            hx-on::after-request="updateElementForNextIteration(event)"';

            $html .= '<ul class="notification-wrap-ul">';

            foreach ($notifications as $notification) {
                // HTMX Message Read
                $htmx_url = TAES_Utils::ajax_url(['action' => 'notification_mark_read', 'id' => $notification['ID']]);
                $htmx_attributes = '
                hx-get="' . $htmx_url . '" 
                hx-trigger="click"
                hx-swap="none"
                hx-on::after-request="messageRead(event)"';

                $time = human_time_diff(strtotime($notification['timestamps']), current_time('timestamp')) . ' ago';
                $is_read = $notification['is_read'] == 1 ? 'read' : 'unread';
                $event_name = $this->get_event_names($notification['event']);

                $html .= '<li ' . $htmx_attributes . ' data-id="' . esc_attr($notification['ID']) . '" class="notification-wrap-li ' . esc_attr($is_read) . '">';
                $html .= '    <div class="min-sec">' . esc_html($time) . '</div>';
                $html .= '    <div class="details-sec">';
                $html .= '        <span class="file-name">' . esc_html($notification['title']) . '</span>';
                $html .= '        <span class="unit-name">' . esc_html($event_name) . '</span>';
                $html .= '    </div>';
                $html .= '</li>';
            }

            $html .= '</ul>';
        } else {
            $html .= '<p>No notifications found.</p>';
        }

        return $html;
    }





    // Get notifications for a specific user, paginated and within the last 2 months
    public function get_notifications($user_id, $page = 1, $per_page = 20)
    {
        global $wpdb;

        // Define the table names
        $user_notifications_table = $wpdb->prefix . 'user_notifications';
        $notifications_table = $wpdb->prefix . 'notifications';

        // Calculate the offset for pagination
        $offset = ($page - 1) * $per_page;

        // Get the date of 2 months ago
        $two_months_ago = date('Y-m-d H:i:s', strtotime('-12 months'));

        // Prepare the SQL query with date range, pagination, and joins
        $results = $wpdb->get_results($wpdb->prepare(
            "  SELECT n.*, un.is_read, un.read_at
            FROM $user_notifications_table un 
            JOIN $notifications_table n ON un.notification_id = n.ID
            WHERE un.user_id = %d
            AND n.timestamps >= %s
            ORDER BY n.timestamps DESC
            LIMIT %d OFFSET %d",
            $user_id,
            $two_months_ago,
            $per_page,
            $offset
        ), ARRAY_A);

        return $results;
    }


    // Mark a notification as read
    public function mark_notification_as_read($notification_id, $user_id)
    {
        global $wpdb;
        $user_notifications_table = $wpdb->prefix . 'user_notifications';

        // Only update if the notification is not already marked as read
        $result = $wpdb->update(
            $user_notifications_table,
            ['is_read' => 1, 'read_at' => current_time('mysql')],
            ['notification_id' => $notification_id, 'user_id' => $user_id, 'is_read' => 0]
        );

        if (false === $result) {
            // If there's an SQL error, you can log it or handle it
            return new WP_Error('db_update_error', __('Could not mark notification as read.', 'taes'));
        }

        return $wpdb->rows_affected; // Return the number of rows affected
    }


    // Delete notification
    public function delete_notification($notification_id, $user_id)
    {
        global $wpdb;
        $user_notifications_table = $wpdb->prefix . 'user_notifications';

        $wpdb->delete(
            $user_notifications_table,
            ['notification_id' => $notification_id, 'user_id' => $user_id]
        );
    }

    // Get unread notifications count for a specific user
    public function get_unread_notifications_count($user_id)
    {
        global $wpdb;
        $user_notifications_table = $wpdb->prefix . 'user_notifications';

        $results = $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(*) FROM $user_notifications_table
            WHERE user_id = %d AND is_read = 0", $user_id));

        return $results;
    }

    // Get notification by ID
    public function get_notification_by_id($id)
    {
        global $wpdb;
        $notifications_table = $wpdb->prefix . 'notifications';

        $results = $wpdb->get_row($wpdb->prepare("
            SELECT * FROM $notifications_table WHERE ID = %d", $id), ARRAY_A);

        return $results;
    }

    // Get notifications by event
    public function get_notifications_by_event($event)
    {
        global $wpdb;
        $notifications_table = $wpdb->prefix . 'notifications';

        $results = $wpdb->get_results($wpdb->prepare("
            SELECT * FROM $notifications_table WHERE event = %s", $event), ARRAY_A);

        return $results;
    }

    public function get_event_names($event)
    {
        $events = array(
            'profile_updated' => 'My Profile Updates',
            'contact_update' => 'Phone and Email Updates',
            'add_update' => 'Address Updated',
            'pwd_reset' => 'Password Reset',
            'pwd_changed' => 'Changed Password',
            'user_registered' => 'New User Registration',
            'admin_email_notification' => 'Admin Email Notification',
            'tb' => 'Technical Bulletins ( Required )',
            'ord' => 'Outage Report Documents',
            'ommd' => 'O&M Manual Documents',
            'gp' => 'Group Presentations',
            'up' => 'Unit Parts',
            'new-ticket' => 'New Ticket Created',
            
        );
        return isset($events[$event]) ? $events[$event] : $event;
    }

    // Create the required tables
    private function create_notifications_tables()
    {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        $notifications_table = $wpdb->prefix . 'notifications';
        $user_notifications_table = $wpdb->prefix . 'user_notifications';

        // Create notifications table (stores unique notifications)
        $sql_notifications = "CREATE TABLE $notifications_table (
            ID bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            message text NOT NULL,
            event varchar(52) NOT NULL,
            timestamps datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            PRIMARY KEY (ID)
        ) $charset_collate;";

        // Create user_notifications table (stores user-specific notifications and read status)
        $sql_user_notifications = "CREATE TABLE $user_notifications_table (
            ID bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            notification_id bigint(20) UNSIGNED NOT NULL,
            user_id bigint(20) UNSIGNED NOT NULL,
            is_read boolean DEFAULT 0,
            read_at datetime DEFAULT NULL,
            PRIMARY KEY (ID)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_notifications);
        dbDelta($sql_user_notifications);
    }
}
function Notification()
{
    return TaesNotifications::get_instance();
}

Notification();

/**
 * Create a new Notification
 *
 * @param string $title Title of the Notification
 * @param string $message Message of the Notification
 * @param string $event Event type of the Notification
 * @param array $user_ids User IDs associated with the Notification
 * @return int Notification ID 
 */
function add_notification($title, $message, $event, $user_ids)
{
    $notification = Notification();
    return $notification->create_notification($title, $message, $event, $user_ids);
}
