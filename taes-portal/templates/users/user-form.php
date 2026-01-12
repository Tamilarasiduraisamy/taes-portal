<?php
$id = $user_data['id'] ?? null;
$username = $user_data['username'] ?? '';
$email = $user_data['email'] ?? '';
$first_name = $user_data['first_name'] ?? '';
$last_name = $user_data['last_name'] ?? '';
$display_name = $user_data['display_name'] ?? '';
$role = $user_data['role'] ?? '';
$company = $user_data['company'] ?? '';
$job_title = $user_data['job_title'] ?? '';
$phone_number = $user_data['phone_number'] ?? '';
$address = $user_data['address'] ?? '';
$address2 = $user_data['address2'] ?? '';
$city = $user_data['city'] ?? '';
$state = $user_data['state'] ?? '';
$country = $user_data['country'] ?? '';
$postal = $user_data['postal'] ?? '';
$notifications = $user_data['notifications'] ?? [];
$htmx_url = Utils::htmx_ajax_url(['action' => 'save_user']);

$title = $id ? "Edit User $first_name $last_name" : 'Add New User';
    $full_name = $first_name . ' ' . $last_name;
    $display_name = !empty($username) ? $username : $full_name;

$current_action = isset($_GET['action']) ? $_GET['action'] : '';

$is_edit_user = ($current_action === 'edit_user') || isset($_GET['id']);

  global $wpdb;
    $user_status = $wpdb->get_var($wpdb->prepare("SELECT user_status FROM {$wpdb->users} WHERE ID = %d", $id));
    $is_deactivated = ($user_status == 1);
    
?>


<h1><?php echo $title; ?></h1> <!-- add delete button and using ajax we will delete the user -->
<?php
if ($id) {
    // print_R($id);
        global $wpdb;
    $user_status = $wpdb->get_var($wpdb->prepare("SELECT user_status FROM {$wpdb->users} WHERE ID = %d", $id));
    $is_deactivated = ($user_status == 1);
    
    ?>
    
          <a href="#"
        hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'toggle_user_status', 'id' => $id]); ?>"
        hx-confirm="Are you sure you want to <?php echo $is_deactivated ? 'activate' : 'deactivate'; ?> this user!"
        hx-target="this"
        hx-swap="outerHTML"
        class="button button-secondary">
        <?php echo $is_deactivated ? 'Activate User' : 'Deactivate User'; ?>
    </a> 
<?php } ?>
<div class="taes-user-wrap">
    <form id="adduserform" method="post"
        hx-post="<?php echo esc_attr($htmx_url); ?>"
        hx-swap="none"
        hx-on::after-request="handleFormResponse(event)">
       <!-- hx-on::after-request="afterSubmitForm(event);"-->

        <input type="hidden" name="id" value="<?php echo esc_attr($id); ?>">
        <h2>Basic Information</h2>      
    
    
<p>
    <label for="username">Username (required)</label>
    <?php if ($is_edit_user == true)  { 
        
        ?>
        <!-- Edit user: readonly field -->
         
        <input type="text" name="username" id="username" value="<?php echo esc_attr($email); ?>" readonly required>
    <?php } else { ?>
        <!-- Add user: leave field empty -->
        <input type="text" name="username" id="username" value="" autocomplete="off" placeholder="Enter your username" required>
    <?php } ?>
</p>
    
        <p>
            <label for="email">Email (required)</label>
             <?php  if(!empty($email)) { ?>
            <input type="email" name="email" id="email" value="<?php echo esc_attr($email); ?>" readonly required>
             <?php } else { ?> <input type="email" name="email" id="email" value=" " placeholder="Enter your Email" required>
<?php  } ?>
        </p>
        <p>
            <label for="first_name">First Name</label>
            <input type="text" name="first_name" id="first_name" value="<?php echo esc_attr($first_name); ?>">
        </p>
        <p>
            <label for="last_name">Last Name</label>
            <input type="text" name="last_name" id="last_name" value="<?php echo esc_attr($last_name); ?>">
        </p>
        <?php if ($id): ?>
            <div class="password-reset-section">
                <p>
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" disabled placeholder="Password cannot be set directly by admin">
                    <button type="button" class="button send-reset-link"
                        hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'send_password_reset', 'user_id' => $id]); ?>"
                        hx-swap="none"
                        hx-indicator="#reset-indicator">
                        Send Password Reset Link
                    </button>
                    <span id="reset-indicator" class="htmx-indicator">Sending...</span>
                </p>
                <p class="description">For security reasons, admins cannot set passwords directly. Use the button to send a password reset link to the user's email.</p>
            </div>
        <?php else: ?>
            <p>
                <label for="password">Password (required for new users)</label>
                <input type="password" name="password" id="password"   autocomplete = "new-password" required>
            <p class="description">Set an initial password for the new user.</p>
            </p>
        <?php endif; ?>

     <p>
    <label for="role">Role</label>
    <?php
    // Get user info
    $email   = isset($user_data['email']) ? trim($user_data['email']) : '';
    $user_id = isset($user_data['id']) ? intval($user_data['id']) : 0;

    // Get current role
    if ($user_id > 0) {
        $user_info = get_userdata($user_id);
        $current_role = !empty($user_info->roles) ? $user_info->roles[0] : '';
    } else {
        $current_role = isset($user_data['role']) ? $user_data['role'] : '';
    }

    // Determine if Toshiba email
    $is_toshiba_email = (!empty($email) && str_ends_with(strtolower($email), 'toshiba.com'));

    // Define Toshiba & non-Toshiba role sets
    $toshiba_roles = array(
        'account_manager' => 'Account Manager',
        'administrator'   => 'Administrator',
        'employee'        => 'Employee'
    );

    $non_toshiba_roles = array(
        'customer'        => 'Customer',
        'account_manager' => 'Account Manager'
    );

    // Decide which set to show
    if ($is_toshiba_email || in_array($current_role, array_keys($toshiba_roles), true)) {
        $available_roles = $toshiba_roles;
    } else {
        $available_roles = $non_toshiba_roles;
    }
    ?>
    
    <select name="role" id="role" class="regular-text">
        <?php foreach ($available_roles as $role_key => $role_name): ?>
            <option value="<?php echo esc_attr($role_key); ?>"
                <?php echo selected($current_role, $role_key, false); ?>>
                <?php echo esc_html($role_name); ?>
            </option>
        <?php endforeach; ?>
    </select>
</p>


        <h2>Profile Details</h2>
        <p>
            <label for="company">Company</label>
            <input type="text" name="company" id="company" value="<?php echo esc_attr($company); ?>">
        </p>
        <p>
            <label for="job_title">Job Title</label>
            <input type="text" name="job_title" id="job_title" value="<?php echo esc_attr($job_title); ?>">
        </p>
        
        <p>
            
            <label for="phone_number">Phone Number</label>
            <input type="tel" name="phone_number"  id="phone_number" value="<?php echo esc_attr($phone_number); ?>" required>
           
           

       </p>
       

        <p>
            <label for="address">Address</label>
            <input type="text" name="address" id="address" value="<?php echo esc_attr($address); ?>">
        </p>
        <p>
            <label for="address2">Address 2</label>
            <input type="text" name="address2" id="address2" value="<?php echo esc_attr($address2); ?>">
        </p>
        <p>
            <label for="city">City</label>
            <input type="text" name="city" id="city" value="<?php echo esc_attr($city); ?>">
        </p>
        <p>
            <label for="state">State/Providence</label>
            <input type="text" name="state" id="state" value="<?php echo esc_attr($state); ?>">
        </p>
        <p>
            <label for="country">Country</label>
            <input type="text" name="country" id="country" value="<?php echo esc_attr($country); ?>">
        </p>
        <p>
            <label for="postal">Postal/Zip</label>
            <input type="text" name="postal" id="postal" value="<?php echo esc_attr($postal); ?>">
        </p>
   <?php if ($is_edit_user != true): ?>
<div class="form-field" id="assigned_units_full">
    <label for="assigned_units">Assigned Units</label>
    <select name="assigned_units[]" id="assigned_units" class="assigned-units-select" multiple>
        <?php 
        $all_units = get_posts([
            'post_type'      => 'taes_units',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
        ]);

        foreach ($all_units as $unit): 
            $is_selected = false; // pre-select logic
        ?>
            <option value="<?php echo esc_attr($unit->ID); ?>" <?php echo $is_selected ? 'selected' : ''; ?>>
                <?php echo esc_html($unit->post_title); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <p class="description">
        <?php if ($is_toshiba_email): ?>
            All units are automatically selected for Toshiba email addresses. Hold Ctrl/Cmd to deselect units if needed.
        <?php else: ?>
            Hold Ctrl/Cmd to select multiple units
        <?php endif; ?>
    </p>
</div>
<?php endif; ?>


        <h2>Notifications</h2>
        <?php

$notifications_new = get_field('notifications', 'user_' . $id);
$notification_options = [
    'ord'  => 'Outage Report Documents',
    'tb'   => 'Technical Bulletins (Required)',
    'ommd' => 'O&M Manual Documents',
    'gp'   => 'Group Presentations',
    'up'   => 'Unit Parts'
];

$current_user = get_userdata(get_current_user_id());
$current_user_role = $current_user->roles[0];

// Determine checked values
if (empty($notifications_new)) {
    // Default: check everything you want by default
    $default_checked = ['tb', 'ord', 'ommd', 'gp', 'up'];
} else {
    // Only check saved notifications
    $default_checked = array_column($notifications_new, 'value');
    // Ensure 'tb' is always included
    if (!in_array('tb', $default_checked)) {
        $default_checked[] = 'tb';
    }
}

foreach ($notification_options as $value => $label) {
    // 'tb' is always checked and readonly
    if ($value === 'tb') {
        $checked = 'checked';
        $readonly = 'readonly disabled';
    } else {
        $checked = in_array($value, $default_checked) ? 'checked' : '';
        $readonly = in_array($current_user_role, ['administrator', 'customer']) ? 'readonly disabled' : '';
    }

    echo "<p class='nofi-checkbox'>
            <label>
                <input type='checkbox' name='notifications[]' value='{$value}' {$checked} {$readonly}> {$label}
            </label>
          </p>";
}
 
        ?>

        <p><button type="submit"><?php echo $id ? "Update User" : "Register User"; ?></button>
    
            <?php
if ($id) { ?>
    <a href="#"
        hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'delete_user', 'id' => $id]); ?>"
        hx-confirm="Are you sure you want to delete this user!"
        hx-swap="none"
        hx-on="htmx:afterRequest:gotoList(event)"
        class="button button-secondary">Delete User</a>
<style>
.assigned_units_full {
display:none;

}
    </style>
        
<?php } ?>
    
    </p>

    </form>
   <?php  if ($id) { ?>
    <div class="taes-units-list">
	 
	     <h2>Assigned Units</h2>

	  <table id="assigned-units-table" class="wp-list-table fixed striped">
        <thead>
            <tr>
                <th>Unit Name</th>
                <th>Unit Code</th>
                <th>Actions</th>  
            </tr>
        </thead>
        <?php  //print_r($role); ?>
        
         <tbody id="assigned-units-body">
        <?php
        if (!empty($id)) {
            // Get all assigned units for this user
            $user_unit_ids_raw = get_user_meta($id, 'assigned_units', false);

            // Flatten into single array of IDs
            $flat_unit_ids = [];
            foreach ($user_unit_ids_raw as $entry) {
                if (is_array($entry)) {
                    foreach ($entry as $v) {
                        $flat_unit_ids[] = intval($v);
                    }
                } else {
                    $flat_unit_ids[] = intval($entry);
                }
            }

            $user_unit_ids = array_values(array_unique($flat_unit_ids));

            // if($role == "customer") {
            if (in_array($role, ['customer', 'account_manager'])) {

                if (!empty($user_unit_ids)) {
                    $assigned_units = get_posts([
                        'post_type' => 'taes_units',
                        'post__in' => $user_unit_ids,
                        'posts_per_page' => -1,
                        'post_status' => 'publish',
                    ]);
                    foreach ($assigned_units as $unit) {
                        $unit_name = $unit->post_title;
                        $unit_code = get_field('unit_code', $unit->ID);
                        echo "<tr id='unit-row-{$unit->ID}'>
                                <td>{$unit_name}</td>
                                <td>{$unit_code}</td>
                                <td><button class='delete-unit' data-user='{$id}' data-unit='{$unit->ID}'>Delete</button></td>
                              </tr>";
                    }
                } else {
                    echo "<tr><td>No units assigned.</td><td></td><td></td></tr>";
                }
            } else { // employee or admin
                $assigned_units = get_posts([
                    'post_type' => 'taes_units',
                    'posts_per_page' => -1,
                    'post_status' => 'publish',
                ]);
                foreach ($assigned_units as $unit) {
                    $unit_name = $unit->post_title;
                    $unit_code = get_field('unit_code', $unit->ID);
                    echo "<tr id='unit-row-{$unit->ID}'>
                            <td>{$unit_name}</td>
                            <td>{$unit_code}</td>
                            <td><button class='delete-unit' data-user='{$id}' data-unit='{$unit->ID}'>Delete</button></td>
                          </tr>";
                }
            }
        }
        ?>
        </tbody>
        
        
        
        </table>
        
         <button class="open-modal"
        hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'get_units_for_user', 'user_id' => $id]); ?>"
        hx-swap="innerHTML"
        hx-target="#unit-selection-popup"
        hx-trigger="click"
        hx-on="htmx:beforeRequest:openModal()"
        hx-on="htmx:afterRequest:loadCurrentUser(event)">
        Add to Unit
    </button>
     <div id="myModal" class="modal">
		         <div class="modal-content">

		             <span class="close" onclick="document.getElementById('myModal').style.display='none'">&times;</span>

		  <div class="unit_list_user">
                <label for="assigned_units">UNIT LIST:</label>
            </div>
            <input type="text" id="searchInput" placeholder="Search list items...">
             <div id="unit-selection-popup" class="modal-body">
                <?php
                // Fetch all units
                $all_units = get_posts([
                    'post_type'      => 'taes_units',
                    'posts_per_page' => -1,
                    'post_status'    => 'publish',
                    'orderby'        => 'title',
                    'order'          => 'ASC',
                ]);

                echo '<select name="assigned_units[]" id="assigned_units" class="assigned-units-select" multiple style="width:100%;">';
                foreach ($all_units as $unit) {
                    $is_selected = !empty($user_unit_ids) && in_array($unit->ID, $user_unit_ids);
                    echo '<option value="'.esc_attr($unit->ID).'" '.($is_selected ? 'selected' : '').'>'.esc_html($unit->post_title).'</option>';
                }
                echo '</select>';
                ?>
            </div>
		 
		 </div>   
		 </div>   
        
        
        
        
        
        
        
        
	 </div>
<style>
div#assigned_units_full {
    display: none;
}
    </style>
     <?php } ?>
<!-- Optional: Enhance multi-select -->
<!-- <script>
jQuery(document).ready(function($){
    $('#assigned_units').select2({
        width: '100%',
        placeholder: 'Select units'
    });
});
</script> -->


</div>


<!-- Toaster notification container -->
<div id="taes-toaster-container"></div>

        <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.js"></script>

<!-- Datatable plugin CSS file -->
    <link rel="stylesheet" href=
"https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" />
<script src="https://cdn.datatables.net/2.3.4/js/dataTables.js"></script>
<script src="//cdn.datatables.net/1.11.3/js/dataTables.bootstrap.js"></script>


     <!-- jQuery library file --> 
     <script type="text/javascript" 
     src="https://code.jquery.com/jquery-3.5.1.js">
     </script>

       <!-- Datatable plugin JS library file --> 
     <script type="text/javascript" src=
"https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js', ['jquery'], null, true)">
     </script> 
<script type="text/javascript">
   
function handleFormResponse(event) {
    const xhr = event.detail.xhr;
    const response = xhr.response;

    try {
        const data = JSON.parse(response);

        if (data.success === false) {
            // Error response
            const errorMessage = data.data?.message || 'An error occurred while saving the user.';
            showToast(errorMessage, 'error', 5000);
        } else if (data.success === true) {
            // Success response
            let successMessage = data.data?.message || 'Action completed successfully!';
            showToast(successMessage, 'success', 3000);

            // Only auto-redirect after save (not delete)
            if (successMessage.toLowerCase().includes('saved')) {
                setTimeout(() => {
                    if (document.querySelector('.menu-users')) {
                        document.querySelector('.menu-users').click();
                    }
                }, 1500);
            }
        }
    } catch (e) {
        console.error('Error parsing response:', e);
        showToast('An unexpected error occurred.', 'error', 5000);
    }
}








    // Function to open the modal
    function openModal() {
        jQuery("#myModal").show();
    }
    var modal = document.getElementById('myModal');

    // When the user clicks anywhere outside of the modal, close it
    window.onclick = function(event) {
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }

    // Function to navigate to the user list
    function loadCurrentUser(event) {
        console.log(event);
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

    function afterSubmitForm(event) {
        event.preventDefault();
        showToast("User saved successfully!");
        setTimeout(() => {
            document.querySelector('.menu-users').click();
        }, 1000); // Wait for toast to be visible before navigating
    }

    // Add handler for password reset response
    document.body.addEventListener('htmx:afterOnLoad', function(evt) {
        if (evt.detail.pathInfo && evt.detail.pathInfo.requestPath &&
            evt.detail.pathInfo.requestPath.includes('send_password_reset')) {

            const response = evt.detail.xhr.response;
            let message = 'Password reset link has been sent to the user.';
            let type = 'success';

            // Check if there was an error
            try {
                const data = JSON.parse(response);
                if (data.success === false) {
                    message = data.data.message || 'Failed to send reset link.';
                    type = 'error';
                } else if (data.data && data.data.message) {
                    message = data.data.message;
                }
            } catch (e) {
                console.error('Error parsing response:', e);
            }

            showToast(message, type);
        }
    });
    // auto generate toshibha email to apply employee
jQuery(document).ready(function($) {
  $('#email').on('input', function() {
    const email = $(this).val();
    const isToshiba = email.endsWith('@toshiba.com');
    
    const $role = $('#role');
    $role.empty(); // Remove all options

    if (isToshiba) {
      // Only show Employee
      $role.append('<option value="employee">Employee</option>');
      $role.append('<option value="account_manager">Account Manager</option>');
    } else {
      // Show all roles
      $role.append('<option value="employee">Employee</option>');
      $role.append('<option value="customer">Customer</option>');
      $role.append('<option value="administrator">Admin</option>');
        $role.append('<option value="account_manager">Account Manager</option>');

    }
  });
});


document.addEventListener('DOMContentLoaded', function() {
        jQuery('.select2').select2();
    });

    // jQuery(".taes_select2").select2();
    /*modal popup display*/
</script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<style>

    
    .taes-user-wrap {
        display: flex;
        gap: 20px;
    }

    #adduserform {
        min-width: 50%;
        max-width: 600px;
        margin: 0 auto;
    }

    .taes-units-list {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .taes-units-list table th,
    .taes-units-list table td {
        text-align: left;
    }

    .taes-units-list table th {
        background-color: #f0f0f0;
    }

    .taes-units-list table td {
        background-color: #fff;
    }

    .taes-units-list table td a {
        text-decoration: none;
        color: #000;
    }

    .taes-units-list table td a:hover {
        text-decoration: none;
        color: #000;
    }

    .taes-units-list table td a.button {
        text-decoration: none;
        color: #fff;
    }

    .taes-units-list table td a.button:hover {
        text-decoration: none;
        color: #fff;
    }

    .taes-units-list table td a.button:hover {
        text-decoration: none;
        color: #fff;
    }

    .taes-units-list table td a.button:hover {
        text-decoration: none;
        color: #fff;
    }

    .password-reset-section input[type="password"] {
        background-color: #f0f0f0;
        width: 60%;
        margin-right: 10px;
    }

    .send-reset-link {
        vertical-align: middle;
    }

    .htmx-indicator {
        display: none;
        margin-left: 10px;
        color: #0073aa;
    }

    .htmx-request .htmx-indicator {
        display: inline;
    }

    .description {
        color: #666;
        font-style: italic;
        font-size: 0.9em;
        margin-top: 0;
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

    /*modal*/
    .modal {
        display: none;
        position: fixed;
        z-index: 1;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0, 0, 0, 0.4);
    }

    .modal-content {
        background-color: #fefefe;
        margin: 15% auto;
        padding: 20px;
        border: 1px solid #888;
    }

    .close {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
    }

    .close:hover,
    .close:focus {
        color: black;
        text-decoration: none;
        cursor: pointer;
    }
    button.open-modal {
    width: 200px;
    float: left;
    text-align: center;
    margin: 0 auto;
    /* margin-top: -30px; */
    margin-right: 30px;
}
div#assigned-units-table_wrapper {
    clear: both;
}
.unit_list_user {
    font-weight: 600;
    font-size: 16px;
}
.modal-body {
    max-height: 82vh;
    overflow-y: auto;
    margin-top: 0px;
}
button#update_units {
    float: right;
    margin-right: 5em;
    padding: 12px;
    width: 200px;
    position: sticky;
}
.sticky-button {
        bottom: 20px;
    right: 20px;
    border: none;
    z-index: 1000;
    transition: background-color 0.3s;
      /* position: fixed;
      bottom: 20px;
      right: 20px;
      color: white;
      border: none;
      padding: 15px 25px;
      border-radius: 50px;
      cursor: pointer;
      z-index: 1000;
      font-size: 16px;
      transition: background-color 0.3s; */
}
.iti--separate-dial-code .iti__selected-flag {
    background-color: transparent!important;
}
button.button.send-reset-link {
    margin-top: 20px;
    padding: 5px;
}

taes-toast.error {
        border-left-color: #f44336;
        display: block !important;
        background-color: #ffebee;
    }
    
    .taes-toast.error .toast-message {
        color: #c62828;
        font-weight: 500;
    }
    
    .taes-toast.success {
        border-left-color: #4CAF50;
        background-color: #e8f5e8;
    }
    
    .taes-toast.success .toast-message {
        color: #2e7d32;
        font-weight: 500;
    }
    
    .taes-toast.warning {
        border-left-color: #ff9800;
        background-color: #fff3e0;
    }
    
    .taes-toast.warning .toast-message {
        color: #f57c00;
        font-weight: 500;
    }
    div#assigned-units-table_length {
    display: none;
}

/* span.dt-column-order
 {
    display: none;
} */
.modal-content {
    margin: 3% auto;
}
table.dataTable thead .sorting_asc:after {
    content: "↑" !important;
    color: #007cba !important;
    display:block!important;
}
table.dataTable thead .sorting_desc:after {
    content: "↓" !important;
    color: #007cba !important;
    display:block!important;
}
#adduserform input[type="checkbox"]
 {
    min-width: 0 !important;
     min-height: 15px !important;
}
#supportTicketForm input, #adduserform input {
    min-width: 0; 
     border-radius: 0;
}
.iti__flag-container {
    display: none;
}
.iti--allow-dropdown input, .iti--allow-dropdown input[type=tel], .iti--allow-dropdown input[type=text], .iti--separate-dial-code input, .iti--separate-dial-code input[type=tel], .iti--separate-dial-code input[type=text]
 {
    padding-right: 6px;
  padding-left: 6px;
    margin-left: 0;
}
input#searchInput {
    padding: 8px;
    margin-top: 16px;
}
.dt-length {
    display: none;
}


table.dataTable thead .sorting_asc:after {
    content: "0" !important;
    color: #007cba !important;
    display: block !important;
    display:none!important;
}

table.dataTable thead .sorting:after {
    content: "0" !important;
    color: #999 !important;
    display:none!important;
}
button.delete-unit {
    border-radius: 10px;
    border: 1px solid #2271b1;
    padding: 8px 20px;
    background-color: #e1e1e1;
    font-size: 14px;
        cursor: pointer;
}
button.delete-unit:hover {
        background-color: #2271b1;
    color: #fff;
}
a.button.button-secondary {
    border-radius: 10px;
    border: 1px solid #2271b1;
    padding: 4px 26px;
    background-color: #e1e1e1;
    font-size: 14px;
}
/*new style code arre written on june 23*/



/*endnew style code are */
</style>
<link rel="stylesheet" href=
"https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" />
      <script type="text/javascript" 
     src="https://code.jquery.com/jquery-3.5.1.js">
     </script>
 <script type="text/javascript" src=
"https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js', ['jquery'], null, true)">
     </script>
<script>





jQuery(document).ready(function ($) {
    function initAssignedUnitsTable() {
        const $table = $('#assigned-units-table');
        
        // Check if table exists and is visible
        if (!$table.length) {
            console.log('Table #assigned-units-table not found');
            return;
        }

        // Check if DataTables is loaded
        if (!$.fn.DataTable) {
            console.warn('DataTables not loaded yet');
            return;
        }

        // Wait for table to be visible and DOM to settle
        if ($table.is(':hidden') || $table.width() === 0) {
            console.log('Table is hidden, retrying...');
            setTimeout(initAssignedUnitsTable, 200);
            return;
        }

        try {
            // Destroy if already initialized
            if ($.fn.DataTable.isDataTable($table)) {
                $table.DataTable().destroy();
                $table.empty(); // Clear any DataTable generated content
                
                // Reload the original table content
                location.reload(); // This will refresh the page to get clean HTML
                return;
            }

            // Initialize fresh
            const dataTable = $table.DataTable({
                paging: true,
                ordering: true,
                responsive: true,
                destroy: true, // Allow reinitialization
                language: {
                    search: "Search units:",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries",
                    infoEmpty: "Showing 0 to 0 of 0 entries",
                    infoFiltered: "(filtered from _MAX_ total entries)"
                },
                drawCallback: function() {
                    // Ensure table is visible after draw
                    $table.show();
                }
            });
            
            console.log('DataTable initialized successfully');
            
            // Force table to be visible
            $table.show();
            
        } catch (error) {
            console.error('Error initializing DataTable:', error);
        }
    }

    // Better approach - avoid page reload by preserving original HTML
    let originalTableHTML = null;
    
    function saveOriginalTable() {
        const $table = $('#assigned-units-table');
        if ($table.length && !originalTableHTML) {
            originalTableHTML = $table[0].outerHTML;
        }
    }
    
    function restoreOriginalTable() {
        if (originalTableHTML) {
            const $table = $('#assigned-units-table');
            if ($.fn.DataTable.isDataTable($table)) {
                $table.DataTable().destroy();
            }
            $table.replaceWith(originalTableHTML);
        }
    }
    
    function safeInitTable() {
        restoreOriginalTable();
        setTimeout(initAssignedUnitsTable, 100);
    }

    // Wait for DataTables to load
    function waitForDataTables(callback, maxAttempts = 50) {
        if ($.fn.DataTable) {
            callback();
        } else if (maxAttempts > 0) {
            setTimeout(() => waitForDataTables(callback, maxAttempts - 1), 100);
        } else {
            console.error('DataTables failed to load');
        }
    }

    // Save original table HTML on page load
    saveOriginalTable();

    // Init once on page load
    waitForDataTables(initAssignedUnitsTable);

    // Re-init when clicking Users menu
    $(document).on('click', 'a.menu-item.menu-users.active', function () {
        setTimeout(() => waitForDataTables(safeInitTable), 300);
    });

    // Re-init after HTMX updates the DOM
    document.body.addEventListener('htmx:afterSwap', function () {
        if ($('#assigned-units-table').length) {
            saveOriginalTable(); // Save new HTML
            setTimeout(() => waitForDataTables(initAssignedUnitsTable), 100);
        }
    });

    // Handle modal close - this is the key fix
    $(document).on('click', '[data-dismiss="modal"], .modal-close, .close, span.close', function () {
        console.log('Modal closing, reinitializing table...');
        setTimeout(() => {
            // Make sure modal is fully closed before reinitializing
            const $modal = $('#myModal');
            if ($modal.length) {
                $modal.hide();
            }
            waitForDataTables(safeInitTable);
        }, 500); // Increased timeout to ensure modal is fully closed
    });

    // Handle modal open
    $(document).on('click', '.open-modal', function () {
        console.log('Modal opening...');
        // Don't reinitialize here, just let it open
    });

    // Additional handler for when modal background is clicked
    $(document).on('click', '.modal', function (e) {
        if (e.target === this) {
            $(this).hide();
            setTimeout(() => waitForDataTables(safeInitTable), 500);
        }
    });

    // Handle window resize to fix responsive issues
    $(window).on('resize', function () {
        const $table = $('#assigned-units-table');
        if ($.fn.DataTable.isDataTable($table)) {
            $table.DataTable().columns.adjust().responsive.recalc();
        }
    });
});







jQuery(document).ready(function() {
    jQuery('#searchInput').on('keyup', function() {
        var searchTerm = jQuery(this).val().toLowerCase(); // Get search term and convert to lowercase
        // alert(searchTerm);
       jQuery('#units_managed li').each(function() {
            var listItemText = jQuery(this).text().toLowerCase(); // Get list item text and convert to lowercase
            // alert(listItemText);
            if (listItemText.includes(searchTerm)) {
                jQuery(this).show(); // Show if it matches
            } else {
                jQuery(this).hide(); // Hide if it doesn't match
            }
        });
    });
});
//  when clciking on all users and pending user menu to load datatatable correctly 
jQuery(document).ready(function() {
       jQuery('a.menu-item.menu-users.active').click(function() {
            location.reload(); 
           
        });
      
    });


jQuery(document).ready(function($) {
    function restrictUserRoleBasedOnEmail() {
        const email = $('#email').val().trim().toLowerCase();
        const $roleSelect = $('#role');
        // const currentRole = $roleSelect.data('current-role');
alert(roleSelect);
        $roleSelect.find('option').hide(); // Hide all roles first

        if (email.endsWith('@toshiba.com')) {
            // Toshiba users → employee + account_manager
            $roleSelect.find('option[value="employee"]').show();
            $roleSelect.find('option[value="account_manager"]').show();
            $roleSelect.val('employee'); // default select employee
        } 
      
        else {
    // Other domains → customer + account_manager
    $roleSelect.find('option[value="customer"]').show();
    $roleSelect.find('option[value="account_manager"]').show();

    if (currentRole === 'account_manager') {
        $roleSelect.val('account_manager'); // ✅ select account manager
    } else if (currentRole === 'customer') {
        $roleSelect.val('customer'); // ✅ select customer
    } else {
        $roleSelect.val('customer'); // ✅ default to customer
    }
}
    }

    // Initial check
    restrictUserRoleBasedOnEmail();

    // Live update when typing email
    $('#email').on('input', function () {
        restrictUserRoleBasedOnEmail();
    });
});




jQuery(document).ready(function($) {
    $(document).on('click', '.delete-unit', function(e) {
        e.preventDefault();

        if (!confirm("Are you sure you want to delete this user?")) return;

        var button = $(this);
        var userId = button.data('user');
        var unitId = button.data('unit');

        $.post(ajaxurl, {
            action: 'delete_assigned_unit',
            user_id: userId,
            unit_id: unitId
        }, function(response) {
            if (response.success) {
                $("#unit-row-" + unitId).remove(); // remove row
                showToast(response.data.message || "User deleted successfully!", "success", 3000);
            } else {
                showToast(response.data.message || "Failed to delete user.", "error", 5000);
            }
        });
    });
});

    </script>
<style>

#assigned-units-table {
    display: table !important;
}
</style>



