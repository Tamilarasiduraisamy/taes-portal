<?php
$tugp_menus = [
    'users' => 'Email Request Changes ',
    // 'Approved User' => 'Approved User',
    // 'Declined User' => 'Declined User',
];
?>

<div class="taes-wrap">
    <div class="taes-header">
        <?php echo Utils::back_button(); ?>
        <h1 class="title">Email Request Changes </h1>
        <div class="taes-menu">
            <?php
            foreach ($tugp_menus as $key => $value) {
                $active_class = ($key === 'users') ? 'active' : ''; // Set 'users' as active by default
                $htmx_url = Utils::htmx_ajax_url([
                    'action' => 'load_user_contents',
                    'key' => $key,
                ]);
                // echo '<a href="#" hx-get="' . $htmx_url . '" hx-swap="innerHTML" hx-target=".taes-content-main" hx-trigger="click" onclick="ticketMenuClick(this)" class="menu-item menu-' . $key . ' ' . $active_class . '">' . $value . '</a>';
           
                           echo '<a href="#" hx-get="' . $htmx_url . '" hx-swap="innerHTML" hx-target=".taes-content-main" hx-trigger="click" onclick="ticketMenuClick(activeElement)" class="menu-item menu-' . $key . ' ' . $active_class . '">' . $value . '</a>';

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
            if (class_exists('TaesUser')) {
                $taesUser = new TaesUser();
                $users = $taesUser->get_users_data();
                $data = [
                    'users' => $users['results'],
                    'count' => $users['count'],
                    'total_pages' => $users['total_pages'],
                    'current_page' => 1,
                    'current_role' => '',
                    'search'  => ''
                ];
                echo Utils::get_template('users/email_change_users', $data);
            } else {
                echo '<div class="notice notice-error"><p>Users class not found. Please check your installation.</p></div>';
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
    // Load content after load the dom
    document.addEventListener("DOMContentLoaded", loadContent);

    function loadContent() {
        // // load content by clicking menu item
        // let menuClass = document.querySelector(`.menu-users`);
        // menuClass.click();

        hideLoader();
    }

/*function done on july 19*/
function ticketMenuClick(activeElement) {
    // Remove active class from all menu items
    const menuItems = document.querySelectorAll(".menu-item");
    menuItems.forEach(item => item.classList.remove("active"));
    
    // Add active class to the selected item
    activeElement.classList.add("active");
    
    // Show loading state in content area
    const contentMain = document.querySelector(".taes-content-main");
    if (contentMain) {
        contentMain.innerHTML = `
            <div class="taes-loader">
                <div class="taes_loader"></div>
            </div>
        `;
    }
}


    // function ticketMenuClick($this) {
    //     // remove active class from all menu items
    //     let menuItems = document.querySelectorAll(".menu-item");
    //     menuItems.forEach(function(item) {
    //         item.classList.remove("active");
    //     });
    //     $this.classList.add("active");
    //     document.querySelector(".taes-content-main").innerHTML = `<div class="taes-loader"><div class="
    //     taes_loader "></div></div>`;

    // }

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

    function removeFile(button) {
        const previewDiv = button.closest('.file-preview');
        previewDiv.innerHTML = '';
    }
</script>