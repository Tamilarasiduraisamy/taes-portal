<?php
$nonce = wp_create_nonce('wp_rest');

global $wpdb;
// check if pending user exists on signups table where is_active is 0
$table         = $wpdb->prefix . 'signups';
$pending_users = $wpdb->get_var("SELECT COUNT(signup_id) FROM $table WHERE active = 0");

// Get total users count
$total_users  = count_users();
$active_users = $wpdb->get_var("SELECT COUNT(ID) FROM {$wpdb->users} WHERE user_status = 0");

// Get message counts from support_messages table
$messages_table  = $wpdb->prefix . 'support_messages';
$unread_messages = $wpdb->get_var("SELECT COUNT(*) FROM $messages_table WHERE is_read = 0");

// Get ticket counts
$tickets           = wp_count_posts('taes_support');
$tickets_total     = isset($tickets->publish) ? $tickets->publish + $tickets->draft : 0;
$tickets_pending   = isset($tickets->draft) ? $tickets->draft : 0;
$tickets_published = isset($tickets->publish) ? $tickets->publish : 0;

// Get open tickets count based on status meta field
$open_tickets = $wpdb->get_var(
    $wpdb->prepare(
        "SELECT COUNT(p.ID)
        FROM {$wpdb->posts} p
        INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
        WHERE p.post_type = %s
        AND p.post_status = 'publish'
        AND pm.meta_key = 'status'
        AND pm.meta_value = 'open'",
        'taes_support'
    )
) ?: 0;

// Get new tickets (created in the last 24 hours)
$new_tickets = $wpdb->get_var(
    $wpdb->prepare(
        "SELECT COUNT(ID)
        FROM {$wpdb->posts}
        WHERE post_type = %s
        AND post_status = 'publish'
        AND post_date >= DATE_SUB(NOW(), INTERVAL 24 HOUR)",
        'taes_support'
    )
) ?: 0;

// Get unread messages count per ticket
$unread_per_ticket = $wpdb->get_var(
    "SELECT COUNT(DISTINCT ticket_id)
    FROM {$messages_table}
    WHERE is_read = 0"
) ?: 0;
$read_ticket = $wpdb->get_var(
    "SELECT COUNT(DISTINCT ticket_id)
    FROM {$messages_table}
    WHERE is_read != 0"
) ?: 0;
// Get counts for other post types
$units           = wp_count_posts('taes_units');
$units_total     = isset($units->publish) ? $units->publish + $units->draft : 0;
$units_pending   = isset($units->draft) ? $units->draft : 0;
$units_published = isset($units->publish) ? $units->publish : 0;

$presentation_table = $wpdb->prefix . 'presentations';

$presentations_total     = $wpdb->get_var("SELECT COUNT(*) FROM $presentation_table");
$presentations_pending   = $wpdb->get_var("SELECT COUNT(*) FROM $presentation_table WHERE status = 'inactive'");
$presentations_published = $wpdb->get_var("SELECT COUNT(*) FROM $presentation_table WHERE status = 'active'");

$manuals           = wp_count_posts('oemmanual');
$manuals_total     = isset($manuals->publish) ? $manuals->publish + $manuals->draft : 0;
$manuals_pending   = isset($manuals->draft) ? $manuals->draft : 0;
$manuals_published = isset($manuals->publish) ? $manuals->publish : 0;

$outage           = wp_count_posts('outage-report');
$outage_total     = isset($outage->publish) ? $outage->publish + $outage->draft : 0;
$outage_pending   = isset($outage->draft) ? $outage->draft : 0;
$outage_published = isset($outage->publish) ? $outage->publish : 0;

$bulletins           = wp_count_posts('technical-bulletin');
$bulletins_total     = isset($bulletins->publish) ? $bulletins->publish + $bulletins->draft : 0;
$bulletins_pending   = isset($bulletins->draft) ? $bulletins->draft : 0;
$bulletins_published = isset($bulletins->publish) ? $bulletins->publish : 0;

$parts           = wp_count_posts('unit-parts-list');
$parts_total     = isset($parts->publish) ? $parts->publish + $parts->draft : 0;
$parts_pending   = isset($parts->draft) ? $parts->draft : 0;
$parts_published = isset($parts->publish) ? $parts->publish : 0;

$files           = wp_count_posts('file-share');
$files_total     = isset($files->publish) ? $files->publish + $files->draft : 0;
$files_pending   = isset($files->draft) ? $files->draft : 0;
$files_published = isset($files->publish) ? $files->publish : 0;
?>

<div id="taes_wrap" class="taes-wrap">
    <h1>TAES Portal Dashboard</h1>
    <div class="dashboard-container">
        <!-- Tickets Card -->
        <a href="<?php echo admin_url('/admin.php?page=taes-tickets'); ?>" class="card">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M15 5v2"></path>
                <path d="M9 5v2"></path>
                <path d="M3 7h18"></path>
                <path d="M19 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2z"></path>
                <path d="M9 13h6"></path>
                <path d="M9 17h6"></path>
            </svg>
            <h2>Tickets</h2>
            <div class="card-footer">
                <p><span class="red-text"><?= $unread_messages ?></span> Unread Messages</p>
                <p><span class="red-text"><?= $unread_per_ticket ?></span> Tickets with Messages</p>
                <p><span class="red-text"><?= $open_tickets ?></span> Open Tickets</p>
                <p><span class="red-text"><?= $new_tickets ?></span> New Tickets</p>
            </div>
        </a>

        <!-- Users Card -->
        <a href="<?php echo admin_url('/admin.php?page=taes-users'); ?>" class="card">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            <h2>Users</h2>
            <div class="card-footer">
                <p><span class="red-text"><?= $pending_users ?></span> Pending Registrations</p>
                <p><span class="green-text"><?= $active_users ?></span> Active Users</p>
                <p>Total: <?= $total_users['total_users'] ?></p>
            </div>
        </a>

        <!-- Units Card -->
        <a href="<?php echo admin_url('/admin.php?page=taes-units'); ?>" class="card">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                <path d="M3 9h18"></path>
                <path d="M3 15h18"></path>
                <path d="M9 3v18"></path>
                <path d="M15 3v18"></path>
            </svg>
            <h2>Units</h2>
            <div class="card-footer">
                <p><span class="red-text"><?= $units_pending ?></span> Pending</p>
                <p><span class="green-text"><?= $units_published ?></span> Published</p>
                <p>Total: <?= $units_total ?></p>
            </div>
        </a>

        <!-- Presentations Card -->
        <a href="<?php echo admin_url('/admin.php?page=taes-presentations'); ?>" class="card">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                <line x1="8" y1="21" x2="16" y2="21"></line>
                <line x1="12" y1="17" x2="12" y2="21"></line>
            </svg>
            <h2>Presentations</h2>
            <div class="card-footer">
                <p><span class="red-text"><?= $presentations_pending ?></span> Inactive</p>
                <p><span class="green-text"><?= $presentations_published ?></span> Active</p>
                <p>Total: <?= $presentations_total ?></p>
            </div>
        </a>

        <!-- OEM Manuals Card -->
        <a href="<?php echo admin_url('/admin.php?page=taes-oem-manuals'); ?>" class="card">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
            </svg>
            <h2>O&M Manuals</h2>
            <div class="card-footer">
                <p><span class="red-text"><?= $manuals_pending ?></span> Pending</p>
                <p><span class="green-text"><?= $manuals_published ?></span> Published</p>
                <p>Total: <?= $manuals_total ?></p>
            </div>
        </a>

        <!-- Outage Report Card -->
        <a href="<?php echo admin_url('/admin.php?page=taes-outage-report'); ?>" class="card">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"></path>
            </svg>
            <h2>Outage Report</h2>
            <div class="card-footer">
                <p><span class="red-text"><?= $outage_pending ?></span> Pending</p>
                <p><span class="green-text"><?= $outage_published ?></span> Published</p>
                <p>Total: <?= $outage_total ?></p>
            </div>
        </a>

        <!-- Technical Bulletins Card -->
        <a href="<?php echo admin_url('/admin.php?page=taes-tb'); ?>" class="card">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <path d="M14 2v6h6"></path>
                <path d="M16 13H8"></path>
                <path d="M16 17H8"></path>
                <path d="M10 9H8"></path>
            </svg>
            <h2>Technical Bulletins</h2>
            <div class="card-footer">
                <p><span class="red-text"><?= $bulletins_pending ?></span> Pending</p>
                <p><span class="green-text"><?= $bulletins_published ?></span> Published</p>
                <p>Total: <?= $bulletins_total ?></p>
            </div>
        </a>

        <!-- Unit Parts Lists Card -->
        <a href="<?php echo admin_url('/admin.php?page=taes-upl'); ?>" class="card">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                <path d="M3.27 6.96L12 12.01l8.73-5.05"></path>
                <path d="M12 22.08V12"></path>
            </svg>
            <h2>Unit Parts Lists</h2>
            <div class="card-footer">
                <p><span class="red-text"><?= $parts_pending ?></span> Pending</p>
                <p><span class="green-text"><?= $parts_published ?></span> Published</p>
                <p>Total: <?= $parts_total ?></p>
            </div>
        </a>
    </div>
</div>