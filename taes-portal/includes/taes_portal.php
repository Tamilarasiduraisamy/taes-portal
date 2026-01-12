<?php

/**
 * Plugin Name: Taes Portal
 * Version: 2.0.0
 * Author: HM Team
 * Author URI: https://hyperlinksmedia.com/
 * Description: This plugin is responsible for creating Customer Portal
 * Text Domain: taes-portal
 */

if (! defined('ABSPATH')) exit('No direct access');

// Define Constants
define('TAES_PORTAL_VERSION', '1.0.0');
define('TAES_PORTAL_DIR', plugin_dir_path(__FILE__));
define('TAES_PORTAL_URL', plugin_dir_url(__FILE__));


register_activation_hook(__FILE__, 'create_or_updates_presentations_table');


// Include required files
require_once TAES_PORTAL_DIR . 'utils/utils.php';
require_once TAES_PORTAL_DIR . 'includes/class-support.php';
require_once TAES_PORTAL_DIR . 'admin/class-admin.php';
require_once TAES_PORTAL_DIR . 'includes/class-public.php';

// Instantiate the admin class
$taes_portal_admin = new Taes_Portal_Admin();

// Instantiate the public class
$taes_portal_public = new Taes_Portal_Public();


// function create_presentations_table() {
//     global $wpdb;
//     $table_name = $wpdb->prefix . 'presentations';

//     $charset_collate = $wpdb->get_charset_collate();

//     $sql = "CREATE TABLE $table_name (
//         id mediumint(9) NOT NULL AUTO_INCREMENT,
//         name varchar(255) NOT NULL,
//         city varchar(100) NOT NULL,
//         year int(4) NOT NULL,
//         file_url varchar(255) DEFAULT '' NOT NULL,
//         PRIMARY KEY (id)
//     ) $charset_collate;";

//     require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
//     dbDelta($sql);
// }


function create_or_updates_presentations_table()
{
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();

    // Create or update presentation_years table
    $years_table = $wpdb->prefix . 'presentation_years';
    $years_sql   = "CREATE TABLE IF NOT EXISTS $years_table (
        year_id bigint(20) NOT NULL AUTO_INCREMENT,
        year year NOT NULL,
        description varchar(255),
        city varchar(255),
        bg_img varchar(500),
        PRIMARY KEY (year_id)
    ) $charset_collate;";

    // Create or update presentations table
    $presentations_table = $wpdb->prefix . 'presentations';
    $presentations_sql   = "CREATE TABLE IF NOT EXISTS $presentations_table (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        documentid varchar(255) NOT NULL,
        name varchar(255) NOT NULL,
        url varchar(500) NOT NULL,
        status varchar(50) DEFAULT 'active' NOT NULL,
        effectivedate datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        year_id bigint(20) NOT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY documentid (documentid),
        CONSTRAINT fk_presentation_year
        FOREIGN KEY (year_id)
        REFERENCES $years_table(year_id)
        ON UPDATE CASCADE
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    // Create or update tables
    dbDelta($years_sql);
    dbDelta($presentations_sql);

    // Check if tables were created or updated
    $years_exists         = $wpdb->get_var("SHOW TABLES LIKE '$years_table'") == $years_table;
    $presentations_exists = $wpdb->get_var("SHOW TABLES LIKE '$presentations_table'") == $presentations_table;

    if (!$years_exists || !$presentations_exists) {
        error_log("Failed to create or update tables. MySQL Error: " . $wpdb->last_error);
        return;
    }

    // Check if bg_img column exists in presentation_years table
    $column_exists = $wpdb->get_results($wpdb->prepare(
        "SELECT COLUMN_NAME 
        FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_SCHEMA = %s 
        AND TABLE_NAME = %s 
        AND COLUMN_NAME = 'bg_img'",
        DB_NAME,
        $years_table
    ));

    // Add bg_img column if it doesn't exist
    if (empty($column_exists)) {
        $wpdb->query("ALTER TABLE $years_table ADD COLUMN bg_img varchar(500)");
        if ($wpdb->last_error) {
            error_log("Failed to add bg_img column. MySQL Error: " . $wpdb->last_error);
        }
    }


}


