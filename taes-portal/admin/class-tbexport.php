<?php

/**
 * Technical Bulletins Export Class
 */
class TBExport {

    /**
     * Constructor
     */
    public function __construct() {
        // Register AJAX endpoint for exporting technical bulletins
        add_action('wp_ajax_export_technical_bulletins', [$this, 'export_technical_bulletins_callback']);
        
        // Register AJAX endpoint for exporting units of a single technical bulletin
        add_action('wp_ajax_export_bulletin_units', [$this, 'export_bulletin_units_callback']);
        
        // Add export button to technical bulletin edit screen
        add_action('edit_form_after_title', [$this, 'add_export_button_to_editor']);
        
        // Add script for handling export button click
        add_action('admin_footer', [$this, 'add_export_button_script']);
    }

    /**
     * Add export button to the edit screen for technical bulletins
     */
    public function add_export_button_to_editor($post) {
        // Only add button for technical-bulletin post type
        if ($post->post_type !== 'technical-bulletin' || $post->ID <= 0) {
            return;
        }
        
        // Get units associated with this bulletin
        $unit_ids = get_field('unit_ids', $post->ID);
        $unit_count = is_array($unit_ids) ? count($unit_ids) : 0;
        
        // Only show export button if there are associated units
        if ($unit_count > 0) {
            $nonce = wp_create_nonce('export_bulletin_units_nonce');
            echo '<div id="bulletin-export-wrapper" class="bulletin-export-wrapper">';
            echo '<button type="button" id="export-bulletin-units" class="button button-secondary" data-id="' . esc_attr($post->ID) . '" data-nonce="' . esc_attr($nonce) . '">';
            echo '<span class="dashicons dashicons-download" style="margin-right:5px;"></span> Export ' . esc_html($unit_count) . ' ' . ($unit_count === 1 ? 'Unit' : 'Units');
            echo '</button>';
            echo '<span id="export-bulletin-message" class="export-message"></span>';
            echo '</div>';
            
            // Add some basic styles for the export button
            echo '<style>
                .bulletin-export-wrapper {
                    margin: 15px 0;
                    display: flex;
                    align-items: center;
                }
                .export-message {
                    margin-left: 10px;
                    font-style: italic;
                }
                #export-bulletin-units .dashicons {
                    line-height: 1.4;
                }
            </style>';
        }
    }
    
    /**
     * Add JavaScript for handling the export button click
     */
    public function add_export_button_script() {
        // Only add script on technical bulletin edit screen
        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== 'technical-bulletin' || $screen->base !== 'post') {
            return;
        }
        
        ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const exportButton = document.getElementById('export-bulletin-units');
            if (!exportButton) return;
            
            exportButton.addEventListener('click', function(e) {
                e.preventDefault();
                
                const bulletinId = this.getAttribute('data-id');
                const nonce = this.getAttribute('data-nonce');
                const messageEl = document.getElementById('export-bulletin-message');
                
                // Show loading state
                const originalText = this.innerHTML;
                this.innerHTML = '<span class="spinner is-active" style="float:none;margin:0 8px 0 0;"></span> Exporting...';
                this.disabled = true;
                if (messageEl) messageEl.textContent = '';
                
                // Create form data for the AJAX request
                const formData = new FormData();
                formData.append('action', 'export_bulletin_units');
                formData.append('bulletin_id', bulletinId);
                formData.append('_wpnonce', nonce);
                
                // Send AJAX request
                fetch(ajaxurl, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                })
                .then(response => response.json())
                .then(data => {
                    // Reset button state
                    this.innerHTML = originalText;
                    this.disabled = false;
                    
                    if (data.success && data.data && data.data.file_url) {
                        // Show success message
                        if (messageEl) messageEl.textContent = data.data.message || 'Export successful';
                        
                        // Create and trigger download
                        const downloadLink = document.createElement('a');
                        downloadLink.href = data.data.file_url;
                        downloadLink.download = data.data.filename || 'bulletin-units.csv';
                        downloadLink.style.display = 'none';
                        document.body.appendChild(downloadLink);
                        downloadLink.click();
                        document.body.removeChild(downloadLink);
                    } else {
                        // Show error message
                        if (messageEl) messageEl.textContent = data.data?.message || 'Export failed';
                        console.error('Export failed:', data);
                    }
                })
                .catch(error => {
                    // Reset button state and show error
                    this.innerHTML = originalText;
                    this.disabled = false;
                    if (messageEl) messageEl.textContent = 'Export failed. Please try again.';
                    console.error('Export error:', error);
                });
            });
        });
        </script>
        <?php
    }


public function export_technical_bulletins_callback() {
    // Verify nonce for security
    if (!isset($_REQUEST['_wpnonce']) || !wp_verify_nonce($_REQUEST['_wpnonce'], 'export_technical_bulletins_nonce')) {
        wp_send_json_error(['message' => 'Security check failed'], 403);
        exit;
    }

    // Check user capabilities
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(['message' => 'Insufficient permissions'], 403);
        exit;
    }

    // Collect filter parameters
    $filters = [];
    if (!empty($_REQUEST['search'])) {
        $filters['search'] = sanitize_text_field($_REQUEST['search']);
    }
    if (!empty($_REQUEST['unit'])) {
        $filters['unit'] = intval($_REQUEST['unit']);
    }
    if (!empty($_REQUEST['status'])) {
        $filters['status'] = sanitize_text_field($_REQUEST['status']);
    }
    if (!empty($_REQUEST['date_from'])) {
        $filters['date_from'] = sanitize_text_field($_REQUEST['date_from']);
    }
    if (!empty($_REQUEST['date_to'])) {
        $filters['date_to'] = sanitize_text_field($_REQUEST['date_to']);
    }

    // Get all bulletins matching the filters (without pagination)
    $bulletins_class = new TaesTechnicalBulletins();
    $bulletins_data = $bulletins_class->get_bulletins_data(1, -1, $filters); // -1 = all
    $bulletins = $bulletins_data['bulletins'];

    // Create a temporary file
    $upload_dir = wp_upload_dir();
    $file_name = 'technical-bulletins-' . date('Y-m-d-H-i-s') . '.csv';
    $file_path = $upload_dir['basedir'] . '/temp/' . $file_name;

    // Ensure temp directory exists
    wp_mkdir_p($upload_dir['basedir'] . '/temp/');

    // Create output handle
    $output = fopen($file_path, 'w');

    // Add UTF-8 BOM for Excel compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    // Get all units (dynamic columns)
    $units = get_posts([
        'post_type'      => 'taes_units',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC'
    ]);

    // Create headers
    $headers = ['Name', 'Total Documents/TD', 'Affect'];

    $unit_map = [];
    $index = 3; // starting column for units
    foreach ($units as $unit) {
        $headers[] = $unit->post_title;
        $unit_map[$unit->ID] = $index;
        $index++;
    }

    // Write header row
    fputcsv($output, $headers);

    // --- MAIN LOOP ---
    foreach ($bulletins as $bulletin) {
        $row = array_fill(0, count($headers), '');

        // Build the name
        $title = html_entity_decode(str_replace('.pdf', '', $bulletin['title']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $bulletin_name = !empty($bulletin['bulletin_number']) 
            ? $bulletin['bulletin_number'] . ' - ' . $title 
            : $title;
        $row[0] = $bulletin_name;

        // --- ✅ FIXED UNIT IDS HANDLING ---
        $unit_ids_raw = $bulletin['unit_ids'] ?? [];

        if (is_string($unit_ids_raw)) {
            $maybe_unserialized = @unserialize($unit_ids_raw);
            if ($maybe_unserialized !== false && is_array($maybe_unserialized)) {
                $unit_ids = $maybe_unserialized;
            } else {
                $unit_ids = array_filter(array_map('intval', explode(',', preg_replace('/\s+/', '', $unit_ids_raw))));
            }
        } elseif (is_array($unit_ids_raw)) {
            $unit_ids = array_map('intval', $unit_ids_raw);
        } else {
            $unit_ids = [];
        }

        // --- ✅ OPTIONAL: fallback to meta if empty ---
        if (empty($unit_ids)) {
            $unit_ids_meta = get_post_meta($bulletin['id'], 'unit_ids', true);
            if ($unit_ids_meta) {
                $maybe_unserialized = maybe_unserialize($unit_ids_meta);
                if (is_array($maybe_unserialized)) {
                    $unit_ids = array_map('intval', $maybe_unserialized);
                } else {
                    $unit_ids = array_filter(array_map('intval', explode(',', $unit_ids_meta)));
                }
            }
        }

        // Remove duplicates and blanks
        $unit_ids = array_unique(array_filter($unit_ids));

        // --- ✅ SET COUNTS ---
        $row[1] = count($unit_ids); // Total Documents count
        $row[2] = ''; // Affect column blank

        // Mark each related unit as "1"
        foreach ($unit_ids as $unit_id) {
            if (isset($unit_map[$unit_id])) {
                $row[$unit_map[$unit_id]] = '1';
            }
        }

        fputcsv($output, $row);
    }

    fclose($output);

    // Generate download URL
    $file_url = $upload_dir['baseurl'] . '/temp/' . $file_name;

    // Schedule cleanup in 1 hour
    wp_schedule_single_event(time() + 3600, 'taes_cleanup_temp_export', [
        'file_path' => $file_path
    ]);

    wp_send_json_success([
        'file_url'  => $file_url,
        'filename'  => $file_name
    ]);
}








    /**
     * AJAX callback for exporting units associated with a single technical bulletin
     * Returns a URL to the generated file for download
     */
    public function export_bulletin_units_callback() {
        // Verify nonce for security
        if (!isset($_REQUEST['_wpnonce']) || !wp_verify_nonce($_REQUEST['_wpnonce'], 'export_bulletin_units_nonce')) {
            wp_send_json_error(['message' => 'Security check failed'], 403);
            exit;
        }

        // Check user capabilities
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(['message' => 'Insufficient permissions'], 403);
            exit;
        }

        // Get bulletin ID
        $bulletin_id = isset($_REQUEST['bulletin_id']) ? intval($_REQUEST['bulletin_id']) : 0;
        if (!$bulletin_id) {
            wp_send_json_error(['message' => 'Missing bulletin ID'], 400);
            exit;
        }

        // Get bulletin details
        $bulletin = get_post($bulletin_id);
        if (!$bulletin || $bulletin->post_type !== 'technical-bulletin') {
            wp_send_json_error(['message' => 'Invalid bulletin ID'], 404);
            exit;
        }

        // Get units associated with this bulletin
        $unit_ids = get_field('unit_ids', $bulletin_id);
        if (empty($unit_ids)) {
            wp_send_json_error(['message' => 'No units associated with this bulletin'], 404);
            exit;
        }

        // Create a temporary file
        $upload_dir = wp_upload_dir();
        $bulletin_number = get_field('bulletin_number', $bulletin_id) ?: $bulletin_id;
        $file_name = 'bulletin-' . sanitize_file_name($bulletin_number) . '-units-' . date('Y-m-d-H-i-s') . '.csv';
        $file_path = $upload_dir['basedir'] . '/temp/' . $file_name;
        
        // Ensure temp directory exists
        wp_mkdir_p($upload_dir['basedir'] . '/temp/');
        
        // Create output handle
        $output = fopen($file_path, 'w');
        
        // Add UTF-8 BOM for Excel compatibility
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        // Get additional bulletin details
        $bulletin_title = html_entity_decode($bulletin->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $bulletin_number = get_field('bulletin_number', $bulletin_id) ?: '';
        $bulletin_status = get_field('status', $bulletin_id) ? 'Active': 'Inactive';
        $bulletin_date = get_the_date('F j, Y', $bulletin_id);
        
        // Add bulletin details section at the top of the file
        fputcsv($output, ['Technical Bulletin Details']);
        fputcsv($output, ['Title', $bulletin_title]);
        
        if (!empty($bulletin_number)) {
            fputcsv($output, ['Bulletin Number', $bulletin_number]);
        }
        
        fputcsv($output, ['Status', $bulletin_status]);
        fputcsv($output, ['Date', $bulletin_date]);
        fputcsv($output, ['Total Units', count($unit_ids)]);
        
        // Add a blank line to separate bulletin details from unit data
        fputcsv($output, []);
        fputcsv($output, ['Unit Information']);
        
        // Create headers for the CSV
        $headers = [
            'Unit Name',
            'Status',
            'Status Date (Post Date)'
        ];
        
        // Write headers to CSV
        fputcsv($output, $headers);

        // Fetch all units and their details
        foreach ($unit_ids as $unit_id) {
            $unit = get_post($unit_id);
            if (!$unit) {
                continue; // Skip if unit not found
            }
            
            // Get unit data
            $unit_name = html_entity_decode($unit->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $unit_status = get_field('status', $unit_id) ? 'Active': 'Inactive'; // Default to Active if not set
            $post_date = get_the_date('F j, Y', $unit_id);
            
            // Create row with unit data
            $row = [
                $unit_name,
                $unit_status,
                $post_date
            ];
            
            // Write the row to CSV
            fputcsv($output, $row);
        }
        
        fclose($output);
        
        // Generate a URL for the file
        $file_url = $upload_dir['baseurl'] . '/temp/' . $file_name;
        
        // Schedule cleanup of temp file after 1 hour
        wp_schedule_single_event(time() + 3600, 'taes_cleanup_temp_export', [
            'file_path' => $file_path
        ]);
        
        // Return success with file URL
        wp_send_json_success([
            'file_url' => $file_url,
            'filename' => $file_name,
            'message' => count($unit_ids) . ' units exported successfully'
        ]);
    }
}

// Register cleanup hook if not already registered
if (!wp_next_scheduled('taes_cleanup_temp_export')) {
    add_action('taes_cleanup_temp_export', function($file_path) {
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    });
}

// Initialize the export class
new TBExport();

