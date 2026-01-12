<?php
// Extract user data from the passed array

$entry = GFAPI::get_entry($signup_meta['entry_id']);

$user_email = isset($signup_meta['email']) ? $signup_meta['email'] : '';
// echo '<pre>';
// print_r($signup_meta);
// echo '</pre>';
// echo 'usermai';
// print_r($signup_meta['email']);
$is_toshiba_email = strpos($user_email, '@toshiba.com') !== false;
$assigned_units = get_user_meta($signup_meta['entry_id'], 'assigned_units', false);


if (!$user || !$signup_meta || is_wp_error($entry)) {
    wp_die('Invalid user data');
}

// Get available units
$units = get_posts([
    'post_type' => 'taes_units',
    'posts_per_page' => -1,
    'orderby' => 'title',
    'order' => 'ASC'
]);

wp_enqueue_style('taes-admin-style', plugins_url('admin/assets/css/admin-style.css', TAES_PORTAL_DIR));
?>

<div class="wrap">
    <div class="list-header">
        <h2>Pending User Details</h2>
        <a href="javascript:void(0)" onclick="document.querySelector('.menu-pending_user').click()" class="button">Back to Pending Users</a>
    </div>

    <div class="content-box">
        <form 
        id="pending-user-form" 
        class="wp-admin-form" 
        method="post"
        hx-post="<?php echo Utils::htmx_ajax_url(['action' => 'process_pending_user']); ?>"
        hx-swap="none"
        hx-indicator="#submit-spinner"
        hx-on::after-request="handleFormResponse(event);"        
        >
            <div id="submit-spinner" class="htmx-indicator">
                <span class="spinner is-active"></span>

            </div>
            <input type="hidden" name="entry_id" value="<?php echo esc_attr($entry['id']); ?>">
            <input type="hidden" name="activation_key" value="<?php echo esc_attr($user['activation_key']); ?>">
            
            <div class="form-grid">
                <!-- Personal Information -->
                <div class="form-column">
                    <h3>Personal Information</h3>
                    
                    <div class="form-field">
                        <label>First Name</label>
                        <input type="text" readonly value="<?php echo esc_attr(rgar($entry, '23.3')); ?>">
                    </div>

                    <div class="form-field">
                        <label>Last Name</label>
                        <input type="text" readonly value="<?php echo esc_attr(rgar($entry, '23.6')); ?>">
                    </div>

                    <div class="form-field">
                        <label>Email</label>
                        <input type="email" id="email" readonly value="<?php echo esc_attr(rgar($entry, '6')); ?>">
                    </div>

                    <div class="form-field">
                        <label>Phone</label>
                        <input type="tel" readonly value="<?php echo esc_attr(rgar($entry, '12')); ?>">
                    </div>

                    <div class="form-field">
                        <label>Company</label>
                        <input type="text" readonly value="<?php echo esc_attr(rgar($entry, '18')); ?>">
                    </div>

                    <div class="form-field">
                        <label>Job Title</label>
                        <input type="text" readonly value="<?php echo esc_attr(rgar($entry, '19')); ?>">
                    </div>
                </div>

                <!-- Address Information -->
                <div class="form-column">
                    <h3>Address Information</h3>
                    
                    <div class="form-field">
                        <label>Address 1</label>
                        <input type="text" readonly value="<?php echo esc_attr(rgar($entry, '22.1')); ?>">
                    </div>
                    <div class="form-field">
                        <label>Address 2</label>
                        <input type="text" readonly value="<?php echo esc_attr(rgar($entry, '22.2')); ?>">
                    </div>

                    <div class="form-field">
                        <label>City</label>
                        <input type="text" readonly value="<?php echo esc_attr(rgar($entry, '22.3')); ?>">
                    </div>

                    <div class="form-field">
                        <label>State</label>
                        <input type="text" readonly value="<?php echo esc_attr(rgar($entry, '22.4')); ?>">
                    </div>

                    <div class="form-field">
                        <label>ZIP Code</label>
                        <input type="text" readonly value="<?php echo esc_attr(rgar($entry, '22.5')); ?>">
                    </div>

                    <div class="form-field">
                        <label>Country</label>
                        <input type="text" readonly value="<?php echo esc_attr(rgar($entry, '22.6')); ?>">
                    </div>
                </div>
            </div>

            <!-- Additional Information -->
            <div class="form-section">
                <h3>Additional Information</h3>
                
                <div class="form-grid">
                    <div class="form-column">
                        <div class="form-field">
                            <label>Reason for requesting this account</label>
                            <textarea readonly rows="3"><?php echo esc_attr(rgar($entry, '20')); ?></textarea>
                        </div>

                        <div class="form-field">
                            <label>Describe which units you need access to?</label>
                            <textarea readonly rows="3"><?php echo esc_textarea(rgar($entry, '21')); ?></textarea>
                        </div>
                    </div>

                    <div class="form-column">
                        <div class="form-field">
                            <label for="user_role">User Role</label>
                            <select name="user_role" id="user_role" class="regular-text" required>
                                <option value="customer" <?php echo (strpos(strtolower(rgar($entry, '6')), '@toshiba.com') === false) ? 'selected' : ''; ?>>Customer</option>
                                <option value="employee" <?php echo (strpos(strtolower(rgar($entry, '6')), '@toshiba.com') !== false) ? 'selected' : ''; ?>>Employee</option>
                            </select>
                        </div>

                        <div class="form-field">
                            <label for="assigned_units">Assigned Units</label>
                            <select name="assigned_units[]" id="assigned_units" class="regular-text" multiple>
                                <?php foreach ($units as $unit): 
                                    
                                    
            // Check if this unit should be selected
            $is_selected = false;
            
            if ($is_toshiba_email) {
                // For Toshiba emails, select all units
                $is_selected = true;
            } else {
                // For non-Toshiba emails, check if unit is already assigned
                $is_selected = in_array($unit->ID, $assigned_units);
            }
            ?>
                                    
                                 
                                    <!-- <option value="<?php echo esc_attr($unit->ID); ?>"> -->
                                    <option value="<?php echo esc_attr($unit->ID); ?>" <?php echo $is_selected ? 'selected' : ''; ?>>

                                        <?php echo esc_html($unit->post_title); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <!-- <p class="description">Hold Ctrl/Cmd to select multiple units</p> -->
                              <p class="description">
        <?php if ($is_toshiba_email): ?>
            All units are automatically selected for Toshiba email addresses. Hold Ctrl/Cmd to deselect units if needed.
        <?php else: ?>
            Hold Ctrl/Cmd to select multiple units
        <?php endif; ?>
    </p>
    
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" name="form_action" value="approve" class="button button-primary" 
>
                    <span class="dashicons dashicons-yes"></span>
                    Approve User
                </button>
                <button type="submit" name="form_action" value="delete" class="button button-delete" onclick="return confirm('Are you sure you want to delete this registration? This action cannot be undone.');">
                    <span class="dashicons dashicons-trash"></span>
                    Delete Registration
                </button>
            </div>
        </form>
    </div>
</div>
                <div id="taes-toaster-container"></div>

<script>


//  function afterSubmitForm(event) {
//         event.preventDefault();
//         showToast("User Approved successfully!");
//         setTimeout(() => {
//             document.querySelector('.menu-users').click();
//         }, 1000); // Wait for toast to be visible before navigating
//     }



      function handleFormResponse(event) {
        const xhr = event.detail.xhr;
        const response = xhr.response;
        
        try {
            const data = JSON.parse(response);
            
            if (data.success === false) {
                // Handle error response
                const errorMessage = data.data?.message || 'An error occurred while saving the user.';
                showToast(errorMessage, 'error', 5000);
            } else if (data.success === true) {
                // Handle success response
                const successMessage = data.data?.message || 'User Approved successfully!';
                showToast(successMessage, 'success', 3000);
                
                // Navigate to user list after short delay
                setTimeout(() => {
                    if (document.querySelector('.menu-users')) {
                        document.querySelector('.menu-users').click();
                    }
                }, 1500);
            }
        } catch (e) {
            // Handle non-JSON responses or parsing errors
            console.error('Error parsing response:', e);
            showToast('An unexpected error occurred.', 'error', 5000);
        }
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
    function afterUserProcess(event){
        const response = event.detail.xhr.responseText;
        const parsedResponse = JSON.parse(response);
        
        if (parsedResponse.success) {
            // Redirect to the pending users page
            window.location.href = '<?php echo esc_url(admin_url('admin.php?page=taes_pending_users')); ?>';
        } else {
            // Handle error (e.g., show a message)
            alert(parsedResponse.message || 'An error occurred. Please try again.');
        }
    }


document.addEventListener('DOMContentLoaded', function() {
    var userEmail = '<?php echo esc_js($user_email); ?>';
    var assignedUnitsSelect = document.getElementById('assigned_units');
    
    // If it's a Toshiba email, select all options
    if (userEmail.includes('@toshiba.com')) {
        for (var i = 0; i < assignedUnitsSelect.options.length; i++) {
            assignedUnitsSelect.options[i].selected = true;
        }
    }
});

</script>
<style>
.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
    margin-bottom: 20px;
}

.form-section {
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #dcdcde;
}

.form-section h3,
.form-column h3 {
    margin-top: 0;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 1px solid #dcdcde;
}

.form-field {
    margin-bottom: 20px;
}

.form-field label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
}

.form-field input[readonly],
.form-field textarea[readonly] {
    background: #f0f0f1;
}

.form-field input,
.form-field textarea {
    width: 100%;
    padding: 8px;
    border: 1px solid #8c8f94;
    border-radius: 4px;
}

.form-actions {
    padding-top: 20px;
    border-top: 1px solid #dcdcde;
    display: flex;
    gap: 10px;
}

.button-delete {
    color: #d63638;
    border-color: #d63638;
}

.button-delete:hover {
    color: #fff;
    background: #d63638;
    border-color: #d63638;
}

.button .dashicons {
    width: 16px;
    height: 16px;
    font-size: 16px;
    margin-right: 4px;
}

@media screen and (max-width: 782px) {
    .form-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }
}
/* Toaster notification styles */
    #taes-toaster-container {
        position: fixed;
        top: 200px;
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

</style>
   
<script>
jQuery(document).ready(function($) {
    // Initialize select2 for units
    $('#assigned_units').select2({
        placeholder: 'Select units to assign',
        width: '100%'
    });

    
});

// jQuery(document).ready(function($) {
//     function restrictUserRoleBasedOnEmail() {
//         const email = $('#email').val().trim().toLowerCase();
//         const $roleSelect = $('#user_role');

//         if (email.endsWith('@toshiba.com')) {
//             // Show only employee
//             $roleSelect.find('option').each(function () {
//                 if ($(this).val() === 'employee') {
                    
//                     $(this).show().prop('selected', true);
//                 } else {
//                     $(this).hide();
//                 }
//             });
//         } else {
//             // Show only customer
//             $roleSelect.find('option').each(function () {
//                 if ($(this).val() === 'customer') {
//                     $(this).show().prop('selected', true);
//                 } else {
//                     $(this).hide();
//                 }
//             });
//         }
//     }

//     // Initial check
//     restrictUserRoleBasedOnEmail();

//     // Live update
//     $('#email').on('input', function () {
//         restrictUserRoleBasedOnEmail();
//     });
// });


// Auto-load pending user details from URL parameters
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    
    // Check if we should auto-load pending user details
    if (urlParams.get('view') === 'pending_user_details' && urlParams.get('key') === 'pending_user_details') {
        // Build the AJAX URL
        const ajaxUrl = new URL(window.location.origin + '/wp-admin/admin-ajax.php');
        
        // Copy all parameters from current URL to AJAX URL
        urlParams.forEach((value, key) => {
            if (key !== 'page' && key !== 'view') { // Skip page and view params
                ajaxUrl.searchParams.set(key, value);
            }
        });
        
        // Wait a moment for page to fully load
        setTimeout(function() {
            const target = document.querySelector('.taes-content-main');
            if (target && typeof htmx !== 'undefined') {
                // Use HTMX to load the content
                htmx.ajax('GET', ajaxUrl.toString(), {
                    target: '.taes-content-main',
                    swap: 'innerHTML'
                });
            }
        }, 100);
    }
});



</script>
