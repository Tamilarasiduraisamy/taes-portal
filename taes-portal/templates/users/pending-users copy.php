<?php
// print_r($results);
?>


<!-- User Table Container -->
<div class="user-table-container">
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
                    $verified_text = $signup_meta['verified'] ? '<span class="verified">Verified</span>' : '<span class="not-verified">Not Verified</span>';
                    $form_id           = $lead['form_id'];
                    $entry_id = $signup_meta['entry_id'];
                    // $entry_url = admin_url("/admin.php?page=gf_entries&id={$entry_id}");
                    $entry_url = admin_url("admin.php?page=gf_entries&view=entry&id={$form_id}&lid={$signup_meta['lead_id']}");
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($user->user_login); ?></td>
                        <td><?php echo htmlspecialchars($user->user_email); ?></td>
                        <td><?php echo htmlspecialchars($user->registered); ?></td>
                        <td><?php echo $verified_text; ?></td>
                        <td>

                            <a
                                href="#"
                                hx-confirm="Are you sure you want to activate this user?"
                                hx-post="<?php echo Utils::htmx_ajax_url(['action' => 'active_pending_user', 'key' => $user->activation_key]); ?>"
                                hx-method="POST"
                                hx-on="htmx:afterRequest:afterActiveUser(event)"
                                hx-swap="none">Activate</a>
                            <a href="<?php echo $entry_url; ?>" target="_blank">View Entry</a>
                            <a href="#"
                                hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'delete_pending_user', 'signup_id' => $user->signup_id]); ?>"
                                hx-confirm="Are you sure you want to delete this user!"
                                hx-swap="none"
                                hx-on="htmx:afterRequest:removeRowFromTable(event)">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <!-- Pagination -->
        <div class="pagination-wrap">
            <?php
            $ajax_url = Utils::htmx_ajax_url([
                'action' => 'load_user_contents',
                'key' => 'pending_user',
                'page' => $current_page
            ]);

            $argc = [
                'hx-get' => esc_attr($ajax_url),
                'hx-target' => '.taes-content-main',
                'hx-swap' => 'innerHTML',
                'class' => 'page',
            ];
            if ($total_pages > 1) {
                echo Utils::pagination('pending_user', $total_pages, $current_page, $argc);
            }

            ?>
        </div>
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
            paging: false,
            searching: false
        });
    });
</script>