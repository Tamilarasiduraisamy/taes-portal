<h1>All Users</h1>

<?php
// Display data (for debugging)
// Define roles for the dropdown filter
$roles = [];
$wp_roles = wp_roles();
if (!empty($wp_roles)) {
    foreach ($wp_roles->roles as $role_key => $role_data) {
        $roles[$role_key] = $role_data['name'];
    }
}
$roles = array_merge(['all' => 'All Users'], $roles);
?>
<!-- Role Filter Dropdown -->
<div class="wrap">
    <div class="filter-wrap">


        <form
            id="user-filter-form"
            method="post"
            hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'load_users']); ?>"
            hx-target=".taes-content-main"
            hx-trigger="change, keyup delay:1000ms"
            onsubmit="return false;">
            <div class="filter_roless">
                <label for="role">Filter by Role:</label>
                <select id="role" name="role" class="user_role_search">
                    <?php foreach ($roles as $role => $label): ?>
                        <?php
                        $selected = $role == $current_role ? ' selected' : '';
                        ?>
                        <option value="<?php echo $role; ?>" <?php echo $selected; ?>><?php echo $label; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter_roless">
                <label for="search">Search User</label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    value="<?php echo !empty($search) ? $search : ''; ?>"
                    placeholder="Search User" class="user_role_search" />
            </div>
        </form>
    </div>



    <!-- User Table Container -->

    <div class="user-table-container">
        <?php if (empty($data['count'])): ?>
            <p>No users found.</p>
        <?php else: ?>
            <table id="user-table" class="display widefat">
                <thead>
                    <tr>
                        <th>First Name</th>
                        <th>Last Name</th>
                        <th>Company</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['users'] as $user):
                    ?>
                        <tr>
                            <td><?php echo !empty($user['first_name']) ? $user['first_name'] : '-' ?></td>
                            <td><?php echo !empty($user['last_name']) ? $user['last_name'] : '-' ?></td>
                            <td><?php echo htmlspecialchars($user['company']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td class="role_backend"><?php //echo htmlspecialchars(implode(', ', $user['roles'])); 

                                if (!empty($user['roles'])) {
                                // Replace underscores with spaces
                                $roles_clean = array_map(function($role) {
                                return str_replace('_', ' ', $role);
                                }, $user['roles']);

                                echo htmlspecialchars(implode(', ', $roles_clean));
                                } else {
                                echo '-';
                                }
   
                            ?></td>
                            <td>
                                <a href="#" hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'edit_user', 'id' => $user['id']]); ?>" hx-target=".taes-content-main" hx-swap="innerHTML">Edit</a>
                                <!-- <a href="#"
                                hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'delete_user', 'id' => $user['id']]); ?>"
                                hx-confirm="Are you sure you want to delete this user!"
                                hx-swap="none"
                                hx-on="htmx:afterRequest:removeRowFromTable(event)">Delete</a> -->
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>


<script src='https://cdnjs.cloudflare.com/ajax/libs/datatables/1.10.21/js/jquery.dataTables.min.js'></script>
<link rel='stylesheet' id='datatable-css' href='https://cdnjs.cloudflare.com/ajax/libs/datatables/1.10.21/css/dataTables.bootstrap.min.css' media='all' />


            <script>
                // Initialize datatables for the table
        //         jQuery(document).ready(function() {
        //             jQuery('#user-table').DataTable({
        //                 info: true,
        //                  ordering: true,
        //                 paging: true,
        //                 searching: false,
        //                 columnDefs: [
        //     { orderable: false, targets: [5] } // Disable sorting for column index 3
        // ]
        //             });
        //         });

                function removeRowFromTable(event) {
                    event.preventDefault();
                    var row = jQuery(event.target).closest('tr');
                    row.remove();
                }
            </script>
        <?php endif; ?>
    </div>
    <?php if (!empty($total_pages) && $total_pages > 1): ?>
        <div class="pagination-wrapper">
            <div class="tablenav-pages">
                <span class="displaying-num">
                    <?php  $count = count($data['users']);
                    echo $count . ' ' . ($count === 1 ? 'item' : 'items'); ?>
                </span>
                <span class="pagination-links">
    <?php if ($current_page > 1): ?>
        <button class="tablenav-pages-navspan button"
            hx-get="<?php echo Utils::htmx_ajax_url([
                        'action' => 'load_users',
                        'key'    => 'users',
                        'page'   => 1,
                    ]); ?>"
            hx-include="#user-filter-form"
            hx-target=".taes-content-main">
            «
        </button>
        <button class="tablenav-pages-navspan button"
            hx-get="<?php echo Utils::htmx_ajax_url([
                        'action' => 'load_users',
                        'key'    => 'users',
                        'page'   => ($current_page - 1),
                    ]); ?>"
            hx-include="#user-filter-form"
            hx-target=".taes-content-main">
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
                        'action' => 'load_users',
                        'key'    => 'users',
                        'page'   => ($current_page + 1),
                    ]); ?>"
            hx-include="#user-filter-form"
            hx-target=".taes-content-main">
            ›
        </button>
        <button class="tablenav-pages-navspan button"
            hx-get="<?php echo Utils::htmx_ajax_url([
                        'action' => 'load_users',
                        'key'    => 'users',
                        'page'   => $total_pages,
                    ]); ?>"
            hx-include="#user-filter-form"
            hx-target=".taes-content-main">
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
</div>
<script>
    // Function to initialize intlTelInput
    function initializeIntlTelInput() {
        var input = document.querySelector("#phone_number");
        if (!input) return; // Exit if input is not found

        // Initialize intlTelInput
        var iti = window.intlTelInput(input, {
            initialCountry: "auto",
            geoIpLookup: function(callback) {
                fetch('https://ipapi.co/json')
                    .then(response => response.json())
                    .then(data => callback(data.country_code))
                    .catch(() => callback('us')); // Default to US if location fails
            },
            utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js",
            separateDialCode: true, // Shows the country code separately
            preferredCountries: ["us", "gb", "in"], // Customize preferred countries
            formatOnDisplay: true, // Formats the number as user types
        });

        // Ensure proper number submission
        document.querySelector("form").addEventListener("submit", function() {
            var fullPhoneNumber = iti.getNumber(); // Get full international format
            input.value = fullPhoneNumber; // Set input value before form submission
        });
    }

    // Reinitialize after form is loaded via AJAX
    document.addEventListener("htmx:afterSwap", function(event) {
        initializeIntlTelInput();
    });

    // Initialize on page load
    document.addEventListener("DOMContentLoaded", function() {
        initializeIntlTelInput();
    });
</script>
<style>

   .dt-length {
    display: none;
}
    .filter-wrap {
        background: #fff;
        border: 1px solid #c3c4c7;
        box-shadow: 0 1px 1px rgba(0, 0, 0, .04);
        margin-bottom: 1.5rem;
        padding: 2rem;
        border-radius: 4px;
    }

    .user-table-container {
        background: #fff;
        border: 1px solid #c3c4c7;
        box-shadow: 0 1px 1px rgba(0, 0, 0, .04);
        border-radius: 4px;
        overflow: hidden;
        margin-bottom: 1.5rem;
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

    .tablenav-pages-navspan.button:disabled {
        color: #a7aaad !important;
        background: #f6f7f7 !important;
        border-color: #dcdcde !important;
        cursor: default;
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

    .tablenav-pages-navspan.button {
        min-width: 30px;
        height: 30px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .user_role_search {
        width: 50%;
    }

    .filter_roless {
        width: 45%;
    }

    label {
        margin-right: 20px;
    }
    td.role_backend {
    text-transform: capitalize;
}
div#user-table_info {
    margin-left: 20px;
}
/* .dt-length {
    display: none !important;
} */
/* for pagination custom code  june 19*/
/* .tablenav-pages {
    display: none;
} */
 table.dataTable thead .sorting:after {
    content: "▲" !important;
}
table.dataTable thead .sorting_asc:after {
    content: "▲" !important;
}
table.dataTable thead .sorting_desc::after {
    content: "▼" !important;
}

.dt-paging {
    float: right;
    margin-bottom: 12px;
}
div#user-table_length {
    display: none;
}
</style>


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
                info: true,
                ordering: true,
              paging: true,
                // searching: false,
                   searching: false,
                 stateSave: false ,
                //  order: [[ 1, 'asc' ]],
                 order: [[1, 'asc']],
                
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
                

                 "order": [[ 1, "asc" ]],
                // WordPress admin styling
                dom: '<"top"lf>rt<"bottom"ip>',
                
               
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
                    
                    // console.log('DataTable initialized successfully for', tableId);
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