<?php
if (!defined('ABSPATH')) {
    exit;
}

$filters = isset($filters) ? $filters : [];
// $current_page = isset($current_page) ? intval($current_page) : 1;
// $total_pages = isset($total_pages) ? intval($total_pages) : 1;
?>

<div class="taes-file-shares-container">
    <!-- Filters Section -->
    <div class="taes-filters">
        <form id="file-shares-filters" class="filter-form">
            <div class="filter-group">
                <input type="text"
                    name="search"
                    placeholder="Search..."
                    value="<?php echo isset($filters['search']) ? esc_attr($filters['search']) : ''; ?>"
                    class="regular-text">

                <select name="unit" class="regular-text select2" >
                    <option value="">All Units</option>
                    <?php
                    $units = get_posts([
                        'post_type' => 'taes_units',
                        'posts_per_page' => -1,
                        'orderby' => 'title',
                        'order' => 'ASC'
                    ]);
                    foreach ($units as $unit) {
                        $selected = isset($filters['unit']) && $filters['unit'] == $unit->ID ? 'selected' : '';
                   
                        $post_id =$unit->ID; // or $post->ID if you have the WP_Post object
// $unit_code = get_post_meta($post_id, 'unit_code', true);
//  if (empty($unit_code) || trim($unit_code) === '-') {
//                     continue;
//                     }

        $unit_code_field = get_field('unit_code', $unit->ID);

if (is_string($unit_code_field)) {
    $unit_code = trim($unit_code_field);
} elseif ($unit_code_field instanceof WP_User) {
    $unit_code = $unit_code_field->user_login; // or display_name
} elseif ($unit_code_field instanceof WP_Post) {
    $unit_code = get_post_meta($unit_code_field->ID, 'unit_code', true);
} else {
    $unit_code = ''; // fallback
}

echo $unit_code;

                        echo '<option value="' . esc_attr($unit->ID) . '" ' . $selected . '>' . esc_html($unit_code) . '</option>';
                    }
                    ?>
                </select>

               

                <button type="submit"
                    class="button button-primary"
                    hx-get="<?php echo Utils::htmx_ajax_url(['action' => 'load_file_share_contents', 'key' => 'file-share']); ?>"
                    hx-target=".taes-content-main"
                    hx-trigger="click"
                    hx-include="#file-shares-filters">
                    Apply Filters
                </button>

                <button type="button"
                    class="button"
                    onclick="resetFileShareFilters()">
                    Reset
                </button>
            </div>
        </form>
    </div>

    <!-- Table Section -->
    <table class="wp-list-table widefat fixed striped" id="file-shares-table">
        <thead>
            <tr>
                <th>Title</th>
                <th>Unit</th>
                <!-- <th>Category</th> -->
                <th>File</th>
                <th>Shared By</th>
                <th>Date Uploaded</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="shares-table-body">
            <?php foreach ($shares as $share): ?>
                <tr id="share-row-<?php echo esc_attr($share['id']); ?>">
                    <td>
                        <a href="<?php echo esc_url($share['file_url']); ?>"
                            target="_blank">
                            <?php echo !empty($share['title']) ? esc_html($share['title']) : '-'; ?>
                        </a>
                    </td>
                   <?php  
                      $post_id =$share['unit_ids']; // or $post->ID if you have the WP_Post object
$unit_code = get_post_meta($post_id, 'unit_code', true);

// echo $unit_code;
              
                    ?>
                    <!-- <td><?php echo esc_html($share['unit_names']); ?></td> -->
                    <td><?php echo esc_html($unit_code); ?></td>
                    <!-- <td><?php //echo esc_html($share['unit_name_new']); ?></td> -->

                    <!-- <td><?php //echo esc_html($share['category_name']); ?></td> -->
                    <td>
                        <?php if (!empty($share['file_url'])): ?>
                            <a href="<?php echo esc_url($share['file_url']); ?>"
                                class="button button-small"
                                download>
                                Download
                            </a>
                        <?php endif; ?>
                    </td>
                    <td><?php echo esc_html($share['shared_by']); ?></td>
                    <?php    $sharedate = date("m-d-Y", strtotime($share['date'])); ?>
                    <td><?php echo esc_html($sharedate); ?></td>
                    <td>
                        <button type="button"
                            class="button button-small delete-share"
                            onclick="deleteShare(<?php echo esc_js($share['id']); ?>)">
                            Delete
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

  
</div>
<!-- Toaster notification container -->
<div id="taes-toaster-container"></div>
 <link rel="stylesheet" href=
"https://cdn.datatables.net/1.10.22/css/jquery.dataTables.min.css" />

   

      <!-- Datatable plugin JS library file -->
     <script type="text/javascript" src=
"https://cdn.datatables.net/1.10.22/js/jquery.dataTables.min.js">
     </script>
<script>
    // function deleteShare(shareId) {
    //     if (!confirm('Are you sure you want to delete this file share?')) {
    //         return;
    //     }

    //     const data = new FormData();
    //     data.append('action', 'delete_file_share');
    //     data.append('share_id', shareId);

    //     fetch(ajaxurl, {
    //             method: 'POST',
    //             body: data,
    //             credentials: 'same-origin'
    //         })
    //         .then(response => response.json())
    //         .then(data => {
    //             if (data.success) {
    //                 const row = document.getElementById('share-row-' + shareId);
    //                 if (row) {
    //                     row.remove();
    //                 }
    //             } else {
    //                 alert('Failed to delete file share: ' + data.data.message);
    //             }
    //         })
    //         .catch(error => {
    //             console.error('Error:', error);
    //             alert('An error occurred while deleting the file share.');
    //         });
    // }
function deleteShare(shareId) {
    if (!confirm('Are you sure you want to delete this file share?')) {
        return;
    }

    const data = new FormData();
    data.append('action', 'delete_file_share');
    data.append('share_id', shareId);

    fetch(ajaxurl, {
            method: 'POST',
            body: data,
            credentials: 'same-origin'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const row = document.getElementById('share-row-' + shareId);
                if (row) {
                    row.remove();
                }
                // Show success message
                alert('File share deleted successfully!');
                window.location.reload();
               
                
            } else {
                alert('Failed to delete file share: ' + data.data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while deleting the file share.');
        });
}
    function resetFileShareFilters() {
        // Reset all form inputs
        const form = document.getElementById('file-shares-filters');
        const inputs = form.querySelectorAll('input, select');
        inputs.forEach(input => {
            input.value = '';
        });

        // Trigger the filter submission
        const submitButton = form.querySelector('button[type="submit"]');
        const htmxGet = submitButton.getAttribute('hx-get');
        htmx.ajax('GET', htmxGet, {
            target: '.taes-content-main',
            source: form
        });
    }
    // Toaster notification function
    function showToast(message, type = 'success', duration = 3000) {
        const container = document.getElementById('taes-toaster-container');
        const toast = document.createElement('div');
        toast.className = `taes-toast ${type}`;
        toast.innerHTML = `
            <div class="toast-content">
                <span class="toast-message">${message}</span>
                <button class="toast-close" onclick="document.getElementById('id01').style.display='none'">&times;</button>
            </div>
        `;

        container.appendChild(toast);

        // Show the toast with animation
        setTimeout(() => {
            toast.classList.add('show');
        }, 10);

        // Auto-remove after duration
        const timeout = setTimeout(() => {
            removeToast(toast);
        }, duration);

        // Allow manual close
        toast.querySelector('.toast-close').addEventListener('click', () => {
            clearTimeout(timeout);
            removeToast(toast);
        });
    }

    function removeToast(toast) {
        toast.classList.remove('show');
        toast.classList.add('hide');

        // Remove from DOM after animation completes
        setTimeout(() => {
            toast.remove();
        }, 300);
    }

    function afterSubmitForm(event) {
        event.preventDefault();
        showToast("Fileshare  deleted successfully!");
        setTimeout(() => {
            document.querySelector('.menu-users').click();
        }, 1000); // Wait for toast to be visible before navigating
    }
    
//   jQuery('#file-shares-table').DataTable({
//         "paging": false,
//         "searching": true,
//         "ordering": true,
//         "info": false,
//         "lengthChange": false,
//          "columnDefs": [
//             { "orderable": false, "targets": [3] } // Disables sorting for the first two columns (index 0 and 1)
//         ]
//     });
function initFileSharesTable() {
    if (jQuery.fn.DataTable.isDataTable('#file-shares-table')) {
        jQuery('#file-shares-table').DataTable().destroy();
    }
    jQuery('#file-shares-table').DataTable({
        paging: true,
        searching: false,
        ordering: true,
        info: true,
        lengthChange: false,
        columnDefs: [
            { orderable: false, targets: [5] } // Disable sorting for column index 3
        ]
    });
}

// ✅ Run on page load
jQuery(document).ready(function () {
    initFileSharesTable();
});

// // ✅ Re-run after HTMX replaces content
// document.body.addEventListener('htmx:afterSwap', function (evt) {
//     if (evt.target.querySelector('#file-shares-table')) {
//         initFileSharesTable();
//     }
// });
document.addEventListener('DOMContentLoaded', function() {
        jQuery('.select2').select2();
    });


</script>

<style>
    .taes-file-shares-container {
        padding: 20px;
    }

    .taes-filters {
        margin-bottom: 20px;
        background: #fff;
        padding: 15px;
        border: 1px solid #ddd;
        border-radius: 4px;
    }

    .filter-form {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .filter-group {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: nowrap;
        width: 100%;
    }

    .filter-group>* {
        margin: 0;
        height: 35px;
    }

    .filter-group input[type="text"],
    .filter-group select,
    .filter-group input[type="date"] {
        flex: 1;
        min-width: 150px;
    }

    .filter-group button {
        white-space: nowrap;
    }

    @media (max-width: 1200px) {
        .filter-group {
            flex-wrap: wrap;
        }

        .filter-group>* {
            flex: 1 1 calc(33.333% - 10px);
        }

        .filter-group button {
            flex: 0 1 auto;
        }
    }

    .wp-list-table th {
        font-weight: 600;
    }

    .tablenav-pages {
        margin-top: 20px;
        text-align: right;
    }

    .tablenav-pages .pagination-links {
        display: inline-flex;
        gap: 5px;
    }

    .tablenav-pages a,
    .tablenav-pages span {
        padding: 3px 8px;
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 3px;
        text-decoration: none;
    }

    .tablenav-pages span.current {
        background: #0073aa;
        color: #fff;
        border-color: #0073aa;
    }
      div#file-shares-table_wrapper {
    background: #fff;
    border: 1px solid #c3c4c7;
    box-shadow: 0 1px 1px rgba(0, 0, 0, .04);
    border-radius: 4px;
    overflow: hidden;
    margin-bottom: 1.5rem;
}
input.regular-text
 {
    margin-top: 12px;
}
/* Toaster notification styles */
    #taes-toaster-container {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        max-width: 300px;
    }

    .taes-toast {
        background-color: #fff;
        color: #333;
        margin-bottom: 10px;
        border-radius: 4px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        overflow: hidden;
        transform: translateX(120%);
        transition: all 0.3s ease;
        border-left: 4px solid #4CAF50;
    }

    .taes-toast.error {
        border-left-color: #f44336;
        display:block!important;
    }

    .taes-toast.warning {
        border-left-color: #ff9800;
    }

    .taes-toast.info {
        border-left-color: #2196F3;
    }

    .taes-toast.show {
        transform: translateX(0);
    }

    .taes-toast.hide {
        transform: translateX(120%);
    }

    .toast-content {
        padding: 12px 35px 12px 15px;
        position: relative;
    }

    .toast-message {
        margin: 0;
        display: block;
    }

    .toast-close {
        position: absolute;
        top: 8px;
        right: 8px;
        background: none;
        border: none;
        cursor: pointer;
        font-size: 16px;
        opacity: 0.6;
        padding: 0;
        height: 20px;
        width: 20px;
        line-height: 1;
    }

    .toast-close:hover {
        opacity: 1;
    }

</style>
