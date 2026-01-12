<?php

class TAES_Utils {

    public function __construct() {
        // Nothing Here
    }

    /**
     * Ajax URL for ajax call with Nonce
     * @param Array $query Additional query parameters to append to the URL
     * @param String $action The action name for the nonce (optional)
     * @return String The full AJAX URL with the nonce
     */
    public static function ajax_url($query = []) {
        // Generate the nonce
        $action = 'taes_customer_portal';
        $nonce = wp_create_nonce($action);

        // Add the nonce to the query array
        $query['nonce'] = $nonce;

        // Build the query string
        $query_str = '';
        if (is_array($query) && !empty($query)) {
            $query_str = '?' . http_build_query($query);
        }

        // Construct the full AJAX URL
        $ajax_url = admin_url("/admin-ajax.php") . $query_str;

        return $ajax_url;
    }


    /**
     * Get Template for Views
     */
    public static function get_template($template, $data = []) {
        $template_path = get_stylesheet_directory() . "/taes-templates/" . $template . '.php';

        if (!file_exists($template_path)) {
            return '';
        }

        extract($data);
        ob_start();
        require $template_path;
        $output = ob_get_clean();
        return $output;
    }

    /**
     * Create HTML Table
     * @param Array $headers Table Head Column Name 
     * @param Array $data Data for the table
     * @param Array $attributes Attributes for the table including class, id, or any other special attribute
     * @param Array $pagination Pagination details including current_page, total_pages, etc.
     * @return String Table HTML
     */
    public static function create_table($headers = [], $data = [], $attributes = [], $pagination = []) {
        // Start building the table attributes string
        $attr = "";
        $table_id_attr = '';
        $wrapper_class = '';
        $type = '';
        foreach ($attributes as $key => $value) {
            $attr .= $key . '="' . htmlspecialchars($value) . '" ';
            if ($key == 'id') {
                $table_id = htmlspecialchars($value);
                $table_id_attr = "id='$table_id' class='display'";
            }
            if ($key == 'wrapper_class') {
                $wrapper_class = htmlspecialchars($value);
            }
            if ($key == 'type') {
                $type = htmlspecialchars($value);
            }
        }
        // Start building the table HTML
        $html = "<div class='taes-table-wrap $wrapper_class '><table $table_id_attr class= 'units_new-pagination'>";
        if (!empty($headers)) {
            $html .= "<thead><tr>";
            foreach ($headers as $header) {
                $html .= "<th>" . $header . "</th>";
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

        // Add pagination controls
        $html .=  TAES_Utils::create_pagination($type, $pagination);
        // if ($total_pages > 1) {
        //   
        // }
        // Add Spinner for Loading and Indicators
        $html .= TAES_Utils::loader_spinner($type);
        $html .= "</div>";
        return $html;
    }


    /**
     * Create Pagination Links
     * @param int $current_page The current page number
     * @param int $total_pages The total number of pages
     * @param String $pagination_class The CSS class to apply to the pagination container
     * @return String Pagination HTML
     */
    private static function create_pagination($type = '', $pagination = []) {
        // Extract pagination details from the array
        $current_page = isset($pagination['current_page']) ? (int) $pagination['current_page'] : 1;
        $rows_per_page = isset($pagination['rows_per_page']) ? (int) $pagination['rows_per_page'] : 8;
        $total_pages = isset($pagination['total_pages']) ? (int) $pagination['total_pages'] :  1;
        $search_query = isset($pagination['search_query']) ? $pagination['search_query'] : "";
        $action = isset($pagination['action']) ? $pagination['action'] : "";
        $html = '';
        if ($total_pages <= 1) return $html;
        $html .= "<div class='pagination $type'>";

        // // Previous button
        if ($current_page > 1) {

            $prev_page = $current_page - 1;
            $ajax_url = TAES_Utils::pagination_ajax_url($prev_page, $action, $type, $search_query);
            $html .= "<a href='javascript:void(0)' hx-post='$ajax_url' hx-trigger='click tap touch' hx-target='.{$type}_table_wrap' hx-indicator='#loader-units' class='page-link'>‹</a>";
        }

        // Numbered pagination
        for ($i = 1; $i <= $total_pages; $i++) {
            $active_class = $i == $current_page ? 'active' : '';
            if ($active_class == 'active') {
                $html .= "<a href='javascript:void(0)' class='page-link $active_class'>$i</a>";
            } else {
                $ajax_url = TAES_Utils::pagination_ajax_url($i, $action, $type, $search_query);
                $html .= "<a href='javascript:void(0)' hx-post='$ajax_url' hx-trigger='click tap touch' hx-target='.{$type}_table_wrap' hx-indicator='#loader-units' class='page-link $active_class'>$i</a>";
            }
        }

        // Next button
        if ($current_page < $total_pages) {
            $next_page = $current_page + 1;
            $ajax_url = TAES_Utils::pagination_ajax_url($next_page, $action, $type, $search_query);
            $html .= "<a href='javascript:void(0)' hx-post='$ajax_url' hx-trigger='click tap touch' hx-target='.{$type}_table_wrap' hx-indicator='#loader-units' class='page-link'>›</a>";
        }

        $html .= "</div>";
        return $html;
    }

    private static function pagination_ajax_url($paged = 1, $action = 'taes_pagination', $type = '', $search_query = '') {
        $ajax_url = TAES_Utils::ajax_url([
            'action' => $action,
            'type' => $type,
            'search_query' => $search_query,
            'paged' => $paged
        ]);
        return $ajax_url;
    }

    /**
     * Search Form
     * @param String Search type is a unique type to define where to search.
     * @param Boolean is add search button or not
     * @param Array Attributes for the search including class id placeholder button text etc ...
     * @return String Search Form
     */
    public static function search_form($search_type = '', $is_button = true, $atts = []) {
        $placeholder = !empty($atts['placeholder']) ? $atts['placeholder'] : "Search...";
        $button_text = !empty($atts['button_text']) ? $atts['button_text'] : 'Search';
        $hx_action = !empty($atts['hx_action']) ? $atts['hx_action'] : [];
        // $form_attributes = !empty($atts['form_attributes']) ? $atts['form_attributes'] : '';

        $hx_url = !empty($hx_action['url']) ? $hx_action['url'] : '#';
        $trigger = !empty($hx_action['trigger']) ? $hx_action['trigger'] : '#';
        $target = !empty($hx_action['target']) ? $hx_action['target'] : '#';
        $swap = !empty($hx_action['swap']) ? $hx_action['swap'] : 'innerHTML';
        $indicator = !empty($hx_action['indicator']) ? $hx_action['indicator'] : '';


        $html = "";
        $html .= "<form id='search-$search_type'  hx-post='$hx_url' hx-target='$target' hx-trigger='$trigger' hx-swap='$swap' hx-indicator='$indicator' > ";
        $html .= "<div class='search-box search-$search_type'>";
        $html .= "<input type='search' class='search-field-$search_type' placeholder='$placeholder' name='ts' data-type='$search_type' />";
        if ($is_button == true) {
            $html .= "<button type='submit' class='search_button'>$button_text</button>";
        }
        $html .= "</div>";
        $html .= "</form>";
        return $html;
    }


    public static function get_date_format($dateStr) {
        return date('m/d/Y', strtotime($dateStr));
    }

     public static function get_download_link($url) {
        $file_url = !empty($url) ? $url : 'javascript:void(0);';
        $download_attr = !empty($url) ? "download" : 'onclick="alert(\'Download recourse non found!\')"';
        $img = get_stylesheet_directory_uri() . '/assets/images/download.svg';
        $link = "<a href='$file_url' {$download_attr} class='download-pdf download-link'>
            <img src='$img' class='download-icon' />
        </a>";
        return $link;
    }

    public static function footerPerPage_pagination($type = 'report') {
        ob_start(); ?>
        <div class="table_footer">
            <div class="per_page">
                <select id="<?php echo $type; ?>_per_page">
                    <option value="1">1</option>
                    <option value="8" selected>8</option>
                    <option value="12">12</option>
                    <option value="18">18</option>
                    <option value="24">24</option>
                    <option value="48">48</option>
                </select>
                <label for="<?php echo $type; ?>_per_page">Per Page</label>
            </div>
        </div>
    <?php return ob_get_clean();
    }

    public static function process_reports($reports, $data_type) {
        $result = [];
        foreach ($reports as $report) {
            $report_file = $report['file'] ?? $report['report_file'];
            $size = !empty($report_file['filesize']) ? size_format($report_file['filesize']) : '0B';
            $subtype = !empty($report_file['subtype']) ? $report_file['subtype'] : '-';
            $date = TAES_Utils::get_date_format($report['date']);
            $file_url = !empty($report_file['url']) ? $report_file['url'] : '#';
            $download_link = TAES_Utils::get_download_link($file_url);
            $select_field = '<input class="select-item" name="selectItems[]" data-type="' . $data_type . '" value="' . $file_url . '" type="checkbox">';

            if (!empty($report['status'])) {
                $status_text = strtolower($report['status']) == 'completed' ? '<span class="completed">' . $report['status'] . '</span>' : '<span class="no-completed">' . $report['status'] . '</span>';
                $status_date = TAES_Utils::get_date_format($report['status_date']);
                $result[] = [$select_field, $report['name'], $status_text, $status_date, "$subtype/$size", $date, $download_link];
            } else {
                $result[] = [$select_field, $report['name'] ?? $report['report_name'], "$subtype/$size", $date, $download_link];
            }
        }
        return $result;
    }

    public static function render_top_header($data_type, $table_id, $placeholder = '', $button_text = 'Export File List') {
        $download_action =  "download_multiple_files";
        return '
            <div class="top-header">
                <div class="search-wrap">
                    <input type="search" class=" search-field ' . $data_type . '-search" data-type="' . $data_type . '" placeholder="Search ' . ucfirst($placeholder) . ' for..">
                </div>
                <a href="javascript:void(0)" data-type="' . $data_type . '" class="comm-btn-cls filter-btn">Filter By</a>
                <a href="javascript:void(0)" data-type="' . $data_type . '" class="comm-btn-cls sort-btn">Sort By</a>
                <a 
                    href="javascript:void(0)" 
                    data-type="' . $data_type . '"              
                    class="comm-btn-cls download-btn download-all-selected">
                    Download Selected
                </a>
                <button data-type="' . $data_type . '" class="export-btn ' . $data_type . '_export">' . $button_text . '</button>
            </div>';
    }

    public static function loader_spinner($ltype = '') {
        $html = "";
        $type = !empty($ltype) ? $ltype : 'loading';
        $loader_icon = get_stylesheet_directory_uri() . '/assets/images/floader.svg';
        $html .= "<div id='loader-$type' class='floader htmx-indicator $type'><img src='$loader_icon' class='loader_icon' /></div>";
        return $html;
    }

    // Support Utils 
    public static function get_status_text($status_text) {
        switch ($status_text) {
            case 'closed':
                $status = '<span class="status status-closed">Closed</span>';
                break;
            case 'in-review':
                $status = '<span class="status status-in-review">In Review</span>';
                break;
            case 'resolved':
                $status = '<span class="status status-resolved">Resolved</span>';
                break;
			case 1:
//                 $status = '<span class="status status-active"><p style="color:#508E00;text-transform: capitalize;">Completed<i class="fas fa-chevron-down" style="#508E00;font-size: 12px;margin-left: 7px;"></i>
// </p></span>';
                $status = '<span class="status status-active"><p style="color:#508E00;text-transform: capitalize;">Completed</p></span>';
                break;
			case 0:
                $status = '<span class="status status-inactive">Inactive</span>';
                break;
            default:
                $status = '<span class="status status-open">Open</span>';
                break;
        }
        return $status;
    }

    public static function add_message($support_id, $message, $sender_id, $attachment_id = null) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'support_messages';
        $escaped_message = $message;



$first_name = get_user_meta($sender_id, 'first_name', true);
$last_name  = get_user_meta($sender_id, 'last_name', true);

// Combine if you want full name
$full_name = trim($first_name . ' ' . $last_name);

        $wpdb->insert(
            $table_name,
            [
                'ticket_id' => $support_id,
                'message' => $escaped_message,
                'attachment_id' => $attachment_id,
                'sender_id' => $sender_id,
                'username' => $full_name,
            ]
        );
        return $wpdb->insert_id;
    }

    public static function delete_message($support_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'support_messages';
        $wpdb->delete(
            $table_name,
            ['ticket_id' => $support_id]
        );
        return $wpdb->rows_affected;
    }

    public static function message_box($message, $support_member_id = 0) {

        $sender_id = $message->sender_id;
        $message_content = $message->message;
        $attachment_id = 0;
        $attachment_ids = array();


        if (!empty($message->attachment_id)) {
            $attachment_ids = explode(',', $message->attachment_id);
        }
        $avatar_url = get_avatar_url($sender_id, ['size' => 40]);
        $message_class = $sender_id == $support_member_id ? 'support' : 'member';
        ob_start();
    ?>
        <div class="message <?php echo $message_class; ?>">
            <div class="message-avatar">
                <img src="<?php echo esc_url($avatar_url); ?>" alt="Avatar">
            </div>
            <div class="message-content">
                <?php
                if (!empty($message_content)) {
                    echo "<p>{$message_content}</p>";
                }
                ?>
                <?php if ($attachment_ids) {
                    // Check if the attachment is an image
                    foreach ($attachment_ids as $attachment_id) {
                        $is_image = false;
                        if ($attachment_id) {
                            $filetype = wp_check_filetype(wp_get_attachment_url($attachment_id));
                            $is_image = strpos($filetype['type'], 'image') !== false;

                            $attachment_url = $is_image == true ? wp_get_attachment_url($attachment_id) : get_stylesheet_directory_uri() . '/assets/images/file.png'; ?>
                            <a class="attachment-thumb <?php echo $is_image == true && is_admin() ? 'dtPopup mfp-image' : ''; ?>" href="<?php echo esc_url(wp_get_attachment_url($attachment_id)); ?>" <?php echo $is_image == false ? 'target="_blank"' : '' ?>>
                                <img src="<?php echo $attachment_url; ?>" alt="Attachment">
                            </a>
                <?php
                        }
                    }
                } ?>
                <!-- <span class="message-time"><?php echo human_time_diff(strtotime($message->timestamps), current_time('timestamp')) . ' ago'; ?></span> -->
                 <?php 
                //  print_r($message);
                 $user_info = get_userdata($message->sender_id);
// print_r($message);
                   $first_name = get_user_meta($user_info->ID, 'first_name', true);
            $last_name = get_user_meta($user_info->ID, 'last_name', true);
            $email = get_user_meta($user_info->ID, 'user_email', true);
            // echo 'email';
            // echo '<pre>';
            // print_r($user_info);
            // echo '</pre>';
            // Create full name - fallback to display_name if first/last not available
            if (!empty($first_name) || !empty($last_name)) {
                $full_name = trim($first_name . ' ' . $last_name);
            } else {
                $full_name = $user->display_name;
            }
                // $customer_name = $user_info ? $user_info->display_name : 'Unknown';
                $customer_name = $user_info ? $full_name : 'Unknown';
                
                ?>
                <span class="message-time"><?php echo self::formatted_time($message->timestamps); ?></span><br>
                <!-- <span class="message-time">Support Member:<?php //echo $support_member_id > 0 ? get_userdata($support_member_id)->display_name : 'Not assigned yet';
 ?></span> -->
                <!-- <span class="sender_name" style="font-weight:bold;"><?php echo $customer_name;
 ?></span> -->

 <span class="sender_name" style="font-weight:bold;">
    <?php 
        echo !empty($message->username) 
            ? esc_html($message->username) 
            : esc_html($customer_name); 
    ?>
</span>
            </div>
        </div>
    <?php
        return ob_get_clean();
    }

    public static function message_input_box($ticket_id) {
        ob_start(); ?>
        <div class="file-upload-preview"></div>
        <div id="taes_support_message_form">
            <div class="message-input">
                <textarea id="taes_new_message"  name="taes_new_message" data-ticketId="<?php echo $ticket_id; ?>" onkeydown="triggerCtrlEnter(event)" placeholder="Write a Message..."></textarea>
                <input type="file" id="taes_new_attachment" name="taes_new_attachment" style="display: none;" onchange="uploadCurrentFile(this)">
                <button type="button" class="attach-button" onclick="document.getElementById('taes_new_attachment').click();">
                    <img src="<?php echo get_stylesheet_directory_uri() . '/assets/images/attachment.svg'; ?>" alt="Attach">
                </button>
                <input type="hidden" name="attachment_id" id="attachment_id" value="">
                <button type="button" class="send-button" onclick="sendMessage(<?php echo $ticket_id; ?>)">
                    <img src="<?php echo get_stylesheet_directory_uri() . '/assets/images/send.svg'; ?>" alt="Send">
                </button>
            </div>
        </div>
        <script>
            scrollToBottom();

            function triggerCtrlEnter(event) {
                // get ticket id from data-ticketId
                const ticketId = jQuery('#taes_new_message').data('ticketid');
                // If Ctrl+Enter is pressed
                if (event.ctrlKey && event.key === 'Enter') {
                    sendMessage(ticketId);
                }
            }

            function uploadCurrentFile(input) {
                const file = input.files[0];
                let formData = new FormData();
                formData.append('taes_new_attachment', file);
                formData.append('action', 'upload_attachment');

                jQuery.ajax({
                    url: "<?php echo admin_url('admin-ajax.php'); ?>",
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        console.log(response);
                        jQuery('.file-upload-preview').append(response.data.html);
                        jQuery('#attachment_id').val(addAttachmentValue(response.data.attachment_id));
                    },
                    error: function(xhr, status, error) {
                        console.error('Error uploading file:', error);
                    }
                });
            }

            function addAttachmentValue(attachmentId) {
                // check if value already exists
                const existingValue = jQuery('#attachment_id').val();
                if (existingValue.includes(attachmentId)) {
                    return existingValue;
                } else {
                    return existingValue + ' ' + attachmentId + ',';
                }
            }

            function sendMessage(ticketId) {
                const message = jQuery('#taes_new_message').val();
                const attachmentId = jQuery('#attachment_id').val();

                if (message.trim() === '') {
                    alert('Please enter a message.');
                    return;
                }

                let data = {
                    action: 'send_support_message',
                    ticket_id: ticketId,
                    message: message,
                    attachment_id: attachmentId,
                };

                jQuery.post("<?php echo admin_url('admin-ajax.php'); ?>", data, function(response) {
                    if (response.success) {
                        // Append the new message to the message box
                        jQuery('#messageBox').append(response.data.html);
                        jQuery('#taes_new_message').val(''); // Clear the textarea
                        jQuery('#attachment_id').val(''); // Clear the attachment ID
                        jQuery('.file-upload-preview').html(''); // Clear the file preview
                        setTimeout(() => {
                            scrollToBottom();
                        }, 100);
                    } else {
                        alert(response.data.message);
                    }
                });
            }

            function scrollToBottom() {
                var chatBox = jQuery('#messageBox');
                chatBox.scrollTop(chatBox[0].scrollHeight);
            }


            function removeAttachment(attachmentId) {
                if (confirm('Are you sure you want to remove')) {
                    let data = {
                        action: 'delete_attachment',
                        attachment_id: attachmentId,
                    };
                    jQuery.post("<?php echo admin_url('admin-ajax.php'); ?>", data, function(response) {
                        if (response.success) {
                            // Remove the attachment id from for hidden field
                            jQuery('#attachment_id').val(removeAttachmentValue(attachmentId));
                            // Remove the file preview element from the DOM
                            jQuery(`.file-upload-preview .attachment-preview[data-attId="${attachmentId}"]`).remove() // Clear the file preview
                        } else {
                            alert('Error removing attachment.');
                        }
                    });
                }
            }

            function removeAttachmentValue(attachmentId) {
                const existingValue = jQuery('#attachment_id').val();
                return existingValue.replace(attachmentId + ',', '').replace(attachmentId, '');
            }


jQuery(document).ready(function($) {
    
    // Function to check if support member is selected
    function isSupportMemberSelected() {
        var supportMemberValue = null;
        
        // Check for select dropdown
        var selectField = $('select[name*="field_66cf178c5a071"], select[id*="field_66cf178c5a071"]');
        if(selectField.length > 0) {
            supportMemberValue = selectField.val();
        }
        
       
        
        
        
       
        
        return supportMemberValue && supportMemberValue !== '' && supportMemberValue !== '0';
    }
    
    // Override the sendMessage function
    var originalSendMessage = window.sendMessage;
    // window.sendMessage = function(id) {
    //     if(!isSupportMemberSelected()) {
    //         alert('Please select a support member');
    //         return false;
    //     }
        
    //     // Call original function if validation passes
    //     if(typeof originalSendMessage === 'function') {
    //         return originalSendMessage(id);
    //     }
    // };
    if (document.body.classList.contains('wp-admin')) {
    window.sendMessage = function(id) {
        if (!isSupportMemberSelected()) {
            alert('Please select a support member');
            return false;
        }

        if (typeof originalSendMessage === 'function') {
            return originalSendMessage(id);
        }
    };
}
    
    // Alternative: Handle click event directly on send button
    // $(document).on('click', '.send-button', function(e) {
    //     if(!isSupportMemberSelected()) {
    //         alert('Please select a support member');
    //         e.preventDefault();
    //         e.stopPropagation();
    //         return false;
    //     }
    // });
    
});



        </script>
<?php
        return ob_get_clean();
    }


    public static function upload_file($file) {
        // Check if the file exists
        // if (!file_exists($file)) {
        //     return ['error' => 'File does not exist.'];
        // }

        // Handle the uploaded file using WordPress's wp_handle_upload function
        $uploaded_file = wp_handle_upload($file, ['test_form' => false]);

        if (isset($uploaded_file['error'])) {
            // If there's an error during the upload, return the error message
            return ['error' => $uploaded_file['error']];
        } else {
            // If the file was uploaded successfully, insert it as an attachment
            $attachment_id = wp_insert_attachment([
                'guid'           => $uploaded_file['url'],
                'post_mime_type' => $uploaded_file['type'],
                'post_title'     => sanitize_file_name($uploaded_file['file']),
                'post_content'   => '',
                'post_status'    => 'inherit'
            ]);

            if (!is_wp_error($attachment_id)) {
                // Generate the attachment metadata and update the attachment
                require_once(ABSPATH . 'wp-admin/includes/image.php');
                $attachment_data = wp_generate_attachment_metadata($attachment_id, $uploaded_file['file']);
                wp_update_attachment_metadata($attachment_id, $attachment_data);

                // Return attachment details
                return [
                    'attachment_id' => $attachment_id,
                    'attachment_url' => wp_get_attachment_url($attachment_id),
                    'is_image' => strpos(wp_check_filetype(wp_get_attachment_url($attachment_id))['type'], 'image') !== false
                ];
            } else {
                return ['error' => 'Failed to insert attachment.'];
            }
        }
    }

    public static function userDisplayName($user_id) {
        $user = get_userdata($user_id);
        return !empty($user->display_name) ? $user->display_name :  "N/A";
    }

    // public static function get_last_message_date($ticket_id) {
    //     global $wpdb;
    //     $table_name = $wpdb->prefix . 'support_messages';
    //     $result = $wpdb->get_var("SELECT MAX(timestamps) FROM $table_name WHERE ticket_id = $ticket_id");

    //     if ($result) {
    //         // Convert the result into the desired format (MM/DD/YYYY 00:00AM/PM)
    //         $formatted_date = date('m/d/Y h:iA', strtotime($result));
    //         return $formatted_date;
    //     }

    //     return null;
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

    public static function get_posts_by_status($status = '', $compare = '=') {
        global $wpdb;

        $table_posts = $wpdb->posts;
        $table_postmeta = $wpdb->postmeta;

        // Handle empty status or invalid comparison
        if (empty($status) || !in_array($compare, array('=', '!=', '>', '<', '>=', '<='))) {
            return array(); // Return empty result if no status is provided or invalid comparison
        }

        // Prepare the SQL query
        $query = $wpdb->prepare("
        SELECT DISTINCT p.ID, p.post_title
        FROM $table_posts p
        INNER JOIN $table_postmeta pm ON p.ID = pm.post_id
        WHERE p.post_type = %s
        AND pm.meta_key = 'status'
        AND pm.meta_value $compare %s
        AND p.post_status != 'trash'
    ", 'taes_support', $status);

        // Execute the query and return the results
        return $wpdb->get_results($query);
    }

    //get sorting message ticket ids
    public static function get_sorting_message_ticket_ids($order_by = 'ASC') {
        global $wpdb;
        $table_name = $wpdb->prefix . 'support_messages';

        // Query to get ticket_id sorted by the last message's timestamp
        $result = $wpdb->get_results("
        SELECT ticket_id 
        FROM $table_name 
        GROUP BY ticket_id 
        ORDER BY MAX(timestamps) $order_by
    ");

        if ($result) {
            return array_map(function ($item) {
                return $item->ticket_id;
            }, $result);
        }
        return array();
    }


    public static function formatted_time($timestamps) {
        return date('m/d/Y h:iA', strtotime($timestamps));
    }

    
}
