<?php

class Taes_Tug_DB
{
    public function __construct()
    {
        add_shortcode('taes_tug', [$this, 'taes_tug_db_shortcode_callback']);
        add_action('wp_ajax_taes_search_tug_db', [$this, 'taes_search_tug_db_callback']);
    }

    public function taes_tug_db_shortcode_callback()
    {
        ob_start();
        $tug_id = !empty($_GET['tug_id']) ? $_GET['tug_id'] : 0;
        echo $this->tug_title_wrap($tug_id);

        if ($tug_id) {
            $attrs = [
                'placeholder' => 'Search by Group Presentation or City Name',
                'button_text' => 'Search',
            ];
            echo TAES_Utils::search_form('tugp_db', true, $attrs);
            $re_headers = ['Presentation Name', 'City', 'TUG Year',  ''];
            echo TAES_Utils::create_table($re_headers, $this->get_tugp_items($tug_id), ['id' => 'tugp_db_table'], []);
            echo TAES_Utils::footerPerPage_pagination('tugp_db');
?>
            <script src="<?php echo get_stylesheet_directory_uri(); ?>/assets/js/tug-presentations.js"></script>
        <?php
            get_template_directory_uri() . '/assets/js/tug-presentations.js';
        } else {
            $attrs = [
                'placeholder' => 'Search by Group Presentation',
                'button_text' => 'Search',
                'hx_action' => [
                    'url' => TAES_Utils::ajax_url([
                        'action' => 'taes_search_tug_db',
                    ]),
                    'trigger' => 'submit',
                    'target' => '.tug-group-wrap-db',
                    'indicator' => '#loader-tug-db'
                ],
            ];
            echo TAES_Utils::search_form('tug_db', true, $attrs);
            echo "<div id='loader-tug-db' style='display:none;'>Loading...</div>";
            echo "<div class='tug-group-wrap-db'>";
            echo $this->tug_group_items_db();
            echo "</div>";
        }
        return ob_get_clean();
    }

    public function taes_search_tug_db_callback()
    {
        check_ajax_referer('taes_customer_portal', 'nonce');
        $ts = !empty($_POST['ts']) ? $_POST['ts'] : "";
        $data = $this->tug_group_items_db($ts);
        echo $data;
        wp_die();
    }



private function tug_group_items_db($search = '')
{
    global $wpdb;
    $years_table = $wpdb->prefix . 'presentation_years';
    $presentations_table = $wpdb->prefix . 'presentations';

    // If search is non-numeric (character search), show all matching presentations
    if (!empty($search) && !is_numeric($search)) {
        $search_escaped = $wpdb->esc_like($search);
        
        // Query to get all presentations matching the search
        $query = $wpdb->prepare("
            SELECT p.name, y.city, p.url, y.year, y.year_id
            FROM $presentations_table p
            JOIN $years_table y ON p.year_id = y.year_id
            WHERE p.name LIKE %s 
               OR y.city LIKE %s
            ORDER BY y.year DESC, p.name ASC
        ", "%$search_escaped%", "%$search_escaped%");
        
        $presentations = $wpdb->get_results($query);
        
        if (!empty($presentations)) {
            // Create table headers for presentation results
            $re_headers = ['Presentation Name', 'City', 'TUG Year', ''];
            
            // Format data for table
            $items = [];
            foreach ($presentations as $presentation) {
                $items[] = [
                    $presentation->name,
                    !empty($presentation->city) ? $presentation->city : '-',
                    $presentation->year,
                    TAES_Utils::get_download_link($presentation->url),
                ];
            }
            
            // Return table with all matching presentations
            $html = TAES_Utils::create_table($re_headers, $items, ['id' => 'tugp_db_table'], []);
            return $html;
        } else {
            return "<p>No presentations found matching '{$search}'.</p>";
        }
    }

    // Original logic for numeric search or no search (showing years)
    $query = "
        SELECT py.*, COUNT(p.id) as presentation_count
        FROM $years_table py
        LEFT JOIN $presentations_table p ON py.year_id = p.year_id
    ";

    // Add search conditions if $search is not empty and numeric
    if (!empty($search) && is_numeric($search)) {
        $search_escaped = $wpdb->esc_like($search);
        $query .= $wpdb->prepare("
            WHERE py.year LIKE %s",
            "%$search_escaped%"
        );
    }

    // Grouping and ordering
    $query .= " GROUP BY py.year_id ORDER BY py.year DESC";

    $results = $wpdb->get_results($query);

    // Build the display output for years
    $html = "<div class='tug-group-items-db'>";

    if (!empty($results)) {
        foreach ($results as $item) {
            $bg_img_url = '';
            if (!empty($item->bg_img)) {
                $bg_img_url = wp_get_attachment_image_url($item->bg_img, 'thumbnail');
            }

            $bg_style = !empty($bg_img_url) ? "style='background-image: url(" . esc_url($bg_img_url) . ");'" : "";

        //  $html .= "<a href='/taesportal/dashboard/tug-presentations/?tug_id=" . intval($item->year_id) . "'>";
                    // $html .= "<a href='/taesportal/dashboard/tug-presentations/?tug_id=" . intval($item->year_id) . "'>";
$html .= "<a href='" . esc_url( home_url( '/dashboard/tug-presentations/?tug_id=' . intval($item->year_id) ) ) . "'>";

            $html .= "<div class='tug-group-item item-" . intval($item->year_id) . "' {$bg_style}>";
            $html .= "<span class='tug-year'>" . esc_html($item->year) . "</span>";
            $html .= "</div></a>";
        }
    } else {
        $html .= "<p>No presentations found.</p>";
    }

    $html .= "</div>";
    return $html;
}


private function get_tugp_items($post_id)
{
    global $wpdb;

    $table_name = $wpdb->prefix . 'presentations';
    $years_table = $wpdb->prefix . 'presentation_years';

    // Get search value from URL if exists
    $search_value = !empty($_GET['search_value']) ? sanitize_text_field($_GET['search_value']) : '';

    // Base query
    $query = "
        SELECT p.name, y.city, p.url, y.year 
        FROM $table_name p 
        JOIN $years_table y ON p.year_id = y.year_id 
        WHERE p.year_id = %d
    ";

    $params = [$post_id];

    // Add search filter if provided - THIS IS THE KEY FIX
    if (!empty($search_value)) {
        $like = '%' . $wpdb->esc_like($search_value) . '%';
        $query .= " AND (p.name LIKE %s OR y.city LIKE %s)";
        $params[] = $like;
        $params[] = $like;
        // Removed y.year LIKE %s since we're already filtering by year_id
    }

    $query .= " ORDER BY p.name ASC";

    // Run prepared query
    $tugp_items = $wpdb->get_results($wpdb->prepare($query, $params), ARRAY_A);

    // Format results
    $items = [];
    foreach ($tugp_items as $tugp_item) {
        $items[] = [
            $tugp_item['name'],
            !empty($tugp_item['city']) ? $tugp_item['city'] : '-',
            $tugp_item['year'],
            TAES_Utils::get_download_link($tugp_item['url']),
        ];
    }

    return $items;
}
    
    private function tug_title_wrap($unit_id = 0)
    {
        ob_start();
        if ($unit_id > 0) {
            $post_title = get_the_title($unit_id); ?>
            <div class="title-wrap units">
                <h1 class="dashboard-title"><?php echo esc_html($post_title) ?></h1>
                <div class="breadcrumb">
                    <a href="/dashboard">Customer Portal</a> > <a href="/dashboard/tug-presentations">Group Presentations</a>
                </div>
            </div>
        <?php
        } else { ?>
            <div class="title-wrap units">
                <h1 class="dashboard-title">Group Presentations</h1>
                <div class="breadcrumb">
                    <a href="/dashboard">Customer Portal</a> > Group Presentations
                </div>
            </div>
<?php }
        return ob_get_clean();
    }

    public function get_tug_title() {}
}

new Taes_Tug_DB();
