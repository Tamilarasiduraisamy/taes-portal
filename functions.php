<?php

/**
 * Savior-Pro Theme functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package Savior-Pro
 * @since 1.0.0
 */

/**
 * Define Constants
 */
define('CHILD_THEME_SAVIOR_PRO_VERSION', '1.0.0');

/**
 * Enqueue styles
 */
function child_enqueue_styles()
{

    wp_enqueue_style('savior-pro-theme-css', get_stylesheet_directory_uri() . '/style.css', ['astra-theme-css'], CHILD_THEME_SAVIOR_PRO_VERSION, 'all');

    wp_enqueue_style('savior-pro-styles', get_stylesheet_directory_uri() . '/assets/css/savior-pro-styles.css', [], time(), 'all');

    wp_enqueue_style('savior-pro-responsive-styles', get_stylesheet_directory_uri() . '/assets/css/savior-pro-responsive-styles.css', [], time(), 'all');

    wp_enqueue_script('savior-pro-htmx', get_stylesheet_directory_uri() . '/assets/js/htmx.min.js', [], '2.0.2', true);

    if (is_page(424)) {
        wp_enqueue_script('jszip', get_stylesheet_directory_uri() . '/assets/js/jszip.min.js', [], '3.0.1', true);
    }

    wp_enqueue_style('dropzone-css', get_stylesheet_directory_uri() . '/assets/css/dropzone.css', [], '6.0.0', 'all');

    wp_enqueue_script('dropzone-js', get_stylesheet_directory_uri() . '/assets/js/dropzone-min.js', [], '6.0.0', false);

    $exclude_page_ids = [85, 250, 308, 20, 593, 434, 87, 432, 428];
    if (is_user_logged_in() && !is_page($exclude_page_ids)) {
        wp_enqueue_style('datatables-css', get_stylesheet_directory_uri() . '/assets/css/datatables.min.css', [], '2.1.4', 'all');
        wp_enqueue_style('jquery.modal', get_stylesheet_directory_uri() . '/assets/css/jquery.modal.min.css', [], '0.9.1', 'all');
        wp_enqueue_script('datatables-js', get_stylesheet_directory_uri() . '/assets/js/datatables.min.js', [], '2.1.4', true);
        wp_enqueue_script('jquery.modal', get_stylesheet_directory_uri() . '/assets/js/jquery.modal.min.js', [], '2.1.4', true);
    }

    // Support Message Page
    // if (is_page(430)) {
    //     // include magnificpopup
    //     wp_enqueue_script('magnific-popup', get_stylesheet_directory_uri() . '/assets/js/jquery.magnific-popup.min.js', array('jquery'), '1.2.0', false);
    //     wp_enqueue_style('magnific-popup-css', get_stylesheet_directory_uri() . '/assets/css/magnific-popup.css', null, '1.2.0', 'all');
    // }

    wp_enqueue_script('savior-pro-scripts', get_stylesheet_directory_uri() . '/assets/js/savior-pro-scripts.js', ['jquery'], time(), true);
    wp_localize_script('savior-pro-scripts', 'saviorPro', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('taes_nonce'),
    ]);
}

add_action('wp_enqueue_scripts', 'child_enqueue_styles', 15);

// Admin Assets
/**
 * @param $hook
 */
function admin_enqueue_scripts($hook)
{
    global $post;

    // Check if we're on a specific post type or viewing a single post
    if (($hook == 'post.php' || $hook == 'post-new.php') && isset($post) && ($post->post_type == 'taes_support') || isset($post) && $post->post_type == 'taes_support') {
        wp_enqueue_script('magnific-popup', get_stylesheet_directory_uri() . '/assets/js/jquery.magnific-popup.min.js', ['jquery'], '1.2.0', true);
        wp_enqueue_style('magnific-popup-css', get_stylesheet_directory_uri() . '/assets/css/magnific-popup.css', null, '1.2.0', 'all');

        wp_enqueue_style('admin-style', get_stylesheet_directory_uri() . '/assets/css/admin-style.css', null, time(), 'all');
        wp_enqueue_script('savior-pro-htmx', get_stylesheet_directory_uri() . '/assets/js/htmx.min.js', [], '2.0.2', true);
    }
}

add_action('admin_enqueue_scripts', 'admin_enqueue_scripts');

// Function to create the custom logout URL with a nonce
/**
 * @param $items
 * @param $args
 * @return mixed
 */
function replace_custom_logout_url_in_menu($items, $args)
{
    // Check if the user is logged in
    if (is_user_logged_in()) {
        // Generate the logout URL with a redirect to the custom page and skip confirmation
        $logout_url = wp_logout_url(home_url('/logout'));
        $logout_url = wp_nonce_url($logout_url, 'log-out');

        // Replace the placeholder with the actual logout URL
        $items = str_replace('#custom-logout-url', esc_url($logout_url), $items);
    }
    return $items;
}

add_filter('wp_nav_menu_items', 'replace_custom_logout_url_in_menu', 10, 2);

// function generate_custom_logout_url()
// {
//     // Check if the user is logged in
//     if (is_user_logged_in()) {
//         // Generate the logout URL with a redirect to the custom page and skip confirmation
//         $logout_url = wp_logout_url(home_url('/logout'));
//         $logout_url = wp_nonce_url($logout_url, 'log-out');

//         // Return the escaped logout URL
//         return esc_url($logout_url);
//     } else {
//         // If not logged in, return the home URL
//         return esc_url(home_url());
//     }
// }


/**
 * Generate a unified logout URL that works across both frontends.
 */
function generate_custom_logout_url() {
    if (is_user_logged_in()) {

        // Current site domain
        $current_domain = (is_ssl() ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'];

        // Backend site (where WordPress authentication actually happens)
        $backend_site = 'https://taesportalprod.wpenginepowered.com';

        // Redirect user back to the current domain's /logout page
        $redirect_after_logout = home_url('/logout');

        // Build logout URL (handled via backend)
        $logout_url = add_query_arg(
            [
                'action'   => 'custom_logout',
                'redirect' => rawurlencode($redirect_after_logout),
            ],
            $backend_site
        );

        return esc_url($logout_url);
    }

    return esc_url(home_url());
}

/**
 * Handle the actual logout action from backend.
 */
add_action('init', function () {
    if (isset($_GET['action']) && $_GET['action'] === 'custom_logout') {
        if (is_user_logged_in()) {
            wp_logout();
        }

        $redirect = !empty($_GET['redirect'])
            ? esc_url_raw(urldecode($_GET['redirect']))
            : home_url('/logout');

        wp_safe_redirect($redirect);
        exit;
    }
});

/**
 * 🔄 Automatically replace default WordPress logout URLs in menus
 *    with our custom cross-domain logout URL.
 */
add_filter('wp_nav_menu_items', function ($items) {
    if (is_user_logged_in()) {
        $custom_logout_url = generate_custom_logout_url();

        // Replace any existing logout links (standard or Elementor)
        $items = preg_replace(
            '/href=[\'"]([^\'"]*action=logout[^\'"]*)[\'"]/',
            'href="' . esc_url($custom_logout_url) . '"',
            $items
        );
    }

    return $items;
});



/**
 * Generate logout URL that works across multiple domains
 * and redirects to /logout on the current site.
 */
// function generate_custom_logout_url() {
//     if (is_user_logged_in()) {

//         // Detect which frontend the user is on
//         $current_domain = (is_ssl() ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'];

//         // The backend domain where WP runs (used for actual logout)
//         $backend_site = 'https://taesportalprod.wpenginepowered.com';

//         // Build logout URL on backend, and redirect to home_url('/logout') on current domain
//         $redirect_after_logout = home_url('/logout');
//         $logout_url = add_query_arg(
//             [
//                 'action'   => 'custom_logout',
//                 'redirect' => rawurlencode($redirect_after_logout),
//             ],
//             $backend_site
//         );

//         return esc_url($logout_url);
//     }

//     return esc_url(home_url());
// }

// /**
//  * Handle the logout action (runs on backend domain only)
//  */
// add_action('init', function () {
//     if (isset($_GET['action']) && $_GET['action'] === 'custom_logout') {
//         if (is_user_logged_in()) {
//             wp_logout();
//         }

//         // Redirect to /logout on the user's current site
//         $redirect = !empty($_GET['redirect'])
//             ? esc_url_raw(urldecode($_GET['redirect']))
//             : home_url('/logout');

//         wp_safe_redirect($redirect);
//         exit;
//     }
// });

/**
 * Shortcode for logout link
 */
// add_shortcode('custom_logout_url', function () {
//     return generate_custom_logout_url();
// });






// Create a shortcode to output the logout URL
function custom_logout_url_shortcode()
{
    return generate_custom_logout_url();
}

add_shortcode('custom_logout_url', 'custom_logout_url_shortcode');

/* logout Code End */


// Include Functionality Files
require_once get_stylesheet_directory() . '/inc/class-utils.php';
require_once get_stylesheet_directory() . '/inc/notifications.php';
require_once get_stylesheet_directory() . '/inc/dashboard.php';
require_once get_stylesheet_directory() . '/inc/units.php';
require_once get_stylesheet_directory() . '/inc/tug-presentations-db.php';
require_once get_stylesheet_directory() . '/inc/taes-popup.php';
require_once get_stylesheet_directory() . '/inc/supports.php';
require_once get_stylesheet_directory() . '/inc/profile.php';

// Admin Codes

if (is_admin()) {
    require_once get_stylesheet_directory() . '/inc/admin-support.php';
}

require_once get_stylesheet_directory() . '/inc/emails/taes-emails.php';
require_once get_stylesheet_directory() . '/test.php';
// require_once get_stylesheet_directory() . '/presentation-importer.php';

require_once get_stylesheet_directory() . '/imports/import_oem.php';
/**
 * Hide Metaboxes For All Post Types
 */
function hide_publish_metabox_for_support_ticket()
{
    $post_type = get_post_type();
    remove_meta_box('submitdiv', 'taes_support', 'side');
}

add_action('do_meta_boxes', 'hide_publish_metabox_for_support_ticket');

function file_upload_test()
{
    ob_start();
    echo do_shortcode('[notifications]');

    return ob_get_clean();
}

add_shortcode('test', 'file_upload_test');

// function taes_redirect_user_status()
// {
// //     $allowed_pages     = [20, 250, 85, 308, 593, 434, 87,60211];
// //     $is_user_logged_in = is_user_logged_in();
// //     $pasword_page = [60211];

// //     // Redirect non-logged-in users if they are not on the allowed pages
// //     if (!$is_user_logged_in && !is_page($allowed_pages)) {
// //         wp_safe_redirect(home_url('/'));
// //         exit;
// //     }
// // if (!$is_user_logged_in && !is_page($allowed_pages) && is_page( $pasword_page)) {
// //         wp_safe_redirect(home_url('/create-password'));
// //         exit;
// //     }
// //     // Redirect logged-in users away from the login page (ID 20) to the dashboard
// //     if ($is_user_logged_in && is_page(20)) {
// //         wp_safe_redirect(home_url('/dashboard'));
// //         exit;
// //     }


//  $allowed_pages = [20, 250, 85, 308, 593, 434, 87, 60211];
//     $is_user_logged_in = is_user_logged_in();

//     // Redirect non-logged-in users if not in allowed list
//     if (!$is_user_logged_in && !is_page($allowed_pages)) {
//         wp_safe_redirect(home_url('/'));
//         exit;
//     }

//     // Redirect logged-in users away from the login page (ID 20) to dashboard
//     if ($is_user_logged_in && is_page(20)) {
//         wp_safe_redirect(home_url('/dashboard'));
//         exit;
//     }
// }

// add_action('template_redirect', 'taes_redirect_user_status');



// function taes_redirect_user_status() {
//     // ✅ Skip redirects in admin, AJAX, cron, and Elementor editor
//     if (is_admin() || wp_doing_ajax() || wp_doing_cron() || isset($_GET['elementor-preview'])) {
//         return;
//     }

//     $allowed_pages = [20, 250, 85, 308, 593, 434, 87, 60211];
//     $is_user_logged_in = is_user_logged_in();

//     // Redirect non-logged-in users if not in allowed list
//     if (!$is_user_logged_in && !is_page($allowed_pages)) {
//         wp_safe_redirect(home_url('/'));
//         exit;
//     }

//     // Redirect logged-in users away from the login page (ID 20) to dashboard
//     if ($is_user_logged_in && is_page(20)) {
//         wp_safe_redirect(home_url('/dashboard'));
//         exit;
//     }
// }
// add_action('template_redirect', 'taes_redirect_user_status');





function taes_redirect_user_status() {
    // ✅ Skip redirects in admin, Elementor editor, AJAX, or cron
    if (
        is_admin() || 
        (defined('DOING_AJAX') && DOING_AJAX) || 
        wp_doing_cron() || 
        isset($_GET['elementor-preview']) || 
        isset($_GET['action']) && $_GET['action'] === 'elementor'
    ) {
        return;
    }

    $allowed_pages = [20, 250, 85, 308, 593, 434, 87, 60211];
    $is_user_logged_in = is_user_logged_in();

    // Redirect non-logged-in users if not in allowed list
    if (!$is_user_logged_in && !is_page($allowed_pages)) {
        wp_safe_redirect(home_url('/'));
        exit;
    }

    // Redirect logged-in users away from the login page (ID 20) to dashboard
    if ($is_user_logged_in && is_page(20)) {
        wp_safe_redirect(home_url('/dashboard'));
        exit;
    }
}
add_action('template_redirect', 'taes_redirect_user_status');




// Include technical bulletins handling class
require_once get_stylesheet_directory() . '/inc/technical-bulletins.php';


function remove_all_metaboxes_except_publish_and_acf($post_type, $post)
{
	 echo '<style>
 div#astra_settings_meta_box
 {
    display: none!important;
}

    
    </style>';
	
    

}
add_action('do_meta_boxes', 'remove_all_metaboxes_except_publish_and_acf', 100, 2);

add_filter('acf/fields/user/result', 'custom_acf_user_field_display_full_name', 10, 4);
function custom_acf_user_field_display_full_name($text, $user, $field, $post_id)
{
    $first_name = trim(get_user_meta($user->ID, 'first_name', true));
    $last_name = trim(get_user_meta($user->ID, 'last_name', true));
    if ($first_name || $last_name) {
        return trim($first_name . ' ' . $last_name);
    }
    return $user->display_name;
}
  

// add admin inline style
function custom_admin_styles()
{
    echo '<style>
       li.select2-selection__choice.ui-sortable-handle {
        display: block;
        width: 100%;
        box-sizing: border-box;
        padding: 10px !important;
        padding-right: 10px !important;
    }

    .select2-container.-acf  ul.select2-selection__rendered.ui-sortable {
        padding: 15px !important;
        padding-right: 15px !important;
        max-height: 450px;
        overflow-y: auto;
    }
    </style>';
}
add_action('admin_head', 'custom_admin_styles');
/*insert function done on june 16*/
     add_action('acf/save_post', 'my_acf_save_post');
 function my_acf_save_post( $post_id ) {
         $my_acf_field_value = get_field('unit_name', $post_id);
        //  print_r($allowed_post_typesmy_acf_field_value);
         if ($my_acf_field_value) {
             $post_title = $my_acf_field_value; // Or manipulate the value as needed
           $update_function =   wp_update_post(array(
                 'ID' => $post_id,
                 'post_title' => $post_title,
             ));
                $categories = get_field('categories', $post_id);
         $document_upload = get_field('document_upload', $post_id);

       
         }
     }

//    june 19 to check the file to be upload 
add_filter('acf/validate_value/type=file', 'validate_acf_file_upload', 10, 4);

function validate_acf_file_upload($valid, $value, $field, $input) {
    // Skip validation if no file is uploaded or if already invalid
    if (!$value || !$valid) {
        return $valid;
    }
    
    // Define allowed file types
    $allowed_types = array(
        'pdf'  => 'application/pdf',
        'doc'  => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'txt'  => 'text/plain'
    );
    if ($field['key'] === 'field_67a4a2d3018e9') {
        $allowed_types['xls']  = 'application/vnd.ms-excel';
        $allowed_types['xlsx'] = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
    }

    
    // Get file information
    $file_id = intval($value);
    $file_path = get_attached_file($file_id);
    $file_type = wp_check_filetype($file_path);
    $file_mime = get_post_mime_type($file_id);
    
    // Check if file type is allowed
    if ($field['key'] != 'field_688aeffd923fa') {

    if (!in_array($file_type['ext'], array_keys($allowed_types)) || 
    
        !in_array($file_mime, array_values($allowed_types))) {
        
        $valid = 'Only PDF, DOC, DOCX, and TXT files are allowed. Please upload a valid document.';
    }
}
    
    return $valid;
}

// Client-side validation with JavaScript
add_action('acf/input/admin_footer', 'acf_file_validation_script');

function acf_file_validation_script() {
    ?>
    <script type="text/javascript">
    (function($) {
        
        // Function to validate file extension
        function validateFileExtension(filename) {
            const allowedExtensions = ['pdf', 'doc', 'docx', 'txt'];
            const fileExtension = filename.split('.').pop().toLowerCase();
            return allowedExtensions.includes(fileExtension);
        }
        
        // Handle file input change
        $(document).on('change', 'input[type="file"][data-name]', function() {
            const file = this.files[0];
            
            if (file) {
                const filename = file.name;
                
                if (!validateFileExtension(filename)) {
                    // Show alert
                    alert('PDF, DOC, DOCX, and TXT files only accepted. Please select a valid document.');
                    
                    // Clear the file input
                    $(this).val('');
                    
                    // Remove any preview or uploaded file display
                    const $wrapper = $(this).closest('.acf-file-uploader');
                    $wrapper.removeClass('has-value');
                    $wrapper.find('.file-info').remove();
                    $wrapper.find('.acf-hidden input').val('');
                    
                    return false;
                }
            }
        });
        
        // Handle drag and drop validation
        $(document).on('drop', '.acf-file-uploader', function(e) {
            const files = e.originalEvent.dataTransfer.files;
            
            if (files.length > 0) {
                const file = files[0];
                const filename = file.name;
                
                if (!validateFileExtension(filename)) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    alert('PDF, DOC, DOCX, and TXT files only accepted. Please select a valid document.');
                    return false;
                }
            }
        });
        
    })(jQuery);
    </script>
    <?php
}


// Modify ACF field settings to show allowed file types
add_filter('acf/prepare_field/type=file', 'acf_file_field_instructions');

function acf_file_field_instructions($field) {
    // if (empty($field['instructions'])) {
    //     $field['instructions'] = 'Only PDF, DOC, DOCX, and TXT files are allowed.';
    // } else {
    //     $field['instructions'] .= ' Only PDF, DOC, DOCX, and TXT files are allowed.';
    // }
    if ($field['key'] != 'field_688aeffd923fa') {
   
        $default_instructions = 'Only PDF, DOC, DOCX, and TXT files are allowed.';
    }

if ($field['key'] === 'field_67a4a2d3018e9') {
        $default_instructions = 'Only PDF, DOC, DOCX, XLSX, XLS and TXT files are allowed.';
    }
    else {}
// $default_instructions = 'Only PDF, DOC, DOCX, XLSX, XLS and TXT files are allowed.';
    // Append or set instructions
    if (empty($field['instructions'])) {
        $field['instructions'] = $default_instructions;
    } else {
        $field['instructions'] .= ' ' . $default_instructions;
    }


    
    return $field;
}

add_action('admin_enqueue_scripts', 'disable_wp_beforeunload_warning');

function disable_wp_beforeunload_warning() {
    // Only on post edit screens
    $screen = get_current_screen();
    if ($screen && in_array($screen->base, ['post','custom_post_type'])) {
        // You can add your specific post type(s) if needed
        wp_add_inline_script('jquery', '
            window.onbeforeunload = null;
            window.addEventListener("beforeunload", function(e) {
                e.stopImmediatePropagation();
            }, true);
        ');
    }
}
// ticket status update read
add_action('wp_ajax_update_support_status', 'update_support_status_callback');

function update_support_status_callback() {
    global $wpdb;
    // print_R($_POST);
    if (!isset($_POST['ticket_id']) || !is_numeric($_POST['ticket_id'])) {
        echo 'invalid_id';
        wp_die();
    }

    $support_id = intval($_POST['ticket_id']);
// print_r($support_id);

    $table = $wpdb->prefix . 'support_messages';

    $result = $wpdb->update(
        $table,
        ['is_read' => 1],
        ['ticket_id' => $support_id],
        ['%d'],
        ['%d']
    );
    if ($result !== false) {
        //echo 'success';
    } else {
       // echo 'error';
    }

    wp_die(); // Stop execution after AJAX
}


// acf sucess alert message
add_action('acf/input/admin_footer', 'my_acf_admin_footer');

function my_acf_admin_footer() {
    global $post;
    $post_type = get_post_type($post);

    // Apply only to these post types
    $valid_post_types = ['oemmanual', 'outage-report', 'technical-bulletin'];
    if (!in_array($post_type, $valid_post_types)) {
        return;
    }

    ?>
    <script type="text/javascript">
    (function($) {
        var alertShown = false;

        $(document).on('submit', '#post', function(e) {
            var postTitle = $('input[name="post_title"]').val().trim();

            // Correct way to get file ID from hidden input
            var fileId = $('[data-name="file_url"] input[type="hidden"][name^="acf["]').val();

            if (!postTitle) {
                alert('Please enter a title.');
                enablePublishButton();
                e.preventDefault();
                return false;
            }

            if (!fileId || fileId.length === 0) {
                alert('Please select or upload a file.');
                enablePublishButton();
                e.preventDefault();
                return false;
            }

            if (!alertShown) {
                alert('Action completed successfully!');
                alertShown = true;
            }
        });

        function enablePublishButton() {
            $('#publish').prop('disabled', false).removeClass('disabled');
        }

        $(document).on('ready', function() {
            alertShown = false;
        });

    })(jQuery);
    </script>
    <?php
}

// unit sections validation
add_action('acf/input/admin_footer', 'acf_validate_unit_field_script');

function acf_validate_unit_field_script() {
    ?>
    <script type="text/javascript">
    (function($) {
        $(document).ready(function() {
            var $form = $('#post');
            var $unitField = $('#acf-field_6842affe5cc1e');
            var successShown = false;

            $form.on('submit', function(e) {
                var unitVal = $unitField.val().trim();

                // Block submission if empty
                if (unitVal === '') {
                    e.preventDefault();
                    alert('Unit field is required.');
                    $('#publish').prop('disabled', false).removeClass('disabled');
                    return false;
                }

                // Show success message only once
                if (!successShown) {
                    alert('Unit saved successfully!');
                    successShown = true;
                }
            });
        });
    })(jQuery);
    </script>
    <?php
}
// end unit section validation






add_action('init', 'handle_inactivity_logout');
function handle_inactivity_logout() {
    if (!is_user_logged_in()) {
        return;
    }

    // Start session safely
    if (!session_id()) {
        session_start();
    }

    $logout_time = 30 * 60; // 30 minutes

    // Don't run this check on login page to avoid redirect loop
    if (is_page('logged-out-for-inactivity') || in_array($GLOBALS['pagenow'], ['wp-login.php'])) {
        return;
    }

    $current_time = time();
    
    if (isset($_SESSION['last_activity']) && ($current_time - $_SESSION['last_activity']) > $logout_time) {
        wp_logout();
        wp_redirect(home_url('/logged-out-for-inactivity/'));
        exit;
    }

    // Update activity time
    $_SESSION['last_activity'] = $current_time;
}
add_action('wp_login', 'reset_last_activity_on_login', 10, 2);
function reset_last_activity_on_login($user_login, $user) {
    if (!session_id()) {
        session_start();
    }

    $_SESSION['last_activity'] = time();
}
add_action('wp_footer', 'auto_logout_timer_script');
add_action('admin_footer', 'auto_logout_timer_script');
function auto_logout_timer_script() {
    if (!is_user_logged_in()) return;
    ?>
    <script>
    (function() {
        const timeout = 30 * 60 * 1000; // 30 minutes
        const logoutURL = '<?php echo esc_url(home_url('/logged-out-for-inactivity/')); ?>';

        let logoutTimer = setTimeout(() => {
            window.location.href = logoutURL;
        }, timeout);

        ['click', 'mousemove', 'keydown', 'scroll'].forEach(event => {
            document.addEventListener(event, () => {
                clearTimeout(logoutTimer);
                logoutTimer = setTimeout(() => {
                    window.location.href = logoutURL;
                }, timeout);
            });
        });
    })();
    </script>
    <?php
}

// to remove media libray while uploading the file
add_action('admin_footer', 'hide_media_library_tab_js');
add_action('admin_head', function () {
    ?>
    <style>
    /* Hide media library thumbnails */
    .media-frame.mode-grid .attachments-browser .attachments {
        display: none !important;
    }

    
    </style>
    <?php
});
add_action('acf/input/admin_footer', 'hide_media_library_tab_js');

function hide_media_library_tab_js() {
    ?>
    <script>
        jQuery(document).ready(function ($) {
            // Function to remove the Media Library tab if it exists
            function removeMediaTab() {
                $('#menu-item-browse').remove();
            }

            // Initial run in case it's already present
            removeMediaTab();

            // Set up a MutationObserver to watch for the media modal being added
            const observer = new MutationObserver(function (mutationsList) {
                for (const mutation of mutationsList) {
                    if (mutation.type === 'childList') {
                        // Run every time something is added to DOM
                        removeMediaTab();
                    }
                }
            });

            // Observe the body or specific media-modal container
            observer.observe(document.body, {
                childList: true,
                subtree: true
            });
        });
    </script>
    <?php
}


// changing the unit name instead of unit code like technical, o&m, outage reports section 

add_filter('acf/fields/post_object/query/name=unit_ids', 'filter_post_object_unit_ids', 10, 3);

function filter_post_object_unit_ids($args, $field, $post_id) {
    $args['meta_query'] = [
        [
            'key' => 'unit_code',
            'value' => '',
            'compare' => '!=',
        ],
        [
            'key' => 'unit_code',
            'value' => '-',
            'compare' => '!=',
        ]
    ];

    return $args;
}

add_filter('acf/fields/post_object/result/name=unit_ids', 'show_unit_code_in_dropdown', 10, 4);
function show_unit_code_in_dropdown($title, $post, $field, $post_id) {
    $unit_code = get_field('unit_code', $post->ID);
    return $unit_code ?: $title;
}
add_filter('acf/fields/post_object/result/name=unit_code', 'show_unit_code_in_dropdown_ticket', 10, 4);
function show_unit_code_in_dropdown_ticket($title, $post, $field, $post_id) {
    $unit_code = get_field('unit_code', $post->ID);
    
    // Remove spaces and dashes
    if ($unit_code) {
        $unit_code = str_replace(['  ', '-'], '', $unit_code);
        return $unit_code;
    }

    return $title;
}

// 
function add_trash_confirmation_script() {
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function () {

        // Store the current list page when on list pages (admin.php?page=...)
        const urlParams = new URLSearchParams(window.location.search);
        const pageParam = urlParams.get('page');
        if (pageParam && window.location.pathname.indexOf('admin.php') !== -1) {
            // store list page URL in sessionStorage
            sessionStorage.setItem('parent_list_page', window.location.href);
        }

        const deleteButton = document.querySelector('.submitdelete');
        if (!deleteButton) return;

        deleteButton.addEventListener('click', function(e) {
            const confirmed = confirm('Are you sure you want to move this item to the Trash?');
            if (!confirmed) {
                e.preventDefault();
                return;
            }

            // Get the stored parent page URL
            let listPageUrl = sessionStorage.getItem('parent_list_page');

            if (!listPageUrl) {
                // fallback to admin dashboard just in case
                listPageUrl = '<?php echo admin_url("admin.php"); ?>';
            }

            // Set redirect and reload flags
            sessionStorage.setItem('redirect_after_trash', listPageUrl);
            sessionStorage.setItem('reload_after_redirect', 'true');

            // After deletion, redirect full window to list page
            setTimeout(function() {
                const targetUrl = sessionStorage.getItem('redirect_after_trash');
                window.top.location.href = targetUrl; 
            }, 1000);
        });

        // Reload the list page after redirect
        if (sessionStorage.getItem('reload_after_redirect') === 'true') {
            sessionStorage.removeItem('reload_after_redirect');
            setTimeout(function() {
                window.top.location.reload(true);
            }, 200);
        }

    });
    </script>
    <?php
}
add_action('admin_footer', 'add_trash_confirmation_script');



// end move to trash popup
add_action('wp_ajax_get_support_member', 'get_support_member_callback');
add_action('wp_ajax_nopriv_get_support_member', 'get_support_member_callback');
function get_support_member_callback() {
    // Check AJAX request
    if (!isset($_POST['unit_id'])) {
        wp_send_json_error('Missing unit ID');
    }

    $unit_id = intval($_POST['unit_id']);
    $support_ids = get_post_meta($unit_id, 'technical_support_engineer', true);

    $response = [];

    // If support IDs are stored as array
    if (is_array($support_ids)) {
        foreach ($support_ids as $uid) {
            $user = get_userdata($uid);
            if ($user) {
                $response[] = [
                    'id'   => $user->ID,
                    'name' => $user->display_name
                ];
            }
        }
    }
    // If support ID is a single value
    elseif (!empty($support_ids)) {
        $user = get_userdata($support_ids);
        if ($user) {
            $response[] = [
                'id'   => $user->ID,
                'name' => $user->display_name
            ];
        }
    }

    // Send JSON response
    if (!empty($response)) {
        wp_send_json_success($response);
    } else {
        wp_send_json_success([]);
    }
}

// trash popup
 
// file share hide and readonly

function make_acf_field_readonly($field) {
    if (is_admin() && (isset($_GET['action']) && $_GET['action'] === 'edit')) {
        $field['disabled'] = 1;
        $field['readonly'] = 1;
        
        $field['wrapper']['class'] = isset($field['wrapper']['class']) ? $field['wrapper']['class'] . ' readonly-select2' : 'readonly-select2';


    } else {
        return false; // This completely removes the field from display
    }
    
    return $field;
}

//  specific field by name
add_filter('acf/prepare_field/name=file_share', 'make_acf_field_readonly');


function custom_increase_upload_size() {
    @ini_set( 'upload_max_size' , '100M' );
    @ini_set( 'post_max_size', '100M');
    @ini_set( 'max_execution_time', '300' );
}
add_action( 'init', 'custom_increase_upload_size' );





/**
 * Testing
 */
add_shortcode('test_taes_units', function() {
    global $wpdb;   
    echo "<pre>";
    // print_r(get_post_meta( 57139 ));
    //"SELECT ID, post_title FROM {$wpdb->prefix}posts where post_type = 'technical-bulletin'"
    $results = $wpdb->get_results("SELECT * FROM temp_sheet_data_1 where status=0");
    foreach ($results as $result) {
        $technical_bulletin_title = $result->technical_bulletin_title;

        // Find the bulletin post
        $post_bulletin_title = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT ID, post_title FROM {$wpdb->prefix}posts WHERE post_type = %s AND post_title = %s",
                'technical-bulletin',
                $technical_bulletin_title
            )
        );

        if ($post_bulletin_title) {
            echo "<p style='color:green'>Post Bulletin Title: {$post_bulletin_title->post_title}</p>";

            // Assume $result->taes_units_string is a comma-separated list of titles
            if (!empty($result->taes_units_string)) {
                $titles = array_map('trim', explode(',', $result->taes_units_string));
                $normalized_titles = array_map(function($t) {
                    $t = trim($t, " '\""); // REMOVE quotes!
                    return str_replace('–', '-', $t);
                }, $titles);

                // Create placeholders for each title in the IN clause
                $placeholders = implode(',', array_fill(0, count($normalized_titles), '%s'));
                // print_r($titles);

                // Prepare the SQL
                $sql = "
                    SELECT ID, post_title
                    FROM {$wpdb->prefix}posts
                    WHERE post_title IN ($placeholders)
                    AND post_type = %s
                ";

                // Add post_type to the end of $titles for prepare
                $query = $wpdb->prepare($sql, ...array_merge($normalized_titles, ['taes_units']));
                print_r($query);
                // Get results
                $posts = $wpdb->get_results($query);

                
                if ($posts) {
                    $post_ids = wp_list_pluck($posts, 'ID');
                    foreach ($posts as $post) {
                        echo "Found post ID {$post->ID} for title '{$post->post_title}'<br>";
                    }
                    update_field('unit_ids', $post_ids, $post_bulletin_title->ID);
                    // print_r($post_ids);
                    $wpdb->update(
                        'temp_sheet_data',
                        ['status' => 1],                     // Set status to 1
                        ['row_id' => $result->row_id],               // Where id = this id (change 'id' key if your PK is different)
                        ['%d'],                              // Value format
                        ['%d']                               // Where format
                    );
                } else {
                    echo "No TAES Unit posts found for: {$result->taes_units_string}<br>";
                    $wpdb->update(
                        'temp_sheet_data',
                        ['status' => 0],                     // Set status to 0
                        ['row_id' => $result->row_id],               // Where id = this id (change 'id' key if your PK is different)
                        ['%d'],                              // Value format
                        ['%d']                               // Where format
                    );
                }
            } else {
                echo "No TAES Unit titles found in this row.<br>";
                $wpdb->update(
                    'temp_sheet_data',
                    ['status' => 0],                     // Set status to 0
                    ['row_id' => $result->row_id],               // Where id = this id (change 'id' key if your PK is different)
                    ['%d'],                              // Value format
                    ['%d']                               // Where format
                );
            }
        } else {
            $wpdb->update(
                'temp_sheet_data',
                ['status' => 0],                     // Set status to 0
                ['row_id' => $result->row_id],               // Where id = this id (change 'id' key if your PK is different)
                ['%d'],                              // Value format
                ['%d']                               // Where format
            );
            echo "<p style='color:red'>No post found with title: {$technical_bulletin_title}</p>";
        }
    }

    // print_r(get_user_meta(33, 'assigned_units', true));

    

    // $results = $wpdb->get_results("SELECT * FROM wp_user_units");//20, 481

    // foreach ($results as $result) {
        // $user_id = $result->user_id;
        // $site_ids = explode(',', $result->site_ids);

        //  update_field('assigned_units', $site_ids, "user_{$user_id}");
        //  $existing_managers = get_field('assigned_units', "user_{$user_id}");
        //  print_r($existing_managers);
        //  echo "User ID: $user_id\n";

        // foreach ($site_ids as $post_id) {
        //     $post_id = trim($post_id);
        //     $existing_managers = get_field('account_manager', $post_id);

        //     if (is_array($existing_managers) && !empty($existing_managers)) {
        //         // Normalize to IDs
        //         $existing_ids = array_map(function ($manager) {
        //             return is_object($manager) ? $manager->ID : $manager;
        //         }, $existing_managers);

        //         $updated_managers = array_filter($existing_ids, function ($id) use ($user_id) {
        //             return $id != $user_id;
        //         });

        //         update_field('account_manager', $updated_managers, $post_id);
        //         echo "Updated post ID: $post_id\n";
        //         echo "Remaining managers: " . implode(', ', $updated_managers) . "\n";
        //     } else {
        //         echo "No managers found for post ID: $post_id\n";
        //         // Optional: Clear or skip
        //         update_field('account_manager', [$user_id], $post_id);
        //     }
        // }
    // }

    
    echo "</pre>";
});


// new function
add_action('wp_ajax_auto_populate_support', 'auto_populate_support_users');
add_action('wp_ajax_nopriv_auto_populate_support', 'auto_populate_support_users');

function auto_populate_support_users() {
    // Debug: Log all POST data
    error_log('POST data: ' . print_r($_POST, true));
    
    // Get single unit ID from AJAX request
    $unit_id = isset($_POST['unit_id']) ? intval($_POST['unit_id']) : 0;
    
    // Additional debug
    error_log('Received unit_id: ' . $unit_id);
    
    if (empty($unit_id)) {
        wp_send_json_error('No unit ID provided. POST data: ' . print_r($_POST, true));
    }
    
    $support_users = [];
    $debug_info = [];
    
    // Get support members for the selected unit
    $support_ids = get_post_meta($unit_id, 'technical_support_engineer', true);
    
    $debug_info[] = "Unit $unit_id: Support IDs = " . print_r($support_ids, true);
    
    if (is_array($support_ids)) {
        $support_users = $support_ids;
    } elseif (!empty($support_ids)) {
        $support_users[] = $support_ids;
    }
    
    // Remove duplicates and get user details
    $unique_support_users = array_unique($support_users);
    $support_user_details = [];
    
    foreach ($unique_support_users as $user_id) {
        $user = get_userdata($user_id);
        if ($user) {
            // Get first name and last name
            $first_name = get_user_meta($user_id, 'first_name', true);
            $last_name = get_user_meta($user_id, 'last_name', true);
            
            // Create full name - fallback to display_name if first/last not available
            if (!empty($first_name) || !empty($last_name)) {
                $full_name = trim($first_name . ' ' . $last_name);
            } else {
                $full_name = $user->display_name;
            }
            
            $support_user_details[] = [
                'id' => $user_id,
                'name' => $full_name,
                'display_name' => $user->display_name,
                'email' => $user->user_email
            ];
        }
    }
    
    wp_send_json_success([
        'support_users' => $support_user_details,
        'user_ids' => $unique_support_users,
        'debug_info' => $debug_info,
        'total_found' => count($support_user_details)
    ]);
}

// Enqueue the JavaScript with debugging
function enqueue_auto_support_script() {
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // console.log('Auto-support script loaded');
        
        // Function to find the correct field selector
        function findSupportField() {
            var selectors = [
                '#acf-field_66cf178c5a071',
                '[data-name="support_user"]',
                '[data-key*="support"]',
                'select[name*="support"]',
                'input[name*="support"]'
            ];
            
            for (var i = 0; i < selectors.length; i++) {
                var field = $(selectors[i]);
                if (field.length > 0) {
                    // console.log('Found support field with selector:', selectors[i]);
                    return field;
                }
            }
            console.log('No support field found');
            return null;
        }
        
        // Function to populate support field
        function populateSupportField(field, supportUsers) {
            console.log('Populating field with support users:', supportUsers);
            
            if (field.hasClass('select2-hidden-accessible')) {
                // Select2 field
                console.log('Detected Select2 field');
                
                // Clear current selection
                field.val(null);
                
                // Add options for each user
                supportUsers.forEach(function(user) {
                    var optionExists = field.find('option[value="' + user.id + '"]').length > 0;
                    
                    if (!optionExists) {
                        // Create new option with user name
                        var newOption = new Option(user.name, user.id, false, true);
                        field.append(newOption);
                    } else {
                        // Update existing option text and select it
                        field.find('option[value="' + user.id + '"]').text(user.name).prop('selected', true);
                    }
                });
                
                field.trigger('change');
                
            } else if (field.is('select[multiple]')) {
                // Regular multi-select
                console.log('Detected multi-select field');
                
                // Add options if they don't exist
                supportUsers.forEach(function(user) {
                    if (field.find('option[value="' + user.id + '"]').length === 0) {
                        field.append('<option value="' + user.id + '">' + user.name + '</option>');
                    }
                });
                
                // Select the user IDs
                var userIds = supportUsers.map(function(user) { return user.id; });
                field.val(userIds).trigger('change');
                
            } else if (field.is('select')) {
                // Single select - take first user
                console.log('Detected single select field');
                var firstUser = supportUsers[0];
                
                if (field.find('option[value="' + firstUser.id + '"]').length === 0) {
                    field.append('<option value="' + firstUser.id + '">' + firstUser.name + '</option>');
                }
                
                field.val(firstUser.id).trigger('change');
                
            } else if (field.is('input')) {
                // Input field - show names as comma-separated values
                console.log('Detected input field');
                var names = supportUsers.map(function(user) { return user.name; }).join(', ');
                field.val(names).trigger('change');
                
                // If there's a hidden field for IDs, populate it too
                var hiddenField = field.siblings('input[type="hidden"]');
                if (hiddenField.length > 0) {
                    var userIds = supportUsers.map(function(user) { return user.id; }).join(',');
                    hiddenField.val(userIds);
                }
            }
        }
        
        // Monitor unit code field changes - try multiple approaches
        $(document).on('change', '#acf-field_66cf16b35a06f', function() {
            var unitId = $(this).val();
            handleUnitChange(unitId);
        });
        
      
        
        $(document).on('select2:select', '#acf-field_66cf16b35a06f', function(e) {
            console.log('Unit field changed - Select2 event');
            var unitId = e.params.data.id;
            console.log('Selected unit ID (select2):', unitId);
            handleUnitChange(unitId);
        });
        
        function handleUnitChange(unitId) {
            console.log('handleUnitChange called with:', unitId);
            
            var supportField = findSupportField();
            if (!supportField) {
                console.error('Support field not found!');
                return;
            }
            
            if (!unitId || unitId === '') {
                console.log('No unit selected, clearing support field');
                supportField.val(null).trigger('change');
                return;
            }
            
            // Show loading state
            supportField.prop('disabled', true);
            
            console.log('Sending AJAX request with unit_id:', unitId);
            
            // AJAX call to get support users
            $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                action: 'auto_populate_support',
                unit_id: unitId
            }, function(response) {
                console.log('AJAX Response:', response);
                
                supportField.prop('disabled', false);
                
                if (response.success) {
                    var data = response.data;
                    console.log('Debug info:', data.debug_info);
                    
                    if (data.support_users && data.support_users.length > 0) {
                        console.log('Found support users with names:', data.support_users);
                        populateSupportField(supportField, data.support_users);
                    } else {
                        console.log('No support users found');
                        supportField.val(null).trigger('change');
                    }
                } else {
                    console.error('AJAX Error:', response.data);
                }
            }).fail(function(xhr, status, error) {
                console.error('AJAX Failed:', error);
                supportField.prop('disabled', false);
            });
        }
        
        // Debug: Show all available fields on page load
        console.log('Available ACF fields:', $('[data-name]').map(function() {
            return $(this).data('name');
        }).get());
    });
    </script>
    <?php
}
add_action('admin_footer', 'enqueue_auto_support_script');
add_action('wp_footer', 'enqueue_auto_support_script');





// add_action('acf/save_post', 'my_acf_save_post_categroy', 20);

// function my_acf_save_post_categroy($post_id) {
//     if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
//         return;
//     }

//     $unit_name       = get_field('unit_name', $post_id);
//     $categories      = get_field('categories', $post_id);
//     $document_upload = get_field('document_upload', $post_id); // ACF file array

//     if (!$unit_name || empty($categories[0]) || empty($document_upload['ID'])) {
//         return;
//     }

//     //  update main post title
//     wp_update_post([
//         'ID'         => $post_id,
//         'post_title' => $unit_name,
//     ]);

//     // Map category → post type
//     $post_type_map = [
//         'O&M Manuals'         => 'oemmanual',
//         'Outage Reports'      => 'outage-report',
//         'Technical Bulletins' => 'technical-bulletin',
//         'Unit Part Lists'     => 'unit-parts-list',
//     ];

//     $category_name = $categories[0];
//     if (!isset($post_type_map[$category_name])) {
//         return;
//     }

//     $target_post_type = $post_type_map[$category_name];

//     // Check if a child post already exists
//     $existing_post_id = get_posts([
//         'post_type'      => $target_post_type,
//         'post_parent'    => $post_id,
//         'posts_per_page' => 1,
//         'fields'         => 'ids',
//     ]);

 
//         $new_post_id = wp_insert_post([
//             'post_title'  => $document_upload['title'] ?? 'Untitled',
//             'post_status' => 'publish',
//             'post_type'   => $target_post_type,
//             'post_author' => get_current_user_id(),
//             'post_parent' => $post_id,
//             'guid'        => $document_upload['url'], // Store file URL in guid
//         ], true);

//         if (is_wp_error($new_post_id)) {
//             error_log('Insert failed: ' . $new_post_id->get_error_message());
//             return;
//         }
//     // }

//     // Save unit_ids meta
//     update_post_meta($new_post_id, 'unit_ids', $post_id);

//     // Save the file 
//     update_field('document_upload', $document_upload['ID'], $new_post_id);
//     update_field('file_url', $document_upload['ID'], $new_post_id);
//     update_field('_unit_ids', 'field_67306cb5f7e89', $new_post_id);

//     $attached_file = get_post_meta($document_upload['ID'], '_wp_attached_file', true);
//     if ($attached_file) {
//         update_post_meta($new_post_id, '_wp_attached_file', $attached_file);
//         wp_update_post([
//             'ID'   => $new_post_id,
//             'guid' => $document_upload['url'] 
//         ]);
//     }
//     if (!empty($file_url)) {
//     update_field('file_url', $file_url, $post_id); 
// }
// if (!empty($unit_id)) {
//     update_post_meta($post_id, 'unit_ids', [$unit_id]); 
// }




//  // 🔹 EMAIL NOTIFICATION SECTION
//     // $admin_email = 'tamila@savior.im';
//      $admin_emails = [];
//     $admins = get_users(['role' => 'administrator']);
//     foreach ($admins as $admin) {
//         $admin_emails[] = $admin->user_email;
//     }
//     $file_url    = $document_upload['url'];
//     $file_name   = basename($file_url);
//     $file_path   = get_attached_file($document_upload['ID']);
//     $file_size   = $file_path ? round(filesize($file_path) / 1024, 2) : 'N/A';
//     $upload_date = get_the_date('F j, Y', $new_post_id);
//     $uploaded_by = wp_get_current_user()->display_name ?? 'Unknown';
//     $doc_title   = $document_upload['title'] ?? 'Untitled';

//     $subject = "New {$category_name} added for Unit: {$unit_name}";

//     $message = "
//         <html>
//         <body style='font-family: Arial, sans-serif;'>
//             <p>A New <strong>{$category_name}</strong> has been added to the available documents applicable to <strong>{$unit_name}</strong>.</p>
//             <p><a href='{$file_url}' target='_blank'>{$file_name}</a></p>
//             <p><strong>Document Title:</strong> {$doc_title}</p>
//             <p><strong>Document Size:</strong> {$file_size} kb</p>
//             <p><strong>Upload Date:</strong> {$upload_date}</p>
//             <p><strong>Uploaded By:</strong> {$uploaded_by}</p>
//             <p>If you have trouble accessing or viewing the document, please contact your Toshiba America Energy Systems Account Manager or Technical Support Engineer.</p>
//         </body>
//         </html>
//     ";

//     $headers = [
//         'Content-Type: text/html; charset=UTF-8',
//         'From: TAES Customer Portal <donotreply@toshiba.com>',
//         'Reply-To: Do Not Reply <donotreply@toshiba.com>'
//     ];

//     // wp_mail($admin_email, $subject, $message, $headers);


//     wp_mail($admin_emails, $subject, $message, $headers);



// }







add_action('acf/save_post', 'my_acf_save_post_categroy', 20);

function my_acf_save_post_categroy($post_id) {
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
        return;
    }

    $unit_name       = get_field('unit_name', $post_id);
    $categories      = get_field('categories', $post_id);
    $document_upload = get_field('document_upload', $post_id); // ACF file array

    if (!$unit_name || empty($categories[0]) || empty($document_upload['ID'])) {
        return;
    }

    // 🔹 Update main post title
    wp_update_post([
        'ID'         => $post_id,
        'post_title' => $unit_name,
    ]);

    // 🔹 Map category → post type
    $post_type_map = [
        'O&M Manuals'         => 'oemmanual',
        'Outage Reports'      => 'outage-report',
        'Technical Bulletins' => 'technical-bulletin',
        'Unit Part Lists'     => 'unit-parts-list',
    ];

    $category_name = $categories[0];
    if (!isset($post_type_map[$category_name])) {
        return;
    }

    $target_post_type = $post_type_map[$category_name];

    // 🔹 Create child post
    $new_post_id = wp_insert_post([
        'post_title'  => $document_upload['title'] ?? 'Untitled',
        'post_status' => 'publish',
        'post_type'   => $target_post_type,
        'post_author' => get_current_user_id(),
        'post_parent' => $post_id,
        'guid'        => $document_upload['url'],
    ], true);

    if (is_wp_error($new_post_id)) {
        error_log('Insert failed: ' . $new_post_id->get_error_message());
        return;
    }

    // 🔹 Save meta
    update_post_meta($new_post_id, 'unit_ids', [$post_id]);
    update_field('document_upload', $document_upload['ID'], $new_post_id);
    update_field('file_url', $document_upload['ID'], $new_post_id);
    update_field('_unit_ids', 'field_67306cb5f7e89', $new_post_id);

    $attached_file = get_post_meta($document_upload['ID'], '_wp_attached_file', true);
    if ($attached_file) {
        update_post_meta($new_post_id, '_wp_attached_file', $attached_file);
        wp_update_post([
            'ID'   => $new_post_id,
            'guid' => $document_upload['url'],
        ]);
    }

    // --------------------------------------------------
    // 🔹 EMAIL NOTIFICATION SECTION (Customer + Admin)
    // --------------------------------------------------
    $file_url    = $document_upload['url'];
    $file_name   = basename($file_url);
    $file_path   = get_attached_file($document_upload['ID']);
    $file_size   = $file_path ? round(filesize($file_path) / 1024, 2) : 'N/A';
    $upload_date = get_the_date('F j, Y', $new_post_id);
    $uploaded_by = wp_get_current_user()->display_name ?? 'Unknown';
    $doc_title   = $document_upload['title'] ?? 'Untitled';

    // 📨 Subject
    $subject = "TAES: New {$category_name} added for Unit: {$unit_name}";

    // 🧩 Email Content
    $message = "
        <html><body style='font-family: Arial, sans-serif;'>
        <div style='text-align:center; margin-bottom:20px;'>
                <img src='https://taesportalprod.wpenginepowered.com/wp-content/uploads/2024/08/Toshiba_logo.png'
                     alt='Toshiba Logo' style='max-width:200px; height:auto;' />
            </div>
           <p>A New <strong>{$category_name} Report</strong>  has been added to the available documents applicable to <strong>{$unit_name}</strong>. Please click the link to view <a href='{$file_url}'>{$file_name}</a></p>

            <p><a href='{$file_url}' target='_blank'>{$file_name}</a></p>
            <p><strong>Document Title:</strong> {$doc_title}</p>
            <p><strong>Document Size:</strong> {$file_size} kb</p>
            <p><strong>Upload Date:</strong> {$upload_date}</p>
            <p><strong>Uploaded By:</strong> {$uploaded_by}</p>
            <p>If you have trouble accessing or viewing the document, please contact your Toshiba America Energy Systems Account Manager or Technical Support Engineer.</p>
            <p>Need an account to access the Portal? To request access please click here:<br>
        <a href='https://www.toshiba.com:443/taesportal/login#request-account' target='_blank'>https://www.toshiba.com:443/taesportal/login#request-account</a></p>
    
        </body></html>
    ";

    $headers = [
        'Content-Type: text/html; charset=UTF-8',
        'From: TAES Customer Portal <donotreply@toshiba.com>',
        'Reply-To: Do Not Reply <donotreply@toshiba.com>'
    ];

    // ✅ File attachment
    $attachments = [];
    if ($file_path && file_exists($file_path)) {
        $attachments[] = $file_path;
    }

    // -----------------------------------------------
    // 🧍 Send to Customers (based on assigned units)
    // -----------------------------------------------
    $assigned_customers = [];
    $customers = get_users(['role' => 'customer']);

    foreach ($customers as $customer) {
        $user_id = $customer->ID;
        $user_units = get_user_meta($user_id, 'assigned_units', false);
        $user_units = array_map('intval', (array)$user_units);

        if (in_array(intval($post_id), $user_units)) {
            $assigned_customers[] = $customer->user_email;
        }
    }

    if (!empty($assigned_customers)) {
        foreach ($assigned_customers as $email) {
            wp_mail($email, $subject, $message, $headers, $attachments);
        }
        error_log("Customer emails sent: " . implode(', ', $assigned_customers));
    } else {
        error_log("No assigned customers found for Unit ID: {$post_id}");
    }

    // -----------------------------------------------
    // 👩‍💼 Send to Admin
    // -----------------------------------------------
    // $admin_emails = [
    //     'tamila@savior.im'
    // ];

    // Get all admin emails
    $admin_emails = [];
    $admins = get_users(['role' => 'administrator']);
    foreach ($admins as $admin) {
        $admin_emails[] = $admin->user_email;
    }

    $admin_subject = "Admin Notification: {$category_name} added for {$unit_name}";
    $admin_message = "
        <html><body>
        <div style='text-align:center; margin-bottom:20px;'>
                <img src='https://taesportalprod.wpenginepowered.com/wp-content/uploads/2024/08/Toshiba_logo.png'
                     alt='Toshiba Logo' style='max-width:200px; height:auto;' />
            </div>
            <p>A New <strong>{$category_name} Report</strong>  has been added to the available documents applicable to <strong>{$doc_title}</strong>. Please click the link to view <a href='{$file_url}'>{$file_name}</a></p>

            <p><strong>Unit:</strong> {$unit_name}</p>
            <p><strong>Uploaded By:</strong> {$uploaded_by}</p>
            <p><strong>File:</strong> <a href='{$file_url}'>{$file_name}</a></p>
            <p><strong>Date:</strong> {$upload_date}</p>
        </body></html>
    ";

    foreach ($admin_emails as $admin_email) {
        wp_mail($admin_email, $admin_subject, $admin_message, $headers, $attachments);
    }

    error_log("Admin emails sent: " . implode(', ', $admin_emails));
}


add_action('gform_after_submission_2', 'update_user_password_from_form', 10, 2);
function update_user_password_from_form($entry, $form) {
    global $wpdb;

    // 1️ Get user_id from query string
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
    if (!$user_id) {
        error_log("No user_id provided.");
        return;
    }

    // 2️ Get password field value (replace 1 with actual field ID from GF)
    $plain_password = rgar($entry, '1');
    if (empty($plain_password)) {
        error_log("Password field is empty for user {$user_id}");
        return;
    }

    // 3️ Create MD5 hash
    $md5_password = md5($plain_password);

    // 4️ Update user password directly in database
    $updated = $wpdb->update(
        $wpdb->users,
        array('user_pass' => $md5_password),
        array('ID' => $user_id),
        array('%s'),
        array('%d')
    );

    // 5️ Optional log for debugging
    if ($updated !== false) {
        error_log("Password updated for user {$user_id}");
        
    } else {
        error_log("Failed to update password for user {$user_id}");
    }
}
function make_upload_tab_active() {
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Force upload tab to be active when media frame opens
        $(document).on('click', '.acf-button[data-name="add"]', function() {
            setTimeout(function() {
                var uploadTab = $('#menu-item-upload');
                if (uploadTab.length) {
                    $('.media-menu-item').removeClass('active').attr('aria-selected', 'false');
                    uploadTab.addClass('active').attr('aria-selected', 'true').click();
                }
            }, 200);
        });
        
        // Also handle when media modal is opened directly
        $(document).on('wp-media-frame-open', function() {
            setTimeout(function() {
                $('#menu-item-upload').click();
            }, 100);
        });
    });
    </script>
    <?php
}
add_action('admin_footer', 'make_upload_tab_active');

// need to hide some menu in account manager role
function hide_admin_menu_items_for_account_manager() {
    $user = wp_get_current_user();

    if (in_array('account_manager', (array) $user->roles)) {
        echo '<style>
            li#menu-posts {
                display: none !important;
            }
                li#toplevel_page_wpengine-common {
    display: none;
}
// li#menu-dashboard {
//     display: none;
// }
li.wp-not-current-submenu.wp-menu-separator {
    display: none;
}
    div#dashboard-widgets-wrap {
    display: none;
}
    li#menu-pages {
    display: none;
}
  li#menu-media {
    display: none;
}
    li#toplevel_page_portal-settings {
    display: none;
}
    li#menu-comments {
    display: none;
}
    li#toplevel_page_elementor {
    display: none;
}
    li#menu-posts-elementor_library {
    display: none;
}
    li#toplevel_page_astra {
    display: none;
}
    li#menu-settings {
    display: none;
}
  li#toplevel_page_edit-post_type-acf-field-group {
    display: none;
}
    li#toplevel_page_wpe-site-migration {
    display: none;
}
    li#toplevel_page_wp-mail-smtp {
    display: none;
}
    li#toplevel_page_members {
    display: none;
}
    li#toplevel_page_options-general-page-updraftplus {
    display: none;
}
    li#toplevel_page_pmxi-admin-home {
    display: none;
}
    li#toplevel_page_wp_file_manager {
    display: none;
}
    li#menu-tools {
    display: none;
}    



        </style>';
    }

}
add_action('admin_head', 'hide_admin_menu_items_for_account_manager');
// to stop drag and drop issues on admin whenever need to check or need to work members plugin to hide this below funcion and work.
function disable_drag_metabox() {
    // Dequeue AFTER scripts are enqueued
    wp_dequeue_script('postbox');
    wp_deregister_script('postbox');
}
add_action('admin_enqueue_scripts', 'disable_drag_metabox');

function acf_file_field_instructions_1($field) {
    if (empty($field['instructions'])) {
        $field['instructions'] = 'Only PDF, DOC, DOCX, TXT, XLS, and XLSX files are allowed.';
    } else {
        $field['instructions'] .= ' Only PDF, DOC, DOCX, TXT, XLS, and XLSX files are allowed.';
    }
    return $field;
}
add_filter('acf/load_field/name=document_upload', 'acf_file_field_instructions_1');
add_filter('acf/fields/post_object/query/name=unit_ids', 'filter_post_object_unit_codes', 10, 3);
add_filter('acf/fields/post_object/query/name=unit_code', 'filter_post_object_unit_codes', 10, 3);

function filter_post_object_unit_codes($args, $field, $post_id) {
    // Base meta query - same for both fields
    $args['meta_query'] = [
        'relation' => 'AND',
        [
            'key' => 'unit_code',
            'value' => '',
            'compare' => '!=',
        ],
        [
            'key' => 'unit_code',
            'value' => '-',
            'compare' => '!=',
        ]
    ];

    // Handle search in unit_code field - same for both
    if (isset($_POST['s']) && !empty($_POST['s'])) {
        $search_term = sanitize_text_field($_POST['s']);
        
        $args['meta_query'][] = [
            'key' => 'unit_code',
            'value' => $search_term,
            'compare' => 'LIKE'
        ];
        
        // Remove default title search to only search in unit_code
        unset($args['s']);
    }

    return $args;
}

// Combined result filter for both fields
add_filter('acf/fields/post_object/result/name=unit_ids', 'show_unit_code_in_dropdown_combined', 10, 4);
add_filter('acf/fields/post_object/result/name=unit_code', 'show_unit_code_in_dropdown_combined', 10, 4);

function show_unit_code_in_dropdown_combined($title, $post, $field, $post_id) {
    $unit_code = get_field('unit_code', $post->ID);
    if ($unit_code) {
        // Remove spaces and dashes as per your requirement
        return str_replace(['  ', '-'], '', $unit_code);
    }
    return $title;
}

// acf field report to display in a single unit page

add_filter('acf/load_value/key=field_67a49ebe60936', function ($value, $post_id, $field) {
   // if (!empty($value)) {
        // Get bulletins related to this unit (ACF relationship field on bulletins)
$args = [
            'post_type'      => 'technical-bulletin',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'fields'         => 'ids',
            'meta_query'     => [
                'relation' => 'OR',
                [
                    'key'     => 'unit_ids',
                    'value'   => $post_id,
                    'compare' => '=',
                ],
                [
                    'key'     => 'unit_ids',
                    'value'   => '"' . $post_id . '"',
                    'compare' => 'LIKE',
                ],
                [
                    'key'     => 'unit_ids',
                    'value'   => 's:' . strlen($post_id) . ':"' . $post_id . '"',
                    'compare' => 'LIKE',
                ],
            ],
        ];
        
        $value = get_posts($args);
   // }

    return $value;
}, 10, 3);


add_filter('acf/load_value/key=field_67a4a01665617', function ($value, $post_id, $field) {    
    // if (!empty($value)) {
        $args = [
            'post_type'      => 'outage-report',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'post_status'    => 'publish',
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => [
                'relation' => 'OR',
                [
                    'key'     => 'unit_ids',
                    'value'   => $post_id,
                    'compare' => '=',
                ],
                [
                    'key'     => 'unit_ids',
                    'value'   => '"' . $post_id . '"',
                    'compare' => 'LIKE',
                ],
            ],
        ];
        
        $outage_ids = get_posts($args);
        $value = $outage_ids;
    // }
    
    return $value;
}, 10, 3);

add_filter('acf/load_value/key=field_67a49d7a37173', function ($value, $post_id, $field) {    
    // if (!empty($value)) {
        $args = [
            'post_type'      => 'oemmanual',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'post_status'    => 'publish',
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => [
                'relation' => 'OR',
                [
                    'key'     => 'unit_ids',
                    'value'   => $post_id,
                    'compare' => '=',
                ],
                [
                    'key'     => 'unit_ids',
                    'value'   => '"' . $post_id . '"',
                    'compare' => 'LIKE',
                ],
            ],
        ];
        
        $outage_ids = get_posts($args);
        $value = $outage_ids;
    // }
    
    return $value;
}, 10, 3);

add_filter('acf/load_value/key=field_67a4ac2865618', function ($value, $post_id, $field) {    
    // if (!empty($value)) {
        $args = [
            'post_type'      => 'unit-parts-list',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'post_status'    => 'publish',
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => [
                'relation' => 'OR',
                [
                    'key'     => 'unit_ids',
                    'value'   => $post_id,
                    'compare' => '=',
                ],
                [
                    'key'     => 'unit_ids',
                    'value'   => '"' . $post_id . '"',
                    'compare' => 'LIKE',
                ],
            ],
        ];
        
        $outage_ids = get_posts($args);
        $value = $outage_ids;
    // }
    
    return $value;
}, 10, 3);

function fix_acf_user_field_query($args, $field, $post_id) {
    if ($field['key'] == 'field_66cc7a78b95b8') {
        $args['role']    = 'account_manager';
        $args['orderby'] = 'registered';
        $args['order']   = 'DESC';
        $args['number']  = 100; // limit to prevent performance issues
        $args['fields']  = array('ID', 'display_name', 'user_email'); // load name and email
    }
    return $args;
}
add_filter('acf/fields/user/query', 'fix_acf_user_field_query', 10, 3);



// Prepare the field to show display names
function prepare_account_manager_field($field) {
    if ($field['key'] == 'field_66cc7a78b95b8') {
        $field['ui']            = 1;    // nicer select2 UI
        $field['ajax']          = 1;    // enable AJAX search
        $field['return_format'] = 'id'; // still save user ID

        // Preload users for initial dropdown
        $account_managers = get_users(array(
            'role'    => 'account_manager',
            'orderby' => 'registered',
            'order'   => 'DESC',
            'fields'  => array('ID', 'display_name')
        ));

        if (!empty($account_managers)) {
            // Map IDs to display names for initial choices
            $choices = [];
            foreach ($account_managers as $user) {
                $choices[$user->ID] = $user->display_name;
            }
            $field['choices'] = $choices;
        } else {
            $field['instructions'] = 'No Account Managers found. Please create a user with Account Manager role first.';
        }
    }
    return $field;
}
add_filter('acf/prepare_field/key=field_66cc7a78b95b8', 'prepare_account_manager_field');
add_action('acf/input/admin_footer', 'acf_disable_sortable_and_style_select2');

function acf_disable_sortable_and_style_select2() {
    ?>
    <script type="text/javascript">
        (function($) {
            acf.addAction('select2_init', function($select, args, field, instance) {
                var $renderedList = $select.siblings('.select2-container').find('.select2-selection__rendered');

                // Remove sortable behavior
                if ($renderedList.hasClass('ui-sortable')) {
                    $renderedList.sortable('destroy');
                }

                // Add custom class for styling
                $renderedList.addClass('acf-stacked-select2');
            });
        })(jQuery);
    </script>

    <style>
        /* Custom class to stack select2 tags vertically */
        .acf-stacked-select2.select2-selection__rendered {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .acf-stacked-select2 .select2-selection__choice {
            margin: 0 !important;
            width: 100%;
            box-sizing: border-box;
        }
        .select2-container.-acf .select2-selection--multiple .select2-selection__choice
 {    
    padding: 12px;
    margin-bottom: 5px !important;
    margin-top: 5px !important;
}
    </style>
    <?php
}






// Auto-load pending user details when accessed via email link
add_action('admin_init', 'auto_load_pending_user_details');
function auto_load_pending_user_details() {
    // Only run on the users admin page
    if (!isset($_GET['page']) || $_GET['page'] !== 'taes-users') {
        return;
    }
    
    // Check if we should auto-load pending user details
    if (isset($_GET['view']) && $_GET['view'] === 'pending_user_details' && isset($_GET['user']['signup_id'])) {
        $signup_id = intval($_GET['user']['signup_id']);
        
        // Add inline script to navigate to pending users and click the correct entry
        add_action('admin_footer', function() use ($signup_id) {
            ?>
            <script>
            (function() {
                console.log('🚀 Fast-loading pending user details for signup_id:', <?php echo $signup_id; ?>);
                
                let checkInterval;
                let clickAttempts = 0;
                const maxClickAttempts = 50; // Check very frequently
                
                // Start checking immediately and frequently
                function startFastCheck() {
                    checkInterval = setInterval(function() {
                        clickAttempts++;
                        
                        // First, try to find and click Pending Users button
                        var pendingUsersLink = document.querySelector('a.menu-pending_user');
                        
                        if (!pendingUsersLink) {
                            var allLinks = document.querySelectorAll('a[hx-get]');
                            for (var i = 0; i < allLinks.length; i++) {
                                var hxGet = allLinks[i].getAttribute('hx-get');
                                if (hxGet && hxGet.includes('key=pending_user') && 
                                    !hxGet.includes('pending_user_details')) {
                                    pendingUsersLink = allLinks[i];
                                    break;
                                }
                            }
                        }
                        
                        // If found and not already clicked, click it
                        if (pendingUsersLink && !window.pendingUsersClicked) {
                            console.log('✅ Clicking Pending Users (attempt #' + clickAttempts + ')');
                            window.pendingUsersClicked = true;
                            pendingUsersLink.click();
                        }
                        
                        // Simultaneously look for View Entry button
                        if (window.pendingUsersClicked) {
                            var allLinks = document.querySelectorAll('a[hx-get*="pending_user_details"]');
                            
                            for (var i = 0; i < allLinks.length; i++) {
                                var link = allLinks[i];
                                var hxGet = link.getAttribute('hx-get');
                                
                                if (hxGet && (hxGet.includes('signup_id%5D=<?php echo $signup_id; ?>') || 
                                              hxGet.includes('signup_id]=<?php echo $signup_id; ?>'))) {
                                    console.log('✅ Found and clicking View Entry!');
                                    clearInterval(checkInterval);
                                    link.click();
                                    return;
                                }
                            }
                        }
                        
                        // Stop after too many attempts
                        if (clickAttempts > maxClickAttempts) {
                            clearInterval(checkInterval);
                            console.error('❌ Timeout after ' + maxClickAttempts + ' attempts');
                        }
                    }, 50); // Check every 50ms for very fast response
                }
                
                // Start immediately - no delay
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', startFastCheck);
                } else {
                    startFastCheck();
                }
            })();
            </script>
            <?php
        });
    }
}
add_action('gform_after_submission_1', 'send_new_user_notification_email', 10, 2);
function send_new_user_notification_email($entry, $form) {
    // Get form fields
    $first_name = rgar($entry, '23.3');
    $last_name  = rgar($entry, '23.6');
    $user_email = rgar($entry, '6');
    
    // Try to find user in signups table
    global $wpdb;
    $signup = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}signups WHERE user_email = %s ORDER BY signup_id DESC LIMIT 1",
        $user_email
    ));
    
    if (!$signup) {
        error_log('No signup found for email: ' . $user_email);
        return;
    }
    
    // Unserialize meta data
    $meta = maybe_unserialize($signup->meta);
    
    // Generate nonce for security
    $nonce = wp_create_nonce('load_user_contents');
    
    // ✅ Build complete URL with ALL parameters from signup record
    $view_entry_url = add_query_arg([
        'page' => 'taes-users',
        'view' => 'pending_user_details',
        'action' => 'load_user_contents',
        'key' => 'pending_user_details',
        'user[signup_id]' => $signup->signup_id,
        'user[domain]' => $signup->domain,
        'user[path]' => $signup->path,
        'user[title]' => $signup->title,
        'user[user_login]' => $signup->user_login,
        'user[user_email]' => $signup->user_email,
        'user[registered]' => $signup->registered,
        'user[activated]' => $signup->activated,
        'user[active]' => $signup->active,
        'user[activation_key]' => $signup->activation_key,
        'user[meta]' => serialize($meta),
        'signup_meta[lead_id]' => isset($meta['lead_id']) ? $meta['lead_id'] : $entry['id'],
        'signup_meta[entry_id]' => isset($meta['entry_id']) ? $meta['entry_id'] : $entry['id'],
        'signup_meta[user_login]' => $signup->user_login,
        'signup_meta[email]' => $signup->user_email,
        'signup_meta[password_hash]' => isset($meta['password_hash']) ? $meta['password_hash'] : '0',
        'nonce' => $nonce,
    ], admin_url('admin.php'));
    
    // Get admin users
    $admins = get_users([
        'role'   => 'administrator',
        'fields' => ['user_email', 'display_name']
    ]);
    
    // $to = 'tamila@savior.im';
  $to = wp_list_pluck($admins, 'user_email');

    $admin_name = !empty($admins) ? $admins[0]->display_name : 'Admin';
    
    // Build styled email
    $subject = "New User Registration on TAES Portal";
    $message = "
        <p>Hello Team,</p>
        <p>A new user has registered on the TAES Portal.</p>
        <p><strong>Name:</strong> {$first_name} {$last_name}<br>
        <strong>Email:</strong> {$user_email}</p>
        <p>You can review and approve this user here:</p>
        <p>
            <a href='{$view_entry_url}' target='_blank'
                style='background:#0073aa;color:#fff;padding:8px 14px;text-decoration:none;
                border-radius:4px;display:inline-block;'>View Entry</a>
        </p>
        <p>Thank you.</p>
    ";
    
    // Send email
    $headers = ['Content-Type: text/html; charset=UTF-8'];
    if (!empty($to)) {
        wp_mail($to, $subject, $message, $headers);
    }
}














// Only modify media modal on Presentations page
add_action('print_media_templates', function () {
    global $pagenow;
    $screen = get_current_screen();

    if (
        $pagenow === 'admin.php'
        && isset($screen->id)
        && $screen->id === 'taes-portal_page_taes-presentations'
    ) {
        ?>
        <script type="text/javascript">
            jQuery(document).ready(function($) {
                // Force only Upload tab
                wp.media.view.MediaFrame.Select.prototype.browseRouter = function(routerView) {
                    routerView.set({
                        upload: {
                            text: 'Upload Files',
                            priority: 20
                        }
                    });
                };

                // Always default to Upload tab when opening modal
                var origOpen = wp.media.view.MediaFrame.prototype.open;
                wp.media.view.MediaFrame.prototype.open = function() {
                    origOpen.apply(this, arguments);
                    this.content.mode('upload'); // force upload tab
                };

                // Cleanup UI (filters, search, grid)
                $(document).on('DOMNodeInserted', function(e) {
                    var $target = $(e.target);
                    if ($target.hasClass('media-frame')) {
                        $target.find('.media-frame-router .media-menu-item:not(#menu-item-upload)').remove();
                        $target.find('.attachments-browser .media-toolbar').remove(); // filters + search
                        $target.find('.attachments').remove(); // thumbnails grid
                    }
                });
            });
        </script>
        <?php
    }
});

// login user status=1 means neednot to login

function custom_login_status_check( $user, $email, $password ) {
    // Respect other filters if they already failed
    if ( is_wp_error( $user ) ) {
        return $user;
    }

    // Get user by email if not already resolved
    if ( ! $user && ! empty( $email ) ) {
        $user = get_user_by( 'email', $email );
    }

    // If user exists and is deactivated
    if ( $user && isset( $user->user_status ) && (int) $user->user_status === 1 ) {
        return new WP_Error(
            'account_inactive',
            __( '<strong>ERROR</strong>: Your account has been deactivated. Please contact the administrator.', 'textdomain' )
        );
    }

    return $user;
}
add_filter( 'authenticate', 'custom_login_status_check', 30, 3 );



// Change WordPress login logo to Toshiba logo
function custom_login_logo() { ?>
    <style type="text/css">
        /* Replace WordPress logo */
        .login h1 a {
            /* background-image: url('https://taesportal.wpenginepowered.com/wp-content/uploads/2024/08/Toshiba_logo.png')!important; */
            background-image: url('<?php echo esc_url( home_url( '/wp-content/uploads/2024/08/Toshiba_logo.png' ) ); ?>') !important;

            height: 60px; 
            width: 200px;
               background-size: 160px !important;
                   width: 180px!important;
        }
.login input#wp-submit {
    background: #E61E1E!important;
    border-color: #E61E1E!important;
    color: #fff;
    text-decoration: none;
    text-shadow: none;
}
.login .message, .login .notice, .login .success {
    border-left: 4px solid #E61E1E!important;
}
    </style>
<?php }
add_action('login_enqueue_scripts', 'custom_login_logo');


/**
 * Set Gravity Forms User Registration username as First Name + 2-3 random digits
 */
add_filter( 'gform_username', 'custom_gravity_form_username', 10, 3 );
function custom_gravity_form_username( $username, $entry, $form ) {

    $registration_form_id = 1; // Your form ID

    if ( $form['id'] == $registration_form_id ) {
        // First Name field ID = 23 (".3" is usually the First Name part in Name field)
        // $first_name = rgar( $lead, '23.3' );
        $first_name = rgar($entry, '23.3'); // First Name (from Name field)
    // $last_name  = rgar($entry, '23.6'); 
        if ( empty( $first_name ) ) {
            $first_name = 'user'; // fallback
        }

        // Random number: 2 or 3 digits
        $random_number = rand(10, 999);

        // Build username
        $username = sanitize_user( strtolower( $first_name ) . $random_number, true );
    }

    return $username;
}

/**
 * Also set user_nicename = username
 */
add_action( 'user_register', function( $user_id ) {
    $user = get_userdata( $user_id );
    if ( $user && $user->user_login ) {
        global $wpdb;
        $wpdb->update(
            $wpdb->users,
            [ 'user_nicename' => sanitize_title( $user->user_login ) ],
            [ 'ID' => $user_id ]
        );
        clean_user_cache( $user_id );
    }
});

add_action('acf/save_post', 'update_unit_code_on_save', 20);

function update_unit_code_on_save($post_id) {
    // Avoid autosaves and revisions
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (wp_is_post_revision($post_id)) return;

    // Only target 'oemmanual' post type
    if (get_post_type($post_id) !== 'oemmanual') return;

    // Get the selected value from ACF (usually a post ID)
    $selected_value = get_field('field_67a49bc5e1764', $post_id); // e.g., 1139

    if ($selected_value) {
        global $wpdb;
        $unit_code = '';

        // 1️⃣ Try custom units table
        $unit_code_from_table = $wpdb->get_var($wpdb->prepare("
            SELECT unit_code FROM {$wpdb->prefix}units WHERE id = %d
        ", intval($selected_value)));

        if ($unit_code_from_table) {
            $unit_code = $unit_code_from_table;
        } else {
            // 2️⃣ Try post meta of the selected unit
            $unit_code_meta = get_post_meta($selected_value, 'unit_code', true);
            if ($unit_code_meta) {
                $unit_code = $unit_code_meta;
            }
        }

        // Update postmeta only if we have a unit code
        if ($unit_code) {
            update_post_meta($post_id, 'unit_code_2', sanitize_text_field($unit_code));
        }
    }
}

/*bulk technical bulletin edit*/

// add_action('wp_ajax_taes_bulk_update_bulletin_status', 'taes_bulk_update_bulletin_status');
// add_action('wp_ajax_nopriv_taes_bulk_update_bulletin_status', 'taes_bulk_update_bulletin_status');

// function taes_bulk_update_bulletin_status() {
//     if (empty($_POST['bulletin_ids']) || empty($_POST['status'])) {
//         wp_send_json_error('Invalid request.');
//     }

//     $bulletin_ids = array_map('intval', $_POST['bulletin_ids']);
//     $status = sanitize_text_field($_POST['status']);

//     // Convert to numeric ACF value
//     $status_value = match($status) {
//         'completed'  => 1,
//         'pending'    => 0,
//         'inprogress' => 2,
//         default      => null,
//     };

//     if ($status_value === null) {
//         wp_send_json_error('Invalid status.');
//     }

//     foreach ($bulletin_ids as $id) {
//         update_field('status', $status_value, $id);
//         update_field('status_date', date('Y-m-d'), $id);
//     }

//     wp_send_json_success('Statuses updated.');
// }








add_action('wp_ajax_taes_bulk_update_bulletin_status', 'taes_bulk_update_bulletin_status');
add_action('wp_ajax_nopriv_taes_bulk_update_bulletin_status', 'taes_bulk_update_bulletin_status');

function taes_bulk_update_bulletin_status() {
    if (empty($_POST['status'])) {
        wp_send_json_error('Invalid request — missing status.');
    }

    $status = sanitize_text_field($_POST['status']);

    // Convert to numeric ACF value
    $status_value = match ($status) {
        'completed'  => 1,
        'pending'    => 0,
        'inprogress' => 2,
        default      => null,
    };

    if ($status_value === null) {
        wp_send_json_error('Invalid status.');
    }

    // ✅ Corrected post type slug
    $all_bulletins = get_posts([
        'post_type'      => 'technical-bulletin', // <-- use your actual CPT slug here
        'post_status'    => 'publish',
        'fields'         => 'ids',
        'posts_per_page' => -1,
    ]);

    if (empty($all_bulletins)) {
        wp_send_json_error('No technical bulletins found. Please check post type slug.');
    }

    foreach ($all_bulletins as $id) {
        update_field('status', $status_value, $id);
        update_field('status_date', date('Y-m-d'), $id);
    }

    wp_send_json_success('All Technical Bulletins updated successfully!');
}










// Allow only one checkbox to be selected for the "Categories" ACF field
add_action('acf/input/admin_footer', function() {
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Target only the specific ACF field by data-key
        var fieldSelector = 'div[data-key="field_689318009e592"] input[type="checkbox"]';
        
        $(document).on('change', fieldSelector, function() {
            if ($(this).is(':checked')) {
                // Uncheck all other checkboxes in the same field
                $(fieldSelector).not(this).prop('checked', false);
            }
        });
    });
    </script>
    <?php
});



// ✅ Manually define gf_global for Gravity Forms if it's missing
add_action('wp_footer', function() {
    // Only output if gf_global is not already defined by Gravity Forms
    ?>
    <script>
        if (typeof window.gf_global === 'undefined') {
            var gf_global = {
                "gf_currency_config": {
                    "name": "U.S. Dollar",
                    "symbol_left": "$",
                    "symbol_right": "",
                    "symbol_padding": "",
                    "thousand_separator": ",",
                    "decimal_separator": ".",
                    "decimals": 2,
                    "code": "USD"
                },
                "base_url": "https://taesportalprod.wpenginepowered.com/wp-content/plugins/gravityforms",
                "number_formats": [],
                "spinnerUrl": "https://taesportalprod.wpenginepowered.com/wp-content/plugins/gravityforms/images/spinner.svg",
                "version_hash": "2f71625769d4fa0f2a25d2b69593fc1b",
                "strings": {
                    "newRowAdded": "New row added.",
                    "rowRemoved": "Row removed",
                    "formSaved": "The form has been saved. The content contains the link to return and complete the form."
                }
            };
        }
    </script>
    <?php
});





add_action('wp_ajax_taes_bulk_update_bulletin_unit_status', 'taes_bulk_update_bulletin_unit_status');
add_action('wp_ajax_nopriv_taes_bulk_update_bulletin_unit_status', 'taes_bulk_update_bulletin_unit_status');

function taes_bulk_update_bulletin_unit_status() {
    if (empty($_POST['bulletin_data']) || empty($_POST['status'])) {
        wp_send_json_error(['message' => 'Invalid request.']);
    }

    $bulletin_data = $_POST['bulletin_data']; // array of { post_id, unit_id }
    $status = sanitize_text_field($_POST['status']);

    // Convert status string → numeric value
    $status_value = match ($status) {
        'completed'  => 1,
        'pending'    => 0,
        'inprogress' => 2,
        default      => null,
    };

    if ($status_value === null) {
        wp_send_json_error(['message' => 'Invalid status.']);
    }

    foreach ($bulletin_data as $item) {
        $bulletin_id = intval($item['post_id']);
        $unit_id     = intval($item['unit_id']);

        if (!$bulletin_id || !$unit_id) continue;

        // New meta key
        $meta_key = 'unit_bulletin_status';

        // Fetch current data
        $existing_data = get_post_meta($bulletin_id, $meta_key, true);
        $unit_statuses = is_array($existing_data) ? $existing_data : [];

        // Check if unit already exists in the array
        $found = false;
        foreach ($unit_statuses as &$entry) {
            if ($entry['unit_id'] == $unit_id) {
                $entry['status'] = $status_value;
                $found = true;
                break;
            }
        }
        unset($entry);

        // If not found, add new entry
        if (!$found) {
            $unit_statuses[] = [
                'unit_id' => $unit_id,
                'status'  => $status_value
            ];
        }

        // Save the updated array
        update_post_meta($bulletin_id, $meta_key, $unit_statuses);
    }

    wp_send_json_success(['message' => 'Unit bulletin statuses updated successfully.']);
}



// // reports while uploading the document
// add_action('acf/save_post', function($post_id) {
//     // Exit if not a valid post type (skip revisions, autosaves, etc.)
//     if (wp_is_post_revision($post_id) || get_post_status($post_id) !== 'publish') return;

//     $post_type = get_post_type($post_id);
//     $author_id = get_post_field('post_author', $post_id);
//     $author_data = get_userdata($author_id);
//     $uploaded_by = $author_data ? $author_data->user_email : 'Unknown';

//     // Map post type → category label and email subject
//     $type_map = [
//         'outage-report'     => ['label' => 'Outage Report', 'subject' => 'TAES: A new Outage Report has been added to the Customer Portal'],
//         'technical-bulletin'=> ['label' => 'Technical Bulletin', 'subject' => 'TAES: A new Technical Bulletin has been added to the Customer Portal'],
//         'oemmanual'         => ['label' => 'O&M Manual', 'subject' => 'TAES: A new O&M Manual has been added to the Customer Portal'],
//         'unit-parts-list'   => ['label' => 'Unit Parts List', 'subject' => 'TAES: A new Unit Parts List has been added to the Customer Portal'],
//     ];

//     if (!isset($type_map[$post_type])) return;

//     // Get ACF fields (adjust these keys to your ACF field names)
//     $file = get_field('file_url', $post_id); // assuming this holds file array
//     $unit_code = get_field('unit_code', $post_id);

//     if (!$file || empty($file['url'])) return;

//     $file_url  = esc_url($file['url']);
//     $file_name = basename($file['url']);
//     $file_size = isset($file['filesize']) ? $file['filesize'] / 1024 : 0; // in KB
//     $upload_date = get_the_date('D M d H:i:s T Y', $post_id);
//     $doc_title = get_the_title($post_id);
//     $label = $type_map[$post_type]['label'];
//     $subject = $type_map[$post_type]['subject'];

//     // Prepare message
//     $message = "
//     <p>A New <strong>{$label}</strong> has been added to the available documents applicable to <strong>{$unit_code}</strong>.</p>
//     <p><a href='{$file_url}' target='_blank'>{$file_name}</a></p>
//     <p><strong>Document Title:</strong> {$doc_title}</p>
//     <p><strong>Document Size:</strong> {$file_size} kb</p>
//     <p><strong>Upload Date:</strong> {$upload_date}</p>
//     <p><strong>Uploaded By:</strong> {$uploaded_by}</p>
//     <p>If you have trouble accessing or viewing the document, please contact your Toshiba America Energy Systems Account Manager or Technical Support Engineer.</p>
//     ";

//     // Get all admin emails
//     $admin_emails = [];
//     $admins = get_users(['role' => 'administrator']);
//     foreach ($admins as $admin) {
//         $admin_emails[] = $admin->user_email;
//     }
//     // $admin_emails[] = 'tamila@savior.im'; // always include

//     // $headers = [
//     //     'Content-Type: text/html; charset=UTF-8',
//     //     'From: TAES Customer Portal <donotreply@toshiba.com>'

//     // ];
//     $headers = [
//     'Content-Type: text/html; charset=UTF-8',
//     'From: TAES Customer Portal <donotreply@toshiba.com>',
//     'Reply-To: donotreply@toshiba.com'
// ];

//     // Send email
//     wp_mail($admin_emails, $subject, $message, $headers);
// }, 20);






add_action('acf/save_post', 'send_customer_and_admin_email_on_document_update', 30);
function send_customer_and_admin_email_on_document_update($post_id) {
    // Skip revisions or non-published
    if (wp_is_post_revision($post_id) || get_post_status($post_id) !== 'publish') return;

    $post_type = get_post_type($post_id);
    $allowed_post_types = ['outage-report', 'technical-bulletin', 'oemmanual', 'unit-parts-list'];
    if (!in_array($post_type, $allowed_post_types)) return;

    // Map post type → label and subject
    $type_map = [
        'outage-report'     => ['label' => 'Outage Report', 'subject' => 'TAES: A new Outage Report has been added to the Customer Portal'],
        'technical-bulletin'=> ['label' => 'Technical Bulletin', 'subject' => 'TAES: A new Technical Bulletin has been added to the Customer Portal'],
        'oemmanual'         => ['label' => 'O&M Manual', 'subject' => 'TAES: A new O&M Manual has been added to the Customer Portal'],
        'unit-parts-list'   => ['label' => 'Unit Parts List', 'subject' => 'TAES: A new Unit Parts List has been added to the Customer Portal'],
    ];

    $label   = $type_map[$post_type]['label'];
    $subject = $type_map[$post_type]['subject'];

    // ACF fields
    $file        = get_field('file_url', $post_id);
    $unit_ids    = get_field('unit_ids', $post_id);
    $doc_title   = get_the_title($post_id);
    $upload_date = get_the_date('D M d H:i:s T Y', $post_id);
    $author_id   = get_post_field('post_author', $post_id);
    $author_data = get_userdata($author_id);
    $uploaded_by = $author_data ? $author_data->user_email : 'Unknown';

    if (!$file || empty($file['url']) || empty($unit_ids)) return;

    // Normalize unit IDs
    $unit_ids = array_map('intval', (array)$unit_ids);

    // File info
    $file_url  = esc_url($file['url']);
    $file_name = basename($file['url']);
    $file_size = isset($file['filesize']) ? round($file['filesize'] / 1024, 2) : 0;

    // ✅ Try to get local path of file for attachment
    $upload_dir = wp_upload_dir();
    $file_path  = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $file_url);
    $attachments = file_exists($file_path) ? [$file_path] : [];

    // -----------------------------------------------
    // Find assigned customers
    // -----------------------------------------------
    $assigned_customers = [];
    $customers = get_users(['role' => 'customer']);

    foreach ($customers as $customer) {
        $user_id = $customer->ID;
        $user_units = get_user_meta($user_id, 'assigned_units', false);
        $user_units = array_map('intval', (array)$user_units);

        if (array_intersect($unit_ids, $user_units)) {
            $assigned_customers[] = $customer->user_email;
        }
    }

    // -----------------------------------------------
    // Email content
    // -----------------------------------------------
    $unit_names = [];
    foreach ($unit_ids as $uid) {
        $unit_names[] = get_the_title($uid);
    }
    $unit_list = implode(', ', $unit_names);

    $message = "

        <p>A New <strong>{$label} Report</strong>  has been added to the available documents applicable to <strong>{$unit_list}</strong>. Please click the link to view <a href='{$file_url}'>{$file_name}</a></p>

        <p><a href='{$file_url}' target='_blank'>{$file_name}</a></p>
        <p><strong>Document Title:</strong> {$doc_title}</p>
        <p><strong>Document Size:</strong> {$file_size} kb</p>
        <p><strong>Upload Date:</strong> {$upload_date}</p>
        <p><strong>Uploaded By:</strong> {$uploaded_by}</p>
        <p>If you have trouble accessing or viewing the document, please contact your Toshiba America Energy Systems Account Manager or Technical Support Engineer.</p>
        <p>Need an account to access the Portal? To request access please click here:<br>
        <a href='https://www.toshiba.com:443/taesportal/login#request-account' target='_blank'>https://www.toshiba.com:443/taesportal/login#request-account</a></p>
    ";

    $headers = [
        'Content-Type: text/html; charset=UTF-8',
        'From: TAES Customer Portal <donotreply@toshiba.com>',
        'Reply-To: donotreply@toshiba.com'
    ];

    // -----------------------------------------------
    // Send to assigned customers (with attachment)
    // -----------------------------------------------
    if (!empty($assigned_customers)) {
        foreach ($assigned_customers as $email) {
            wp_mail($email, $subject, $message, $headers, $attachments);
        }
        error_log("Customer emails sent: " . implode(', ', $assigned_customers));
    }

    // -----------------------------------------------
    // Send admin email (with attachment)
    // -----------------------------------------------
    // $admin_emails = [
    //     'tamila@savior.im'
    // ];

    // Get all admin emails
    $admin_emails = [];
    $admins = get_users(['role' => 'administrator']);
    foreach ($admins as $admin) {
        $admin_emails[] = $admin->user_email;
    }
    // $admin_emails[] = 'tamila@savior.im'; // always include


    $admin_subject = "Admin Notification: {$label} Added ({$doc_title})";
    $admin_message = "
    <div style='text-align:center; margin-bottom:20px;'>
                <img src='https://taesportalprod.wpenginepowered.com/wp-content/uploads/2024/08/Toshiba_logo.png'
                     alt='Toshiba Logo' style='max-width:200px; height:auto;' />
            </div>
       <p>A New <strong>{$label} Report</strong>  has been added to the available documents applicable to <strong>{$doc_title}</strong>. Please click the link to view <a href='{$file_url}'>{$file_name}</a></p>

        <p><strong>Units:</strong> {$unit_list}</p>
        <p><strong>Uploaded By:</strong> {$uploaded_by}</p>
        <p><strong>Post ID:</strong> {$post_id}</p>
        <p><strong>File:</strong> <a href='{$file_url}'>{$file_name}</a></p>
        <p><strong>Date:</strong> {$upload_date}</p>
    ";

    foreach ($admin_emails as $admin_email) {
        wp_mail($admin_email, $admin_subject, $admin_message, $headers, $attachments);
    }

    error_log("Admin emails sent: " . implode(', ', $admin_emails));
}