<?php

class Taes_Tug {
    private $table;

    public function __construct() {
        global $wpdb;
        $this->table = $wpdb->prefix . 'presentations';

        add_shortcode('taes_tug', [$this, 'taes_tug_shortcode_callback_v2']);

        // Group Search
        add_action('wp_ajax_taes_search_tug', [$this, 'taes_search_tug_callback']);
    }

    public function taes_tug_shortcode_callback_v2() {
        ob_start();
        if (!current_user_can('taes_tug')) {
            return 'You are not allowed to access this page!';
            die();
        }

        $year = !empty($_GET['tug_year']) ? $_GET['tug_year'] : 0;
        echo $this->tug_title_wrap($year);

        if ($year) {
            $attrs = [
                'placeholder' => 'Search by Group Presentation or City Name',
                'button_text' => 'Search',
            ];
            echo TAES_Utils::search_form('tugp', true, $attrs);
            $re_headers = ['Presentation Name', 'City', 'TUG Year', ''];
            $items = $this->get_tugp_items($year);
            echo TAES_Utils::create_table($re_headers, $items, ['id' => 'tugp_table'], []);
        } else {
            $attrs = [
                'placeholder' => 'Search by Group Presentation',
                'button_text' => 'Search',

            ];
            echo TAES_Utils::search_form('tug', true, $attrs);
            $years = $this->tug_years();
            echo $this->tug_year_listing($years);
        }

        return ob_get_clean();
    }

    private function tug_year_listing($years) {
        $html = "<div class='tug-group-items'>";
        foreach ($years as $year) {
            $html .= "<a href='?tug_year={$year['year']}' class='tug-item-link'><div class='tug-group-item item-{$year['year']}'>";
            $html .= "<span class='tug-year'>{$year['year']}</span>";
            $html .= "</div></a>";
        }
        $html .= "</div>";

        return $html;
    }

    private function tug_years() {
        global $wpdb;
        $query = "SELECT DISTINCT year FROM {$this->table} ORDER BY year DESC";
        $results = $wpdb->get_results($query, ARRAY_A);
        return $results;
    }

    public function taes_tug_shortcode_callback() {
        ob_start();

        if (!current_user_can('taes_tug')) {
            return 'You are not allowed to access this page!';
            die();
        }

        $tug_id = !empty($_GET['tug_id']) ? $_GET['tug_id'] : 0;
        echo $this->tug_title_wrap($tug_id);

        if ($tug_id) {
            $attrs = [
                'placeholder' => 'Search by Group Presentation or City Name',
                'button_text' => 'Search',
            ];
            echo TAES_Utils::search_form('tugp', true, $attrs);
            $re_headers = ['Presentation Name', 'City', 'TUG Year', ''];
            echo TAES_Utils::create_table($re_headers, $this->get_tugp_items($tug_id), ['id' => 'tugp_table'], []);
            echo TAES_Utils::footerPerPage_pagination('tugp');
        } else {
            $attrs = [
                'placeholder' => 'Search by Group Presentation',
                'button_text' => 'Search',
                'hx_action' => [
                    'url' => TAES_Utils::ajax_url([
                        'action' => 'taes_search_tug',
                    ]),
                    'trigger' => 'submit',
                    'target' => '.tug-group-wrap',
                    'indicator' => '#loader-tug'
                ],
            ];
            echo TAES_Utils::search_form('tug', true, $attrs);
            echo "<div class='tug-group-wrap'>";
            echo $this->tug_group_items();
            echo "</div>";
        }
        return ob_get_clean();
    }

    public function taes_search_tug_callback() {
        check_ajax_referer('taes_customer_portal', 'nonce');
        $ts = !empty($_POST['ts']) ? $_POST['ts'] : "";
        $data = $this->tug_group_items($ts);
        echo $data;
        wp_die();
    }

    private function tug_group_items($search = '') {
        global $wpdb;
        $search_sql = $search ? $wpdb->prepare("WHERE name LIKE %s OR city LIKE %s", "%{$search}%", "%{$search}%") : '';
        $query = "SELECT * FROM {$this->table} {$search_sql}";
        $results = $wpdb->get_results($query, ARRAY_A);

        if ($results) {
            $html = "<div class='tug-group-items'>";
            foreach ($results as $row) {
                $html .= "<a href='?tug_id={$row['id']}' class='tug-item-link'><div class='tug-group-item item-{$row['id']}'>";
                $html .= "<span class='tug-year'>{$row['year']}</span>";
                $html .= "</div></a>";
            }
            $html .= "</div>";
        } else {
            $html = TAES_Utils::get_template('not-found', ['content' => "We couldn’t find a match for ‘{$search}’. Please try another search."]);
        }
        $html .= TAES_Utils::loader_spinner('tug');
        return $html;
    }

  


public function get_tugp_items($search_value = '', $orderby = 'presentation_name', $order = 'ASC', $per_page = 10, $page_number = 1, $year = null) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'tugp';

    $sql = "SELECT * FROM $table_name WHERE 1=1";

    // Filter by year if provided
    if (!empty($year)) {
        $sql .= $wpdb->prepare(" AND YEAR(date) = %d", $year);
    }

    // Search logic
    if (!empty($search_value)) {
        $search_value = urldecode(trim($search_value));

        // Full phrase LIKE
        $like_full = '%' . $wpdb->esc_like($search_value) . '%';

        // Split into words for partial matches
        $words = preg_split('/\s+/', $search_value);
        $like_parts = [];
        foreach ($words as $word) {
            $like_parts[] = $wpdb->prepare(
                "(presentation_name LIKE %s OR city LIKE %s)",
                '%' . $wpdb->esc_like($word) . '%',
                '%' . $wpdb->esc_like($word) . '%'
            );
        }

        // Add search conditions
        $sql .= $wpdb->prepare(
            " AND ( (presentation_name LIKE %s OR city LIKE %s) OR (" . implode(' OR ', $like_parts) . ") )",
            $like_full,
            $like_full
        );
    }

    // Sorting
    $allowed_orderby = ['presentation_name', 'city', 'date'];
    if (!in_array($orderby, $allowed_orderby)) {
        $orderby = 'presentation_name';
    }
    $order = (strtoupper($order) === 'DESC') ? 'DESC' : 'ASC';

    $sql .= " ORDER BY $orderby $order";

    // Pagination
    $offset = ($page_number - 1) * $per_page;
    $sql .= $wpdb->prepare(" LIMIT %d OFFSET %d", $per_page, $offset);

    return $wpdb->get_results($sql, ARRAY_A);
}








    private function tug_title_wrap($unit_id = 0) {
        ob_start();
        if ($unit_id > 0) {
            $post_title = $this->get_presentation_name($unit_id);
?>
            <div class="title-wrap units">
                <h1 class="dashboard-title"><?php echo esc_html($post_title) ?></h1>
                <div class="breadcrumb">
                    <a href="/dashboard">Customer Portal</a> > <a href="/dashboard/tug-presentations">Group Presentations</a>
                </div>
            </div>
        <?php
        } else {
        ?>
            <div class="title-wrap units">
                <h1 class="dashboard-title">Group Presentations</h1>
                <div class="breadcrumb">
                    <a href="/dashboard">Customer Portal</a> > Group Presentations
                </div>
            </div>
<?php
        }
        return ob_get_clean();
    }

    private function get_presentation_name($id) {
        global $wpdb;
        $query = $wpdb->prepare("SELECT name FROM {$this->table} WHERE id = %d", $id);
        return $wpdb->get_var($query);
    }
}

new Taes_Tug();
