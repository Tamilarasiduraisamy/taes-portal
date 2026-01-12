<div class="reports-list">
    <div class="list-header">
        <h1>Outage Reports</h1>
        <button class="button button-primary" 
                hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'load_outage_reports_contents', 'key' => 'new_report']); ?>"
                hx-target=".taes-content-main">
            Add New Report
        </button>
    </div>

    <div class="reports-filters">
        <div class="filter-group">
            <label for="search">Search Reports</label>
            <input type="text" 
                   id="search" 
                   name="search" 
                   placeholder="Search by title..."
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
                //  $unit_code = trim(get_field('unit_code', $unit->ID)); // or get_post_meta($unit->ID, 'unit_code', true)
            // if (empty($unit_code)) {
            //     continue; // Skip if unit code is empty or just whitespace
            // }
            //    if (empty($unit_code) || trim($unit_code) === '-') {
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
                        <?php //echo esc_html($unit->post_title); ?>
                        <?php echo esc_html($unit_code); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-actions">
            <button class="button" 
                    hx-get="<?php echo Utils::htmx_ajax_url([
                        'action' => 'load_outage_reports_contents',
                        'key' => 'outage-report'
                    ]); ?>"
                    hx-include="#search,#unit,#status,#date_from,#date_to"
                    hx-target=".taes-content-main"
                    hx-indicator="#filter-loading">
                Apply Filters
            </button>
            <button class="button" onclick="resetReportFilters()">Reset</button>
            <div id="filter-loading" class="htmx-indicator">
                <span class="spinner is-active"></span>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table id="outage-reports-table" class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Unit</th>
                    <th>File</th>
                    <th>Date Uploaded</th>
                    <!-- <th>Actions</th> -->
                </tr>
            </thead>
            <tbody id="reports-table-body">
                <?php if (empty($reports)): ?>
                    <tr>
                        <td colspan="6" class="no-items">
                            <?php if (!empty($_REQUEST['search']) || !empty($_REQUEST['unit']) || !empty($_REQUEST['status']) || !empty($_REQUEST['date_from']) || !empty($_REQUEST['date_to'])): ?>
                                No reports found matching the selected filters.
                            <?php else: ?>
                                No reports found. Click "Add New Report" to create one.
                            <?php endif; ?>
                        </td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($reports as $report): ?>
                     <?php   //print_r($report);
                     if(!empty($report['title']))  { ?>
                        <tr id="report-row-<?php echo esc_attr($report['id']); ?>">
                            <td>
                                <!-- load htmx content  -->
                                 <a href="javascript:void(0)" hx-get="<?php echo Utils::htmx_ajax_url([
                                    'action' => 'load_outage_reports_contents',
                                    'key' => 'edit_report',
                                    'report_id' => $report['id']
                                ]); ?>"
                                hx-target=".taes-content-main"><?php echo esc_html($report['title']); ?> </a>
                            </td>
                            <!-- <td>
                                <?php 
                                if(!empty($report['unit_ids'])) {
                                  echo  get_field('unit_code',$report['unit_ids']). '<br>';
                                }
                                else{
echo 'no units assigned';

                                }

                                // if (!empty($report['unit_ids'])) {
                                //     foreach ($report['unit_ids'] as $unit_id) {
                                //         echo Utils::get_unit_name($unit_id) . '<br>';
                                //     }
                                // }
                                ?>
                            </td> -->


                            <td>
<?php 
if (!empty($report['unit_ids'])) {

    $unit_ids = $report['unit_ids'];

    // Normalize: handle WP_User or array or single ID
    if ($unit_ids instanceof WP_User) {
        $unit_id = $unit_ids->ID; // get the user ID
        $unit_code = get_field('unit_code', 'user_' . $unit_id);
        echo esc_html($unit_code ?: 'No unit code') . '<br>';

    } elseif ($unit_ids instanceof WP_Post) {
        $unit_code = get_field('unit_code', $unit_ids->ID);
        echo esc_html($unit_code ?: 'No unit code') . '<br>';

    } elseif (is_array($unit_ids)) {
        foreach ($unit_ids as $unit) {
            if ($unit instanceof WP_User) {
                $code = get_field('unit_code', 'user_' . $unit->ID);
            } elseif ($unit instanceof WP_Post) {
                $code = get_field('unit_code', $unit->ID);
            } else {
                $code = get_field('unit_code', $unit);
            }
            echo esc_html($code ?: 'No unit code') . '<br>';
        }
    } else {
        // Likely numeric ID
        $unit_code = get_field('unit_code', $unit_ids);
        echo esc_html($unit_code ?: 'No unit code') . '<br>';
    }

} else {
    echo 'no units assigned';
}
?>
</td>

                            <!-- <td>
                                <?php //if (!empty($report['file_url'])): ?>
                                  <a href="<?php echo esc_url($report['file_url']['url']); ?>" target="_blank"> 
                                        <?php echo esc_html($report['file_url']['filename']); ?>
                                     </a> 
                                <?php //endif; ?>
                            </td> -->
                           

<td>
    <?php
    // Get ACF file array
    $document_upload = get_field('document_upload', $report['id']); 

    // From $report
    $file_url  = $report['file_url']['url'] ?? '';
    $file_name = $report['file_url']['filename'] ?? '';

    // From ACF
    $acf_file_url  = $document_upload['url'] ?? '';
    $acf_file_name = $document_upload['filename'] ?? '';

    if ($file_url && $file_name):
        // Case 1: Both URL & name from $report
    ?>
        <a href="<?php echo esc_url($file_url); ?>" target="_blank">
            <?php echo esc_html($file_name); ?>
        </a>
    <?php elseif ($acf_file_name): ?>
        <!-- Case 2: Fallback to ACF file -->
        <a href="<?php echo esc_url($acf_file_url); ?>" target="_blank">
            <?php echo esc_html($acf_file_name); ?>
        </a>
    <?php else: ?>
        <!-- Case 3: Nothing found -->
        No file uploaded
    <?php endif; ?>
</td>

                             <?php    $reportDate = date("m/d/Y", strtotime($report['date'])); ?>
                            <td><?php echo esc_html($reportDate); ?></td>
                           
                        </tr>
                    <?php } endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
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
function handleReportDelete(event, id) {
    if (event.detail.successful) {
        const response = JSON.parse(event.detail.xhr.response);
        if (response.success) {
            const row = document.getElementById(`report-row-${id}`);
            if (row) {
                row.style.transition = 'opacity 0.3s ease-out';
                row.style.opacity = '0';
                setTimeout(() => {
                    row.remove();
                    const tbody = document.getElementById('reports-table-body');
                    if (!tbody.hasChildNodes()) {
                        tbody.innerHTML = `
                            <tr>
                                <td colspan="6" class="no-items">
                                    No reports found. Click "Add New Report" to create one.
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
        alert('Failed to delete report');
    }
}

function resetReportFilters() {
    document.getElementById('search').value = '';
    document.getElementById('unit').value = '';
    
    const url = `<?php echo Utils::htmx_ajax_url([
        'action' => 'load_outage_reports_contents',
        'key' => 'outage-report'
    ]); ?>`;
    
    htmx.ajax('GET', url, '.taes-content-main');
}

// ✅ Wrap DataTable init in a function
function initOutageReportsTable() {
    if (jQuery.fn.DataTable.isDataTable('#outage-reports-table')) {
        jQuery('#outage-reports-table').DataTable().destroy();
    }
    jQuery('#outage-reports-table').DataTable({
        paging: true,
          pageLength: 20,
        searching: false,
        ordering: true,
        info: true,
        lengthChange: false,
        //  order: [[3, 'desc']] ,
        columnDefs: [
            { orderable: false, targets: [3] }
        ]
    });
}

// ✅ Run on page load
jQuery(document).ready(function () {
    initOutageReportsTable();
});

// // ✅ Re-run after HTMX replaces content
// document.body.addEventListener('htmx:afterSwap', function (evt) {
//     if (evt.target.querySelector('#outage-reports-table')) {
//         initOutageReportsTable();
//     }
// });

document.addEventListener('DOMContentLoaded', function() {
        jQuery('.select2').select2();
    });

</script>


<style>
.reports-list {
    margin: 20px 0;
}
div#tcb_table_filter {
    display: none;
}
.table-responsive {
    background: #fff;
    border: 1px solid #c3c4c7;
    box-shadow: 0 1px 1px rgba(0, 0, 0, .04);
    border-radius: 4px;
    overflow: hidden!important;
    margin-bottom: 1.5rem;
}



.list-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.reports-filters {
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
    .reports-filters {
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
</style>
