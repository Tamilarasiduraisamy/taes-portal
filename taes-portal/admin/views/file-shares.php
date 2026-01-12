<?php
$tugp_menus = [
    'file-share' => 'File Shares',
];

// Enqueue HTMX history support script
Utils::enqueue_htmx_history_support();
?>
<div class="taes-wrap">
    <div class="taes-header">
        <?php echo Utils::back_button(); ?>
        <h1 class="title">File Shares</h1>
        <div class="taes-menu">
            <?php
            foreach ($tugp_menus as $key => $value) {
                $active_class = ($key === 'file-share') ? 'active' : '';
                $htmx_url = Utils::htmx_ajax_url([
                    'action' => 'load_file_share_contents',
                    'key' => $key,
                ]);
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
            // Include the default "File Shares" view directly
            if (class_exists('TaesFileShare')) {
                $file_shares = new TaesFileShare();
                $shares_data = $file_shares->get_file_shares_data(1, $file_shares->per_page);
                $data = [
                    'shares' => $shares_data['shares'],
                    'total_pages' => $shares_data['total_pages'],
                    'current_page' => $shares_data['current_page'],
                    'total_shares' => $shares_data['total_shares'],
                    'filters' => [],
                ];
                echo Utils::get_template('file-shares/file-shares', $data);
            } else {
                echo '<div class="notice notice-error"><p>File Shares class not found. Please check your installation.</p></div>';
            }
            ?>
        </div>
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
    // Load content after the DOM is loaded
    document.addEventListener("DOMContentLoaded", loadContent);

    function loadContent() {
        // Hide the loader
        hideLoader();

        // Initialize the data tables
        table_render();

        // Initialize the state for the initial view
        if (!window.history.state) {
            window.history.replaceState({
                    content: document.querySelector(".taes-content-main").innerHTML,
                    url: window.location.href,
                    title: document.title,
                    key: "file-share" // Save the key for menu highlighting
                },
                document.title,
                window.location.href
            );
        }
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
        if (document.querySelector(".content-loader")) {
            // document.querySelector(".content-loader").classList.add("hidden");
        }
    }

    function table_render() {
        // // This function can be used to initialize DataTables or add event handlers after content is loaded
        // if (typeof jQuery !== 'undefined' && jQuery('#file-shares-table').length > 0) {
        //     // Initialize DataTables
        //     if (!jQuery.fn.DataTable.isDataTable('#file-shares-table')) {
        //         jQuery('#file-shares-table').DataTable({
        //             paging: false,
        //             searching: false,
        //             info: false,
        //             ordering: true,
        //             responsive: true,
        //             order: [[4, 'desc']], // Default sort by date
        //             columnDefs: [
        //                 { orderable: true, targets: [0, 1, 2, 3, 4, 5] },
        //                 { orderable: false, targets: [6] },
        //                 { className: 'dt-body-left', targets: '_all' }
        //             ],
        //             language: {
        //                 emptyTable: "No file shares found"
        //             },
        //             dom: 't'
        //         });
        //     }
        // }
    }

    function openModal(content) {
        document.getElementById('taes_modal').classList.add('active');
        document.querySelector('.modal-body').innerHTML = content;
    }

    function closeModal() {
        document.getElementById('taes_modal').classList.remove('active');
        document.querySelector('.modal-body').innerHTML = '';
    }
     document.getElementById('reloadButton').addEventListener('click', function() {
        window.location.reload();
    });
</script>