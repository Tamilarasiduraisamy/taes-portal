<?php
$tugp_menus = [
    'units' => 'Units',
    'new_unit' => 'Add New Unit',
];
?>
<div class="taes-wrap">
    <div class="taes-header">
        <?php echo Utils::back_button(); ?>
        <h1 class="title">Units</h1>
        <div class="taes-menu">
            <?php
            foreach ($tugp_menus as $key => $value) {
                $htmx_url = Utils::htmx_ajax_url([
                    'action' => 'load_units_contents',
                    'key' => $key,
                ]);
                $active_class = ($key === 'units') ? 'active' : ''; // Set 'units' as active by default
                echo '<a href="#" 
                hx-get="' . $htmx_url . '" 
                hx-swap="innerHTML" 
                hx-target=".taes-content-main" 
                hx-trigger="click" 
                onclick="ticketMenuClick(this)"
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
            // Include the default "Units" view directly
            if (class_exists('TaesUnits')) {
                $units = new TaesUnits();
                $units_data = $units->get_units_data(1, $units->per_page);
                $data = [
                    'units' => $units_data['units'],
                    'total_pages' => $units_data['total_pages'],
                    'current_page' => $units_data['current_page'],
                    'total_units' => $units_data['total_units'],
                ];
                echo Utils::get_template('units/units', $data);
            } else {
                echo '<div class="notice notice-error"><p>Units class not found. Please check your installation.</p></div>';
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
        // Add active class to the first menu item without triggering AJAX
        // Content is already loaded by PHP

        hideLoader();
    }

    function ticketMenuClick($this) {
        // remove active class from all menu items
        let menuItems = document.querySelectorAll(".menu-item");
        menuItems.forEach(function(item) {
            item.classList.remove("active");
        });
        $this.classList.add("active");
        document.querySelector(".taes-content-main").innerHTML = `<div class="taes-loader"><div class="
    taes_loader "></div></div>`;

    }

    function hideLoader() {
        document.querySelector(".content-loader").classList.add("hidden");
    }
    // Function to open the modal
    function openModal() {
        document.getElementById('taes_modal').classList.add('active');
    }

    // Function to close the modal
    function closeModal() {
        document.getElementById('taes_modal').classList.remove('active');
    }
</script>