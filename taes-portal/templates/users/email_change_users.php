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
            hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'display_email_notification_users_list']); ?>"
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
    <?php if (empty($results)): ?>
        <p>No users found.</p>
    <?php else: ?>
        <table id="user-table" class="display widefat">
            <thead>
                <tr>
                    <th>First Name</th>
                    <th>Last Name</th>
                    <th>Current Email</th>
                    <th>Requested Email</th>
                    <th>Role</th>
                    <th>Expires</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $user):
//                     echo '<pre>';
// print_r($user);
//                     echo '</pre>';
                    
                    ?>
                    <tr>
                        <td><?php echo !empty($user['first_name']) ? esc_html($user['first_name']) : '-'; ?></td>
                        <td><?php echo !empty($user['last_name']) ? esc_html($user['last_name']) : '-'; ?></td>
                        <td><?php echo !empty($user['current_email']) ? esc_html($user['current_email']) : esc_html($user['email']); ?></td>
                        <td><?php echo !empty($user['pending_email_change']) ? esc_html($user['pending_email_change']) : '-'; ?></td>
                        <td class="role_backend"><?php echo !empty($user['roles']) ? esc_html(implode(', ', $user['roles'])) : '-'; ?></td>
                        <td><?php echo !empty($user['email_change_request_date']) ? esc_html($user['email_change_request_date']) : '-'; ?></td>
                      <td>
    <?php 
    $status = get_user_meta($user['id'], 'email_change_status', true);

    if ($status === 'approved') {
        echo '<span style="color:green;font-weight:bold;">Approved</span>';
    } elseif ($status === 'declined') {
        echo '<span style="color:red;font-weight:bold;">Declined</span>';
    } else {
        // Pending → show Approve/Decline buttons
        if (!empty($user['approve_url'])): ?>
            <a href="<?php echo esc_url($user['approve_url']); ?>" 
               class="button button-primary">Approve</a>
        <?php endif; ?>

        <?php if (!empty($user['decline_url'])): ?>
            <a href="<?php echo esc_url($user['decline_url']); ?>" 
               class="button button-secondary" 
               onclick="return confirm('Are you sure you want to decline this request?');">
               Decline
            </a>
        <?php endif; 
    }
    ?>
</td>

                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

<script src='https://cdnjs.cloudflare.com/ajax/libs/datatables/1.10.21/js/jquery.dataTables.min.js'></script>
<link rel='stylesheet' id='datatable-css' href='https://cdnjs.cloudflare.com/ajax/libs/datatables/1.10.21/css/dataTables.bootstrap.min.css' media='all' />


            <script>
                // Initialize datatables for the table
                jQuery(document).ready(function() {
                    jQuery('#user-table').DataTable({
                        info: true,
                         ordering: false,
                        paging: true,
                        searching: true,
                    });
                });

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
                                        'action' => 'display_email_notification_users_list',
                                        'key' => 'users',
                                        'page' => '1',
                                    ]); ?>"
                            hx-include="#search,#account_manager,#tse"
                            hx-target=".taes-content-main">
                            «
                        </button>
                        <button class="tablenav-pages-navspan button"
                            hx-get="<?php echo Utils::htmx_ajax_url([
                                        'action' => 'display_email_notification_users_list',
                                        'key' => 'users',
                                        'page' => ($current_page - 1),
                                    ]); ?>"
                            hx-include="#search,#account_manager,#tse"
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
                                        'action' => 'display_email_notification_users_list',
                                        'key' => 'users',
                                        'page' => ($current_page + 1),
                                    ]); ?>"
                            hx-include="#search,#account_manager,#tse"
                            hx-target=".taes-content-main">
                            ›
                        </button>
                        <button class="tablenav-pages-navspan button"
                            hx-get="<?php echo Utils::htmx_ajax_url([
                                        'action' => 'display_email_notification_users_list',
                                        'key' => 'users',
                                        'page' => $total_pages,
                                    ]); ?>"
                            hx-include="#search,#account_manager,#tse"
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
 .dt-length {
    display: none !important;
} 
/* for pagination custom code  june 19*/
 .tablenav-pages {
    display: none;
} 
 table.dataTable thead .sorting:after {
    content: "▲" !important;
}
table.dataTable thead .sorting_asc:after {
    content: "▲" !important;
}
table.dataTable thead .sorting_desc::after {
    content: "▼" !important;
}
.filter-wrap {
    display: none;
}
select[name="user-table_length"] {
    display: none;
}
div#user-table_length
 {
    display: none;
}
div#user-table_filter {
    margin-top: 15px;
}
div#user-table_paginate
 {
    margin-bottom: 14px;
}
</style>

