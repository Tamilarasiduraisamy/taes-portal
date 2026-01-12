<?php
// function taes_add_capabilities() {
//     // Get the subscriber role
//     $role = get_role( 'subscriber' );

//     // Add custom capabilities
//     if ( $role ) {
//         $role->add_cap( 'taes_units', true );
//     }

//     // Get the administrator role and add the capability as well
//     $admin_role = get_role( 'administrator' );
//     if ( $admin_role ) {
//         $admin_role->add_cap( 'taes_units', true );
//     }
// }

// // Run the function when the theme is activated
// add_action( 'after_switch_theme', 'taes_add_capabilities' );

// // Also run it on init to ensure capabilities are set
// add_action( 'init', 'taes_add_capabilities' );

// // Alternative approach: Allow access for any logged-in user
// /**
//  * @param $user_id
//  */
// function taes_check_units_access( $user_id = null ) {
//     if ( !$user_id ) {
//         $user_id = get_current_user_id();
//     }

//     // If user is logged in, grant the capability
//     if ( $user_id > 0 ) {
//         $user = get_user_by( 'id', $user_id );
//         if ( $user ) {
//             $user->add_cap( 'taes_units', true );
//         }
//     }
// }

// add_action( 'init', 'taes_check_units_access' );
// add_action( 'wp_login', 'taes_check_units_access' ); -->
