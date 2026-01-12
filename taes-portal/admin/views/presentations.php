<?php
$presentation_menus = [
    'years' => 'Years & Cities',
    'list' => 'All Presentations',
    'new' => 'Add New Presentations',
];
?>

<div class="taes-wrap">
    <div class="taes-header">
        <?php echo Utils::back_button(); ?>
        <h1 class="title">Presentations</h1>
        <div class="taes-menu">
            <?php
            foreach ($presentation_menus as $key => $value) {
                $htmx_url = Utils::htmx_ajax_url([
                    'action' => 'load_presentation_contents',
                    'key' => $key,
                ]);
                $active_class = ($key === 'years') ? 'active' : ''; // Set 'years' as active by default
                echo '<a href="#" hx-get="' . $htmx_url . '" hx-swap="innerHTML" hx-target=".taes-content-main" hx-trigger="click" onclick="menuClick(this)" class="menu-item menu-' . $key . ' ' . $active_class . '" hx-on="htmx:afterRequest:afterContentLoad()">' . $value . '</a>';
            }
            ?>
        </div>
    </div>
    <div class="taes-container">
        <div class="taes-content-main">
            <?php
            // Include the default "Years" view directly
            if (class_exists('TaesTugp')) {
                $taesTugp = new TaesTugp();

                // Get years with presentation counts from TaesTugp class
                global $wpdb;
                $years_table = $wpdb->prefix . 'presentation_years';
                $presentations_table = $wpdb->prefix . 'presentations';

                $years = $wpdb->get_results("
                    SELECT py.*, COUNT(p.id) as presentation_count
                    FROM $years_table py
                    LEFT JOIN $presentations_table p ON py.year_id = p.year_id
                    GROUP BY py.year_id
                    ORDER BY py.year DESC
                ");

                // Add image URLs to the results
                foreach ($years as $year) {
                    if (!empty($year->bg_img)) {
                        $year->bg_img_url = wp_get_attachment_image_url($year->bg_img, 'thumbnail');
                    }
                }

                echo Utils::get_template('presentations/presentation-years', ['years' => $years]);
            } else {
                echo '<div class="notice notice-error"><p>Presentations not found</p></div>';
            }
            ?>
        </div>
    </div>
</div>

<script>
    function menuClick(element) {
        // Remove active class from all menu items
        document.querySelectorAll('.menu-item').forEach(item => {
            item.classList.remove('active');
        });

        // Add active class to clicked menu
        element.classList.add('active');

        // Show loading indicator
        document.querySelector('.taes-content-main').innerHTML =
            '<div class="taes-loader"><div class="taes_loader"></div></div>';
    }

    // function afterContentLoad() {
    //     // Function to run after content is loaded
    //     if (document.getElementById('presentation-table')) {
    //         jQuery('#presentation-table').DataTable({
    //             paging: false,
    //             searching: false,
    //             ordering: true,
    //             info: false,
    //             lengthChange: false,
    //             columnDefs: [{
    //                     orderable: false,
    //                     targets: 4
    //                 }, // Disable ordering for actions column
    //                 {
    //                     orderable: true,
    //                     targets: '_all'
    //                 } // Enable ordering for all other columns
    //             ]
    //         });
    //     }
    // }
</script>