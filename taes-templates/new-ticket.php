<div class="ticket-container">
    <div class="tabs">
        <div class="tabs-group">
            <a href="/dashboard/my-tickets/" class="tab" onclick="openTab(event, 'open-tickets')">Active Tickets</a>
            <a href="/dashboard/my-tickets/" class="tab" onclick="openTab(event, 'closed-tickets')">Ticket History</a>
        </div>
        <a href="?new-ticket" class="create-ticket">+ Create New Ticket</a>
    </div>
    <?php                         
    $selected_unit_id = !empty($_GET['unit_id']) ? intval($_GET['unit_id']) : 0;
?>
    <div class="new-tkt">
        <?php
        $today = date('m/d/Y');
        $unit_codes = '';
        global $wpdb;
        $meta_key = 'unit_code';
        $units = $wpdb->get_results($wpdb->prepare("SELECT p.ID,  pm.meta_value AS unit_code 
	FROM $wpdb->posts p
	LEFT JOIN $wpdb->postmeta pm ON p.ID = pm.post_id
	WHERE p.post_type = %s
	AND p.post_status = 'publish'
	AND pm.meta_key = %s
	", 'taes_units', $meta_key));

$id = get_current_user_id();
$user  = get_userdata($id);
    $roles = (array) $user->roles;
    $is_customer = in_array('customer', $user->roles);

//     if ($is_customer) {

//  if (!empty($id)) {
    // $user_unit_ids = get_user_meta($id, 'account_manager');
    $user_unit_ids = get_user_meta($id, 'assigned_units');

    if (!is_array($user_unit_ids)) {
        $user_unit_ids = (array) $user_unit_ids;
    }
        // print_r($user_unit_ids);


    $meta_units = get_posts([
        'post_type'      => 'taes_units',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'fields'         => 'ids',
        'meta_query'     => [
            'relation' => 'OR',
            [
                'key'     => 'account_manager',
                'value'   => '"' . $id . '"',
                'compare' => 'LIKE'
            ],
            [
                'key'     => 'technical_support_engineer',
                'value'   => '"' . $id . '"',
                'compare' => 'LIKE'
            ],
            [
                'key'     => 'assigning_employee',
                'value'   => '"' . $id . '"',
                'compare' => 'LIKE'
            ],
            [
                'key'     => 'assigning_customer',
                'value'   => '"' . $id . '"',
                'compare' => 'LIKE'
            ],
            [
                'key'     => 'assigned_units',
                'value'   => '"' . $id . '"',
                'compare' => 'LIKE'
            ],
        ],
    ]);

    $combined_unit_ids = array_unique(array_merge($user_unit_ids, $meta_units));

    if (!empty($combined_unit_ids)) {
        $assigned_units = get_posts([
            'post_type'      => 'taes_units',
            'post__in'       => $combined_unit_ids,
            'posts_per_page' => -1,
            'post_status'    => 'publish',
        ]);
          }
        


        // }
    // }
    // else {

//  $assigned_units = get_posts([
//             'post_type'      => 'taes_units',
//             // 'post__in'       => $combined_unit_ids,
//             'posts_per_page' => -1,
//             'post_status'    => 'publish',
//             'orderby'        => 'title',
//             'order'          => 'ASC',
            
            
//         ]);

    // }

        ?>
        <div class="container">
            <h1 class="dashboard-title">Create A New Ticket</h1>
            <div class="ticket-info">
                <p>Ticket Created On: <span><?php echo esc_html($today); ?></span></p>
            </div>
            <form hx-post="<?php echo TAES_Utils::ajax_url(['action' => 'create_support_ticket_frontend']); ?>" hx-trigger="submit">
                <!-- <div class="form-group">
                    <label for="ticket-type">Ticket Type:*</label>
                    <select name="ticket-type" id="ticket-type">
                        <?php
                        // get all taxonomys from taes_tt
                        // $terms = get_terms(array('taxonomy' => 'taes_tt', 'hide_empty' => false,));
                        // foreach ($terms as $term) {
                        //     echo "<option value='{$term->slug}'>{$term->name}</option>";
                        // }
                        ?>
                    </select>

                </div> -->
                <div class="form-group">
                    <label for="ticket-title">Ticket Title:*</label>
                    <input type="text" id="ticket-title" name="ticket-title" required>
                </div>
                <div class="form-group">
                    <label for="unit-code">Unit Name:</label>
                   
                        <select id="unit-code" name="unit-code">
                        <option value="">Select Unit Name</option>
                        <?php
                        $selected_unit_id = isset($_GET['unit_id']) ? intval($_GET['unit_id']) : '';
                        
    // ✅ Sort units alphabetically by title
    // usort($assigned_units, function($a, $b) {
    //     return strcasecmp(trim($a->post_title), trim($b->post_title));
    // });



    
                        foreach ($assigned_units as $unit) {
                        $unit_id = $unit->ID;
                        $unit_title = trim($unit->post_title);

                        // Check if this unit should be selected
                        $selected = ($unit_id == $selected_unit_id) ? 'selected' : '';

                        echo "<option value='" . esc_attr($unit_id) . "' $selected>" . esc_html($unit_title) . "</option>";
                        }
                        ?>
                        </select>
                </div>
                <div class="form-group">
                      <input type="hidden" id="support_user_names_display" name="support_user" required radonly> 
                    <!-- <textarea id="support_user" name="support_user" required></textarea> -->
                     <input type="hidden" id="support_user" name="support_user[]" />
 <!-- <div id="support_user_names_display"></div> -->


                </div> 

                <div class="form-group">
                    <label for="message">Message:*</label>
                    <textarea id="message" name="message" required></textarea>
                </div>
                <div class="upload-preview"></div>
                <div id="upload_support_image" class="file-upload">
                    <div class="dz-message"> <span class="upload-icon">
                            <img src="/wp-content/uploads/2024/08/fileupload.png" alt="Upload Icon">
                        </span>
                        <p>Drag & Drop to Upload File</p>
                        <p>or</p>
                        <div class="file-btn">Browse Files</div>
                    </div>
                </div>
                <input type="hidden" name="attachments" id="attachments" value="">
                <div class=" form-control">
                    <button type="submit" class="submit-btn">Create Ticket</button>
                </div>

            </form>
        </div>
        <input type="hidden" name="attachments" id="attachments">
    </div>
    <script>
        Dropzone.autoDiscover = false;

        // Initialize Dropzone
        var myDropzone = new Dropzone("#upload_support_image", {
            url: "<?php echo $file_upload; ?>",
            maxFilesize: 100, // Maximum file size in MB
            acceptedFiles: ".jpg,.png,.pdf", // Accepted file types
            dictDefaultMessage: "Drag & Drop files here or click to select",
            addRemoveLinks: true,
            previewsContainer: ".upload-preview",

            // On successful file upload
            success: function(file, response) {
                let fileID = response.data.attachment_id;

                let attachmentsInput = document.getElementById('attachments');
                let currentValues = attachmentsInput.value;

                if (currentValues) {
                    attachmentsInput.value = currentValues + ',' + fileID;
                } else {
                    attachmentsInput.value = fileID;
                }

                file.fileID = fileID;
            },

            removedfile: function(file) {
                let fileID = file.fileID;

                if (file.previewElement) {
                    file.previewElement.parentNode.removeChild(file.previewElement);
                }

                if (fileID) {
                    jQuery.ajax({
                        url: "<?php echo $file_delete_url; ?>", 
                        type: "POST",
                        data: {
                            file_id: fileID
                        },
                        success: function(response) {
                            let attachmentsInput = document.getElementById('attachments');
                            let currentValues = attachmentsInput.value.split(',');

                            let index = currentValues.indexOf(fileID.toString());
                            if (index > -1) {
                                currentValues.splice(index, 1);
                            }

                            attachmentsInput.value = currentValues.join(',');
                        },
                        error: function() {
                            alert("Failed to delete the file on the server.");
                        }
                    });
                }
            }
        });
    </script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>


    <script>


jQuery(document).ready(function($) {
    $('#unit-code').on('change', function() {
        const unitId = $(this).val();

        if (!unitId) return;

        $.ajax({
            // url: ajaxurl,
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'get_support_member',
                unit_id: unitId
            },
            success: function(response) {
                if (response.success && response.data.length) {
                    const userIds = response.data.map(item => item.id);
                    $('#support_user').val(userIds); 

                    const names = response.data.map(item => item.name).join(', ');
                    $('#support_user_names_display').text(names); 
                } else {
                    $('#support_user').val('');
                    $('#support_user_names_display').text('No support assigned');
                }
            }
        });
    });
});


jQuery(document).ready(function($) {
    $('#unit-code').select2({
        placeholder: "Select Unit Name",
        allowClear: true
    });
});

</script>
<style>

.ast-button:focus, .ast-button:hover, .button:focus, .button:hover, button:focus, button:hover, input[type=button]:focus, input[type=button]:hover, input[type=reset]:focus, input[type=reset]:hover, input[type=submit]:focus, input[type=submit]:hover
 {
    color: #ffff !important;
    border-color: #111 !important;
}
    </style>