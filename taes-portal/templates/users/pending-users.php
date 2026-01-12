<!-- User Table Container -->
<div class="user-table-container">
    <h1>Pending Users</h1>
    <?php if (empty($results)): ?>
        <p>No users found.</p>
    <?php else: ?>
        <table id="pending-user-table" class="display">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Sign Up Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $user):
   
                    $signup_meta = unserialize($user->meta);
                    $lead = RGFormsModel::get_lead(rgar($signup_meta, 'lead_id'));

                    // An empty lead here means the lead_id is not valid for this site.
                    if (empty($lead)) {
                        continue;
                    }
;
                     $first_name = rgar($lead, '23.3'); // e.g., Field ID 1, sub-field First Name
                     $lastname = rgar($lead, '23.6'); // e.g., Field ID 1, sub-field First Name

                    $full_name = trim($first_name . ' ' . $lastname);


                    $verified_text = $signup_meta['verified'] ? '<span class="verified">Verified</span>' : '<span class="not-verified">Not Verified</span>';
                    $form_id           = $lead['form_id'];
                    $entry_id = $signup_meta['entry_id'];
                    // $entry_url = admin_url("/admin.php?page=gf_entries&id={$entry_id}");
                    // $entry_url = admin_url("admin.php?page=gf_entries&view=entry&id={$form_id}&lid={$signup_meta['lead_id']}");
                    $entry_url = 'javascript:void(0)';
                    $originalDate = $user->registered;
                    $format_date =   date('m/d/Y H:i:s', strtotime($originalDate));
                            ?>
                    <tr>
                        <!-- <td><?php //echo htmlspecialchars($user->user_login); ?></td> -->
                        <td><?php echo htmlspecialchars($full_name); ?></td>
                        <td><?php echo htmlspecialchars($user->user_email); ?></td>
                        <td><?php echo htmlspecialchars($format_date); ?></td>
                         <!-- <td><?php //echo htmlspecialchars($user->registered); ?></td> -->
                        <td><?php echo $verified_text; ?></td>
                        <td>
                            <a 
                            href="<?php echo $entry_url; ?>"  
                            hx-get="<?php echo Utils::htmx_ajax_url([
                                'action' => 'load_user_contents',
                                'key' => 'pending_user_details',
                                'user' => $user,
                                'signup_meta' => $signup_meta
                            ]) ?>" 
                            hx-swap="innerHTML" 
                            hx-target=".taes-content-main" 
                            hx-trigger="click"  >View Entry</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->           

         <?php if (!empty($total_pages) && $total_pages > 1): ?>
        <div class="pagination-wrapper">
            <div class="tablenav-pages">
                <span class="displaying-num">
                    
                    <?php 
                                    $total_count_page =  count($results);                   
                    echo $total_count_page . ' ' . ($total_count_page === 1 ? 'item' : 'items'); ?>
                </span>

                <span class="pagination-links">
                    <?php if ($total_pages > 1): ?>
                        <button class="tablenav-pages-navspan button"
                            hx-get="<?php echo Utils::htmx_ajax_url([
                                        'action' => 'load_user_contents',
                                        'key' => 'pending_user',
                                        'page' => $current_page,
                                    ]); ?>"
                            hx-include="#search,#account_manager,#tse"
                            hx-target=".taes-content-main">
                            «
                        </button>
                        <button class="tablenav-pages-navspan button"
                            hx-get="<?php echo Utils::htmx_ajax_url([
                                        'action' => 'load_user_contents',
                                        'key' => 'pending_user',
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
                                        'action' => 'load_user_contents',
                                        'key' => 'pending_user',
                                        'page' => ($current_page + 1),
                                    ]); ?>"
                            hx-include="#search,#account_manager,#tse"
                            hx-target=".taes-content-main">
                            ›
                        </button>
                        <button class="tablenav-pages-navspan button"
                            hx-get="<?php echo Utils::htmx_ajax_url([
                                        'action' => 'load_user_contents',
                                        'key' => 'pending_user',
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
         <!-- end pagination-->
    <?php endif; ?>
</div>

    
    <script>
    function afterActiveUser(event) {
        let response = JSON.parse(event.detail.xhr.response);
        if (response.success) {
            toastr.success(response.data.message);
            setTimeout(() => {
                openModal();
                let modalBody = document.querySelector(".modal-body");

                modalBody.innerHTML = response.data.html;
                htmx.process(modalBody)
                jQuery('.taes_select2').select2();
            }, 1000)
        } else {
            alert(response.data.message)
        }

    }

    function removeRowFromTable(event) {
        let response = JSON.parse(event.detail.xhr.response);
        if (response.success) {
            var row = jQuery(event.target).closest('tr');
            row.remove();
        } else {
            alert("Failed to Delete User!")
        }

    }

    function afterAssignUnits(event) {
        // Handle the response from the AJAX request
        let response = JSON.parse(event.detail.xhr.response);
        if (response.success) {
            toastr.success('Units assigned successfully');
            setTimeout(function() {
                window.location.reload();
            }, 2000)
        } else {
            toastr.error(response.data.message);
            console.error('Failed to assign units:', event.detail.xhr.response.statusText);
        }
    }
    // Initialize datatables for the table
    jQuery(document).ready(function() {
        jQuery('#pending-user-table').DataTable({
            info: false,
            // ordering: false,
            paging: true,
            searching: false,
                   columnDefs: [
   { orderable: false, targets: 4 }
]
        });
    });
</script>
<style>
    .pagination-wrapper {
    display: none;
}
.dt-length {
    display: none;
}
    .pagination-wrapper {
    margin-top: 20px;
}
.tablenav-pages {
    float: right;
    display: flex
;
    align-items: center;
    gap: 10px;
}
.displaying-num {
    margin-right: 10px;
    color: #666;
}
.pagination-links {
    display: flex
;
    align-items: center;
    gap: 5px;
}
.tablenav-pages-navspan.button:disabled
 {
    color: #a7aaad !important;
    background: #f6f7f7 !important;
    border-color: #dcdcde !important;
    cursor: default;
}
table#pending-user-table {
    background: #fff;
    border: 1px solid #c3c4c7;
    box-shadow: 0 1px 1px rgba(0, 0, 0, .04);
    border-radius: 4px;
    overflow: hidden;
    margin-bottom: 1.5rem;
}
div#pending-user-table_length {
    display: none;
}

    </style>