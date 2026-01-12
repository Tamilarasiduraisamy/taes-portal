<?php

class Utils
{

    public static function page_url($url)
    {
        $query = [
            'page' => 'taes-portal',
            'tab' => $url
        ];

        // Construct the admin URL
        $admin_url = admin_url('/admin.php') . '?' . http_build_query($query);
        return admin_url("/admin.php?page=taes-portal&tab=$url");
    }

    public static function htmx_attributes($attributes)
    {
        $attribute_html = '';
        foreach ($attributes as $key => $value) {
            $attribute_html .= "$key=\"$value\" ";
        }
        return $attribute_html;
    }
    public static function htmx_ajax_url($query)
    {
        $query['nonce'] = wp_create_nonce('taes_nonce');
        return admin_url('/admin-ajax.php') . '?' . http_build_query($query);
    }


    public static function get_template($template, $data = [])
    {
        $template_path = TAES_PORTAL_DIR . "/templates/" . $template . '.php';

        if (!file_exists($template_path)) {
            return '';
        }

        extract($data);
        ob_start();
        require $template_path;
        $output = ob_get_clean();
        return $output;
    }

    public static function get_admin_template($template, $data = [])
    {
        $template_path = TAES_PORTAL_DIR . "/admin/views/" . $template . '.php';

        if (!file_exists($template_path)) {
            return '';
        }

        extract($data);
        ob_start();
        require $template_path;
        $output = ob_get_clean();
        return $output;
    }



public static function back_button() {
    return '
        <a href="javascript:void(0);" class="back-button" onclick="smartGoBack();">
            <img src="' . TAES_PORTAL_URL . 'admin/assets/images/back.svg' . '" /> Back
        </a>

        <script>
            function smartGoBack() {
                const currentPage = new URL(window.location.href).searchParams.get("page");
                const dtPages = ["taes-units", "taes-users"];

                if (dtPages.includes(currentPage)) {
                    // Users/Units pages -> go back with DataTable state
                    const storedUrl = sessionStorage.getItem("pageReferrerUrl");
                    const stateJson = sessionStorage.getItem("datatableState");

                    if (storedUrl && stateJson) {
                        sessionStorage.setItem("restoreTableState", stateJson);
                        window.location.href = storedUrl;
                        return;
                    }

                    window.history.back();
                } else {
                    // Other pages -> dynamically map to their list page
                    const pageToListMap = {
                        "taes-oem-manuals": "admin.php?page=taes-oem-manuals",
                        "taes-outage-report": "admin.php?page=taes-outage-report",
                        "taes-upl": "admin.php?page=taes-upl",
                        "taes-tb": "admin.php?page=taes-tb",
                        "taes-fs": "admin.php?page=taes-fs",
                        "taes-presentations": "admin.php?page=taes-presentations",
                        "taes-tickets": "admin.php?page=taes-tickets",
                        // add more mappings here as needed
                    };

                    const listPage = pageToListMap[currentPage] || "admin.php"; // fallback to dashboard
                    window.location.href = listPage;
                }
            }
        </script>
    ';
}










public static function store_page_context_script($page_type) {
    if (!in_array($page_type, ["taes-units", "taes-users"])) {
        return '';
    }
    
    return '
        <script>
            function storePageContext() {
                // Use the correct table ID based on page type
                const tableId = "' . $page_type . '" === "taes-users" ? "#user-table" : "#units_table";
                
                if (window.jQuery && $.fn.dataTable.isDataTable(tableId)) {
                    const table = jQuery(tableId).DataTable();
                    const state = table.state();
                    sessionStorage.setItem("datatableState", JSON.stringify(state));
                    sessionStorage.setItem("pageReferrer", "' . $page_type . '");
                    sessionStorage.setItem("pageReferrerUrl", window.location.href);
                }
            }
            
            document.addEventListener("DOMContentLoaded", function() {
                const detailLinks = document.querySelectorAll("a[href*=\'edit\'], a[href*=\'view\'], a[href*=\'details\'], .row-actions a");
                detailLinks.forEach(link => link.addEventListener("click", storePageContext));
                
                const navLinks = document.querySelectorAll(".pagination a, .tablenav a, th.sorting, th.sorting_asc, th.sorting_desc");
                navLinks.forEach(link => link.addEventListener("click", storePageContext));
            });
        </script>
    ';
}


// Helper function to determine current page type based on URL
public static function get_current_page_type()
{
    $current_page = $_GET["page"] ?? "";
    
    if (strpos($current_page, "units") !== false || strpos($_SERVER["REQUEST_URI"], "units") !== false) {
        return "units";
    } else if (strpos($current_page, "users") !== false || strpos($_SERVER["REQUEST_URI"], "users") !== false) {
        return "users";
    }
    
    return "other";
}














    /**
     * Enqueue HTMX History Support Script
     * Call this method when initializing the admin page that uses HTMX
     */
    public static function enqueue_htmx_history_support()
    {
        // Register and enqueue the htmx history support script
        wp_enqueue_script(
            'taes-htmx-history-support',               // Handle
            TAES_PORTAL_URL . 'assets/js/htmx-history-support.js',   // Source
            ['jquery'],                                 // Dependencies
            TAES_PORTAL_VERSION,                        // Version
            true                                        // In footer
        );
    }

    /**
     * Create HTML Table
     * @param Array $headers Table Head Column Name 
     * @param Array $data Data for the table
     * @param Array $attributes Attributes for the table including class, id, or any other special attribute
     * @param Array $pagination Pagination details including current_page, total_pages, etc.
     * @return String Table HTML
     */
    public static function create_table($headers = [], $data = [], $attributes = [], $pagination = [])
    {
        // Start building the table attributes string
        $attr = "";
        $table_id_attr = '';
        $wrapper_class = '';
        $type = '';
        foreach ($attributes as $key => $value) {
            $attr .= $key . '="' . htmlspecialchars($value) . '" ';
            if ($key == 'id') {
                $table_id = htmlspecialchars($value);
                $table_id_attr = "id='$table_id' class='display wp-list-table widefat fixed striped'";
            }
            if ($key == 'wrapper_class') {
                $wrapper_class = htmlspecialchars($value);
            }
            if ($key == 'type') {
                $type = htmlspecialchars($value);
            }
        }
        // Start building the table HTML
        $html = "<div class='taes-table-wrap $wrapper_class '><table $table_id_attr>";
        if (!empty($headers)) {
            $html .= "<thead><tr>";
            foreach ($headers as $header) {
                $html .= "<th>" . htmlspecialchars($header) . "</th>";
            }
            $html .= "</tr></thead>";
        }
        if (!empty($data)) {
            $html .= "<tbody class='list'>";
            foreach ($data as $row) {
                $html .= "<tr>";
                foreach ($row as $key => $cell) {
                    if ($key) {
                        $html .= "<td class='$key'>" . $cell . "</td>";
                    } else {
                        $html .= "<td>" . $cell . "</td>";
                    }
                }
                $html .= "</tr>";
            }
            $html .= "</tbody>";
        }
        $html .= "</table>";

        $html .= "</div>";
        return $html;
    }

    /**
     * Get user Details by ID
     *
     * @param int $user_id
     * @return object|false User Details or false if user doesn't exist
     */
    public static function get_user($user_id)
    {
        if (empty($user_id)) {
            return false;
        }

        $user = get_user_by('id', $user_id);
        if (!$user || is_wp_error($user)) {
            return false;
        }

        return $user->data;
    }

    public static function get_date_format($dateStr)
    {
        return date('m/d/Y', strtotime($dateStr));
    }

    public static function loader($class = '')
    {
        return '<div class="taes-loader ' . $class . '"><div class="
        taes_loader "></div></div>';
    }

    // Function to get terms from the 'taes_tt' taxonomy by post ID
    public static function get_ticket_type($ticket_id)
    {
        // Ensure the post ID is valid
        if (empty($ticket_id) || !is_numeric($ticket_id)) {
            return [];
        }

        // Get terms for the 'taes_tt' taxonomy
        $terms = wp_get_post_terms($ticket_id, 'taes_tt');

        // Check for errors
        if (is_wp_error($terms)) {
            return [];
        }

        return $terms;
    }

    public static function render_attributes($attributes)
    {
        $html = '';
        foreach ($attributes as $key => $value) {
            $html .= $key . '="' . $value . '" ';
        }
        return $html;
    }

    public static function message_box($message, $support_member_id = 0)
    {
        $sender_id = $message->sender_id;
        $message_content = $message->message;
        $attachment_id = $message->attachment_id;
        $avatar_url = get_avatar_url($sender_id, ['size' => 40]);
        $message_class = $sender_id == $support_member_id ? 'support' : 'member';

        // Check if the attachment is an image 
        $is_image = false;
        if ($attachment_id) {
            $filetype = wp_check_filetype(wp_get_attachment_url($attachment_id));
            $is_image = strpos($filetype['type'], 'image') !== false;
        } ?>
        <div class="message <?php echo $message_class; ?>">
            <div class="message-avatar">
                <img src="<?php echo esc_url($avatar_url); ?>" alt="Avatar">
            </div>
            <div class="message-content">
                <p><?php echo $message_content; ?></p>
                <?php if ($attachment_id) {
                    if ($is_image) { ?>
                        <img src="<?php echo esc_url(wp_get_attachment_url($attachment_id)); ?>" alt="Attachment" style="max-width: 100%; height: auto; margin-top: 10px;">
                    <?php } else { ?>
                        <a href="<?php echo esc_url(wp_get_attachment_url($attachment_id)); ?>" download>Download Attachment</a>
                <?php }
                } ?>
                <span class="message-time"><?php echo human_time_diff(strtotime($message->timestamps), current_time('timestamp')) . ' ago'; ?></span>
            </div>
        </div>
<?php
    }

    public static function select_ticket_type($selected_type = '')
    {
        $args = array(
            'taxonomy' => 'taes_tt',
            'hide_empty' => false,
        );
        $ticket_types = get_terms($args);
        $output = '';

        // Start the select element
        $output .= '<select name="ticket_type" id="ticket_type" class="form-control" required>';

        // Add a default "Choose an option" if you want
        $output .= '<option value="">Choose a ticket type</option>';

        // Loop through the ticket types and generate the options
        if (!empty($ticket_types)) {
            foreach ($ticket_types as $type) {
                // Check if the current ticket type matches the selected one
                $selected = ($type->term_id == $selected_type) ? ' selected' : '';

                // Output the option with the selected attribute if it matches
                $output .= '<option value="' . $type->term_id . '"' . $selected . '>' . $type->name . '</option>';
            }
        }

        // Close the select element
        $output .= '</select>';

        return $output;
    }



    


    public static function select_unit_code($selected_post_id = '')
    {
        // Query posts of type 'taes_units'
        $args = array(
            'post_type' => 'taes_units',
            'posts_per_page' => -1, // Retrieve all posts (or you can limit the number)
            'post_status' => 'publish', // Only published posts
        );

        $query = new WP_Query($args);

        // Initialize the output with a select element
        $output = '<select name="unit_code" id="unit_code" class="form-control" required>';

        // Add a default "Choose a unit" option
        $output .= '<option value="">Choose a unit</option>';

        // Loop through the posts and add each unit_code as an option
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();

                // Retrieve the ACF 'unit_code' field
                $unit_code = get_field('unit_code'); // Assuming 'unit_code' is the ACF field name

                if ($unit_code) {
                    // Check if this post ID should be selected
                    $selected = (get_the_ID() == $selected_post_id) ? ' selected' : '';

                    // Add the option to the dropdown with post ID as value and unit_code as text
                    $output .= '<option value="' . esc_attr(get_the_ID()) . '"' . $selected . '>' . esc_html($unit_code) . '</option>';
                }
            }

            // Reset post data after the query
            wp_reset_postdata();
        } else {
            // No units found, you can optionally show a message
            $output .= '<option value="">No units found</option>';
        }

        // Close the select element
        $output .= '</select>';

        return $output;
    }

    public static function get_user_dropdown($selected_user_id = '', $select_name = 'user')
    {
        // Get all users
        $users = get_users(array(
            'fields' => array('ID', 'display_name') // Only retrieve ID and display_name for efficiency
        ));

        // Initialize the output with a select element
        $output = '<select name="' . esc_attr($select_name) . '" id="' . esc_attr($select_name) . '" class="form-control" required>';

        // Add a default "Choose a user" option
        $output .= '<option value="">Choose a user</option>';

        // Loop through the users and create an option for each
        foreach ($users as $user) {
            // Check if this user should be selected
            $selected = ($user->ID == $selected_user_id) ? ' selected' : '';

            // Add the option to the dropdown with user ID as value and display_name as the label
            $output .= '<option value="' . esc_attr($user->ID) . '"' . $selected . '>' . esc_html($user->display_name) . '</option>';
        }

        // Close the select element
        $output .= '</select>';

        return $output;
    }

    public static function ticket_status($ticket_id, $selected_status = 'open', $select_name = 'ticket_status', $is_changeable = false)
    {
        // Define a list of ticket statuses with their corresponding human-readable names
        $status_map = array(
            ''          => 'Select Status',
            'open'      => 'Open',
            'resolved'  => 'Resolved',
            'in-review' => 'In Review',
            'closed'    => 'Closed',
        );
        $htmx_url = Utils::htmx_ajax_url([
            'action' => 'update_ticket_status',
        ]);
        $htmx_attributes = $is_changeable
            ? ' hx-post="' . $htmx_url . '" 
            hx-trigger="change" 
            hx-vals=\'{"ticket_id": ' . esc_attr($ticket_id) . '}\' 
            hx-swap="none"
            hx-on::after-request="alert(JSON.parse(event.detail.xhr.response).data.message)"'
            : '';

        // Start building the select element with the necessary attributes
        $output =  '<select name="' . esc_attr($select_name) . '" id="' . esc_attr($select_name) . '" class="form-control" required' . $htmx_attributes . '>';

        // Loop through each status and create an option
        foreach ($status_map as $status_code => $status_label) {
            // Check if this status should be selected
            $selected = ($status_code == $selected_status) ? ' selected' : '';

            // Add the option to the dropdown
            $output .= '<option value="' . esc_attr($status_code) . '"' . $selected . '>' . esc_html($status_label) . '</option>';
        }

        // Close the select element
        $output .= '</select>';
        if ($is_changeable == false) {
            // show only the status as text
            $output = '<span class="status-text status-' . $selected_status . '">' . esc_html($status_map[$selected_status]) . '</span>';
        }
        // Return the complete select element

        return $output;
    }

    public static function media_uploader() {}



    /**

     * Pagination for dashboard tables

     *

     * @param string $type the key of the pagination

     * @param integer $total_pages

     * @param integer $current_page

     * @param [array] $args html attributes

     * @return string pagination html

     */

    public static function pagination($type, $total_pages = 1, $current_page = 1, $args = [])
    {

        // Ensure current page is within bounds

        $current_page = max(1, min($current_page, $total_pages));



        // Start building pagination HTML

        $pagination_html = '<div class="pagination pagination-' . esc_attr($type) . '">';



        // Previous page link

        if ($current_page > 1) {

            $args['hx-get'] = add_query_arg('page', $current_page - 1, $args['hx-get']);

            $attributes     = Utils::htmx_attributes($args);

            $pagination_html .= '<a href="javascript:void(0);" ' . $attributes . ' class="prev-page">Previous</a>';
        }



        // Page links

        for ($i = 1; $i <= $total_pages; $i++) {

            $args['hx-get'] = add_query_arg('page', $i, $args['hx-get']);

            $args['class']  = $i == $current_page ? 'active' : ''; // Highlight active page

            $attributes     = Utils::htmx_attributes($args);

            $pagination_html .= '<a href="javascript:void(0);" ' . $attributes . '>' . $i . '</a>';
        }



        // Next page link

        if ($current_page < $total_pages) {

            $args['hx-get'] = add_query_arg('page', $current_page + 1, $args['hx-get']);

            $attributes     = Utils::htmx_attributes($args);

            $pagination_html .= '<a href="javascript:void(0);" ' . $attributes . ' class="next-page">Next</a>';
        }



        $pagination_html .= '</div>';



        return $pagination_html;
    }



    /**

     * @param $length

     * @return mixed

     */

    public static function generate_token($length)
    {

        $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

        $token      = '';

        for ($i = 0; $i < $length; $i++) {

            $token .= $characters[rand(0, strlen($characters) - 1)];
        }

        return $token;
    }



    /**

     * @param $unit_id

     */

    public static function get_unit_name($unit_id)
    {



        // return post link  <a href="#" hx-get="http://taesportal.local/wp-admin/admin-ajax.php?action=load_units_contents&amp;key=edit_unit&amp;unit_id=553&amp;nonce=35942ed392" hx-swap="innerHTML" hx-target=".taes-content-main" class="edit-unit" data-id="553">Edit</a>

        $htmx_url = self::htmx_ajax_url([

            'action' => 'load_units_contents',

            'key' => 'edit_unit',

            'unit_id' => $unit_id,

        ]);



        return sprintf('<a href="#" hx-get="%s" hx-swap="innerHTML" hx-target=".taes-content-main" class="edit-unit" data-id="553">%s</a>', $htmx_url, get_the_title($unit_id));
    }



    /**

     * @param $status

     */

    public static function get_unit_status($status)
    {

        return '<span class="' . $status . '">' . ucfirst($status) . '</span>';
    }



    /**

     * Get unread messages count for a ticket

     *

     * @param int $ticket_id The ticket ID to count unread messages for

     * @return int Number of unread messages

     */

    public static function get_unread_messages_count($ticket_id)
    {

        global $wpdb;

        $table_name = $wpdb->prefix . 'support_messages';

        return $wpdb->get_var(

            $wpdb->prepare(

                "SELECT COUNT(*) FROM $table_name WHERE ticket_id = %d AND is_read = 0",

                $ticket_id

            )

        ) ?: 0;
    }



    /**

     * @param $status

     * @return mixed

     */

    public static function get_status_text($status)
    {
        return $status == 1 ? '<span class="status-badge status-active">Active</span>' : '<span class="status-badge status-inactive">Inactive</span>';
    }

    /**
     * Render iframe editor with consistent styling
     * 
     * @param string $editor_url URL of the editor to load in the iframe
     * @param string $iframe_id ID to use for the iframe element
     * @return string HTML for the iframe editor
     */
    public static function render_iframe_editor($editor_url, $iframe_id)
    {
        ob_start();
        $unit_id =$_REQUEST['unit_id'];
        $htmx_url = self::htmx_ajax_url([

            'action' => 'load_units_contents',

            'key' => 'edit_unit',

            'unit_id' => $unit_id,

        ]);
    

       if($_REQUEST['key'] == 'new_unit'|| $_REQUEST['key'] == 'edit_unit' ){

         if($_REQUEST['key'] == 'edit_unit' ) {
$unit_name_get = get_field('unit_name',$unit_id);   
echo '<div class="units_name_id" id="units_name_id">';
echo '<label class="units_name_labels">Units /</label>';


 echo '<label class="units_name_labels">'.$unit_name_get.'</label>';
 echo '</div>';
/*display a seperate details for a particular unit like a frontend*/

$title = get_the_title($unit_id);
// $title =  get_field('unit_name',$unit_id);


// Basic unit information
$unit_code = get_post_meta($unit_id, 'unit_code', true);
$plant_code = get_post_meta($unit_id, 'plant_name', true);

$generator_serial_no = get_post_meta($unit_id, 'generator_so', true);
$turbine_nameplate_rating = get_post_meta($unit_id, 'rated_output', true);
$turbine_serial_no = get_post_meta($unit_id, 'turbine_serial_no', true);
// Get account manager and technical support engineer info
$account_manager_id = get_post_meta($unit_id, 'account_manager', true);

$account_manager_unitassigned = get_field('account_manager', $unit_id);
// $user_id_1 = $account_manager_unitassigned['ID'];
    $user_id_1 = $account_manager_unitassigned->ID;
// print_r( $user_id_1);
//  print_r($user_id_1);
$first_name = get_user_meta($user_id_1, 'first_name', true);
$last_name = get_user_meta($user_id_1, 'last_name', true);
 if (!empty($first_name) || !empty($last_name)) {
                $full_name = trim($first_name . ' ' . $last_name);
            } else {
                $full_name = $user->display_name;
            }
// echo '<pre>';
// print_r($account_manager_unitassigned);
// echo '</pre>';

$technical_support_engineer_id = get_post_meta($unit_id, 'technical_support_engineer', true);
// print_r($technical_support_engineer_id);

$first_name_1 = get_user_meta($technical_support_engineer_id, 'first_name', true);
$last_name_1 = get_user_meta($technical_support_engineer_id, 'last_name', true);

// print_r($first_name_1);
// print_r($last_name_1);
if (!empty($first_name_1) || !empty($last_name_1)) {
                $full_name_tech = trim($first_name_1 . ' ' . $last_name_1);
            } else {
                $full_name_tech = $user->display_name;
            }


$account_manager = get_user_by('id', $account_manager_id);

 $technical_support_engineer = get_user_by('id', $technical_support_engineer_id);



 
// // $technical_support_engineer = get_user_by('id', $technical_support_engineer_id);
//  print_R($technical_support_engineer);

$account_manager_name = $account_manager ? $account_manager->display_name : '';
$account_manager_number = $account_manager ? get_user_meta($account_manager->ID, 'phone_number', true) : '';
$account_manager_email = $account_manager ? $account_manager->user_email : '';

$technical_support_name = $technical_support_engineer ? $technical_support_engineer->display_name : '';
$technical_support_number = $technical_support_engineer ? get_user_meta($technical_support_engineer->ID, 'phone_number', true) : '';
$technical_support_email = $technical_support_engineer ? $technical_support_engineer->user_email : '';
 // Call the method to get formatted technical bulletins




?>

<div class="units-info" id="units-info">
    <div class="taes-unit-wrap unit-company">
        <div class="unit-name-wrap">
            <div class="unit-name"><?php echo esc_html($title); ?></div>
            <!-- <div class="unit-company-name">Hyperlinks Media</div> -->
        </div>
        <div class="company-info-wrap">
            <div class="info-row-1">
                <div class="info-details">
                    <div class="info-details-head">Plant Code:</div>
                    <div class="info-details-value"><?php echo esc_html($unit_code); ?></div>
                </div>
                <div class="info-details">
                    <div class="info-details-head">Generator Serial No:</div>
                    <div class="info-details-value"><?php echo esc_html($generator_serial_no); ?></div>
                </div>
            </div>
            <div class="info-row-2">
                <div class="info-details">
                    <div class="info-details-head"> Rating:</div>
                    <div class="info-details-value"><?php echo esc_html($turbine_nameplate_rating); ?></div>
                </div>
                <div class="info-details">
                    <div class="info-details-head">Turbine Serial No:</div>
                    <div class="info-details-value"><?php echo esc_html($turbine_serial_no); ?></div>
                </div>
            </div>
        </div>
    </div>


   

    <div class="taes-unit-wrap unit-toshiba">
        <div class="unit-name-wrap">
            <div class="unit-name">Toshiba Contact Information</div>
            <div class="unit-company-name">Toshiba Support Team</div>
        </div>
        <div class="company-info-wrap">
            <div class="info-row-1 ">
                <div class="info-details">
                    <div class="info-details-head">Account Manager:</div>
                    <!-- <div class="info-details-value"><?php echo $account_manager_name; ?></div> -->
                    <div class="info-details-value"><?php echo $full_name; ?></div>
                    <!-- <div class="info-details-value"><?php
                     echo $full_name; ?></div> -->
                    <div class="info-details-value"><?php echo $account_manager_number; ?></div>
                    <div class="info-details-value"><?php echo $account_manager_email; ?></div>
                </div>
            </div>
            <div class="info-row-2 technical_test" style="display:none;">
                <div class="info-details">
                    <div class="info-details-head">Technical Support Engineer:</div>
                   <?php  $technical_support_engineers = get_field('technical_support_engineer', $unit_id);

if (!empty($technical_support_engineers)) {
    // Ensure it's always treated as an array
    if (!is_array($technical_support_engineers)) {
        $technical_support_engineers = [$technical_support_engineers];
    }

    foreach ($technical_support_engineers as $user) { ?>
 <!-- <div class="info-details-value"><?php  // echo esc_html($user->display_name); ?></div> -->
 <div class="info-details-value"><?php   echo esc_html($full_name_tech); ?></div>
 <div class="info-details-value"><?php   echo esc_html($user->user_email); ?></div>
                   
    <?php 
        
    }
} else {
    echo '<em>No engineer assigned</em>';
}
?>
</div>
                <!-- <a href="/dashboard/my-tickets/?new-ticket" class="tck-btn">Create Support Ticket</a> -->
                <!-- <a href="admin.php?page=taes-tickets" class="tck-btn">Create Support Ticket</a> -->
            </div>
        </div>
    </div>











    <div class="taes-unit-wrap unit-toshiba">
        <div class="unit-name-wraps">
            <div class="unit-name"></div>
            <div class="unit-company-name"></div>
        </div>
        <div class="company-info-wrap">
            <div class="info-row-1 account_test" style="display:none;">
                <div class="info-details">
                    <div class="info-details-head">Account Manager:</div>
                    <!-- <div class="info-details-value"><?php echo $account_manager_name; ?></div> -->
                    <div class="info-details-value"><?php echo $full_name; ?></div>
                    <!-- <div class="info-details-value"><?php
                     echo $full_name; ?></div> -->
                    <div class="info-details-value"><?php echo $account_manager_number; ?></div>
                    <div class="info-details-value"><?php echo $account_manager_email; ?></div>
                </div>
            </div>
            <div class="info-row-2" style="    margin-top: 107px;">
                <div class="info-details">
                    <div class="info-details-head">Technical Support Engineer:</div>
                   <?php  $technical_support_engineers = get_field('technical_support_engineer', $unit_id);

if (!empty($technical_support_engineers)) {
    // Ensure it's always treated as an array
    if (!is_array($technical_support_engineers)) {
        $technical_support_engineers = [$technical_support_engineers];
    }

    foreach ($technical_support_engineers as $user) { ?>
 <!-- <div class="info-details-value"><?php   //echo esc_html($user->display_name); ?></div> -->
 <div class="info-details-value"><?php   echo esc_html($full_name_tech); ?></div>
 <div class="info-details-value"><?php   echo esc_html($user->user_email); ?></div>
                   
    <?php 
        
    }
} else {
    echo '<em>No engineer assigned</em>';
}
?>
</div>
                <!-- <a href="/dashboard/my-tickets/?new-ticket" class="tck-btn">Create Support Ticket</a> -->
                <!-- <a href="admin.php?page=taes-tickets" class="tck-btn">Create Support Ticket</a> -->
            </div>
        </div>
    </div>





</div>






<?Php 


/*End display a seperate details for a particular unit like a frontend*/




 echo '<style>                   label.units_name_labels {
    padding-left: 12px;
    padding-right: 12px;
}
    .units_name_id {
    font-size: 20px;
    margin: 12px;
}

</style>';
          }   }

        echo '<style>html, body, #wpcontent, #custom-' . esc_attr($iframe_id) . ' {
                    height: 100%;
                    overflow: auto;
                    margin: 0;
                }
  
            </style>';
        // echo '<iframe
        //         src="' . esc_url($editor_url) . '"
        //         style="width: 100%; height: 100%; border:none;"
        //         id="' . esc_attr($iframe_id) . '"
        //         onload="resizeIframe(this)"
        //         ></iframe>';
        // echo '<script>
        //     function resizeIframe(iframe) {
        //         iframe.style.height = iframe.contentWindow.document.documentElement.scrollHeight + "px";
        //     }


        // </script>';




echo '<iframe
        src="' . esc_url($editor_url) . '"
        style="width: 100%; border:none;"
        id="' . esc_attr($iframe_id) . '"
        onload="resizeIframe(this)"
    ></iframe>';

       echo '  <script>
function resizeIframe(iframe) {
    try {
        let doc  = iframe.contentWindow.document;
        let body = doc.body;
        let html = doc.documentElement;

        let height = Math.max(
            body.scrollHeight, body.offsetHeight,
            html.clientHeight, html.scrollHeight, html.offsetHeight
        );

        iframe.style.height = height + "px";
    } catch (e) {
        console.error("resizeIframe error:", e);
    }
}
</script>';

        
        return ob_get_clean();
    }


    
    /**
     * Generate pagination links with HTMX support
     */
    public static function paginate_links($args = [])
    {
        $defaults = [
            'base' => '%_%',
            'format' => '%#%',
            'current' => 1,
            'total' => 1,
            'hx-get' => '',
            'hx-target' => '',
            'hx-include' => ''
        ];

        $args = wp_parse_args($args, $defaults);
        $page_links = [];

        if ($args['total'] <= 1) {
            return '';
        }

        // First page
        if ($args['current'] > 2) {
            $page_links[] = self::get_pagination_link(1, '«', $args);
        }

        // Previous page
        if ($args['current'] > 1) {
            $page_links[] = self::get_pagination_link($args['current'] - 1, '‹', $args);
        }

        // Current page and neighbors
        for ($i = max(1, $args['current'] - 2); $i <= min($args['total'], $args['current'] + 2); $i++) {
            if ($i === $args['current']) {
                $page_links[] = '<span class="current">' . $i . '</span>';
            } else {
                $page_links[] = self::get_pagination_link($i, $i, $args);
            }
        }

        // Next page
        if ($args['current'] < $args['total']) {
            $page_links[] = self::get_pagination_link($args['current'] + 1, '›', $args);
        }

        // Last page
        if ($args['current'] < $args['total'] - 1) {
            $page_links[] = self::get_pagination_link($args['total'], '»', $args);
        }

        return '<div class="pagination-links">' . implode(' ', $page_links) . '</div>';
    }

    /**
     * Helper function to generate a single pagination link
     */
    private static function get_pagination_link($page, $label, $args)
    {
        $url = str_replace($args['format'], $page, $args['base']);
        $htmx_attrs = '';

        if (!empty($args['hx-get'])) {
            $separator = strpos($args['hx-get'], '?') !== false ? '&' : '?';
            $htmx_attrs .= ' hx-get="' . esc_attr($args['hx-get'] . $separator . 'page=' . $page) . '"';
        }

        if (!empty($args['hx-target'])) {
            $htmx_attrs .= ' hx-target="' . esc_attr($args['hx-target']) . '"';
        }

        if (!empty($args['hx-include'])) {
            $htmx_attrs .= ' hx-include="' . esc_attr($args['hx-include']) . '"';
        }

        return '<a href="' . esc_url($url) . '"' . $htmx_attrs . '>' . $label . '</a>';
    }





    
}
