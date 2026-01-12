<?php
// Enqueue the admin styles
wp_enqueue_style('taes-admin-style', plugins_url('admin/assets/css/admin-style.css', TAES_PORTAL_DIR));
?>

<div class="wrap">
    <div class="list-header">
        <?php if (!empty($filter['year'])): ?>
            <?php
            // Get the city for this year
            $year_city = '';
            foreach ($years as $year) {
                if ($year->year == $filter['year'] && !empty($year->city)) {
                    $year_city = $year->city;
                    break;
                }
            }
            ?>
            <div class="back-to-years">
                <a href="#"
                    hx-get="<?php echo admin_url('admin-ajax.php'); ?>"
                    hx-vals='{"action": "load_presentation_contents", "key": "years"}'
                    hx-target=".taes-content-main"
                    class="back-link">
                    <span class="dashicons dashicons-arrow-left-alt"></span>
                    Back to Years
                </a>
            </div>
            <h2>
                <?php echo esc_html($filter['year']); ?> Presentations
                <?php if (!empty($year_city)): ?>
                    <span class="year-city"><?php echo esc_html($year_city); ?></span>
                <?php endif; ?>
            </h2>
        <?php else: ?>
            <h1>All Presentations</h1>
        <?php endif; ?>
        <button class="page-title-action" onclick="loadPresentationForm()">Add New Presentation</button>
    </div>

    <div class="filter-section">
        <div class="filter-row">
            <div class="filter-item search-box">
                <span class="dashicons dashicons-search"></span>
                <input type="text"
                    name="search_filter"
                    id="search_filter"
                    class="filter-control search-input"
                    placeholder="Search presentations..."
                    value="<?php echo esc_attr(!empty($filter['search']) ? $filter['search'] : ''); ?>" />
            </div>

            <div class="filter-item">
                <label class="filter-label" for="year_filter">Year</label>
                <select name="year_filter"
                    id="year_filter"
                    class="filter-control"
                    value="<?php echo esc_attr(!empty($filter['year']) ? $filter['year'] : ''); ?>">
                    <option value="">All Years</option>
                    <?php foreach ($years as $year): ?>
                        <option value="<?php echo esc_attr($year->year); ?>"
                            <?php echo (!empty($filter['year']) && $filter['year'] == $year->year) ? 'selected' : ''; ?>>
                            <?php echo esc_html($year->year); ?> - <?php echo esc_html($year->city); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-item">
                <label class="filter-label" for="status_filter">Status</label>
                <select name="status_filter"
                    id="status_filter"
                    class="filter-control"
                    value="<?php echo esc_attr(!empty($filter['status']) ? $filter['status'] : ''); ?>">
                    <option value="">All Status</option>
                    <option value="active" <?php echo (!empty($filter['status']) && $filter['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo (!empty($filter['status']) && $filter['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
        </div>

        <div class="filter-actions">
            <button class="button button-primary"
                hx-get="<?php echo admin_url('admin-ajax.php'); ?>"
                hx-target=".taes-content-main"
                hx-include="#year_filter,#status_filter,#search_filter"
                hx-vals='{"action": "load_presentation_contents", "key": "list"}'
                hx-indicator="#filter-loading">
                <span>Apply Filters</span>
                <span id="filter-loading" class="htmx-indicator spinner is-active"></span>
            </button>
            <button class="button"
                hx-get="<?php echo admin_url('admin-ajax.php'); ?>"
                hx-target=".taes-content-main"
                hx-vals='{"action": "load_presentation_contents", "key": "list"}'>
                Reset
            </button>
        </div>

        <?php if (!empty($filter['year']) || !empty($filter['status']) || !empty($filter['search'])): ?>
            <div class="active-filters">
                <?php if (!empty($filter['search'])): ?>
                    <span class="filter-tag">
                        <span class="tag-label">Search:</span>
                        <?php echo esc_html($filter['search']); ?>
                        <button class="remove-tag" onclick="clearSearch()">×</button>
                    </span>
                <?php endif; ?>
                <?php if (!empty($filter['year'])): ?>
                    <span class="filter-tag">
                        <span class="tag-label">Year:</span>
                        <?php echo esc_html($filter['year']); ?>
                        <button class="remove-tag" onclick="clearYear()">×</button>
                    </span>
                <?php endif; ?>
                <?php if (!empty($filter['status'])): ?>
                    <span class="filter-tag">
                        <span class="tag-label">Status:</span>
                        <?php echo esc_html(ucfirst($filter['status'])); ?>
                        <button class="remove-tag" onclick="clearStatus()">×</button>
                    </span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="table-container">
        <table class="wp-list-table widefat fixed striped savior_presentation" id="presentation-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Year</th>
                    <th>City</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="presentations-table-body">
                <?php if (empty($presentations)): ?>
                    <tr>
						<td></td>
                        <td colspan="3" class="no-items">
                            <?php if (!empty($filter['year']) || !empty($filter['status']) || !empty($filter['search'])): ?>
                                No presentations found matching the selected filters.
                            <?php else: ?>
                                No presentations found. Click "Add New Presentation" to create one.
                            <?php endif; ?>
                        </td>
						<td></td>
						<td></td>
						<td></td>
						
                    </tr>
                <?php else: ?>
                    <?php foreach ($presentations as $presentation): ?>
                        <tr id="presentation-row-<?php echo esc_attr($presentation->id); ?>">
                            <td><?php echo esc_html($presentation->name); ?></td>
                            <td><?php echo esc_html($presentation->year); ?></td>
                            <td><?php echo esc_html($presentation->city); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo esc_attr($presentation->status); ?>">
                                    <?php echo esc_html(ucfirst($presentation->status)); ?>
                                </span>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <button class="action-button"
                                        hx-get="<?php echo admin_url('admin-ajax.php'); ?>"
                                        hx-vals='{"action": "load_presentation_contents", "key": "new", "id": <?php echo esc_js($presentation->id); ?>}'
                                        hx-target=".taes-content-main">
                                        <span class="dashicons dashicons-edit"></span>
                                        Edit
                                    </button>
                                    <span class="action-separator">|</span>
                                    <a href="<?php echo esc_url($presentation->url); ?>"
                                        target="_blank"
                                        class="action-button">
                                        <span class="dashicons dashicons-visibility"></span>
                                        View
                                    </a>
                                    <span class="action-separator">|</span>
                                    <button class="action-button delete"
                                        hx-post="<?php echo admin_url('admin-ajax.php'); ?>"
                                        hx-confirm="Are you sure you want to delete this presentation?"
                                        hx-vals='{"action": "delete_presentation", "id": <?php echo esc_js($presentation->id); ?>}'
                                        hx-swap="none"
                                        hx-on::after-request="handlePresentationDelete(event, <?php echo esc_js($presentation->id); ?>)">
                                        <span class="dashicons dashicons-trash"></span>
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if (!empty($pagination) && $pagination['pages'] > 1):
    global $wpdb;
     $presentations_table = $wpdb->prefix . 'presentations';
         $results = $wpdb->get_results("SELECT  COUNT(*) FROM $presentations_table ORDER BY year DESC");
        $count_result = $results[0]->{"COUNT(*)"};

        ?>
        <div class="tablenav bottom">
            <div class="tablenav-pages">
                <span class="displaying-num">
                    <?php //echo $pagination['total'] . ' ' . ($pagination['total'] === 1 ? 'item' : 'items'); ?>
                    <?php echo $count_result . ' ' . ($count_result === 1 ? 'item' : 'items'); ?>
                </span>

                <span class="pagination-links">
                    <?php if ($pagination['current_page'] > 1): ?>
                        <button class="tablenav-pages-navspan button"
                            hx-get="<?php echo admin_url('admin-ajax.php'); ?>"
                            hx-include="#year_filter,#status_filter,#search_filter"
                            hx-vals='{"action": "load_presentation_contents", "key": "list", "page": "1"}'
                            hx-target=".taes-content-main">
                            «
                        </button>
                        <button class="tablenav-pages-navspan button"
                            hx-get="<?php echo admin_url('admin-ajax.php'); ?>"
                            hx-include="#year_filter,#status_filter,#search_filter"
                            hx-vals='{"action": "load_presentation_contents", "key": "list", "page": "<?php echo $pagination['current_page'] - 1; ?>"}'
                            hx-target=".taes-content-main">
                            ‹
                        </button>
                    <?php else: ?>
                        <button class="tablenav-pages-navspan button" disabled>«</button>
                        <button class="tablenav-pages-navspan button" disabled>‹</button>
                    <?php endif; ?>

                    <span class="paging-input">
                        <span class="tablenav-paging-text">
                            <?php echo $pagination['current_page']; ?> of
                            <span class="total-pages"><?php echo $pagination['pages']; ?></span>
                        </span>
                    </span>

                    <?php if ($pagination['current_page'] < $pagination['pages']): ?>
                        <button class="tablenav-pages-navspan button"
                            hx-get="<?php echo admin_url('admin-ajax.php'); ?>"
                            hx-include="#year_filter,#status_filter,#search_filter"
                            hx-vals='{"action": "load_presentation_contents", "key": "list", "page": "<?php echo $pagination['current_page'] + 1; ?>"}'
                            hx-target=".taes-content-main">
                            ›
                        </button>
                        <button class="tablenav-pages-navspan button"
                            hx-get="<?php echo admin_url('admin-ajax.php'); ?>"
                            hx-include="#year_filter,#status_filter,#search_filter"
                            hx-vals='{"action": "load_presentation_contents", "key": "list", "page": "<?php echo $pagination['pages']; ?>"}'
                            hx-target=".taes-content-main">
                            »
                        </button>
                    <?php else: ?>
                        <button class="tablenav-pages-navspan button" disabled>›</button>
                        <button class="tablenav-pages-navspan button" disabled>»</button>
                    <?php endif; ?>
                </span>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    function loadPresentationForm(id = null) {
        const params = new URLSearchParams({
            action: 'load_presentation_contents',
            key: 'new'
        });

        if (id) {
            params.append('id', id);
        }

        const url = `<?php echo admin_url('admin-ajax.php'); ?>?${params.toString()}`;
        htmx.ajax('GET', url, '.taes-content-main');
    }

    function handlePresentationDelete(event, id) {
        if (event.detail.successful) {
            try {
                const response = JSON.parse(event.detail.xhr.response);
                if (response.success) {
                    const row = document.getElementById(`presentation-row-${id}`);
                    if (row) {
                        row.style.transition = 'opacity 0.3s ease-out';
                        row.style.opacity = '0';
                        setTimeout(() => {
                            row.remove();
                            // Check if table is empty after deletion
                            const tbody = document.getElementById('presentations-table-body');
                            if (!tbody.hasChildNodes()) {
                                tbody.innerHTML = `
                                <tr>
                                    <td colspan="5" class="no-items">
                                        No presentations found. Click "Add New Presentation" to create one.
                                    </td>
                                </tr>
                            `;
                            }
                        }, 300);
                    }
                } else {
                    alert(response.data.message);
                }
            } catch (error) {
                console.error('Error parsing response:', error);
                alert('Error processing delete response');
            }
        } else {
            alert('Failed to delete presentation');
        }
    }

    function clearSearch() {
        document.getElementById('search_filter').value = '';
        document.querySelector('.filter-actions .button-primary').click();
    }

    function clearYear() {
        document.getElementById('year_filter').value = '';
        document.querySelector('.filter-actions .button-primary').click();
    }

    function clearStatus() {
        document.getElementById('status_filter').value = '';
        document.querySelector('.filter-actions .button-primary').click();
    }

    // Add debounce to search input
    let searchTimeout;
    document.getElementById('search_filter').addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            document.querySelector('.filter-actions .button-primary').click();
        }, 500);
    });

function setupPresentationTable() {
    // Wait for jQuery and DataTables to be loaded
    if (typeof jQuery === 'undefined' || !jQuery.fn.DataTable) {
        console.log("jQuery or DataTables not loaded yet, retrying...");
        setTimeout(setupPresentationTable, 500);
        return;
    }

    const $ = jQuery;

    // Check if table exists and has data
    const table = $('#presentation-table');
    if (table.length === 0) {
        console.log('Table not found');
        return;
    }

    const tableBody = table.find('tbody');
    const hasData = tableBody.find('tr').length > 0 && 
                   !tableBody.find('.no-items').length;

    if (!hasData) {
        console.log('No data to initialize DataTable');
        return;
    }

    // Destroy existing DataTable if it exists
    if ($.fn.DataTable.isDataTable('#presentation-table')) {
        table.DataTable().destroy();
    }

    try {
        // Initialize DataTable
        table.DataTable({
            paging: true,
            searching: false,
            ordering: true,
            info: false,
            lengthChange: false,
         
            columnDefs: [
                { orderable: false, targets: [4] }, // Disable sorting on Actions column
                { searchable: false, targets: [4] }  // Disable searching on Actions column
            ],
            // language: {
            //     search: "Search presentations:",
            //     lengthMenu: "Show _MENU_ presentations per page",
            //     info: "Showing _START_ to _END_ of _TOTAL_ presentations",
            //     infoEmpty: "No presentations available",
            //     infoFiltered: "(filtered from _MAX_ total presentations)",
            //     paginate: {
            //         first: "First",
            //         last: "Last",
            //         next: "Next",
            //         previous: "Previous"
            //     }
            // },
            responsive: true,
            // Hide your existing filters when DataTables is active
            initComplete: function() {
                // Hide WordPress pagination and custom filters
                $('.tablenav.bottom').hide();
                // $('.filter-section').hide();
                console.log('DataTable initialized successfully');
            }
        });

    } catch (error) {
        console.error('Error initializing DataTable:', error);
    }
}


jQuery(document).ready(function() {
    setTimeout(setupPresentationTable, 100);
});

// Re-initialize after HTMX content updates
document.body.addEventListener("htmx:afterSwap", function (evt) {
    if (evt.detail.target.classList.contains("taes-content-main")) {
        setTimeout(setupPresentationTable, 200);
    }
});

document.body.addEventListener("htmx:afterSettle", function (evt) {
    if (evt.detail.target.classList.contains("taes-content-main")) {
        setTimeout(setupPresentationTable, 100);
    }
});

</script>

<style>
    .back-to-years {
        margin-bottom: 10px;
    }

    .back-link {
        display: inline-flex;
        align-items: center;
        text-decoration: none;
        color: #0073aa;
        font-weight: 500;
    }

    .back-link:hover {
        color: #0096dd;
        text-decoration: underline;
    }

    .back-link .dashicons {
        margin-right: 5px;
        font-size: 16px;
        line-height: 1.3;
    }

    .year-city {
        font-size: 0.8em;
        color: #555;
        font-weight: normal;
        margin-left: 10px;
    }
    
td a:not(:last-child) {
    padding-right: 5px;
    margin-right: 5px;
    border-right: none;
}

    /* Existing styles... */
</style>