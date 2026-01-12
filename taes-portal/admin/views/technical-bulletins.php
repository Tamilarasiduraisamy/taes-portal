<?php
$tugp_menus = [
    'technical-bulletin' => 'Technical Bulletins',
    'edit_bulletin' => 'Add New Bulletin',
];
?>
<div class="taes-wrap">
    <div class="taes-header">
        <?php echo Utils::back_button(); ?>
        <h1 class="title">Technical Bulletins</h1>
        <div class="taes-menu">
            <?php
            foreach ($tugp_menus as $key => $value) {
                $htmx_url = Utils::htmx_ajax_url([
                    'action' => 'load_technical_bulletins_contents',
                    'key' => $key,
                ]);
                $active_class = ($key === 'technical-bulletin') ? 'active' : ''; // Set 'technical-bulletin' as active by default
                echo '<a href="#" id="reloadButton"
                hx-get="' . $htmx_url . '"
                hx-swap="innerHTML"
                hx-target=".taes-content-main"
                hx-trigger="click"
                onclick="menuClick(this)"
                hx-on="htmx:afterRequest:table_render()"
                class="menu-item menu-' . $key . ' ' . $active_class . '">' . $value . '</a>';
            }
            ?>
        </div>
    </div>
    <div class="taes-container">
        <div class="taes-sidebar">
            <!-- Sidebar content -->
        </div>
        <div class="taes-content-main">
            <!-- Initial content loaded directly -->
            <?php
            // Include the default "Technical Bulletins" view directly
            if (class_exists('TaesTechnicalBulletins')) {
                $bulletins = new TaesTechnicalBulletins();
                $bulletins_data = $bulletins->get_bulletins_data(1, $bulletins->per_page);
                $data = [
                    'bulletins' => $bulletins_data['bulletins'],
                    'total_pages' => $bulletins_data['total_pages'],
                    'current_page' => $bulletins_data['current_page'],
                    'total_bulletins' => $bulletins_data['total_bulletins'],
                ];
                echo Utils::get_template('technical-bulletins/technical-bulletins', $data);
            } else {
                echo '<div class="notice notice-error"><p>Technical Bulletins class not found. Please check your installation.</p></div>';
            }
            ?>
        </div>
    </div>
    <div class="content-loader">
        <div class="taes_loader"></div>
    </div>
</div>
<!-- Modal structure -->
<div class="modal-overlay" id="taes_modal">
    <div class="modal-content">
        <button class="close-btn" onclick="closeModal()">&times;</button>
        <!-- Modal content -->
        <div class="modal-body"></div>
    </div>
</div>
<script>
    // Modified to only initialize UI elements, not load content via AJAX
    document.addEventListener("DOMContentLoaded", loadContent);

    function loadContent() {
        // Content is already loaded by PHP
        hideLoader();
        // Initialize DataTable for the loaded content
        table_render();

        // Initialize the state for the initial view
        window.history.replaceState({
                content: document.querySelector(".taes-content-main").innerHTML,
                url: window.location.href,
                title: document.title,
                key: "technical-bulletin" // Save the key for menu highlighting
            },
            document.title,
            window.location.href
        );
    }

    function menuClick($this) {
        // Remove active class from all menu items
        let menuItems = document.querySelectorAll(".menu-item");
        menuItems.forEach(function(item) {
            item.classList.remove("active");
        });
        $this.classList.add("active");

        // Show loader while content is being loaded
        document.querySelector(".taes-content-main").innerHTML = `<div class="taes-loader"><div class="taes_loader "></div></div>`;
    }

    function hideLoader() {
        document.querySelector(".content-loader").classList.add("hidden");
    }

    function table_render() {
        // datatables implementation
        // if (jQuery('#tcb_table').length) {
        //     jQuery('#tcb_table').DataTable({
        //         "paging": false,
        //         "searching": false,
        //         "info": false,
        //         "order": [[4, "desc"]],
        //         "columnDefs": [
        //             { "orderable": false, "targets": [5] }
        //         ]
        //     });
        // }

        // Initialize any Select2 instances
        if (typeof jQuery !== "undefined" && jQuery('.select2').length) {
            jQuery('.select2').select2();
        }
    }

    function resetBulletinFilters() {
        document.getElementById('search').value = '';
        if (document.getElementById('unit')) {
            document.getElementById('unit').value = '';
            if (jQuery('#unit').hasClass('select2-hidden-accessible')) {
                jQuery('#unit').trigger('change');
            }
        }

        const url = `<?php echo Utils::htmx_ajax_url([
                            'action' => 'load_technical_bulletins_contents',
                            'key' => 'technical-bulletin'
                        ]); ?>`;

        htmx.ajax('GET', url, '.taes-content-main');
    }

    document.getElementById('reloadButton').addEventListener('click', function() {
        window.location.reload();
    });
</script>