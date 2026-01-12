<?php

class Taes_Portal_Admin
{
    public $namespace = '';
    public function __construct()
    {
        $this->load_files();
        $this->run_admin();
        add_action('admin_enqueue_scripts', [$this, 'load_admin_scripts']);
        add_action('admin_menu', [$this, 'admin_menu_pages']);
        add_action('admin_body_class', [$this, 'body_class']);

        add_action('admin_head', [$this, 'head_styles']);
    }

    public function head_styles()
    {
        ob_start();
        if (file_exists(TAES_PORTAL_DIR . 'admin/assets/css/extra.css')) {
            echo '<style>' . file_get_contents(TAES_PORTAL_DIR . 'admin/assets/css/extra.css') . '</style>';
        }
        echo ob_get_clean();
    }

    public function load_files()
    {
        require_once TAES_PORTAL_DIR . 'admin/class-ticket.php';
        require_once TAES_PORTAL_DIR . 'admin/class-tugp.php';
        require_once TAES_PORTAL_DIR . 'admin/class-units.php';
        require_once TAES_PORTAL_DIR . 'admin/class-oem-manuals.php';
        require_once TAES_PORTAL_DIR . 'admin/class-outage-reports.php';
        require_once TAES_PORTAL_DIR . 'admin/class-technical-bulletins.php';
        require_once TAES_PORTAL_DIR . 'admin/class-unit-part-lists.php';
        require_once TAES_PORTAL_DIR . 'admin/class-users.php';
        require_once TAES_PORTAL_DIR . 'admin/class-file-share.php';
        require_once TAES_PORTAL_DIR . 'admin/class-tbexport.php';
    }

    public function run_admin()
    { 
        new TaesTickets();
         new TaesTugp();
        new TaesUnits();
        new TaesOEMManuals();
        new TaesOutageReports();
        new TaesTechnicalBulletins();
        new TaesUnitPartLists();
        new TaesUser();
        new TaesFileShare();
    }

    public function body_class($classes)
    {
        // Define the screens you want to check
        $screens = [
            'toplevel_page_taes-portal',
        ];

        // Get the current screen
        $current_screen = get_current_screen();

        // Check if the current screen is in the defined screens
        // if (in_array($current_screen->id, $screens)) {
        //     // Add your custom class
        //     $classes .= ' folded';
        // }

        return $classes;
    }

    public function admin_menu_pages()
    {
        add_menu_page('TAES Portal', 'TAES Portal', 'manage_options', 'taes-portal', [$this, 'taes_portal_admin_page'], 'dashicons-admin-site', 3);

        // Add submenus
        $submenus = [
            ['Support Tickets', 'taes-tickets', 'taes_tickets_admin_page'],
            ['Presentations', 'taes-presentations', 'taes_presentations_admin_page'],
            ['Units', 'taes-units', 'taes_units_admin_page'],
            ['O&M Manuals', 'taes-oem-manuals', 'taes_oem_manuals_admin_page'],
            ['Outage Report', 'taes-outage-report', 'taes_or_admin_page'],
            ['Technical Bulletins', 'taes-tb', 'taes_tb_admin_page'],
            ['Unit Parts Lists', 'taes-upl', 'taes_upl_admin_page'],
            ['File Shares', 'taes-fs', 'taes_fs_admin_page'],
            ['Users', 'taes-users', 'taes_users_admin_page'],
        ];

        foreach ($submenus as $submenu) {
            add_submenu_page(
                'taes-portal',
                $submenu[0],
                $submenu[0],
                'manage_options',
                $submenu[1],
                [$this, $submenu[2]]
            );
        }

        // add_submenu_page('taes-portal', 'Tickets', 'Tickets', 'manage_options', 'taes-tickets', [$this, 'taes_tickets_admin_page']);
        // add_submenu_page('taes-portal', 'Presentations', 'Presentations', 'manage_options', 'taes-presentations', [$this, 'taes_presentations_admin_page']);
        // add_submenu_page('taes-portal', 'Units', 'Units', 'manage_options', 'taes-units', [$this, 'taes_units_admin_page']);
        // add_submenu_page('taes-portal', 'Users', 'Users', 'manage_options', 'taes-users', [$this, 'taes_users_admin_page']);

        // remove few pages
        remove_menu_page('edit.php?post_type=taes_tugp');
        remove_menu_page('edit.php?post_type=taes_support');
        remove_menu_page('edit.php?post_type=taes_units');
        remove_menu_page('users.php');
        $remove_menus = [
            'edit.php?post_type=taes_tugp',
            'edit.php?post_type=taes_support',
            'edit.php?post_type=taes_units',
            'users.php',
            'edit.php?post_type=oemmanual',
            'edit.php?post_type=outage-report',
            'edit.php?post_type=technical-bulletin',
            'edit.php?post_type=unit-parts-list',
            'edit.php?post_type=file-share',
        ];
        foreach ($remove_menus as $menu) {
            remove_menu_page($menu);
        }
        // remove_submenu_page('taes-portal', 'taes-portal');
    }

    public function taes_portal_admin_page()
    {
        require_once TAES_PORTAL_DIR . 'admin/views/portal.php';
    }

    public function taes_tickets_admin_page()
    {
        require_once TAES_PORTAL_DIR . 'admin/views/tickets.php';
    }

    public function taes_presentations_admin_page()
    {
        require_once TAES_PORTAL_DIR . 'admin/views/presentations.php';
    }

    public function taes_units_admin_page()
    {
        require_once TAES_PORTAL_DIR . 'admin/views/units.php';
    }

    public function taes_users_admin_page()
    {
        require_once TAES_PORTAL_DIR . 'admin/views/users.php';
    }

    public function taes_oem_manuals_admin_page()
    {
        require_once TAES_PORTAL_DIR . 'admin/views/oem-manuals.php';
    }

    public function taes_or_admin_page()
    {
        require_once TAES_PORTAL_DIR . 'admin/views/outage-reports.php';
    }

    public function taes_tb_admin_page()
    {
        require_once TAES_PORTAL_DIR . 'admin/views/technical-bulletins.php';
    }

    public function taes_upl_admin_page()
    {
        require_once TAES_PORTAL_DIR . 'admin/views/unit-part-lists.php';
    }

    public function taes_fs_admin_page()
    {
        require_once TAES_PORTAL_DIR . 'admin/views/file-shares.php';
    }

    /**
     * @param $screen
     */
    public function load_admin_scripts($screen)
    {
        $screens = [
            'toplevel_page_taes-portal',
            'taes-portal_page_taes-tickets',
            'taes-portal_page_taes-support',
            'taes-portal_page_taes-presentations',
            'taes-portal_page_taes-units',
            'taes-portal_page_taes-oem-manuals',
            'taes-portal_page_taes-outage-report',
            'taes-portal_page_taes-tb',
            'taes-portal_page_taes-fs',
            'taes-portal_page_taes-upl',
            'taes-portal_page_taes-users',
        ];

        // Always load extra styles
        wp_enqueue_style('taes_portal_extra', TAES_PORTAL_URL . 'admin/assets/css/extra.css', [], '1.0.0');

        if (in_array($screen, $screens)) {
            // Core Styles
            wp_enqueue_style('taes_portal_global', TAES_PORTAL_URL . 'admin/assets/css/global-admin.css', [], '1.0.0');
            wp_enqueue_style('taes_portal_dashboard', TAES_PORTAL_URL . 'admin/assets/css/dashboard.css', [], '1.0.0');
            wp_enqueue_style('taes_portal_admin', TAES_PORTAL_URL . 'admin/assets/css/admin-style.css', [], '1.0.0');

            // Third-party Styles
            wp_enqueue_style('intl-tel-input',  '//cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/css/intlTelInput.min.css', [], '17.0.8');
            wp_enqueue_style('taes_portal_datatables', TAES_PORTAL_URL . 'admin/assets/css/datatables.min.css', [], '2.1.8');
            wp_enqueue_style('taes_portal_dropzone', TAES_PORTAL_URL . 'admin/assets/css/dropzone.min.css', [], '6.0.0');
            wp_enqueue_style('taes_portal_toastr', TAES_PORTAL_URL . 'admin/assets/css/toastr.min.css', [], '2.1.3');
            wp_enqueue_style('taes_portal_select2', TAES_PORTAL_URL . 'admin/assets/css/select2.min.css', [], '4.1.0');

            // Feature-specific Styles
            if ($screen === 'taes-portal_page_taes-presentations') {
                wp_enqueue_style('taes_portal_presentations', TAES_PORTAL_URL . 'admin/assets/css/taes-presentations.css', ['taes_portal_admin'], '1.0.0');
            }

            // Core Scripts
            wp_enqueue_media();
            wp_enqueue_script('taes_htmx', TAES_PORTAL_URL . 'admin/assets/js/htmx.min.js', [], '2.0.0', true);

            // Third-party Scripts
            wp_enqueue_script('intl-tel-input', '//cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/intlTelInput.min.js', [], '17.0.8', true);
            wp_enqueue_script('taes_portal_dropzone', TAES_PORTAL_URL . 'admin/assets/js/dropzone.min.js', [], '6.0.0', true);
            wp_enqueue_script('taes_portal_select2', TAES_PORTAL_URL . 'admin/assets/js/select2.min.js', ['jquery'], '4.1.0', true);
            wp_enqueue_script('taes_portal_toastr', TAES_PORTAL_URL . 'admin/assets/js/toastr.min.js', ['jquery'], '2.1.3', true);
            wp_enqueue_script('taes_portal_datatables', TAES_PORTAL_URL . 'admin/assets/js/datatables.min.js', ['jquery'], '2.1.8', true);
            wp_enqueue_script('taes_portal_htmx_history_support', TAES_PORTAL_URL . 'assets/js/htmx-history-support.js', ['jquery', 'taes_htmx'], '1.0.0', true);
            // Admin Scripts (with dependencies)
            wp_enqueue_script(
                'taes_portal_admin',
                TAES_PORTAL_URL . 'admin/assets/js/admin-script.js',
                ['jquery', 'taes_htmx', 'taes_portal_datatables', 'taes_portal_select2', 'taes_portal_toastr'],
                '1.0.0',
                true
            );

            // Localize admin script
            wp_localize_script('taes_portal_admin', 'taesPortal', [
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('taes_portal'),
            ]);
        }
    }
}
