<?php

// add Dashboard Related Codes

add_shortcode('taes_dashboard_title', function () {
  // Get Title 
  $dashboard_title = get_field('dashboard_title', 'options');
  return $dashboard_title;
});

add_shortcode('taes_dashboard_content', function () {
  // Get Title 
  $dashboard_title = get_field('dashboard_content', 'options');
  return $dashboard_title;
});

add_shortcode('login_redirect', function () {
  if (is_user_logged_in()) {
    // using js redriect to dashboard page
    return '<script>window.location.href = "/dashboard";</script>';
  } else {
    return '';
  }
});
