<div class="wrap">
<div class="lists-list">
    <div class="list-header">
        <h1>Unit Parts Lists</h1>
        <button class="button button-primary"
            hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'load_unit_part_lists_contents', 'key' => 'new_list']); ?>"
            hx-target=".taes-content-main">
            Add New List
        </button>
    </div>

    <div class="lists-filters">
        <div class="filter-group">
            <label for="search">Search Lists</label>
            <input type="text"
                id="search"
                name="search"
                placeholder="Search by title..."
                value="<?php echo !empty($filters['search']) ? esc_attr($filters['search']) : ''; 
                ?>"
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
    //  $unit_code = trim(get_field('unit_code', $unit->ID)); // or get_post_meta($unit->ID, 'unit_code', true)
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
                        <?php echo (!empty($filters['unit']) && $filters['unit'] == $unit->ID) ? 'selected' : ''; ?>>
                        <?php //echo esc_html($unit->post_title); ?>
                        <?php echo esc_html($unit_code); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button class="button"
                hx-get="<?php echo Utils::htmx_ajax_url([
                            'action' => 'load_unit_part_lists_contents',
                            'key' => 'unit-parts-list'
                        ]); ?>"
                hx-include="#search,#unit,#date_from,#date_to"
                hx-target=".taes-content-main"
                hx-indicator="#filter-loading">
                Apply Filters
            </button>
            <button class="button" onclick="resetListFilters()">Reset</button>
            <div id="filter-loading" class="htmx-indicator">
                <span class="spinner is-active"></span>
            </div>
        </div>
    </div>

    <?php if (!empty($lists)): ?>
        <div class="table-responsive">
            <table class="wp-list-table widefat fixed striped" id="unit-part-lists-table">
                <thead>
                    <tr>
                        <th onclick="sortTable('title')">Title</th>
                        <th>Unit</th>
                        <th>File</th>
                        <th>Date Uploaded</th>
                    </tr>
                </thead>
                <tbody id="lists-table-body">
                    <?php foreach ($lists as $list): ?>
                     
                        <tr id="list-row-<?php echo esc_attr($list['id']); ?>">
                            <td>
                                <!-- <a href="#"
                                    hx-get="<?php echo Utils::htmx_ajax_url([
                                                'action' => 'load_unit_part_lists_contents',
                                                'key' => 'edit_list',
                                                'list_id' => $list['id']
                                            ]); ?>"
                                    hx-swap="innerHTML"
                                    hx-target=".taes-content-main">
                                    <?php echo !empty($list['title']) ? esc_html($list['title']) : '-'; ?>
                                </a> -->
                               <!-- <a href="#"
                                    hx-get="<?php echo Utils::htmx_ajax_url([
                                                'action' => 'load_unit_part_lists_contents',
                                                'key' => 'view_list',
                                                'list_id' => $list['id']
                                            ]); ?>"
                                    hx-swap="innerHTML"
                                    hx-target=".taes-content-main">
                                    <?php echo !empty($list['title']) ? esc_html($list['title']) : '-'; ?>
                                </a>  -->
 <a href="#"
                hx-get="<?php echo Utils::htmx_ajax_url([
                            'action' => 'load_unit_part_lists_contents',
                            'key' => 'edit_list',
                            'list_id' =>$list['id']
                        ]); ?>"
                hx-swap="innerHTML"
                hx-target=".taes-content-main">
                 <?php echo !empty($list['title']) ? esc_html($list['title']) : '-'; ?>

            </a>


                                 <!-- <a href="<?php echo esc_url($list['file_url']['url']); ?>" target="_blank">
                                        <?php echo esc_html($list['file_url']['filename']); ?>
                                         <?php echo !empty($list['title']) ? esc_html($list['title']) : '-'; ?>
                                    </a> -->
                            </td>
                            <td>
                                <?php
                                echo  get_field('unit_code',$list['unit_ids']). '<br>';

                                // if (!empty($list['unit_ids'])) {
                                //     foreach ($list['unit_ids'] as $unit_id) {
                                //         //  echo '<pre>';
                                //         // print_r($unit_id);
                                //         // echo '</pre>';
                                //         echo Utils::get_unit_name($unit_id) . '<br>';
                                //     }
                                // }
                                ?>
                            </td>
                            <!-- <td>
                                <?php if (!empty($list['file_url'])): ?>
                                    <a href="<?php echo esc_url($list['file_url']['url']); ?>" target="_blank">
                                        <?php echo esc_html($list['file_url']['filename']); ?>
                                    </a>
                                <?php endif; ?>
                            </td> -->
                            <td>
    <?php
    // Get ACF file array
    $document_upload = get_field('document_upload', $list['id']);

    // File URL & name from $list
    $file_url  = is_array($list['file_url']) && isset($list['file_url']['url']) ? $list['file_url']['url'] : (is_string($list['file_url']) ? $list['file_url'] : '');
    $file_name = is_array($list['file_url']) && isset($list['file_url']['filename']) ? $list['file_url']['filename'] : (is_string($list['file_url']) ? basename($list['file_url']) : '');

    // File URL & name from ACF
    $acf_file_url  = $document_upload['url'] ?? '';
    $acf_file_name = $document_upload['filename'] ?? '';

    if ($file_url && $file_name):
        // Case 1: From $list
        ?>
        <a href="<?php echo esc_url($file_url); ?>" target="_blank">
            <?php echo esc_html($file_name); ?>
        </a>
    <?php elseif ($acf_file_name): ?>
        <!-- Case 2: From ACF -->
        <a href="<?php echo esc_url($acf_file_url); ?>" target="_blank">
            <?php echo esc_html($acf_file_name); ?>
        </a>
    <?php else: ?>
        <!-- Case 3: Nothing found -->
        No file uploaded
    <?php endif; ?>
</td>
                             <?php    $listdate = date("m/d/Y", strtotime($list['date'])); ?>
                            <td><?php echo esc_html($listdate); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (!empty($total_pages) && $total_pages > 1): ?>
            <div class="pagination-wrapper">
                <div class="tablenav-pages">
                    <span class="displaying-num">
                        <?php echo $total_lists . ' ' . ($total_lists === 1 ? 'item' : 'items'); ?>
                    </span>

                    <span class="pagination-links">
                        <?php if ($current_page > 1): ?>
                            <button class="tablenav-pages-navspan button"
                                hx-get="<?php echo Utils::htmx_ajax_url([
                                            'action' => 'load_unit_part_lists_contents',
                                            'key' => 'unit-parts-list',
                                            'page' => '1'
                                        ]); ?>"
                                hx-include="#search,#unit,#date_from,#date_to"
                                hx-target=".taes-content-main"
                                hx-indicator="#filter-loading">
                                «
                            </button>
                            <button class="tablenav-pages-navspan button"
                                hx-get="<?php echo Utils::htmx_ajax_url([
                                            'action' => 'load_unit_part_lists_contents',
                                            'key' => 'unit-parts-list',
                                            'page' => ($current_page - 1)
                                        ]); ?>"
                                hx-include="#search,#unit,#date_from,#date_to"
                                hx-target=".taes-content-main"
                                hx-indicator="#filter-loading">
                                ‹
                            </button>
                        <?php else: ?>
                            <button class="tablenav-pages-navspan button" disabled>«</button>
                            <button class="tablenav-pages-navspan button" disabled>‹</button>
                        <?php endif; ?>

                        <span class="paging-input">
                            <span class="tablenav-paging-text">
                                <?php echo $current_page; ?> of
                                <span class="total-pages"><?php echo $total_pages; ?></span>
                            </span>
                        </span>

                        <?php if ($current_page < $total_pages): ?>
                            <button class="tablenav-pages-navspan button"
                                hx-get="<?php echo Utils::htmx_ajax_url([
                                            'action' => 'load_unit_part_lists_contents',
                                            'key' => 'unit-parts-list',
                                            'page' => ($current_page + 1)
                                        ]); ?>"
                                hx-include="#search,#unit,#date_from,#date_to"
                                hx-target=".taes-content-main"
                                hx-indicator="#filter-loading">
                                ›
                            </button>
                            <button class="tablenav-pages-navspan button"
                                hx-get="<?php echo Utils::htmx_ajax_url([
                                            'action' => 'load_unit_part_lists_contents',
                                            'key' => 'unit-parts-list',
                                            'page' => $total_pages
                                        ]); ?>"
                                hx-include="#search,#unit,#date_from,#date_to"
                                hx-target=".taes-content-main"
                                hx-indicator="#filter-loading">
                                »
                            </button>
                        <?php else: ?>
                            <button class="tablenav-pages-navspan button" disabled>›</button>
                            <button class="tablenav-pages-navspan button" disabled>»</button>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <p class="no-items">
            <?php if (!empty($filters['search']) || !empty($filters['unit']) || !empty($filters['date_from']) || !empty($filters['date_to'])): ?>
                No lists found matching the selected filters.
            <?php else: ?>
                No lists found. Click "Add New List" to create one.
            <?php endif; ?>
        </p>
    <?php endif; ?>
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
<!-- <script>
    function resetListFilters() {
        document.getElementById('search').value = '';
        document.getElementById('unit').value = '';

        const url = `<?php echo Utils::htmx_ajax_url([
                            'action' => 'load_unit_part_lists_contents',
                            'key' => 'unit-parts-list'
                        ]); ?>`;

        htmx.ajax('GET', url, '.taes-content-main');
    }



  jQuery('#unit-part-lists-table').DataTable({
        "paging": false,
        "searching": true,
        "ordering": true,
        "info": false,
        "lengthChange": false,
         "columnDefs": [
            { "orderable": false, "targets": [3] } // Disables sorting for the first two columns (index 0 and 1)
        ]
    });

</script> -->


<script>
function resetListFilters() {
    document.getElementById('search').value = '';
    document.getElementById('unit').value = '';

    const url = `<?php echo Utils::htmx_ajax_url([
        'action' => 'load_unit_part_lists_contents',
        'key' => 'unit-parts-list'
    ]); ?>`;

    htmx.ajax('GET', url, '.taes-content-main');
}

// ✅ Wrap DataTable init in a function
function initUnitPartListsTable() {
    if (jQuery.fn.DataTable.isDataTable('#unit-part-lists-table')) {
        jQuery('#unit-part-lists-table').DataTable().destroy();
    }
    jQuery('#unit-part-lists-table').DataTable({
        paging: true,
        searching: false,
        ordering: true,
        info: true,
        lengthChange: false,
        columnDefs: [
            { orderable: false, targets: [3] } // Disable sorting for column index 3
        ]
    });
}

// ✅ Run on page load
jQuery(document).ready(function () {
    initUnitPartListsTable();
});

// ✅ Re-run after HTMX replaces content
// document.body.addEventListener('htmx:afterSwap', function (evt) {
//     if (evt.target.querySelector('#unit-part-lists-table')) {
//         initUnitPartListsTable();
//     }
// });

document.addEventListener('DOMContentLoaded', function() {
        jQuery('.select2').select2();
    });

</script>


<style>
    .lists-list {
        margin: 20px 0;
    }

    .list-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    .lists-filters {
        display: flex;
        gap: 20px;
        margin-bottom: 20px;
        align-items: flex-end;
        flex-wrap: wrap;
        background: #fff;
        padding: 20px;
        border: 1px solid #ddd;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .filter-group label {
        font-weight: 600;
        color: #23282d;
        font-size: 13px;
    }

    .filter-group select,
    .filter-group input {
        min-width: 200px;
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
        transition: border-color 0.2s ease;
    }

    .filter-group select:focus,
    .filter-group input:focus {
        border-color: #2271b1;
        box-shadow: 0 0 0 1px #2271b1;
        outline: none;
    }

    .filter-actions {
        display: flex;
        gap: 10px;
        align-items: center;
    }

    .filter-actions button {
        padding: 8px 16px;
        height: auto;
    }

    .htmx-indicator {
        display: none;
    }

    .htmx-request .htmx-indicator {
        display: inline-block;
    }

    .table-responsive {
        overflow-x: auto;
        margin-bottom: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
         background: #fff;
    border: 1px solid #c3c4c7;
     overflow: hidden;
    margin-bottom: 1.5rem;
    }

    #unit-part-lists-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }

    #unit-part-lists-table thead th {
        background-color: #f0f0f1;
        padding: 12px;
        font-weight: 600;
        text-align: left;
        border-bottom: 2px solid #ddd;
        cursor: pointer;
        position: relative;
        transition: background-color 0.2s;
    }

    #unit-part-lists-table thead th:hover {
        background-color: #e5e5e5;
    }

    #unit-part-lists-table tbody td {
        padding: 12px;
        border-bottom: 1px solid #ddd;
        vertical-align: middle;
    }

    #unit-part-lists-table tbody tr:hover {
        background-color: #f6f7f7;
    }

    .actions {
        display: flex;
        gap: 8px;
    }

    .actions .button {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 10px;
        height: auto;
    }

    .delete-button {
        color: #dc2626;
    }

    .no-items {
        text-align: center;
        padding: 30px !important;
        color: #666;
        font-size: 14px;
    }

    tr {
        transition: background-color 0.2s ease;
    }

    .pagination-wrapper {
        margin-top: 20px;
    }

    .tablenav-pages {
        float: right;
        display: flex;
        align-items: center;
        gap: 10px;
        background: #fff;
        padding: 10px 15px;
        border-radius: 6px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }

    .displaying-num {
        margin-right: 10px;
        color: #666;
        font-size: 13px;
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
        background-color: #fff;
        border-color: #ddd;
        color: #2271b1;
        transition: all 0.2s ease;
    }

    .tablenav-pages-navspan.button:hover:not(:disabled) {
        background-color: #f0f0f1;
        border-color: #c3c4c7;
        color: #135e96;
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
        font-size: 13px;
        color: #50575e;
    }

    @media screen and (max-width: 782px) {
        .lists-filters {
            flex-direction: column;
            gap: 15px;
            padding: 15px;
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
            justify-content: space-between;
        }

        .tablenav-pages {
            float: none;
            justify-content: center;
            margin-top: 15px;
            width: 100%;
        }

        #unit-part-lists-table thead th,
        #unit-part-lists-table tbody td {
            padding: 10px 8px;
        }
    }
    .filter-group label {
    font-weight: 500;
    color: #444;
    font-size: 13px;
}
</style>
