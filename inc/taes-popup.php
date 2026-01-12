<?php
function taes_popup_shortcode_callback()
{
    ob_start();
?>
    <div id="filesharepopup" class="popup modal">
        <div class="modal-content"></div>
    </div>
<?php
    return ob_get_clean();
}
add_shortcode('taes_popup', 'taes_popup_shortcode_callback');

function taes_file_upload_callback()
{
    check_ajax_referer('taes_customer_portal', 'nonce');
    // Check if a file is being uploaded
    if (isset($_FILES['file'])) {
        $file = $_FILES['file'];
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error(['error' => 'File upload error.']);
            return;
        }
        // Upload the file to the WordPress uploads directory
        $upload = wp_handle_upload($file, ['test_form' => false]);

        // Check if the upload was successful
        if (isset($upload['error']) || !isset($upload['file'])) {
            wp_send_json_error(['error' => $upload['error']]);
            return;
        }

        // Get the file path and URL
        $file_path = $upload['file'];
        $file_url = $upload['url'];

        // Insert the attachment into the WordPress media library
        $attachment = [
            'guid'           => $file_url,
            'post_mime_type' => $upload['type'],
            'post_title'     => preg_replace('/\.[^.]+$/', '', basename($file_path)),
            'post_content'   => '',
            'post_status'    => 'inherit',
        ];

        $attachment_id = wp_insert_attachment($attachment, $file_path);

        // Generate the metadata for the attachment, and update the database record
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        $attach_data = wp_generate_attachment_metadata($attachment_id, $file_path);
        wp_update_attachment_metadata($attachment_id, $attach_data);

        // Send the attachment ID and file URL in the response
        wp_send_json_success(['attachment_id' => $attachment_id, 'file_url' => $file_url]);
    } else {
        wp_send_json_error(['error' => 'No file was uploaded.']);
    }

    wp_die();
}
add_action('wp_ajax_taes_fileshare', 'taes_file_upload_callback');


function delete_uploaded_file()
{

    check_ajax_referer('delete_file_nonce', 'security');

    $attachment_id = intval($_POST['attachment_id']);

    if ($attachment_id <= 0) {
        wp_send_json_error('Invalid attachment ID.');
    }

    $deleted = wp_delete_attachment($attachment_id, true);

    if ($deleted) {
        wp_send_json_success();
    } else {
        wp_send_json_error('Failed to delete the file.');
    }
}
add_action('wp_ajax_delete_uploaded_file', 'delete_uploaded_file');

function add_share_report_callback()
{

    // Verify the nonce for security
    check_ajax_referer('taes_nonce', 'nonce');

    // Retrieve POST data
    $unit_id = !empty($_POST['unit_id']) ? sanitize_text_field($_POST['unit_id']) : false;
    $file_id = !empty($_POST['file_ids']) ? $_POST['file_ids'] : null;
    $file_title = !empty($_POST['file_title']) ? sanitize_text_field($_POST['file_title']) : '';
    $file_description = !empty($_POST['file_description']) ? sanitize_textarea_field($_POST['file_description']) : '';
    $fs_category = !empty($_POST['fs_category']) ? sanitize_text_field($_POST['fs_category']) : '';

    // Validate the input
    if (empty($unit_id) || empty($file_id)) {
        wp_send_json_error(['message' => 'Invalid unit ID or file ID.']);
        return;
    }

    if (empty($file_title)) {
        //gnerate file title from file name from attachment id
        $file_title = get_the_title($file_id);
    }

    // Get current user
    $current_user_id = get_current_user_id();

    // Create a new post for the file share
    $post_args = [
        'post_title'   => $file_title,
        'post_content' => $file_description,
        'post_status'  => 'publish',
        'post_type'    => 'file-share',
        'post_author'  => $current_user_id
    ];

    // Insert the post
    $post_id = wp_insert_post($post_args);

    if (is_wp_error($post_id)) {
        wp_send_json_error(['message' => 'Failed to create file share record.']);
        return;
    }

    // Store meta data
    update_post_meta($post_id, 'category', $fs_category);
    update_post_meta($post_id, 'unit_id', $unit_id);
    update_post_meta($post_id, 'file_url', $file_id);
    update_post_meta($post_id, 'user_id', $current_user_id);
    update_post_meta($post_id, 'approved', 0); // Set to pending by default

    // If ACF is active, use ACF functions
    if (function_exists('update_field')) {
        update_field('category', $fs_category, $post_id);
        update_field('unit_id', $unit_id, $post_id);
        update_field('user_id', $current_user_id, $post_id);
        update_field('approved', 0, $post_id);

        // Store file URL for the first file
        if (!empty($file_ids)) {
            $first_file_id = intval($file_ids[0]);
            $file_url = wp_get_attachment_url($first_file_id);
            if ($file_url) {
                update_field('file_url', $file_url, $post_id);
            }
        }

        // update taes_units cpt post object field where meta key is file_share
        $unit_post = get_post($unit_id);
        if ($unit_post) {
            $file_shares = get_field('file_share', $unit_id);
            if (!is_array($file_shares)) {
                $file_shares = [];
            }
            // Ensure no duplicates
            if (!in_array($post_id, $file_shares)) {
                $file_shares[] = $post_id; // Add the new file share post ID
            }
            update_field('file_share', $file_shares, $unit_id);
        }
    } else {
        // Fallback to standard post meta if ACF is not active
        if (!empty($file_ids)) {
            $first_file_id = intval($file_ids[0]);
            $file_url = wp_get_attachment_url($first_file_id);
            if ($file_url) {
                update_post_meta($post_id, 'file_url', $file_url);
            }
        }
    }

    // Associate uploaded files with this post
    foreach ($file_ids as $attachment_id) {
        wp_update_post([
            'ID' => intval($attachment_id),
            'post_parent' => $post_id
        ]);
    }

    wp_send_json_success(['message' => 'Your file has been shared successfully and is awaiting approval.']);
}

// Hook the function into WordPress AJAX action
add_action('wp_ajax_add_share_report', 'add_share_report_callback');
