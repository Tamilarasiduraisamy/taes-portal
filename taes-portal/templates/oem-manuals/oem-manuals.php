<div class="wrap">
<div class="manuals-list">
    <div class="list-header">
        <h2>O&M Manuals</h2>
        <button class="button button-primary"
            hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'load_oem_manuals_contents', 'key' => 'new_manual']); ?>"
            hx-target=".taes-content-main">
            Add New Manual
        </button>
    </div>

    <div class="manuals-filters">
        <div class="filter-group">
            <label for="search">Search Manuals</label>
            <input type="text"
                id="search"
                name="search"
                placeholder="Search by title..."
                value="<?php echo !empty($_REQUEST['search']) ? esc_attr($_REQUEST['search']) : ''; ?>"
                class="regular-text">
        </div>

        <div class="filter-group">
            <label for="unit">Filter by Unit</label>
            <!-- <select name="unit" id="unit"> -->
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
            
            $unit_code = get_field('unit_code', $unit->ID); // or get_post_meta($unit->ID, 'unit_code', true)
            // if (empty($unit_code)) {
            //     continue; // Skip if unit code is empty or just whitespace
            // }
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
                        <?php //echo esc_html($unit_code); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-actions">
            <button class="button"
                hx-get="<?php echo Utils::htmx_ajax_url([
                            'action' => 'load_oem_manuals_contents',
                            'key' => 'oemmanual'
                        ]); ?>"
                hx-include="#search,#unit,#status,#date_from,#date_to"
                hx-target=".taes-content-main"
                hx-indicator="#filter-loading">
                Apply Filters
            </button>
            <button class="button" onclick="resetManualFilters()">Reset</button>
            <div id="filter-loading" class="htmx-indicator">
                <span class="spinner is-active"></span>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table id="oem_manuals-table" class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Unit</th>
                    <th>File</th>
                    <th>Date Uploaded</th>
                    <!-- <th>Actions</th> -->
                </tr>
            </thead>
            <tbody id="manuals-table-body">
                <?php if (empty($manuals)): ?>
                    <tr>
                        <td colspan="6" class="no-items">
                            <?php if (!empty($_REQUEST['search']) || !empty($_REQUEST['unit']) || !empty($_REQUEST['status']) || !empty($_REQUEST['date_from']) || !empty($_REQUEST['date_to'])): ?>
                                No manuals found matching the selected filters.
                            <?php else: ?>
                                No manuals found. Click "Add New Manual" to create one.
                            <?php endif; ?>
                        </td>
                        <td></td>
                        <td></td>
                        <td></td>

                    </tr>
                <?php else: ?>
                    <?php   foreach ($manuals as $manual):  if (!empty($manual['title'])) {  ?>
                        <tr id="manual-row-<?php echo esc_attr($manual['id']); ?>">
                            <td><a href="javascript:void(0)" hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'load_oem_manuals_contents', 'key' => 'edit_manual', 'manual_id' => $manual['id']]); ?>"
                            hx-target=".taes-content-main"><?php echo esc_html($manual['title']); ?></a></td>
                          


                    
<td>
<?php 
global $wpdb;
$post_id = $manual['id'];

$unit_codes = [];

// Get unit_ids from postmeta
$unit_ids_raw = $wpdb->get_var($wpdb->prepare("
    SELECT meta_value 
    FROM {$wpdb->postmeta} 
    WHERE post_id = %d AND meta_key = 'unit_ids'
", $post_id));

if ($unit_ids_raw) {
    // Try unserialize first
    $unit_ids = maybe_unserialize($unit_ids_raw);

    // Case 1: Serialized array
    if (is_array($unit_ids) && !empty($unit_ids)) {
        foreach ($unit_ids as $unit_id) {
            $unit_code = $wpdb->get_var($wpdb->prepare("
                SELECT unit_code FROM {$wpdb->prefix}units WHERE id = %d
            ", intval($unit_id)));

            if ($unit_code) {
                $unit_codes[] = $unit_code;
                continue;
            }

            $unit_code_meta = get_post_meta($unit_id, 'unit_code', true);
            if ($unit_code_meta) {
                $unit_codes[] = $unit_code_meta;
                continue;
            }

            $unit_post = get_post($unit_id);
            if ($unit_post && !empty($unit_post->post_title)) {
                $unit_codes[] = $unit_post->post_title;
            }
        }
    } 
    // Case 2: Single ID stored directly
    elseif (is_numeric($unit_ids_raw)) {
        $unit_id = intval($unit_ids_raw);

        $unit_code = $wpdb->get_var($wpdb->prepare("
            SELECT unit_code FROM {$wpdb->prefix}units WHERE id = %d
        ", $unit_id));

        if ($unit_code) {
            $unit_codes[] = $unit_code;
        } else {
            $unit_code_meta = get_post_meta($unit_id, 'unit_code', true);
            if ($unit_code_meta) {
                $unit_codes[] = $unit_code_meta;
            } else {
                $unit_post = get_post($unit_id);
                if ($unit_post && !empty($unit_post->post_title)) {
                    $unit_codes[] = $unit_post->post_title;
                }
            }
        }
    } 
    // Case 3: Fallback to unit_code_2
    else {
        $unit_code_2 = get_post_meta($post_id, 'unit_code_2', true);
        if ($unit_code_2) {
            $unit_codes[] = $unit_code_2;
        }
    }
}

// Display results
if (!empty($unit_codes)) {
    echo esc_html(implode(', ', $unit_codes));
} else {
    echo 'No units assigned';
}
?>
</td>


                            <td>
                            <?php
                            global $wpdb;
                            $post_id = $manual['id'];

                            $file_url  = '';
                            $file_name = '';

                            // 1️⃣ Get attachment ID stored in file_url meta
                            $attachment_id = $wpdb->get_var($wpdb->prepare("
                                SELECT meta_value 
                                FROM {$wpdb->postmeta} 
                                WHERE post_id = %d AND meta_key = 'file_url'
                            ", $post_id));

                            if ($attachment_id && is_numeric($attachment_id)) {
                                // Get stored file path from attachment postmeta
                                $attached_file = $wpdb->get_var($wpdb->prepare("
                                    SELECT meta_value 
                                    FROM {$wpdb->postmeta} 
                                    WHERE post_id = %d AND meta_key = '_wp_attached_file'
                                ", intval($attachment_id)));

                                if ($attached_file) {
                                    $upload_dir = wp_upload_dir(); // WordPress upload directory
                                    $file_url = trailingslashit($upload_dir['baseurl']) . $attached_file; // full URL
                                    $file_name = basename($attached_file); // file name
                                }
                            }

                            // 2️⃣ Display output
                            if ($file_url) {
                                echo '<a href="' . esc_url($file_url) . '" target="_blank">' . esc_html($file_name) . '</a>';
                            } else {
                                echo 'No file uploaded';
                            }
                            ?>
                            </td>




                          <?php    $newDate = date("m/d/Y", strtotime($manual['date'])); ?>
                            <td><?php echo esc_html($newDate); ?></td>
                            
                        </tr>
                    <?php } endforeach;   ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>    
</div>
</div>

<link rel="stylesheet" href=
"https://cdn.datatables.net/1.10.22/css/jquery.dataTables.min.css" />

      <!-- Datatable plugin JS library file -->
     <script type="text/javascript" src=
"https://cdn.datatables.net/1.10.22/js/jquery.dataTables.min.js">
     </script>

<script>

document.addEventListener('DOMContentLoaded', function() {
        jQuery('.select2').select2();
    });




    function handleManualDelete(event, id) {
        if (event.detail.successful) {
            const response = JSON.parse(event.detail.xhr.response);
            if (response.success) {
                const row = document.getElementById(`manual-row-${id}`);
                if (row) {
                    row.style.transition = 'opacity 0.3s ease-out';
                    row.style.opacity = '0';
                    setTimeout(() => {
                        row.remove();
                        // Check if table is empty after deletion
                        const tbody = document.getElementById('manuals-table-body');
                        if (!tbody.hasChildNodes()) {
                            tbody.innerHTML = `
                            <tr>
                                <td colspan="5" class="no-items">
                                    No manuals found. Click "Add New Manual" to create one.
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
            alert('Failed to delete manual');
        }
    }

    function resetManualFilters() {
        document.getElementById('search').value = '';
        document.getElementById('unit').value = '';

        const url = `<?php echo Utils::htmx_ajax_url([
                            'action' => 'load_oem_manuals_contents',
                            'key' => 'oemmanual'
                        ]); ?>`;

        htmx.ajax('GET', url, '.taes-content-main');
    }



    function initTcbTable() {
    if (jQuery.fn.DataTable.isDataTable('#oem_manuals-table')) {
        jQuery('#oem_manuals-table').DataTable().destroy();
    }
    jQuery('#oem_manuals-table').DataTable({
        paging: true,
        searching: false,
         pageLength: 20,
        ordering: true,
        info: true,
        lengthChange: false,
        columnDefs: [
            { orderable: false, targets: [3] } // Disable sorting for column index 4
        ]
    });
}

// ✅ Run on page load
jQuery(document).ready(function () {
    initTcbTable();
});



</script>

<style>

div#oem_manuals-table_info {
    margin-left: 12px;
}

    .manuals-list {
        margin: 20px 0;
    }

    .list-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    .manuals-filters {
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
        .manuals-filters {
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
</style>
