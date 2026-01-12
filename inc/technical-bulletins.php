<?php
/**
 * Technical Bulletins Handler Class for the Savior Pro Theme
 * 
 * Handles all technical bulletin functionality including AJAX requests
 */
class Taes_Technical_Bulletins {
    
    /**
     * Constructor - register hooks and actions
     */
    public function __construct() {
        // Register AJAX handlers
        add_action('wp_ajax_get_technical_bulletin_data', [$this, 'get_technical_bulletin_data_callback']);
        add_action('wp_ajax_update_technical_bulletin', [$this, 'update_technical_bulletin_callback']);
        add_action('wp_ajax_update_bulletin_status', [$this,'update_bulletin_status_callback']);

    }
    
    /**
     * AJAX handler to get technical bulletin data for the edit popup
     */
    public function get_technical_bulletin_data_callback() {
        // Verify nonce - disabled for now for testing
        // if (!isset($_POST['_wpnonce']) || !wp_verify_nonce($_POST['_wpnonce'], 'get_technical_bulletin_data_nonce')) {
        //     wp_send_json_error(['message' => 'Security verification failed']);
        //     return;
        // }
        
        // Check if user has permission to edit posts
        // if (!current_user_can('edit_posts')) {
        //     wp_send_json_error(['message' => 'You do not have permission to view technical bulletins']);
        //     return;
        // }
        
        // Get and validate bulletin ID
        $bulletin_id = isset($_POST['bulletin_id']) ? intval($_POST['bulletin_id']) : 0;
        if (!$bulletin_id) {
            wp_send_json_error(['message' => 'No bulletin ID provided']);
            return;
        }
        
        // Verify this is a technical bulletin
        $bulletin = get_post($bulletin_id);
        if (!$bulletin || $bulletin->post_type !== 'technical-bulletin') {
            wp_send_json_error(['message' => 'Invalid technical bulletin']);
            return;
        }
        
        // Check if we need to return HTML or just the data
        $render_html = isset($_POST['render_html']) && $_POST['render_html'] === 'true';
        
        // Get bulletin data
        $title = $bulletin->post_title;
        $bulletin_number = get_field('bulletin_number', $bulletin_id);
        
        // Get dates
        $status_date = get_field('status_date', $bulletin_id);
        $status_date = $status_date ? date('Y-m-d', strtotime($status_date)) : '';
        
        $issue_date =  get_the_date('m/d/Y', $bulletin_id);
//         $issue_date = $issue_date ? date('m/d/Y', strtotime($issue_date)) : '';
        
        // Get status - convert to 1/0 format
        $status = get_field('status', $bulletin_id);
        // If status is a string value, convert it to 1/0 format
        if ($status === 'published' || $status === 'active') {
            $status = '1';
        } elseif ($status === 'inactive' || $status === 'draft' || $status === 'archived') {
            $status = '0';
        } else {
            // Default to active (1) if status is not set
            $status = '1';
        }
        
        // Get file information
        $file_data = get_field('file_url', $bulletin_id);
        $file_id = '';
        $file_name = '';
        
        if (!empty($file_data)) {
            if (is_array($file_data) && isset($file_data['id'])) {
                $file_id = $file_data['id'];
                $file_name = isset($file_data['filename']) ? $file_data['filename'] : basename($file_data['url']);
            } elseif (is_string($file_data)) {
                // Try to get attachment ID from URL
                global $wpdb;
                $attachment = $wpdb->get_col($wpdb->prepare("SELECT ID FROM $wpdb->posts WHERE guid='%s';", $file_data));
                if (!empty($attachment[0])) {
                    $file_id = $attachment[0];
                    $file_name = basename($file_data);
                }
            }
        }
        
        $bulletin_data = [
            'title' => $title,
            'bulletin_number' => $bulletin_number,
            'status' => $status,
            'status_date' => $status_date,
            'issue_date' => $issue_date,
            'file_id' => $file_id,
            'file_name' => $file_name,
            'bulletin_id' => $bulletin_id
        ];
        
        if ($render_html) {
            // Return the rendered HTML
            $html = $this->render_bulletin_edit_modal($bulletin_data);
            wp_send_json_success(['html' => $html]);
        } else {
            // Return just the data
            wp_send_json_success($bulletin_data);
        }
    }
    
    /**
     * Render HTML for the technical bulletin edit modal
     * 
     * @param array $data The bulletin data to pre-populate the form
     * @return string The rendered HTML
     */
    private function render_bulletin_edit_modal($data) {
        // Start output buffering
        ob_start();
        
        // Convert dates from m/d/Y to YYYY-MM-DD for HTML date inputs
        $status_date_input = $data['status_date'];
//         if (!empty($data['status_date'])) {
//             $date_parts = explode('/', $data['status_date']);
//             if (count($date_parts) === 3) {
//                 $status_date_input = $date_parts[2] . '-' . 
//                     str_pad($date_parts[0], 2, '0', STR_PAD_LEFT) . '-' . 
//                     str_pad($date_parts[1], 2, '0', STR_PAD_LEFT);
//             }
//         }
        
        $issue_date_input = '';
        if (!empty($data['issue_date'])) {
            $date_parts = explode('/', $data['issue_date']);
            if (count($date_parts) === 3) {
                $issue_date_input = $date_parts[2] . '-' . 
                    str_pad($date_parts[0], 2, '0', STR_PAD_LEFT) . '-' . 
                    str_pad($date_parts[1], 2, '0', STR_PAD_LEFT);
            }
        }
        
        // Render the modal HTML
        ?>
        <div class="tb-modal-content">
            <span class="tb-modal-close">&times;</span>
            <h3>Edit Technical Bulletin</h3>
            
            <form id="tb-edit-form">
                <input type="hidden" id="tb-edit-id" name="bulletin_id" value="<?php echo esc_attr($data['bulletin_id']); ?>">
                <?php wp_nonce_field('update_technical_bulletin', 'tb_nonce'); ?>
                <div class="form-field">
    <label for="tb-edit-title">Title</label>
    <input 
        type="text" 
        id="tb-edit-title" 
        name="title" 
        value="<?php echo esc_attr($data['title']); ?>" 
        required 
        <?php echo current_user_can('administrator') ? '' : 'readonly'; ?>>
</div>
                <!-- <div class="form-field">
                    <label for="tb-edit-title">Title</label>
                    <input type="text" id="tb-edit-title" name="title" value="<?php echo esc_attr($data['title']); ?>" required>
                </div> -->
             
                <!-- <div class="form-field">
                    <label for="tb-edit-status">Status</label>
                    <select id="tb-edit-status" name="status">
                        <option value="1" <?php selected($data['status'], '1'); ?>>Active</option>
                        <option value="0" <?php selected($data['status'], '0'); ?>>Inactive</option>
                    </select>
                </div> -->
                <div class="form-field">
   <label for="tb-edit-status">Status</label>
<select id="tb-edit-status" name="status">
    <?php
        $id = $data['bulletin_id'];
        $status_date = get_field('status', $id); // or use $data['status'] if preferred
    ?>
    <option value="1" <?php selected($status_date, 1); ?>>Completed</option>
    <option value="0" <?php selected($status_date, 0); ?>>Pending</option>
    <option value="2" <?php selected($status_date, 2); ?>>In Progress</option>
</select>
                
                <div class="form-field">
                    <label for="tb-edit-status-date">Status Date</label>
                    <input type="date" id="tb-edit-status-date" name="status_date" value="<?php echo esc_attr($data['status_date']); ?>">
                </div>
                
                <div class="form-field file-field">
                    <label for="tb-file-display">Document</label>
                    <div class="file-input-wrapper">
                        <input type="hidden" id="tb-file-id" name="file_id" value="<?php echo esc_attr($data['file_id']); ?>">
                        <div id="tb-file-display" class="file-display <?php echo !empty($data['file_name']) ? 'has-file' : ''; ?>">
                            <?php echo !empty($data['file_name']) ? esc_html($data['file_name']) : 'No file selected'; ?>
                        </div>
                        <!-- <button type="button" id="tb-file-select" class="button">Select File</button> -->
                            <?php if ( current_user_can('administrator') ) : ?>
            <button type="button" id="tb-file-select" class="button">Select File</button>
        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="button button-primary">Update Bulletin</button>
                    <button type="button" class="button cancel-button">Cancel</button>
                    <div id="tb-form-spinner" class="spinner"></div>
                </div>
            </form>
          
        </div>
        <?php
        
        // Return the captured output
        return ob_get_clean();
    }

    /**
     * Handle front-end updates to technical bulletins
     */
//     public function update_technical_bulletin_callback() {
//         // print_r($_POST);
//         // Verify nonce - disabled for now for testing
//         // if (!isset($_POST['tb_nonce']) || !wp_verify_nonce($_POST['tb_nonce'], 'update_technical_bulletin')) {
//         //     wp_send_json_error(['message' => 'Security verification failed']);
//         //     return;
//         // }
        
//         // Check if user has permission to edit posts
//         // if (!current_user_can('edit_posts')) {
//         //     wp_send_json_error(['message' => 'You do not have permission to edit technical bulletins']);
//         //     return;
//         // }
        
//         // Get and validate bulletin ID
//         $bulletin_id = isset($_POST['bulletin_id']) ? intval($_POST['bulletin_id']) : 0;
//         if (!$bulletin_id) {
//             wp_send_json_error(['message' => 'No bulletin ID provided']);
//             return;
//         }
        
//         // Verify this is a technical bulletin
//         $bulletin = get_post($bulletin_id);
//         if (!$bulletin || $bulletin->post_type !== 'technical-bulletin') {
//             wp_send_json_error(['message' => 'Invalid technical bulletin']);
//             return;
//         }
        
//         // Update the post title
//         if (isset($_POST['title']) && !empty($_POST['title'])) {
//             $update_args = [
//                 'ID' => $bulletin_id,
//                 'post_title' => sanitize_text_field($_POST['title'])
//             ];
            
//             $updated = wp_update_post($update_args);
            
//             if (is_wp_error($updated)) {
//                 wp_send_json_error(['message' => 'Failed to update bulletin title: ' . $updated->get_error_message()]);
//                 return;
//             }
//         }
        
//         // Update bulletin number
//         if (isset($_POST['bulletin_number'])) {
//             update_field('bulletin_number', sanitize_text_field($_POST['bulletin_number']), $bulletin_id);
//         }
        
//         // Update status date
//         // if (isset($_POST['status_date']) && !empty($_POST['status_date'])) {
//         //     $status_date = sanitize_text_field($_POST['status_date']);
//         //     // Convert from HTML date format (YYYY-MM-DD) to MySQL format
//         //     $status_date = date('Y-m-d H:i:s', strtotime($status_date));
//         //     update_field('status_date', $status_date, $bulletin_id);
//         // }
//  if (isset($_POST['status_date']) && !empty($_POST['status_date'])) {
//     $status_date = sanitize_text_field($_POST['status_date']);
//     print_r($status_date);
//     $status_date = date('Y-m-d', strtotime($status_date)); // ✅ Correct format for ACF date field
//     update_field('status_date', $status_date, $bulletin_id);
// }
        
//         // Update issue date
//         if (isset($_POST['issue_date']) && !empty($_POST['issue_date'])) {
//             $issue_date = sanitize_text_field($_POST['issue_date']);
//             // Convert from HTML date format (YYYY-MM-DD) to MySQL format
//             $issue_date = date('Y-m-d H:i:s', strtotime($issue_date));
//             update_field('issue_date', $issue_date, $bulletin_id);
//         }
        
//         // Update status field
//         if (isset($_POST['status'])) {
//             $status = $_POST['status'];
            
//             // Validate status (should be 0 or 1)
//             if ($status === '0' || $status === '1' || $status === '2' || $status === 2 || $status === 0 || $status === 1) {
//                 update_field('status', $status, $bulletin_id);
//             }
//         }
        
//         // Update file
//         if (isset($_POST['file_id']) && !empty($_POST['file_id'])) {
//             $file_id = intval($_POST['file_id']);
            
//             // Get the attachment data
//             $attachment = get_post($file_id);
//             if ($attachment) {
//                 // Prepare the ACF file field data
//                 $file_data = [
//                     'ID' => $file_id,
//                     'id' => $file_id,
//                     'url' => wp_get_attachment_url($file_id),
//                     'title' => $attachment->post_title,
//                     'filename' => basename($attachment->guid),
//                     'filesize' => filesize(get_attached_file($file_id)),
//                     'mime_type' => $attachment->post_mime_type,
//                     'subtype' => wp_check_filetype($attachment->guid)['ext']
//                 ];
                
//                 // Update the ACF file field
//                 update_field('file_url', $file_id, $bulletin_id);
//             }
//         }
        
//         // Return success
//         wp_send_json_success([
//             'message' => 'Technical bulletin updated successfully',
//             'bulletin_id' => $bulletin_id
//         ]);
//     }





public function update_technical_bulletin_callback() {
    $bulletin_id = isset($_POST['bulletin_id']) ? intval($_POST['bulletin_id']) : 0;
    if (!$bulletin_id) {
        wp_send_json_error(['message' => 'No bulletin ID provided']);
    }

    $bulletin = get_post($bulletin_id);
    if (!$bulletin || $bulletin->post_type !== 'technical-bulletin') {
        wp_send_json_error(['message' => 'Invalid technical bulletin']);
    }

    // ✅ Update status_date if provided
    if (!empty($_POST['status_date'])) {
        $status_date = sanitize_text_field($_POST['status_date']);
        $status_date = date('Y-m-d', strtotime($status_date));
        update_field('status_date', $status_date, $bulletin_id);
    }

    // ✅ Update new meta key: unit_bulletin_status
    if (isset($_POST['status']) && isset($_POST['unit_id'])) {
        $status = intval($_POST['status']);
        $unit_id = intval($_POST['unit_id']);

        // Get existing array
        $existing = get_post_meta($bulletin_id, 'unit_bulletin_status', true);
        $existing = is_array($existing) ? $existing : [];

        $found = false;

        // Update if existing entry found
        foreach ($existing as &$entry) {
            if (isset($entry['unit_id']) && intval($entry['unit_id']) === $unit_id) {
                $entry['status'] = $status;
                $found = true;
                break;
            }
        }

        // Otherwise, add new one
        if (!$found) {
            $existing[] = [
                'unit_id' => $unit_id,
                'status'  => $status,
            ];
        }

        // Save serialized array
        update_post_meta($bulletin_id, 'unit_bulletin_status', $existing);
    }

    // (Keep your other updates like title, bulletin_number, file_id, etc., unchanged)

    wp_send_json_success([
        'message' => 'Technical bulletin updated successfully',
        'bulletin_id' => $bulletin_id
    ]);
}



public function update_bulletin_status_callback() {
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $status = isset($_POST['status']) ? intval($_POST['status']) : '';
    $status_date = isset($_POST['status_date']) ? sanitize_text_field($_POST['status_date']) : '';

    if (!$post_id) {
        wp_send_json_error(['message' => 'Invalid post ID']);
    }

    // Update ACF fields (or fallback to post meta)
    if (function_exists('update_field')) {
        update_field('status', $status, $post_id);
        update_field('status_date', $status_date, $post_id);
    } else {
        update_post_meta($post_id, 'status', $status);
        update_post_meta($post_id, 'status_date', $status_date);
    }

    wp_send_json_success(['message' => 'Saved successfully']);
}

















}
// Initialize the class
new Taes_Technical_Bulletins(); 