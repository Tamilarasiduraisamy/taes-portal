<?php
$tugp_menus = [
    'outage-report' => 'Outage Reports',
    'edit_report' => 'Add New Report',
];
?>
<div class="taes-wrap">
    <div class="taes-header">
        <?php echo Utils::back_button(); ?>
        <h1 class="title">Outage Reports</h1>
        <div class="taes-menu">
            <?php
            foreach ($tugp_menus as $key => $value) {
                $htmx_url = Utils::htmx_ajax_url([
                    'action' => 'load_outage_reports_contents',
                    'key' => $key,
                ]);
                $active_class = ($key === 'outage-report') ? 'active' : ''; // Set 'list' as active by default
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
            if (class_exists('TaesOutageReports')) {
                $outage_reports = new TaesOutageReports();
                $reports_data = $outage_reports->get_outage_reports_data(1, $outage_reports->per_page);
                $data = [
                    'reports' => $reports_data['reports'],
                    'total_pages' => $reports_data['total_pages'],
                    'current_page' => $reports_data['current_page'],
                    'total_reports' => $reports_data['total_reports'],
                ];
                echo Utils::get_template('outage-reports/outage-reports', $data);
            } else {
                echo '<div class="notice notice-error"><p>Outage Reports class not found. Please check your installation.</p></div>';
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
        // Load content by clicking the default menu item
        // let menuClass = document.querySelector(`.menu-outage-report`);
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
        document.querySelector(".taes-content-main").innerHTML = `<div class="taes-loader"><div class="taes_loader"></div></div>`;
    }

    function hideLoader() {
        // document.querySelector(".content-loader").classList.add("hidden");
    }

    // Function to open the modal
    function openModal() {
        document.getElementById('taes_modal').classList.add('active');
    }

    // Function to close the modal
    function closeModal() {
        document.getElementById('taes_modal').classList.remove('active');
    }

    function table_render() {
        // Initialize DataTable
        // jQuery('#outage-reports-table').DataTable({
        //     "paging": false,
        //     "searching": false,
        //     "info": false,
        //     "order": [[3, "desc"]],
        //     "columnDefs": [
        //         { "orderable": false, "targets": [4] }
        //     ]
        // });
    }
    // jQuery('#outage-reports-table').DataTable({
    //     "paging": false,
    //     "searching": false,
    //     "info": false,
    //     "order": [[3, "desc"]],
    //     "columnDefs": [
    //         { "orderable": false, "targets": [4] }
    //     ]
    // });
    document.getElementById('reloadButton').addEventListener('click', function() {
        window.location.reload();
    });
</script>