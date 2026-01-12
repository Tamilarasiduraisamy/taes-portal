 <?php
    include_once dirname(__FILE__) . '/profile-box.php';
    // $user_name = $user->display_name ?? 'N/A';
    $user_password = $user->user_pass ?? '**********';
    $email_address = $user->user_email ?? 'N/A';
    // Profile
    $user_name = get_field('username', 'user_' . $user_id);
    $company_name = get_field('company', 'user_' . $user_id);
    $job_title = get_field('job_title', 'user_' . $user_id);
    $phone_number = get_field('phone_number', 'user_' . $user_id);
    $address = get_field('address', 'user_' . $user_id);
    $city = get_field('city', 'user_' . $user_id);
    $state = get_field('state', 'user_' . $user_id);
    $country = get_field('country', 'user_' . $user_id);
    $postal = get_field('postal', 'user_' . $user_id);
    $notifications = get_field('notifications', 'user_' . $user_id);
    $registered_date = TAES_Utils::get_date_format($user->user_registered);
    $username_postmeta = get_field('username', 'user_' . $user_id);
//    $first_name = get_field('first_name', 'user_' . $user_id);
//     $last_name = get_field('last_name', 'user_' . $user_id);
// print_r($user_id);
    $first_name = get_user_meta($user_id, 'first_name', true);
$last_name  = get_user_meta($user_id, 'last_name', true);
    $full_name = $first_name . ' ' . $last_name;
    $units = '';
    foreach ($unit_ids as $unit_id) {
        $unit_name = get_field('unit_region', $unit_id);
        if ($unit_ids[0] == $unit_id) {
            $units = $unit_name;
        } elseif (end($unit_ids) == $unit_id) {
            $units .= " and $unit_name";
        } else {
            $units .= ", $unit_name ";
        }
    }
 
function notifications_items($notifications) {
    $items = [
        'tb'   => 'Technical Bulletins (Required)',
        'ord'  => 'Outage Report Documents',
        'ommd' => 'O&M Manual Documents',
        'gp'   => 'Group Presentations',
        'up'   => 'Unit Parts',
    ];

    // Extract selected values
    $selected_keys = [];

    if (empty($notifications)) {
        // ✅ New user → check all by default
        $selected_keys = array_keys($items);
    } elseif (is_array($notifications)) {
        // ✅ Existing user → extract saved selections
        foreach ($notifications as $noti) {
            if (!empty($noti['value'])) {
                $selected_keys[] = $noti['value'];
            }
        }
    }

    $html  = '<form hx-post="' . TAES_Utils::ajax_url(['action' => 'update_notifications']) . '" hx-swap="none">';

    foreach ($items as $key => $label) {
        if ($key === 'tb') {
            // ✅ TB always checked & readonly
            $is_checked = 'checked';
            $disabled   = 'disabled';
        } else {
            $is_checked = in_array($key, $selected_keys) ? 'checked' : '';
            $disabled   = '';
        }

        $html .= "<div><label>
                    <input type='checkbox' name='notifications[]' value='{$key}' {$is_checked} {$disabled}>
                    {$label}
                  </label></div>";
    }

    $html .= "<button style='display: none;' class='notification-submit' type='submit'></button>";
    $html .= '</form>';

    return $html;
}


    ?>


 <div class="title-wrap units">
     <h1 class="dashboard-title">My Profile</h1>
     <div class="breadcrumb">
         <a href="/dashboard">Customer Portal</a> > My Profile
     </div>
 </div>
 <div class="profile-wrap">

     <div class="profile-wrap-col">
			<div class="profile-box profile">
			 <?php echo profileTabHeader('admin-users', 'My Profile', 'profile'); ?>
			 <div class="profile-body">
				 <div class="profile-content"> 
					 <!-- <h3 class="display_name meta"><?php //echo $user_name; ?></h3> -->
                      <?php //print_r(get_field('username', 'user_' . $user_id));?>
                     <h3 class="display_name meta"><?php echo $full_name; ?></h3>
					 <span class="job_title meta"><?php echo "{$job_title} at {$company_name}"; ?></span><br>
					 <!-- <span class="units meta">Units: <?php echo $units; ?></span><br> -->
					 <span class="profile-join-date meta">Joined <?php echo $registered_date; ?></span><br>
					 <span></span>
				 </div>
				 <div style="display: none;" class="profile-form profile">
					 <span class="profile-join-date meta">Joined <?php echo $registered_date; ?></span>
					 <form
						 data-slug="profile"
						 hx-post="<?php echo TAES_Utils::ajax_url(['action' => 'profile_update', 'slug' => 'profile']); ?>"
						 hx-trigger="submit"
						 hx-swap="none"
						 hx-on::after-request="handleResponse(event)"
						 class="form-control profile">
						 <span class="col-5">First Name: <input type="text" data-value="<?php echo $first_name; ?>" name="display_name" value="<?php echo $first_name; ?>" /></span>
                          <span class="col-5">Last Name: <input type="text" data-value="<?php echo $last_name; ?>" name="last_name" value="<?php echo $last_name; ?>" /></span>
						 <span class="col-7">Company: <input type="text" data-value="<?php echo $company_name; ?>" name="company" value="<?php echo $company_name; ?>" /></span>
						 <span class="col-5">Job Title: <input type="text" data-value="<?php echo $job_title; ?>" name="job_title" value="<?php echo $job_title; ?>" /></span>
						 <button style="display: none;" class="submit-button" type="submit"></button>
					 </form>
					 <!-- <span class="units meta">Units: <?php echo $units; ?></span> -->
				 </div>
			 </div>
		 </div>

		 <div class="profile-box contact">
			 <?php echo profileTabHeader('email', 'Phone and Email', 'contact'); ?>
			 <div class="profile-body">
				 <div class="profile-content">
					 <h3 class="phone_number meta"><?php echo $phone_number; ?></h3>
					 <h3 class="email_address meta"><?php echo $email_address; ?></h3>
					 <span class="info-text">* Email will need to be verified every 30 days. *</span>
				 </div>
				 <div style="display: none;" class="profile-form email">
					 <form
						 data-slug="contact"
						 hx-post="<?php echo TAES_Utils::ajax_url(['action' => 'profile_update', 'slug' => 'contact']); ?>"
						 hx-trigger="submit"
						 hx-swap="none"
						 hx-on::after-request="handleResponse(event)"
						 class="form-control email">
						 <!-- <span><label>Email Address:</label><input type="text" data-value="<?php echo $email_address; ?>" readonly name="user_email" value="<?php echo $email_address; ?>" /></span> -->
						 <span><label>Email Address:</label><input type="text" data-value="<?php echo $email_address; ?>"  name="user_email" value="<?php echo $email_address; ?>" /></span>
						 <input type="hidden" name="current_user_email" value="<?php echo $email_address; ?>">
						 <span><label>Phone Number:</label><input type="text" data-value="<?php echo $phone_number; ?>" name="phone_number" value="<?php echo $phone_number; ?>" /></span>
						 <button style="display: none;" class="submit-button" type="submit"></button>
					 </form>
				 </div>
			 </div>
		 </div>
	 </div>

	 <div class="profile-wrap-col">
		 <div class="profilewrap-col-inner">
				 <div class="profile-box address">
					 <?php echo profileTabHeader('location', 'Address', 'address'); ?>
					 <div class="profile-body">
						 <div class="profile-content">
							 <h3 class="address-meta"><?php echo $country; ?></h3>
							 <span class="meta address"><?php echo $address; ?></span> <br />
							 <span class="meta city"><?php echo $city; ?></span>,
							 <span class="meta state"><?php echo $state; ?></span>
							 <span class="meta postal"><?php echo $postal; ?></span>
						 </div>
						 <div style="display: none;" class="profile-form address">
							 <form
								 data-slug="address"
								 hx-post="<?php echo TAES_Utils::ajax_url(['action' => 'profile_update', 'slug' => 'address']); ?>"
								 hx-trigger="submit"
								 hx-swap="none"
								 hx-on::after-request="handleResponse(event)"
								 class="form-control address">
								 <span class="col-12"><label>Address:</label><input type="text" data-value="<?php echo $address; ?>" name="address" value="<?php echo $address; ?>" /></span>
								 <span class="col-5"><label>City:</label><input type="text" data-value="<?php echo $city; ?>" name="city" value="<?php echo $city; ?>" /></span>
								 <span class="col-4">State: <input type="text" data-value="<?php echo $state; ?>" name="state" value="<?php echo $state; ?>" /></span>
								 <span class="col-5"><label>Country:</label><input type="text" data-value="<?php echo $country; ?>" name="country" value="<?php echo $country; ?>" /></span>
								 <span class="col-4">Postal: <input type="text" data-value="<?php echo $postal; ?>" name="postal" value="<?php echo $postal; ?>" /></span>
								 <button style="display: none;" class="submit-button" type="submit"></button>
							 </form>
						 </div>
					 </div>
				 </div>

				 <div class="profile-box security">
				 <?php echo profileTabHeader('shield', 'Security', 'security'); ?>
				 <div class="profile-body">
					 <div class="profile-content">
						 <h3 class="password meta"><?php echo __('Password Reset'); ?></h3>
						 <span class="password-label">Current Password</span>
						 <span class="meta reset_password">
							 <span class="old-password">*******
                                    <span toggle="#password-field" class="fa fa-fw fa-eye field-icon toggle-password"></span>


                             </span>
                                <span toggle="#password-field" class="fa fa-fw fa-eye field-icon toggle-password front_reset"></span>

							 <!-- <button
								 hx-post="<?php echo TAES_Utils::ajax_url(['action' => 'send_reset_password_email']); ?>"
								 hx-trigger="click"
								 hx-on::after-request="handleResponse(event)"
								 hx-swap="none">
								 Reset Password
							 </button> -->
						 </span>
					 </div>
					 <div style="display: none;" class="profile-form password">
						  <h3 class="password meta">Password Reset</h3>
						  <span class="info-text password">Please use the Enter New Password box if you would like to change your profile password.</span>
						 <form
							 data-slug="security"
							 hx-post="<?php echo TAES_Utils::ajax_url(['action' => 'profile_update', 'slug' => 'security']); ?>"
							 hx-trigger="submit"
							 hx-swap="none"
							 hx-on::after-request="handleResponse(event)"
							 class="form-control password">
							 <span class="pass-col-12"><label>Current Password</label><input type="password" name="current_password" required value="" placeholder="*******" /></span>
							 <span class="pass-col"><label>Enter New Password</label> 
								 <div class="new-password"><input type="password" name="password" required value="" placeholder="****" />
                                  <span toggle="#password-field" class="fa fa-fw fa-eye field-icon toggle-password"></span>

                                </div>
								 <div class="new-password"><input type="password" name="repeat_password" required value="" placeholder="****" />
                                    <span toggle="#password-field" class="fa fa-fw fa-eye field-icon toggle-password"></span>

                                </div></span>
							 <!-- <button style="display: none;" class="submit-button" type="submit"></button> -->
							 <button class="submit-button" type="submit"> Reset Password</button>
						 </form>
					 </div>
				 </div>
			 </div>
		</div>

		<div class="profile-box notifications">
			 <?php echo profileTabHeader('bell', 'Notifications', 'notifications'); ?>
			 <div class="profile-body">
				 <div class="profile-content">
					 <h4 class="noti-head"><?php echo __('Select the notifications you would like to receive.', 'savior-pro'); ?></h4>
					 <span class="info-text noti">This will send via email and show up in notifications tab.</span>
					 <div class="notifications-wrap">
						 <?php echo notifications_items($notifications);  ?>
					 </div>

				 </div>
			 </div>
		 </div>
	</div>
 </div>

 <script defer>
     function handleResponse(event) {
         // Parse the JSON response
         let response = event.detail.xhr.response;
         try {
             let jsonData = JSON.parse(response);
             let message = jsonData['message'];
             let type = jsonData['success'] ? 'success' : 'error';
             console.log(jsonData);
             showToast(message, type, 3000);
             // if reset password the reload the page
             if (jsonData['slug'] === 'security' && jsonData['type'] === 'reload') {
                 window.location.reload();
             }
             updateDomData(jsonData);

         } catch (error) {
             console.error('Error parsing JSON:', error);
         }
     }

jQuery(".toggle-password").click(function() {
    jQuery(this).toggleClass("fa-eye fa-eye-slash");
    input = jQuery(this).parent().find("input");
    if (input.attr("type") == "password") {
        input.attr("type", "text");
    } else {
        input.attr("type", "password");
    }
});

     function updateDomData(jsonData) {
         let slug = jsonData['slug'];

         Object.entries(jsonData['data']).forEach(([key, value]) => {
             let elements = document.querySelectorAll(`.profile-box.${slug} .meta.${key}`);
             elements.forEach(element => {
                 element.innerHTML = value;
             });
         });
         // Hide the Form Element and Display Contents
         let contentBox = document.querySelector(`.profile-box.${slug} .profile-content`);
         let formBox = document.querySelector(`.profile-box.${slug} .profile-form`);

         let saveAction = document.querySelector(`.profile-box.${slug} .action-icons`);
         let editAction = document.querySelector(`.profile-box.${slug} .edit-icon`);

         contentBox.style.display = 'block';
         editAction.style.display = 'block';

         saveAction.style.display = 'none';
         formBox.style.display = 'none';


     }

     function showToast(message, type = 'success', timeout = 3000) {
         var toast = document.getElementById('dinaToast');

         if (!toast) {
             toast = document.createElement('div');
             toast.id = 'dinaToast';
             document.body.appendChild(toast);
         }

         toast.classList.remove('show', 'hide', 'success', 'error');
         toast.innerHTML = message;
         toast.classList.add(type);
         toast.classList.add('show');

         setTimeout(function() {
             toast.classList.remove('show');
             toast.classList.add('hide');

             setTimeout(function() {
                 toast.innerHTML = '';
                 toast.classList.remove(type);
             }, 500);
         }, timeout);
     }



     // Jquery Enqueued
     jQuery(document).ready(function($) {

         // Edit Icon Click
         $('.edit-icon').on('click', function(e) {
             $(this).hide();
             $(this).siblings('.action-icons').show();
             showFormHideContent($(this))
         })

         $('.action-icons span').on('click', function(e) {
             let type = $(this).data('type');
             let slug = $(this).data('slug');
             if (type == 'submit') {
                 $(`form[data-slug="${slug}"] .submit-button`).trigger('click');
             } else {
                 $(this).closest('.action-icons').hide().siblings('.edit-icon').show();
                 showFormHideContent($(this), false);
             }
         });

         function showFormHideContent($this, isContent = true) {
             if (isContent) {
                 $this.closest('.profile-box').find('.profile-content').hide();
                 $this.closest('.profile-box').find('.profile-form').show();
             } else {
                 $this.closest('.profile-box').find('.profile-form').hide();
                 $this.closest('.profile-box').find('.profile-content').show();
             }

         }

         // Notification checkbox change send ajax request
         $('.notifications-wrap input').on('change', function() {
             $('.notification-submit').trigger('click');
         });
         // Password reset link click
         $('.reset-password').on('click', function(e) {
             e.preventDefault();
             let email = $(this).data('email');
             let data = {
                 action: 'reset_password',
                 email: email
             };
             $.post(ajaxurl, data, function(response) {
                 console.log(response);
             });
         });

     });
 </script>
 <style>
        .profile-body .old-password:before, .profile-body .new-password:before {
  display:none
}
span.fa.fa-fw.fa-eye.field-icon.toggle-password {
    right: 10px;
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    font-size: 14px;

}
span.fa.fa-fw.field-icon.toggle-password.fa-eye-slash
{
    position: absolute;
    cursor: pointer;
    font-size: 14px;   
    right: 10px;
    top: 63%;
    transform: translateY(-50%);


}
   
 /*new style*/
 .dashicons, .dashicons-before:before {
    font-family: dashicons;
    display: inline-block;
    line-height: 1;
    font-weight: 400;
    font-style: normal;
    speak: never;
    text-decoration: inherit;
    text-transform: none;
    text-rendering: auto;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
    width: 20px;
    height: 20px;
    font-size: 20px;
    vertical-align: top;
    text-align: center;
    transition: color .1s ease-in;
}  
   </style>
   <!-- <script>
$.post(ajaxurl, formData, function(response) {
    if(response.success){
        // Instant popup / toast
        showToast(response.notify.title, response.notify.body);

        // If you also show messages somewhere
        $("#resultMessage").text(response.message);
    }
});

    </script> -->