<?php 
// Technical Bulletins Top Header
echo TAES_Utils::render_top_header('technical-bulletin', 'technical-bulletin', 'Technical Bulletins');


$posts = get_posts([
    'post_type'      => 'technical-bulletin',
    'posts_per_page' => -1,
    'post_status'    => 'publish',
    'orderby'        => 'date',
    'order'          => 'DESC',
    'meta_query'     => [
        'relation' => 'OR',
        [
            'key'     => 'unit_ids',
            'value'   => $unit_id,   // direct match
            'compare' => '=',
        ],
        [
            'key'     => 'unit_ids',
            'value'   => '"' . $unit_id . '"', // serialized array match
            'compare' => 'LIKE',
        ],
    ],
]);
// echo '<pre>';
// print_r($posts);
// echo '</pre>';


$all_data = [];
if($posts) {
    foreach ($posts as $post) {
        $id = $post->ID;
        $title = $post->post_title;
        $bulletin_number = get_field('bulletin_number', $id);
        $status = TAES_Utils::get_status_text(get_field('status', $id));
        $status_value = get_field('status', $id);
$status_date_raw = get_field('status_date', $id);

// Check if it's a valid date (not empty and not "zero")
$is_valid_date = !empty($status_date_raw) && strtotime($status_date_raw);

// For input value (Y-m-d) — only if valid date
$status_date_value = $is_valid_date ? esc_attr(date('m-d-Y', strtotime($status_date_raw))) : '';

// For display in table (mm/dd/yyyy)
$status_date_display = $is_valid_date ? date('m/d/Y', strtotime($status_date_raw)) : '';


// $status_html = "
// <div class='status-edit-wrapper' data-bulletin-id='{$id}'>
//     <input type='hidden' name='bulletin_id' value='{$id}' />
//     <select class='tb-edit-status auto-save active' name='status'>
//         <option class= 'active' value='1' " . selected($status_value, 1, false) . ">Completed</option>
//         <option class= 'active' value='0' " . selected($status_value, 0, false) . ">Pending</option>
//         <option class= 'active' value='2' " . selected($status_value, 2, false) . ">In Progress</option>
//     </select>
// </div>
// ";



// $status_html = "
// <div class='status-edit-wrapper' data-bulletin-id='{$id}'>
//     <input type='hidden' name='bulletin_id' value='{$id}' />
//     <select class='tb-edit-status auto-save active' name='status'>
//         <option class='active' value='1' " . selected($status_value, 1, false) . ">Completed</option>
//         <option class='active' value='0' " . selected($status_value, 0, false) . ">Pending</option>
//         <option class='active' value='2' " . selected($status_value, 2, false) . ">In Progress</option>
//     </select>
// </div>
// ";




$meta = get_post_meta($id, 'unit_bulletin_status', true);

// Ensure it’s an array
$meta_array = is_array($meta) ? $meta : [];

// 🔹 Get current unit_id (for example from URL or loop)
$current_unit_id = isset($_GET['unit_id']) ? intval($_GET['unit_id']) : 0;

// Default status value
$status_value = '';

// 🔹 Loop through meta array to find status for this unit
foreach ($meta_array as $entry) {
    if (isset($entry['unit_id']) && intval($entry['unit_id']) === $current_unit_id) {
        $status_value = isset($entry['status']) ? intval($entry['status']) : '';
        break;
    }
}

// 🔹 Build your select box HTML
$status_html = "
<div class='status-edit-wrapper' data-bulletin-id='{$id}'>
    <input type='hidden' name='bulletin_id' value='{$id}' />
    <select class='tb-edit-status auto-save active' name='status'>
        <option class='active' value='1' " . selected($status_value, 1, false) . ">Completed</option>
        <option class='active' value='0' " . selected($status_value, 0, false) . ">Pending</option>
        <option class='active' value='2' " . selected($status_value, 2, false) . ">In Progress</option>
    </select>
</div>
";

$status_date = "
<div style='position: relative; display: inline-block;' data-bulletin-id='{$id}'>
    <input type='date' class='tb-edit-status-date auto-save' name='status_date'
           value='{$status_date_value}' 
           style='color: transparent; background: transparent; padding: 5px 8px; width: 120px;'
           oninput='updateDateDisplay(this)' 
           onchange='updateDateDisplay(this)' />
    <span class='date-display-span' style='position: absolute; left: 8px; top: 50%; transform: translateY(-50%); pointer-events: none; color: {$text_color}; font-size: 16px;'>{$display_text}</span>
</div>
";



$has_date = !empty($status_date_value) && $status_date_value !== '0000-00-00';
$display_text = $has_date ? $status_date_display : 'MM/DD/YYY';
$text_color = $has_date ? '#333' : '#999'; // Gray color for placeholder

$status_date = "
<div style='position: relative; display: inline-block;' data-bulletin-id='{$id}'>
    <input type='date' class='tb-edit-status-date auto-save' name='status_date'
           value='{$status_date_value}' 
           style='color: transparent; background: transparent;  padding: 5px 8px; width: 120px;' />
    <span style='position: absolute; left: 8px; top: 50%; transform: translateY(-50%); pointer-events: none; color: {$text_color}; font-size: 18px;'>{$display_text}</span>
</div>
";

// print_r($status_date_value);

        $issue_date = get_field('issue_date', $id);
        $issue_date = $issue_date ? date('m/d/Y', strtotime($issue_date)) : '';
        $file = get_field('file_url', $id);
        $file_url = is_array($file) && isset($file['url']) ? $file['url'] : $file;
        $file_size = is_array($file) && isset($file['filesize']) ? size_format($file['filesize'], 2) : '0 KB';
        $size = $file_size ? $file_size : '0 KB';
        $file_type = is_array($file) && !empty($file['subtype']) ? $file['subtype'] : '';
        $download_link = TAES_Utils::get_download_link($file_url);
          $date = get_the_date('m/d/Y', $id);
        // $action = "<div class='tb-action'>{$download_link}<div class='edit-icon'><a href='#' class='edit-bulletin' data-id='{$id}'>
        // <img src='" . get_stylesheet_directory_uri() . "/assets/images/edit-icon.svg' alt='Edit' style='min-width: 20px;'></a></div></div>";
        $action = "<div class='tb-action'>{$download_link}</div>";
        // $all_data[] = [
        //     '<input type="checkbox" class="select-item" name="selectItems[]" data-post_id="'.$id.'" value="'.$file_url.'">',
        //     $title,
        //     // $bulletin_number,
        //     // $status,
        //      $status_html,
        //     $status_date,
        //     "$file_type/$size",
        //     $date,
        //     $action
        // ];

      $all_data[] = [
    '<input type="checkbox" class="select-item" name="selectItems[]" data-post_id="'.$id.'" data-unit_id="'.$unit_id.'"
 value="'.$file_url.'">',
    $title,
    $status_html,
    $status_date,
    "$file_type/$size",
    $date,
    $action
];


    }
    $tb_headers = ['Select All', 'Name', 'Status Update', 'Status Date', 'Size', 'Upload Date', ''];
    // $tb_headers[0] = '<label for="select-technical-bulletin_table"><input type="checkbox" id="select-technical-bulletin_table" class="select-all">Select All</label>'; // make the first column checkbox header

 $tb_headers[0] = '
    <div style="display: flex; flex-direction: column; align-items: flex-start; gap: 6px; min-width: 160px; min-height: 60px;">
        <label for="select-technical-bulletin_table" style="font-weight: normal; display: flex; align-items: center; gap: 5px;    margin-bottom: 12px;
    cursor: pointer;">
            <input type="checkbox" id="select-technical-bulletin_table" class="select-all"> 
            <span>Select All</span>
        </label>

        <div style="display: flex; gap: 6px; align-items: center; width: 100%;">
            <select id="bulk-status-action" class="bulk-action-selector" name="bulk_status_action" 
                style="width: 110px; font-size: 13px; padding: 2px 6px;cursor: pointer;">
                <option value="Bulk actions">Bulk actions</option>
                <option value="completed">Completed</option>
                <option value="inprogress">In Progress</option>
                <option value="pending">Pending</option>
            </select>
            <button type="button" id="apply-bulk-status" class="button action" style="padding: 12px 12px;">Apply</button>
        </div>
    </div>
';

    echo TAES_Utils::create_table($tb_headers, $all_data, ['id' => 'technical-bulletin_table'], []);
    echo TAES_Utils::footerPerPage_pagination('technical-bulletin');
} else {
    echo TAES_Utils::get_template('not-found', ['content' => 'No technical bulletins found for this unit.']);
}

// Enqueue required WordPress scripts for media library
wp_enqueue_media();

// Localize script variables - must be before the script tag
wp_localize_script('jquery', 'taes_vars', array(
    'ajaxurl' => admin_url('admin-ajax.php'),
    'nonce' => wp_create_nonce('get_technical_bulletin_data_nonce'),
    'current_user_id' => get_current_user_id()
));
?>

<!-- Technical Bulletin Edit Modal Container - Empty by default, will be filled with AJAX -->
<div id="tb-edit-modal" class="tb-modal"></div>

<!-- Toast notification for success/error messages -->
<div id="tb-toast" class="tb-toast"></div>

<style>
/* Modal Styles */
.tb-modal {
    display: none;
    position: fixed;
    z-index: 999999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0,0,0,0.4);
}

.tb-modal-content {
    background-color: #fefefe;
    margin: 5% auto;
    padding: 20px;
    border: 1px solid #d9d9d9;
    border-radius: 5px;
    width: 500px;
    max-width: 90%;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
}

.tb-modal-close {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    max-width: 15px;
    order: 2;
    padding-bottom: 10px;
    align-content: center;
}

.tb-modal-close:hover,
.tb-modal-close:focus {
    color: black;
    text-decoration: none;
}

.tb-modal h3 {
    margin-top: 0;
    /* border-bottom: 1px solid #eee; */
    padding-bottom: 10px;
    width: calc(100% - 15px);
    order: 1;
    align-content: center;
}

form#tb-edit-form{
    border-top: 1px solid #eee;
    order:3;
    padding-top: 20px;
}

.form-field {
    margin-bottom: 15px;
}

.form-field label {
    display: block;
    margin-bottom: 5px;
    color: #6D6D6D;
    font-size: 16px;
    font-style: normal;
    font-weight: 400;
    line-height: normal;
}

.form-field input[type="text"],
.form-field input[type="date"],
.form-field select {
    width: 100%;
    padding: 8px;
    border: 1px solid #d9d9d9;
    border-radius: 0px;
}

.file-input-wrapper {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.file-display {
    flex: 1;
    min-width: 200px;
    padding: 8px;
    border: 1px solid #d9d9d9;
    border-radius: 0px;
    background: #f9f9f9;
    min-height: 20px;
    word-break: break-all;
    color: #474747;
}

.form-actions {
    margin-top: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

form#tb-edit-form .form-actions button.button-primary[type="submit"] {
    background: #E61E1E;
    border-radius: 0;
}

form#tb-edit-form .form-actions button.button-primary[type="submit"]:hover {
    background: #0064D2;
}

form#tb-edit-form .form-actions button.button.cancel-button{
    border-radius: 0;
}

form#tb-edit-form .form-actions button.button.cancel-button:hover {
    background: #E61E1E;
}

form#tb-edit-form button#tb-file-select {
    background: transparent;
    border: 1px solid #E61E1E;
    border-radius: 0;
    color: #E61E1E;
}

form#tb-edit-form button#tb-file-select:hover {
    background: #E61E1E;
    color: #fff;
}

.spinner {
    background: url(<?php echo admin_url('images/spinner.gif'); ?>) no-repeat;
    background-size: 20px 20px;
    display: inline-block;
    visibility: hidden;
    vertical-align: middle;
    opacity: 0.7;
    width: 20px;
    height: 20px;
    margin: 0 10px;
}

.spinner.is-active {
    visibility: visible;
}

.has-file {
    background-color: #f0f9ff !important;
    border-color: #90cdf4 !important;
}

/* Toast Notification Styles */
.tb-toast {
    position: fixed;
    bottom: 20px;
    right: 20px;
    background-color: #333;
    color: #fff;
    padding: 12px 20px;
    border-radius: 4px;
    z-index: 9999999;
    font-size: 14px;
    display: none;
    max-width: 300px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

.tb-toast.success {
    background-color: #4CAF50;
}

.tb-toast.error {
    background-color: #f44336;
}


.status-dropdown-container {
    position: relative;
    display: inline-block;
    text-align: left;
}

.status-display {
    background: none;
    border: none;
    font-weight: bold;
    color: #2e7d32; /* green for completed */
    cursor: pointer;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 5px;
}

.status-text.completed {
    color: #2e7d32;
}

.dropdown-arrow {
    font-size: 10px;
    margin-left: 5px;
}

.status-dropdown-menu {
    display: none;
    position: absolute;
    background: #fff;
    box-shadow: 0 2px 5px rgba(0,0,0,0.15);
    z-index: 100;
    padding: 10px;
    border-radius: 4px;
    top: 100%;
    left: 0;
}

.status-dropdown-container.show .status-dropdown-menu {
    display: block;
}

button:focus, .menu-toggle:hover, button:hover, .ast-button:hover, .ast-custom-button:hover .button:hover, .ast-custom-button:hover, input[type=reset]:hover, input[type=reset]:focus, input#submit:hover, input#submit:focus, input[type="button"]:hover, input[type="button"]:focus, input[type="submit"]:hover, input[type="submit"]:focus, form[CLASS*="wp-block-search__"].wp-block-search .wp-block-search__inside-wrapper .wp-block-search__button:hover, form[CLASS*="wp-block-search__"].wp-block-search .wp-block-search__inside-wrapper .wp-block-search__button:focus, body .wp-block-file .wp-block-file__button:hover, body .wp-block-file .wp-block-file__button:focus, .woocommerce-js a.button:hover, .woocommerce button.button:hover, .woocommerce .woocommerce-message a.button:hover, .woocommerce #respond input#submit:hover, .woocommerce #respond input#submit.alt:hover, .woocommerce input.button.alt:hover, .woocommerce input.button:hover, .woocommerce button.button.alt.disabled:hover, .wc-block-grid__products .wc-block-grid__product .wp-block-button__link:hover, [CLASS*="wc-block"] button:hover, .woocommerce-js .astra-cart-drawer .astra-cart-drawer-content .woocommerce-mini-cart__buttons .button:not(.checkout):not(.ast-continue-shopping):hover, .woocommerce-js .astra-cart-drawer .astra-cart-drawer-content .woocommerce-mini-cart__buttons a.checkout:hover, .woocommerce button.button.alt.disabled.wc-variation-selection-needed:hover, [CLASS*="wc-block"] .wc-block-components-button:hover, [CLASS*="wc-block"] .wc-block-components-button:focus
 {
    color: #2e7d32;
    background-color: #fff;
    border-color: #fff;
}
.edit-icon {
    max-width: 30%;
    margin: 0 auto;
}

.units .top-header .export-btn:hover {
    color: #fff !important;
        border-color: #046bd2;
}



/* Hide the default calendar icon */
input[type="date"]::-webkit-calendar-picker-indicator {
    opacity: 0;        /* hide but keep functional */
    cursor: pointer;
    width: 100%;       /* expand clickable area */
    height: 100%;
    position: absolute;
    left: 0;
    top: 0;
}

/* Remove extra spin/clear buttons */
input[type="date"]::-webkit-inner-spin-button,
input[type="date"]::-webkit-clear-button {
    display: none;
}

/* For Firefox */
input[type="date"] {
    -moz-appearance: textfield;
    position: relative;
    cursor: pointer; /* make whole box look clickable */
}
td.\34
 {
    text-transform: uppercase;
}


.ast-button:focus, .ast-button:hover, .button:focus, .button:hover, button:focus, button:hover, input[type=button]:focus, input[type=button]:hover, input[type=reset]:focus, input[type=reset]:hover, input[type=submit]:focus, input[type=submit]:hover {
    color: #6D6D6D!important;
    border-color: #6D6D6D!important;
    border: 1px solid;
}

</style>

<script>
    (function($){
        // Use WordPress admin-ajax URL directly from the localized variable
        var ajaxurl = "<?php echo admin_url('admin-ajax.php'); ?>";
        var isProcessing = false;
        
        // Media uploader instance
        var fileFrame;
        
        // Edit button click handler
        $(document).on('click', '.edit-bulletin', function(event){
            event.preventDefault();
            
            // Prevent multiple clicks
            if (isProcessing) return;
            isProcessing = true;
            
            // Get bulletin ID from data attribute
            var bulletinId = $(this).data('id');
            
            // Empty the modal container first
            $('#tb-edit-modal').empty();
            
            // Show modal first (with loading state)
            $('#tb-edit-modal').show().append('<div class="tb-modal-content"><div style="text-align: center; padding: 30px;"><div class="spinner is-active" style="float:none; margin:0 auto 15px;"></div><p>Loading bulletin data...</p></div></div>');
            
            // Load bulletin HTML via AJAX
            loadBulletinModal(bulletinId);
        });
        
        /**
         * Load bulletin modal HTML via AJAX
         */
        function loadBulletinModal(bulletinId) {
            // Get nonce safely from localized var
            var nonce = typeof taes_vars !== 'undefined' && taes_vars.nonce ? taes_vars.nonce : '';
            
            // Create AJAX request to get the complete modal HTML
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'get_technical_bulletin_data',
                    bulletin_id: bulletinId,
                    render_html: 'true',
                    _wpnonce: nonce
                },
                success: function(response) {
                    isProcessing = false;
                    if (response.success && response.data.html) {
                        // Replace the loading content with the actual modal content
                        $('#tb-edit-modal').html(response.data.html);
                        
                        // Initialize file selector and other event handlers
                        initModalEventHandlers();
                    } else {
                        showToast(response.data.message || 'Failed to load bulletin data', 'error');
                        $('#tb-edit-modal').hide();
                    }
                },
                error: function(xhr, status, error) {
                    isProcessing = false;
                    console.error('AJAX Error:', xhr.responseText);
                    showToast('An error occurred while loading data. Please try again.', 'error');
                    $('#tb-edit-modal').hide();
                }
            });
        }
        
        /**
         * Initialize modal event handlers after the HTML is loaded
         */
        function initModalEventHandlers() {
            // Close modal when clicking X or Cancel
            $('.tb-modal-close, .cancel-button').on('click', function() {
                $('#tb-edit-modal').hide();
            });
            
            // Close modal when clicking outside
            $(window).on('click', function(event) {
                if ($(event.target).is('.tb-modal')) {
                    $('#tb-edit-modal').hide();
                }
            });
            
            // File selection
            $('#tb-file-select').on('click', function(e) {
                e.preventDefault();
                
                // Check if wp.media is available
                if (typeof wp === 'undefined' || typeof wp.media !== 'function') {
                    console.error('WordPress Media Library is not available. Make sure wp_enqueue_media() is called.');
                    showToast('Media library is not available. Please contact your administrator.', 'error');
                    return;
                }
                
                // If frame exists, reopen it
                if (fileFrame) {
                    fileFrame.open();
                    return;
                }
                
                // Create WP media frame with custom parameters
                fileFrame = wp.media({
                    title: 'Select Document',
                    button: {
                        text: 'Use this document'
                    },
                    multiple: false,
                    library: {
                        type: ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']
                    }
                });
                
                // When document is selected
                fileFrame.on('select', function() {
                    var attachment = fileFrame.state().get('selection').first().toJSON();
                    
                    // Update hidden ID field and display filename
                    $('#tb-file-id').val(attachment.id);
                    $('#tb-file-display').text(attachment.filename).addClass('has-file');
                });
                
                fileFrame.open();
            });
            
            // Form submission
            $('#tb-edit-form').on('submit', function(e) {
                e.preventDefault();
                
                // Prevent double submission
                if (isProcessing) return;
                isProcessing = true;
                
                // Show spinner
                $('#tb-form-spinner').addClass('is-active');
                
                // Get form data
                var formData = new FormData(this);
                formData.append('action', 'update_technical_bulletin');
                
                // AJAX request
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        // Hide spinner
                        $('#tb-form-spinner').removeClass('is-active');
                        isProcessing = false;
                        
                        if (response.success) {
                            // Close modal
                            $('#tb-edit-modal').hide();
                            
                            // Show success message
                            // showToast('Technical bulletin updated successfully!', 'success');
                            
                            // Reload page to show updated data
                            setTimeout(function() {
                                location.reload();
                            }, 1000);
                        } else {
                            // showToast(response.data.message || 'Failed to update technical bulletin', 'error');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Update Error:', xhr.responseText);
                        
                        // Hide spinner
                        $('#tb-form-spinner').removeClass('is-active');
                        isProcessing = false;
                        // showToast('An error occurred while updating. Please try again.', 'error');
                    }
                });
            });
        }
        
        /**
         * Show toast notification
         * @param {string} message - Message to display
         * @param {string} type - 'success' or 'error'
         */
        function showToast(message, type) {
            // Create toast element if it doesn't exist
            var $toast = $('#tb-toast');
            
            // Set message and type
            $toast.text(message).removeClass('success error').addClass(type);
            
            // Show the toast
            $toast.fadeIn(300);
            
            // Hide after 3 seconds
            setTimeout(function() {
                $toast.fadeOut(300);
            }, 3000);
        }
        
        // Add escape key listener to close modal
        $(document).keyup(function(e) {
            if (e.key === "Escape") {
                $('#tb-edit-modal').hide();
            }
        });
    })(jQuery);
</script>
<!-- 
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Toggle dropdown
    document.querySelectorAll('.status-display').forEach(button => {
        button.addEventListener('click', function (e) {
            e.preventDefault();
            const container = e.currentTarget.closest('.status-dropdown-container');
            container.classList.toggle('show');

            // Close others
            document.querySelectorAll('.status-dropdown-container').forEach(other => {
                if (other !== container) other.classList.remove('show');
            });
        });
    });

    // Click outside closes dropdown
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.status-dropdown-container')) {
            document.querySelectorAll('.status-dropdown-container').forEach(container => {
                container.classList.remove('show');
            });
        }
    });

    // Handle edit click (optional - already works if handled globally)
    document.querySelectorAll('.edit-bulletin').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const postId = this.dataset.id;
            console.log("Edit clicked for post:", postId);
            // Trigger your modal or logic here
        });
    });
});
</script> -->

  <script>  
//   jQuery(document).ready(function($) {
//     // Listen for changes on auto-save fields
//     $('.auto-save').on('change', function() {
//         const $wrapper = $(this).closest('[data-bulletin-id]');
//         const bulletinId = $wrapper.data('bulletin-id');
//         // alert(bulletinId);

//         if (!bulletinId) return;

//         // Get field values
//         const status = $wrapper.find('select[name="status"]').val();
//         //  alert(status);
//         const status_date = $wrapper.find('input[name="status_date"]').val();
// // alert(status_date);
//         // Optional: add loading indicator
//         $wrapper.addClass('saving');

//         $.ajax({
//             // url: ajaxurl,
//              url: '<?php echo admin_url('admin-ajax.php'); ?>',
//             method: 'POST',
//             data: {
//                 action: 'update_technical_bulletin',
//                 bulletin_id: bulletinId,
//                 status: status,
//                 status_date: status_date,
//             },
//             success: function(response) {
//                 $wrapper.removeClass('saving');
//                 if (response.success) {
//                     // showToast('Auto-saved successfully.', 'success');
//                 } else {
//                     // showToast(response.data.message || 'Auto-save failed.', 'error');
//                 }
//             },
//             error: function() {
//                 $wrapper.removeClass('saving');
//                 // showToast('Error saving changes.', 'error');
//             }
//         });
//     });
// });





jQuery(document).ready(function($) {
    $('.auto-save').on('change', function() {
        const $wrapper = $(this).closest('[data-bulletin-id]');
        const bulletinId = $wrapper.data('bulletin-id');
        if (!bulletinId) return;

        const status = $wrapper.find('select[name="status"]').val();
        const status_date = $wrapper.find('input[name="status_date"]').val();

        // 🔹 Get current unit ID from URL (example: ?unit_id=1268)
        const urlParams = new URLSearchParams(window.location.search);
        const unitId = urlParams.get('unit_id');

        if (!unitId) {
            console.error('No unit_id found in URL.');
            return;
        }

        $wrapper.addClass('saving');

        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            method: 'POST',
            data: {
                action: 'update_technical_bulletin',
                bulletin_id: bulletinId,
                status: status,
                status_date: status_date,
                unit_id: unitId // ✅ new
            },
            success: function(response) {
                $wrapper.removeClass('saving');
                if (response.success) {
                    console.log('Saved successfully');
                } else {
                    console.error('Save failed', response.data);
                }
            },
            error: function() {
                $wrapper.removeClass('saving');
                console.error('AJAX error');
            }
        });
    });
});




function updateDateDisplay(input) {
    const span = input.nextElementSibling; // Get the span element
    const dateValue = input.value;
    
    if (dateValue) {
        // Convert YYYY-MM-DD to MM/DD/YYYY
        const dateParts = dateValue.split('-');
        const formattedDate = `${dateParts[1]}/${dateParts[2]}/${dateParts[0]}`;
        
        span.textContent = formattedDate;
        span.style.color = '#333';
        span.style.fontStyle = 'normal';
    } else {
        // No date selected, show placeholder
        span.textContent = 'MM/DD/YYYs';
        span.style.color = '#999';
        span.style.fontStyle = 'italic';
    }
}

// Add event listeners for immediate updates
document.addEventListener('input', function(e) {
    if (e.target.classList.contains('tb-edit-status-date')) {
        updateDateDisplay(e.target);
    }
});

document.addEventListener('change', function(e) {
    if (e.target.classList.contains('tb-edit-status-date')) {
        updateDateDisplay(e.target);
    }
});

jQuery(document).on('input change', '.tb-edit-status-date', function($) {
    const $input = $(this);
    const $span = $input.next('.date-display-span');
    const dateValue = $input.val();
    
    if (dateValue) {
        // Convert YYYY-MM-DD to MM/DD/YYYY
        const dateParts = dateValue.split('-');
        const formattedDate = `${dateParts[1]}/${dateParts[2]}/${dateParts[0]}`;
        
        $span.text(formattedDate)
             .css({'color': '#333', 'font-style': 'normal'});
    } else {
        $span.text('MM/DD/YYYY')
             .css({'color': '#999', 'font-style': 'italic'});
    }
});


jQuery(function($) {

    // --- 🔹 Select All functionality across all pages ---
    $(document).on('change', '#select-technical-bulletin_table', function() {
        const isChecked = $(this).is(':checked');

        if ($.fn.dataTable.isDataTable('#technical-bulletin_table')) {
            const table = $('#technical-bulletin_table').DataTable();

            // ✅ Loop over ALL rows (not just visible page)
            table.rows({ search: 'applied' }).nodes().to$().find('.select-item').prop('checked', isChecked);
        } else {
            $('.select-item').prop('checked', isChecked);
        }
    });

    // --- 🔹 Keep “Select All” checkbox synced ---
    $(document).on('change', '.select-item', function() {
        updateSelectAllState();
    });

    function updateSelectAllState() {
        if ($.fn.dataTable.isDataTable('#technical-bulletin_table')) {
            const table = $('#technical-bulletin_table').DataTable();
            const $allCheckboxes = table.rows({ search: 'applied' }).nodes().to$().find('.select-item');
            const total = $allCheckboxes.length;
            const checked = $allCheckboxes.filter(':checked').length;

            $('#select-technical-bulletin_table').prop('checked', total > 0 && total === checked);
        } else {
            const total = $('.select-item').length;
            const checked = $('.select-item:checked').length;
            $('#select-technical-bulletin_table').prop('checked', total > 0 && total === checked);
        }
    }

    // --- 🔹 Bulk Apply button ---
    $('#apply-bulk-status').on('click', function() {
        const selectedStatus = $('#bulk-status-action').val();

        if (!selectedStatus || selectedStatus === 'Bulk actions') {
            alert('Please choose a valid status to apply.');
            return;
        }

        const table = $.fn.dataTable.isDataTable('#technical-bulletin_table')
            ? $('#technical-bulletin_table').DataTable()
            : null;

        const bulletinData = [];

        // ✅ Collect all selected checkboxes across all pages
        if (table) {
            table.rows({ search: 'applied' }).nodes().to$().each(function() {
                const $checkbox = $(this).find('.select-item');
                if ($checkbox.prop('checked')) {
                    const postId = $checkbox.data('post_id');
                    const unitId = $checkbox.data('unit_id');
                    if (postId && unitId) {
                        bulletinData.push({ post_id: postId, unit_id: unitId });
                    }
                }
            });
        } else {
            $('.select-item:checked').each(function() {
                const postId = $(this).data('post_id');
                const unitId = $(this).data('unit_id');
                if (postId && unitId) {
                    bulletinData.push({ post_id: postId, unit_id: unitId });
                }
            });
        }

        if (bulletinData.length === 0) {
            alert('Please select at least one bulletin.');
            return;
        }

        if (!confirm(`Update ${bulletinData.length} bulletin(s) to "${selectedStatus}"?`)) {
            return;
        }

        $(this).prop('disabled', true).text('Applying...');

        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'taes_bulk_update_bulletin_unit_status',
                bulletin_data: bulletinData,
                status: selectedStatus
            },
            success: function(response) {
                if (response.success) {
                    alert(response.data.message || 'Statuses updated successfully.');
                    location.reload();
                } else {
                    alert('Error: ' + (response.data?.message || 'Unknown error'));
                }
            },
            error: function(xhr, status, error) {
                alert('AJAX request failed: ' + error);
            },
            complete: function() {
                $('#apply-bulk-status').prop('disabled', false).text('Apply');
            }
        });
    });

    // --- 🔹 Keep Select All synced after table redraw ---
    if ($.fn.dataTable.isDataTable('#technical-bulletin_table')) {
        $('#technical-bulletin_table').DataTable().on('draw.dt', function() {
            updateSelectAllState();
        });
    }

    // Initial sync after load
    setTimeout(updateSelectAllState, 500);
});



</script>