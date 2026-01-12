<?php
$tugp_menus = [
    'oemmanual' => 'O&M Manuals',
    'edit_manual' => 'Add New Manual',
];
?>
<div class="taes-wrap">
    <div class="taes-header">
        <?php echo Utils::back_button(); ?>
        <h1 class="title">O&M Manuals</h1>
        <div class="taes-menu">
            <?php
            foreach ($tugp_menus as $key => $value) {
                $htmx_url = Utils::htmx_ajax_url([
                    'action' => 'load_oem_manuals_contents',
                    'key' => $key,
                ]);
                $active_class = ($key === 'oemmanual') ? 'active' : ''; // Set 'list' as active by default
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
            // Include the default "Units" view directly
            if (class_exists('TaesOEMManuals')) {
                $oem_manuals = new TaesOEMManuals();
                $manuals_data = $oem_manuals->get_oem_manuals_data(1, $oem_manuals->per_page);
                $data = [
                    'manuals' => $manuals_data['manuals'],
                    'total_pages' => $manuals_data['total_pages'],
                    'current_page' => $manuals_data['current_page'],
                    'total_manuals' => $manuals_data['total_manuals'],
                ];
                echo Utils::get_template('oem-manuals/oem-manuals', $data);
            } else {
                echo '<div class="notice notice-error"><p>Units class not found. Please check your installation.</p></div>';
            }
            ?>
        </div>
    </div>
    <!-- <div class="content-loader">
        <div class="taes_loader"></div>
    </div> -->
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
    // Load content after the DOM is loaded
    document.addEventListener("DOMContentLoaded", loadContent);

    function loadContent() {
        // // Load content by clicking the default menu item
        // let menuClass = document.querySelector(`.menu-oemmanual`);
        // if (menuClass) menuClass.click();
        hideLoader();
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

        // Push the current menu item to the history state
        const menuKey = $this.classList.contains("menu-oemmanual") ? "oemmanual" : "edit_manual";

        // Update the history state with the current menu
        history.pushState({
            key: menuKey
        }, "", window.location.href);

        // Load the content based on the menu clicked
        loadMenuContent(menuKey);
    }

    function loadMenuContent(menuKey) {
        // Dynamically create the correct URL with the `menuKey`
        let htmxUrl = "<?php echo Utils::htmx_ajax_url(['action' => 'load_oem_manuals_contents', 'key' => '']); ?>".replace('key=', 'key=' + menuKey);

        fetch(htmxUrl)
            .then(response => response.text())
            .then(html => {
                document.querySelector(".taes-content-main").innerHTML = html;
                table_render(); // Render the table if needed
            })
            .catch(error => console.error('Error loading content:', error));
    }

    function hideLoader() {
        // document.querySelector(".content-loader").classList.add("hidden");
    }

    // Listen to popstate events (when the back button is clicked)
    window.addEventListener('popstate', function(event) {
        if (event.state && event.state.key) {
            loadMenuContent(event.state.key);

            // Find and activate the menu item based on the state key
            let activeMenuItem = document.querySelector(`.menu-${event.state.key}`);
            if (activeMenuItem) {
                menuClick(activeMenuItem);
            }
        }
    });

    function table_render() {

        // Initialize DataTable or any other table rendering logic here
        // jQuery('#oem_manuals-table').DataTable({
        //     "paging": false,
        //     "searching": false,
        //     "info": false,
        //     "order": [[4, "desc"]],
        //     "columnDefs": [
        //         { "orderable": false, "targets": [4] }
        //     ] 
        // });
        // Add click handlers for edit and delete buttons
        // document.querySelectorAll('.edit-manual').forEach(button => {
        //     button.addEventListener('click', function(e) {
        //         e.preventDefault();
        //         const manualId = this.dataset.id;
        //         const htmxUrl = "<?php echo Utils::htmx_ajax_url(['action' => 'load_oem_manuals_contents', 'key' => 'edit_manual']); ?>" + "&manual_id=" + manualId;

        //         fetch(htmxUrl)
        //             .then(response => response.text())
        //             .then(html => {
        //                 document.querySelector(".taes-content-main").innerHTML = html;
        //             });
        //     });
        // });

        // document.querySelectorAll('.delete-manual').forEach(button => {
        //     button.addEventListener('click', function(e) {
        //         e.preventDefault();
        //         if (confirm('Are you sure you want to delete this manual?')) {
        //             const manualId = this.dataset.id;
        //             const deleteUrl = "<?php echo Utils::htmx_ajax_url(['action' => 'delete_manual']); ?>";

        //             fetch(deleteUrl, {
        //                     method: 'POST',
        //                     headers: {
        //                         'Content-Type': 'application/x-www-form-urlencoded',
        //                     },
        //                     body: 'manual_id=' + manualId + '&nonce=<?php echo wp_create_nonce("taes_nonce"); ?>'
        //                 })
        //                 .then(response => response.json())
        //                 .then(data => {
        //                     if (data.success) {
        //                         // Refresh the list
        //                         document.querySelector('.menu-oemmanual').click();
        //                     } else {
        //                         alert(data.data.message || 'Failed to delete manual');
        //                     }
        //                 });
        //         }
        //     });
        // });
    }

    // Back button handler
    document.querySelector('.back-button').addEventListener('click', function(e) {
        e.preventDefault();
        navigateBack();
    });
     document.getElementById('reloadButton').addEventListener('click', function() {
        window.location.reload();
    });
</script>