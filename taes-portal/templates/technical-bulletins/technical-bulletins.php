<div class="wrap">
<div class="bulletins-list">
    <div class="list-header">
        <h1>Technical Bulletins</h1>
        <div class="header-buttons">
            <button class="button button-primary"
                hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'load_technical_bulletins_contents', 'key' => 'new_bulletin']); ?>"
                hx-target=".taes-content-main">
                Add New Bulletin
            </button>
            <button type="button"
                class="button export-button"
                id="export-technical-bulletins"
                onclick="exportTechnicalBulletins(event)">
                <span class="dashicons dashicons-download"></span> Export CSV
            </button>
        </div>
    </div>

    <div class="bulletins-filters">
        <div class="filter-group">
            <label for="search">Search Bulletins</label>
            <input type="text"
                id="search"
                name="search"
                placeholder="Search by title or bulletin number..."
                value="<?php echo !empty($_REQUEST['search']) ? esc_attr($_REQUEST['search']) : ''; ?>"
                class="regular-text">
        </div>

        <div class="filter-group">
            <label for="unit">Filter by Unit</label>
            <select name="unit" id="unit" class="select2">
                <option value="">All Units</option>
                <?php
                $units = get_posts([
                    'post_type' => 'taes_units',
                    'posts_per_page' => -1,
                    'orderby' => 'title',
                    'order' => 'ASC'
                ]);
                foreach ($units as $unit): 
            //             $unit_code = get_field('unit_code', $unit->ID); // or get_post_meta($unit->ID, 'unit_code', true)
          
            //  if (empty($unit_code) || trim($unit_code) === '-') {
            //         continue;
            //         }


            $unit_code_field = get_field('unit_code', $unit->ID);

if (is_string($unit_code_field)) {
    $unit_code = trim($unit_code_field);
} elseif ($unit_code_field instanceof WP_User) {
    $unit_code = $unit_code_field->user_login; // or display_name
} elseif ($unit_code_field instanceof WP_Post) {
    $unit_code = get_post_meta($unit_code_field->ID, 'unit_code', true);
} else {
    $unit_code = ''; // fallback
}


                    

                
                ?>
                   
                    <option value="<?php echo esc_attr($unit->ID); ?>"
                        <?php echo (!empty($_REQUEST['unit']) && $_REQUEST['unit'] == $unit->ID) ? 'selected' : ''; ?>>
                        <?php echo esc_html(get_post_meta($unit->ID, 'unit_code', true)); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-actions">
            <button class="button"
                hx-get="<?php echo Utils::htmx_ajax_url([
                            'action' => 'load_technical_bulletins_contents',
                            'key' => 'technical-bulletin'
                        ]); ?>"
                hx-include="#search,#unit,#status,#date_from,#date_to"
                hx-target=".taes-content-main"
                hx-indicator="#filter-loading">
                Apply Filters
            </button>
            <button class="button" onclick="resetBulletinFilters()">Reset</button>
            <div id="filter-loading" class="htmx-indicator">
                <span class="spinner is-active"></span>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <?php if (!empty($bulletins)): ?>
            <table id="tcb_table" class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Unit</th>
                        <th>File</th>
                        <th>Status</th>
                        <th>Date</th>
                       <!-- <th>Actions</th> -->
                    </tr>
                </thead>
                <tbody id="bulletins-table-body">
                    <?php foreach ($bulletins as $bulletin): 
                        
                      
                        if(!empty($bulletin['title'])) { ?>
                        <tr id="bulletin-row-<?php echo esc_attr($bulletin['id']); ?>">
                            <td><a href="javascript:void(0)" hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'load_technical_bulletins_contents', 'key' => 'edit_bulletin', 'bulletin_id' => $bulletin['id']]); ?>"
                                    hx-target=".taes-content-main" hx-swap="innerHTML"><?php echo esc_html($bulletin['title']); ?></a></td>
                          <!-- <td>
    <?php
    // if (!empty($bulletin['unit_ids'])) {

    //     // Convert to array if it's not already
    //     $unit_ids = is_array($bulletin['unit_ids']) 
    //         ? $bulletin['unit_ids'] 
    //         : [$bulletin['unit_ids']];

    //     $unit_codes = [];
        
    //     foreach ($unit_ids as $unit_id) {
    //         $unit_code = get_field('unit_code', $unit_id);
    //         if ($unit_code) {
    //             $unit_codes[] = $unit_code;
    //         }
    //     }

    //     $total_ids = count($unit_ids);
    //     $total_number_of_units = count($unit_codes);

    //     echo $total_ids . ' Units';
    //     // echo !empty($unit_codes) ? esc_html(implode(', ', $unit_codes)) : 'No unit code';

    // } else {
    //     echo 'No units assigned';
    // }
    ?>
</td> -->
<td>
<?php
if (!empty($bulletin['id'])) {

    $post_id = $bulletin['id'];

    // Try ACF first
    $unit_ids = get_field('unit_ids', $post_id);

    // Fallback to raw meta (some stored serialized / as single ID)
    if (empty($unit_ids) || !is_array($unit_ids)) {
        $unit_ids = get_post_meta($post_id, 'unit_ids', true);

        if (is_serialized($unit_ids)) {
            $unit_ids = maybe_unserialize($unit_ids);
        } elseif (is_string($unit_ids) && strpos($unit_ids, ',') !== false) {
            $unit_ids = array_map('trim', explode(',', $unit_ids));
        } elseif (is_numeric($unit_ids)) {
            $unit_ids = [$unit_ids];
        } elseif (!is_array($unit_ids)) {
            $unit_ids = [];
        }
    }

    $unit_ids = array_filter($unit_ids, function($id) {
        return is_numeric($id) && intval($id) > 0;
    });

    $total_units = count($unit_ids);
    echo $total_units . ' Units';

} else {
    echo 'No units assigned';
}
?>
</td>

<!-- <td>
    <?php
    // Get the ACF file field (file_url)
    $file = get_field('file_url', $bulletin['id']);

    // Extract URL and filename safely
    $file_url  = is_array($file) && isset($file['url']) ? $file['url'] : '';
    $file_name = is_array($file) && isset($file['filename']) ? $file['filename'] : '';

    if ($file_url && $file_name): ?>
        <a href="<?php echo esc_url($file_url); ?>" target="_blank">
            <?php echo esc_html($file_name); ?>
        </a>
    <?php else: ?>
        No file uploaded
    <?php endif; ?>
</td> -->
<td>
    <?php
    global $wpdb;
    $post_id = $bulletin['id']; // Use your post ID here

    $file_url  = '';
    $file_name = '';

    // 1️⃣ Try to get ACF document_upload field (may return array or ID)
    $document_upload = get_field('document_upload', $post_id);

    // If ACF field is numeric (attachment ID)
    if ($document_upload && is_numeric($document_upload)) {
        $attachment_id = intval($document_upload);
    } else {
        // Maybe you store attachment ID in custom meta (like 'file_url')
        $attachment_id = $wpdb->get_var($wpdb->prepare("
            SELECT meta_value 
            FROM {$wpdb->postmeta} 
            WHERE post_id = %d AND meta_key = 'file_url'
        ", $post_id));
    }

    // 2️⃣ If we found an attachment ID, get its file path
    if ($attachment_id && is_numeric($attachment_id)) {
        $attached_file = $wpdb->get_var($wpdb->prepare("
            SELECT meta_value 
            FROM {$wpdb->postmeta} 
            WHERE post_id = %d AND meta_key = '_wp_attached_file'
        ", intval($attachment_id)));

        if ($attached_file) {
            $upload_dir = wp_upload_dir();
            $file_url  = trailingslashit($upload_dir['baseurl']) . $attached_file;
            $file_name = basename($attached_file);
        }
    }

    // 3️⃣ If still no URL, try ACF array format fallback
    if (!$file_url && is_array($document_upload)) {
        $file_url  = $document_upload['url'] ?? '';
        $file_name = $document_upload['filename'] ?? '';
    }

    // 4️⃣ Display result
    if ($file_url) {
        echo '<a href="' . esc_url($file_url) . '" target="_blank">' . esc_html($file_name) . '</a>';
    } else {
        echo 'No file uploaded';
    }
    ?>
</td>

                            <td><?php echo Utils::get_status_text($bulletin['status']); ?></td>
                             <?php    $bulletin_date = date("m/d/Y", strtotime($bulletin['date'])); ?>
                            <td><?php echo esc_html($bulletin_date); ?></td>
                           <!--- <td class="actions">
                                <button class="button"
                                    hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'load_technical_bulletins_contents', 'key' => 'edit_bulletin', 'bulletin_id' => $bulletin['id']]); ?>"
                                    hx-target=".taes-content-main">
                                    <span class="dashicons dashicons-edit"></span>
                                    Edit
                                </button>
                            </td> --->
                        </tr>
                    <?php  } endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-items">
                <?php if (!empty($_REQUEST['search']) || !empty($_REQUEST['unit']) || !empty($_REQUEST['status']) || !empty($_REQUEST['date_from']) || !empty($_REQUEST['date_to'])): ?>
                    No bulletins found matching the selected filters.
                <?php else: ?>
                    No bulletins found. Click "Add New Bulletin" to create one.
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
</div>
<link rel="stylesheet" href=
"https://cdn.datatables.net/1.10.22/css/jquery.dataTables.min.css" />

     <!-- jQuery library file -->
     <!-- <script type="text/javascript" 
     src="https://code.jquery.com/jquery-3.5.1.js">
     </script> -->

      <!-- Datatable plugin JS library file -->
     <script type="text/javascript" src=
"https://cdn.datatables.net/1.10.22/js/jquery.dataTables.min.js">
     </script>
<script>
    function handleBulletinDelete(event, id) {
        if (event.detail.successful) {
            const response = JSON.parse(event.detail.xhr.response);
            if (response.success) {
                const row = document.getElementById(`bulletin-row-${id}`);
                if (row) {
                    row.style.transition = 'opacity 0.3s ease-out';
                    row.style.opacity = '0';
                    setTimeout(() => {
                        row.remove();
                        // Check if table is empty after deletion
                        const tbody = document.getElementById('bulletins-table-body');
                        if (!tbody.hasChildNodes()) {
                            tbody.innerHTML = `
                            <tr>
                                <td colspan="6" class="no-items">
                                    No bulletins found. Click "Add New Bulletin" to create one.
                                </td>
                            </tr>
                        `;
                        }
                    }, 300);
                }
            } else {
                alert(response.data.message);
            }
        } else {
            alert('Failed to delete bulletin');
        }
    }

    function resetBulletinFilters() {
        document.getElementById('search').value = '';
        document.getElementById('unit').value = '';

        const url = `<?php echo Utils::htmx_ajax_url([
                            'action' => 'load_technical_bulletins_contents',
                            'key' => 'technical-bulletin'
                        ]); ?>`;

        htmx.ajax('GET', url, '.taes-content-main');
    }

    function exportTechnicalBulletins(event) {
        // Show loading indicator
        const exportBtn = document.getElementById('export-technical-bulletins');
        const originalContent = exportBtn.innerHTML;
        exportBtn.innerHTML = '<span class="spinner is-active" style="float:none;margin:0 8px 0 0;"></span> Exporting...';
        exportBtn.disabled = true;

        // Get filter parameters
        const searchVal = document.getElementById('search')?.value || '';
        const unitVal = document.getElementById('unit')?.value || '';
        const statusElement = document.getElementById('status');
        const statusVal = statusElement?.value || '';

        const dateFromElement = document.getElementById('date_from');
        const dateFromVal = dateFromElement?.value || '';

        const dateToElement = document.getElementById('date_to');
        const dateToVal = dateToElement?.value || '';

        // Setup AJAX parameters
        const ajaxUrl = ajaxurl || '<?php echo admin_url('admin-ajax.php'); ?>';

        // Create form data
        const formData = new FormData();
        formData.append('action', 'export_technical_bulletins');
        formData.append('_wpnonce', '<?php echo wp_create_nonce('export_technical_bulletins_nonce'); ?>');

        if (searchVal) formData.append('search', searchVal);
        if (unitVal) formData.append('unit', unitVal);
        if (statusVal) formData.append('status', statusVal);
        if (dateFromVal) formData.append('date_from', dateFromVal);
        if (dateToVal) formData.append('date_to', dateToVal);

        // Send AJAX request
        fetch(ajaxUrl, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
            .then(response => response.json())
            .then(data => {
                // Reset button state
                exportBtn.innerHTML = originalContent;
                exportBtn.disabled = false;

                if (data.success && data.data && data.data.file_url) {
                    // Create a temporary link element to trigger the download
                    const downloadLink = document.createElement('a');
                    downloadLink.href = data.data.file_url;
                    downloadLink.download = data.data.filename || 'technical-bulletins.csv';
                    downloadLink.style.display = 'none';
                    document.body.appendChild(downloadLink);
                    downloadLink.click();
                    document.body.removeChild(downloadLink);
                } else {
                    // Show error message
                    alert('Failed to generate export: ' + (data.data?.message || 'Unknown error'));
                }
            })
            .catch(error => {
                // Reset button state
                exportBtn.innerHTML = originalContent;
                exportBtn.disabled = false;

                // Show error message
                console.error('Export failed:', error);
                alert('Export failed. Please try again or contact support.');
            });
    }

    document.addEventListener('DOMContentLoaded', function() {
        jQuery('.select2').select2();
    });


    //  jQuery('#tcb_table').DataTable({
    //     "paging": false,
    //     "searching": true,
    //     "ordering": true,
    //     "info": false,
    //     "lengthChange": false,
    //      "columnDefs": [
    //         { "orderable": false, "targets": [4] } // Disables sorting for the first two columns (index 0 and 1)
    //     ]
    // });
// ✅ Wrap DataTable init in a function
function initTcbTable() {
    if (jQuery.fn.DataTable.isDataTable('#tcb_table')) {
        jQuery('#tcb_table').DataTable().destroy();
    }
    jQuery('#tcb_table').DataTable({
        paging: true,
        searching: false,
        ordering: true,
        info: true,
        lengthChange: false,
        columnDefs: [
            { orderable: false, targets: [4] } // Disable sorting for column index 4
        ]
    });
}

// ✅ Run on page load
jQuery(document).ready(function () {
    initTcbTable();
});

// // ✅ Re-run after HTMX replaces content
// document.body.addEventListener('htmx:afterSwap', function (evt) {
//     if (evt.target.querySelector('#tcb_table')) {
//         initTcbTable();
//     }
// });


</script>

<style>
    .bulletins-list {
        margin: 20px 0;
    }

div#tcb_table_info {
    margin-left: 12px;
}
    .list-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    .header-buttons {
        display: flex;
        gap: 10px;
    }

    .export-button {
        display: flex;
        align-items: center;
        min-width: 120px;
        justify-content: center;
    }

    .export-button .dashicons {
        margin-right: 5px;
    }

    .export-button .spinner {
        float: none;
        margin: 0 8px 0 0;
        opacity: 1;
    }

    .bulletins-filters {
        display: flex;
        gap: 20px;
        margin-bottom: 20px;
        align-items: flex-end;
        flex-wrap: wrap;
        background: #fff;
        padding: 15px;
        border: 1px solid #ddd;
        border-radius: 4px;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .filter-group label {
        font-weight: 500;
        color: #444;
    }

    .filter-group select,
    .filter-group input {
        min-width: 200px;
    }

    .filter-actions {
        display: flex;
        gap: 10px;
        align-items: center;
    }

    .htmx-indicator {
        display: none;
    }

    .htmx-request .htmx-indicator {
        display: inline-block;
    }

    .table-responsive {
        overflow-x: auto;
    }

    .actions {
        display: flex;
        gap: 5px;
    }

    .actions .button {
        display: inline-flex;
        align-items: center;
        gap: 3px;
    }

    .delete-button {
        color: #dc2626;
    }

    .no-items {
        text-align: center;
        padding: 20px !important;
        color: #666;
    }

    tr {
        transition: opacity 0.3s ease-out;
    }

    .pagination-wrapper {
        margin-top: 20px;
    }

    .tablenav-pages {
        float: right;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .displaying-num {
        margin-right: 10px;
        color: #666;
    }

    .pagination-links {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .tablenav-pages-navspan.button {
        min-width: 30px;
        height: 30px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .tablenav-pages-navspan.button:disabled {
        color: #a7aaad !important;
        background: #f6f7f7 !important;
        border-color: #dcdcde !important;
        cursor: default;
    }

    .paging-input {
        margin: 0 5px;
    }

    .tablenav-paging-text {
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    @media screen and (max-width: 782px) {
        .bulletins-filters {
            flex-direction: column;
            gap: 15px;
        }

        .filter-group {
            width: 100%;
        }

        .filter-group select,
        .filter-group input {
            width: 100%;
        }

        .filter-actions {
            width: 100%;
        }

        .tablenav-pages {
            float: none;
            justify-content: center;
            margin-top: 15px;
        }
    }
    .table-responsive {
    background: #fff;
    border: 1px solid #c3c4c7;
    box-shadow: 0 1px 1px rgba(0, 0, 0, .04);
    border-radius: 4px;
    overflow: hidden;
    margin-bottom: 1.5rem;
}
.filter-actions {
    display: flex;
    gap: 10px;
    align-items: center;
    top: 12px;
    margin-bottom: 12px;
}
</style>
