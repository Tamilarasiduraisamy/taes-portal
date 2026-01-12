<div class="wrap">
<div class="units-list">
    <div class="list-header">
        <h2>Units List</h2>
        <button class="button button-primary"
            hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'load_units_contents', 'key' => 'new_unit']); ?>"
            hx-target=".taes-content-main">
            Add New Unit
        </button>
    </div>

    <div class="units-filters">
        <div class="filter-group">
            <label for="search">Search Units</label>
            <input type="text"
                id="search"
                name="search"
                placeholder="Search by unit name or code..."
                value="<?php echo !empty($_REQUEST['search']) ? esc_attr($_REQUEST['search']) : ''; ?>"
                class="regular-text">
        </div>

        <div class="filter-group">
            <label for="account_manager">Account Manager</label>
            <select name="account_manager" id="account_manager">
                <option value="">All Account Managers</option>
                <?php
                $args = [
                    'post_type' => 'taes_units',
                    'posts_per_page' => -1,
                    'post_status' => 'publish',
                    'meta_query' => [
                        ['key' => 'account_manager', 'compare' => 'EXISTS']
                    ]
                ];
                $query = new WP_Query($args);
                $account_managers = [];

                if ($query->have_posts()) {
                    while ($query->have_posts()) {
                        $query->the_post();
                        $managers = get_field('account_manager', get_the_ID());
                        if (is_array($managers)) {
                            foreach ($managers as $manager) {
                                if ($manager instanceof WP_User) {
                                    $account_managers[$manager->ID] = $manager;
                                }
                            }
                        } elseif ($managers instanceof WP_User) {
                            $account_managers[$managers->ID] = $managers;
                        }
                    }
                    wp_reset_postdata();
                }

                $account_managers = array_unique($account_managers, SORT_REGULAR);

                foreach ($account_managers as $user_id => $user_obj):
                    $first_name = get_user_meta($user_id, 'first_name', true);
                    $last_name = get_user_meta($user_id, 'last_name', true);
                    $full_name = trim($first_name . ' ' . $last_name);
                    if (empty($full_name)) {
                        $full_name = $user_obj->display_name ?? 'Unknown';
                    }
                ?>
                    <option value="<?php echo esc_attr($user_id); ?>"
                        <?php selected($_REQUEST['account_manager'] ?? '', $user_id); ?>>
                        <?php echo esc_html($full_name); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label for="tse">Technical Support Engineer</label>
            <select name="tse" id="tse">
                <option value="">All TSEs</option>
                <?php
                $args1 = [
                    'post_type' => 'taes_units',
                    'posts_per_page' => -1,
                    'post_status' => 'publish',
                    'meta_query' => [
                        ['key' => 'technical_support_engineer', 'compare' => 'EXISTS']
                    ]
                ];
                $query = new WP_Query($args1);
                $tse_users = [];

                if ($query->have_posts()) {
                    while ($query->have_posts()) {
                        $query->the_post();
                        $support = get_field('technical_support_engineer', get_the_ID());
                        if (is_array($support)) {
                            foreach ($support as $tsu) {
                                if ($tsu instanceof WP_User) {
                                    $tse_users[$tsu->ID] = $tsu;
                                }
                            }
                        } elseif ($support instanceof WP_User) {
                            $tse_users[$support->ID] = $support;
                        }
                    }
                    wp_reset_postdata();
                }

                $tse_users = array_unique($tse_users, SORT_REGULAR);

                foreach ($tse_users as $user_id => $user_obj):
                    $first_name = get_user_meta($user_id, 'first_name', true);
                    $last_name = get_user_meta($user_id, 'last_name', true);
                    $full_name = trim($first_name . ' ' . $last_name);
                    if (empty($full_name)) {
                        $full_name = $user_obj->display_name ?? 'Unknown';
                    }
                ?>
                    <option value="<?php echo esc_attr($user_id); ?>"
                        <?php selected($_REQUEST['tse'] ?? '', $user_id); ?>>
                        <?php echo esc_html($full_name); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-actions">
            <button class="button"
                hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'load_units_contents', 'key' => 'units']); ?>"
                hx-include="#search,#account_manager,#tse"
                hx-target=".taes-content-main"
                hx-indicator="#filter-loading">
                Apply Filters
            </button>
            <button class="button" onclick="resetUnitFilters()">Reset</button>
            <div id="filter-loading" class="htmx-indicator">
                <span class="spinner is-active"></span>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="wp-list-table widefat fixed striped units_table" id="units_table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Unit Code</th>
                    <th>Account Manager</th>
                    <th>TSE</th>
                    <th>Assigned Users</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="units-table-body">
                <?php if (empty($units)): ?>
                    <tr>
                        <td class="no-items">
                            <?php if (!empty($_REQUEST['search']) || !empty($_REQUEST['account_manager']) || !empty($_REQUEST['tse'])): ?>
                                No units found matching the selected filters.
                            <?php else: ?>
                                No units found. Click "Add New Unit" to create one.
                            <?php endif; ?>
                        </td>
                        <td></td><td></td><td></td><td></td> <td></td>
                    </tr>
                <?php else: foreach ($units as $unit):
                    global $wpdb;
                    $user_query = $wpdb->prepare(
                        "SELECT * FROM {$wpdb->usermeta} WHERE meta_key LIKE %s AND meta_value LIKE %s",
                        '%assigned_units%',
                        '%' . $unit['id'] . '%'
                    );
                    $results = $wpdb->get_results($user_query);
                    $usernames = [];
                    foreach ($results as $user_meta) {
                        $user_id = $user_meta->user_id;
                        $user = get_userdata($user_id);
                        if (!$user || !in_array('customer', $user->roles)) continue;
                        $fname = get_user_meta($user_id, 'first_name', true);
                        $lname = get_user_meta($user_id, 'last_name', true);
                        $full_name = trim($fname . ' ' . $lname) ?: ($user->display_name ?? $user->user_login);
                        if ($full_name) $usernames[] = $full_name;
                    }
                    $count = count(array_unique($usernames));
                ?>
                    <tr id="unit-row-<?php echo esc_attr($unit['id']); ?>">
                        <td><?php echo $unit['title']; ?></td>
                        <td><?php echo esc_html($unit['unit_code']); ?></td>
                        <td><?php echo esc_html($unit['account_manager']); ?></td>
                        <td><?php echo esc_html($unit['tse']); ?></td>
                        <td><?php echo $count; ?></td>
                        <td><?php echo Utils::get_status_text($unit['status']); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    
</div>
</div>

<script>

        jQuery("#acf-field_6842affe5cc1e").prop("required", true);


    function resetUnitFilters() {
        document.getElementById('search').value = '';
        document.getElementById('account_manager').value = '';
        document.getElementById('tse').value = '';

        const url = `<?php echo Utils::htmx_ajax_url([
                            'action' => 'load_units_contents',
                            'key' => 'units',
                        ]); ?>`;

        htmx.ajax('GET', url, '.taes-content-main');
    }
    
     // Toaster notification function
    function showToast(message, type = 'success', duration = 3000) {
        const container = document.getElementById('taes-toaster-container');
        const toast = document.createElement('div');
        toast.className = `taes-toast ${type}`;
        toast.innerHTML = `
            <div class="toast-content">
                <span class="toast-message">${message}</span>
                <button class="toast-close" onclick="document.getElementById('id01').style.display='none'">&times;</button>
            </div>
        `;

        container.appendChild(toast);

        // Show the toast with animation
        setTimeout(() => {
            toast.classList.add('show');
        }, 10);

        // Auto-remove after duration
        const timeout = setTimeout(() => {
            removeToast(toast);
        }, duration);

        // Allow manual close
        toast.querySelector('.toast-close').addEventListener('click', () => {
            clearTimeout(timeout);
            removeToast(toast);
        });
    }
  function removeToast(toast) {
        toast.classList.remove('show');
        toast.classList.add('hide');

        // Remove from DOM after animation completes
        setTimeout(() => {
            toast.remove();
        }, 300);
    }
// end Toaster notification function

</script>

<style>
    .units-list {
        margin: 20px 0;
    }

    .list-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    .units-filters {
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
        .units-filters {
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
.dt-layout-cell.dt-layout-start {
    margin-left: 17px;
}

/* Toaster notification styles */
    #taes-toaster-container {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        max-width: 300px;
    }

    .taes-toast {
        background-color: #fff;
        color: #333;
        margin-bottom: 10px;
        border-radius: 4px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        overflow: hidden;
        transform: translateX(120%);
        transition: all 0.3s ease;
        border-left: 4px solid #4CAF50;
    }

    .taes-toast.error {
        border-left-color: #f44336;
        display:block!important;
    }

    .taes-toast.warning {
        border-left-color: #ff9800;
    }

    .taes-toast.info {
        border-left-color: #2196F3;
    }

    .taes-toast.show {
        transform: translateX(0);
    }

    .taes-toast.hide {
        transform: translateX(120%);
    }

    .toast-content {
        padding: 12px 35px 12px 15px;
        position: relative;
    }

    .toast-message {
        margin: 0;
        display: block;
    }

    .toast-close {
        position: absolute;
        top: 8px;
        right: 8px;
        background: none;
        border: none;
        cursor: pointer;
        font-size: 16px;
        opacity: 0.6;
        padding: 0;
        height: 20px;
        width: 20px;
        line-height: 1;
    }

    .toast-close:hover {
        opacity: 1;
    }
    .dt-length {
    display: none !important;
}
.dt-paging {
    float: right;
    margin-bottom: 12px;
}
div#units_table_info {
    margin-left: 12px;
    margin-top: 12px;
}

</style>

<!-- <script src='https://cdnjs.cloudflare.com/ajax/libs/datatables/1.10.21/js/jquery.dataTables.min.js'></script> -->
<link rel='stylesheet' id='datatable-css' href='https://cdnjs.cloudflare.com/ajax/libs/datatables/1.10.21/css/dataTables.bootstrap.min.css' media='all' />


            <script>
                // Initialize datatables for the table
//             jQuery(document).ready(function($) {
//     $('#units_table').DataTable({
//          paging: true,
//              searching: false,
//              ordering: true,
//              info: false,
//             lengthChange: true,
//      });
// });


//  jQuery(document).ready(function() {
              
//     /* marksscored is sorted in descending */
//     jQuery('#units_table').DataTable({
//            searching: false,
//             stateSave: true ,
//         //  order: [[ 0, 'asc' ]]
//      });  
//  });


// // Save scroll position before leaving
 window.addEventListener("beforeunload", function() {
     localStorage.setItem("units_table_scroll", window.scrollY);
 });

// // Restore scroll position after load
 window.addEventListener("load", function() {
     const scroll = localStorage.getItem("units_table_scroll");
     if (scroll !== null) {
     }
 });
 </script>

 <script>
    // This script should be enqueued on your list table pages
jQuery(document).ready(function($) {
    
    // Determine table ID based on current page
    const urlParams = new URLSearchParams(window.location.search);
    const currentPage = urlParams.get('page');
    let tableId = '#units_table'; // default
    
    if (currentPage === 'taes-units') {
        tableId = '#units_table';
    } else if (currentPage === 'taes-users') {
        tableId = '#user-table';
    }
    
    // Function to initialize DataTable with proper error handling
    function initWPListDataTable() {
        const $table = $(tableId);
        
        if ($table.length === 0) {
            console.log('WP List Table not found:', tableId);
            return null;
        }
        
        // Check if table has data
        if ($table.find('tbody tr').length === 0) {
            console.log('No data rows found in table');
            return null;
        }
        
        // Destroy existing DataTable if it exists
        if ($.fn.dataTable && $.fn.dataTable.isDataTable(tableId)) {
            $(tableId).DataTable().destroy();
        }
        
        try {
            const table = $table.DataTable({
                // Basic configuration
                     pageLength: 20,
                // info: true,
                // ordering: true,
                // paging: true,
                // searching: false,
                   searching: false,
                 stateSave: true ,
                //   order: [[ 0, 'asc' ]],
                
                // Column configuration - Enable sorting for all columns except actions
                columnDefs: [
                    { 
                        orderable: false, 
                        targets: [-1, 'no-sort'] // Only disable sorting for last column (actions) and elements with 'no-sort' class
                    },
                    {
                        searchable: false,
                        targets: [-1] // Disable search for actions column only
                    },
                    {
                        orderable: true,
                        targets: '_all' // Explicitly enable sorting for all other columns
                    }
                ],
                
                // Set default sort (optional - remove if you don't want default sorting)
                //  order: [[1, 'asc']], // Sort by first data column ascending
                
                // WordPress admin styling
                dom: '<"top"lf>rt<"bottom"ip>',
                
                // Language customization
                // language: {
                //     search: "Search:",
                //     lengthMenu: "Show _MENU_ entries per page",
                //     info: "Showing _START_ to _END_ of _TOTAL_ entries",
                //     infoEmpty: "Showing 0 to 0 of 0 entries",
                //     infoFiltered: "(filtered from _MAX_ total entries)",
                //     paginate: {
                //         first: "First",
                //         last: "Last", 
                //         next: "Next",
                //         previous: "Previous"
                //     },
                //     emptyTable: "No data available in table"
                // },
                
                // Handle WordPress admin styles
                initComplete: function(settings, json) {
                    // Move DataTable controls to integrate with WP admin
                    const $wrapper = $(this).closest('.dataTables_wrapper');
                    const $wpTableNav = $('.tablenav.top');
                    
                    if ($wpTableNav.length) {
                        // Move search box
                        const $searchBox = $wrapper.find('.dataTables_filter');
                        $searchBox.css('float', 'right').appendTo($wpTableNav);
                        
                        // Move entries selector
                        const $lengthBox = $wrapper.find('.dataTables_length');
                        $lengthBox.css('float', 'left').prependTo($wpTableNav);
                    }
                    
                    console.log('DataTable initialized successfully for', tableId);
                }
            });
            
            return table;
            
        } catch (error) {
            console.error('Error initializing DataTable:', error);
            return null;
        }
    }
    
    // Function to restore table state
    function restoreTableState(table) {
        const restoreStateJson = sessionStorage.getItem("restoreTableState");
        
        if (!restoreStateJson || !table) {
            return;
        }
        
        try {
            const state = JSON.parse(restoreStateJson);
            
            setTimeout(function() {
                // Restore search
                if (state.search && state.search.search) {
                    table.search(state.search.search);
                }
                
                // Restore ordering
                if (state.order && state.order.length) {
                    table.order(state.order);
                }
                
                // Restore page length
                if (state.length) {
                    table.page.len(state.length);
                }
                
                // Restore current page
                if (state.start !== undefined && table.page.len() > 0) {
                    const pageNumber = Math.floor(state.start / table.page.len());
                    table.page(pageNumber);
                }
                
                // Restore column searches
                if (state.columns) {
                    state.columns.forEach((col, i) => {
                        if (col.search && col.search.search) {
                            table.column(i).search(col.search.search);
                        }
                    });
                }
                
                // Apply all changes
                table.draw(false);
                
                // Clear the restore state
                sessionStorage.removeItem("restoreTableState");
                
                console.log('Table state restored successfully');
                
            }, 500); // Give more time for table to fully render
            
        } catch (error) {
            console.error('Error restoring table state:', error);
            sessionStorage.removeItem("restoreTableState");
        }
    }
    
    // Initialize table
    let dataTable = null;
    
    // Wait for WP List Table to be ready
    function waitForTable() {
        const $table = $(tableId);
        
        if ($table.length > 0 && $table.find('tbody tr').length > 0) {
            dataTable = initWPListDataTable();
            if (dataTable) {
                restoreTableState(dataTable);
            }
        } else {
            // Retry after a short delay
            setTimeout(waitForTable, 250);
        }
    }
    
    // Start initialization
    waitForTable();
    
    // Handle WordPress AJAX responses (for bulk actions, etc.)
    $(document).ajaxComplete(function(event, xhr, settings) {
        // Check if this is a WP List Table AJAX request
        if (settings.data && settings.data.includes('action=')) {
            setTimeout(function() {
                if ($(tableId).length > 0) {
                    dataTable = initWPListDataTable();
                }
            }, 1000);
        }
    });
    
    // Handle browser back/forward navigation
    $(window).on('popstate', function() {
        setTimeout(function() {
            if ($(tableId).length > 0) {
                dataTable = initWPListDataTable();
                if (dataTable) {
                    restoreTableState(dataTable);
                }
            }
        }, 500);
    });
    
});
</script>