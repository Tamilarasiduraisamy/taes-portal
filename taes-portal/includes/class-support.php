<?php

class TaesSupport
{

    private static $instance = null;

    public static function getInstance()
    {
        if (is_null(self::$instance)) {
            self::$instance = new TaesSupport();
        }
        return self::$instance;
    }

    public function create_new_support($user_id, $support_type = 'general-issues')
    {
        $term = get_term_by('slug', $support_type, 'taes_tt');
        $term_name = $term ? $term->name : ucfirst($support_type);
        $post_title = "New {$term_name} #{$user_id}";
        $ticket_id = wp_insert_post(
            [
                'post_type'   => 'taes_support',
                'post_title'  => $post_title,
                'post_status' => 'draft',
                'post_author' => $user_id,
            ]
        );
        return $ticket_id;
    }

    public function get_support_by_id($support_id)
    {
        $support = get_post($support_id);
        return $support;
    }

    public function get_support_by_user($user_id) {}

    public function get_all_supports($user_id = 0, $support_type = 'open', $search_term = '')
    {
        $args = [
            'post_type' => 'taes_support',
            'posts_per_page' => -1,
            'order' => 'DESC',
            'orderby' => 'id',
        ];

        // Add search functionality
        if (!empty($search_term)) {
            $args['s'] = $search_term; // Search term for post title
        }

        // Add filter functionality
        if ($support_type !== 'all') {
            $args['meta_query'] = [
                [
                    'key' => 'status',
                    'value' => $support_type,
                    'compare' => '='
                ]
            ];
        }

        $supports = get_posts($args);
        return $supports;
    }

    public function delete_support($support_id) {}
    public function search_supports($search_term) {}
    public function update_support($support_id) {}
    public function update_support_status($user_id, $status) {}

    /**
     * Adds a new message to a support ticket.
     *
     * @param int $support_id The ID of the support ticket.
     * @param string $message The content of the message.
     * @param int $sender_id The ID of the user who sent the message.
     * @param int|null $attachment_id The ID of the attachment associated with the message. Optional, defaults to null.
     *
     * @return int The ID of the newly inserted message.
     */
    public function add_message($support_id, $message, $sender_id, $attachment_id = null)
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'support_messages';
        $escaped_message = esc_sql($message);
        $wpdb->insert(
            $table_name,
            [
                'ticket_id' => $support_id,
                'message' => $escaped_message,
                'attachment_id' => $attachment_id,
                'sender_id' => $sender_id,
            ]
        );
        return $wpdb->insert_id;
    }

    public function get_messages($support_id)
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'support_messages';
        $results = $wpdb->get_results("SELECT * FROM $table_name WHERE ticket_id = $support_id ORDER BY timestamps ASC");
        return $results;
    }

    // get last message date 
    // public function get_last_message_date($support_id)
    // {
    //     global $wpdb;
    //     $table_name = $wpdb->prefix . 'support_messages';
    //     $result = $wpdb->get_var("SELECT MAX(timestamps) FROM $table_name WHERE ticket_id = $support_id");
    //     return $result;
    // }

     public static function get_last_message_date($ticket_id) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'support_messages';
    $result = $wpdb->get_var("SELECT MAX(timestamps) FROM $table_name WHERE ticket_id = $ticket_id");

    if ($result) {
        // Format to MM/DD/YYYY only
        return date('m/d/Y', strtotime($result));
    }

    // If no messages yet → return today's date
    return date('m/d/Y');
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
}
