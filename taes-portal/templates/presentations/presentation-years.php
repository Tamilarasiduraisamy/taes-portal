<?php
wp_enqueue_style('taes-admin-style', plugins_url('admin/assets/css/admin-style.css', TAES_PORTAL_DIR));
wp_enqueue_style('taes-presentations', plugins_url('admin/assets/css/presentations.css', TAES_PORTAL_DIR));
?>

<div class="wrap">
    <div class="list-header">
        <h1>Presentation Years</h1>
        <?php if (current_user_can('manage_options')): ?>
            <button class="page-title-action" onclick="toggleYearForm()">Add New Year</button>
        <?php endif; ?>
    </div>

    <?php if (current_user_can('manage_options')): ?>
        <div class="content-box" id="year-form-container" style="display: none;">
            <form id="year_form"
                class="wp-admin-form"
                hx-post="<?php echo admin_url('admin-ajax.php'); ?>"
                hx-swap="none"
                hx-on::before-request="return validateForm()"
                hx-on::after-request="handleFormResponse(event)">
                <input type="hidden" name="action" value="save_presentation_year">
                <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('taes_portal'); ?>">
                <input type="hidden" name="year_id" id="year_id">

                <div class="form-grid">
                    <div class="form-column">
                        <div class="form-field">
                            <label for="year">Year</label>
                            <input type="number"
                                name="year"
                                id="year"
                                class="regular-text"
                                required
                                min="1900"
                                max="2100">
                        </div>

                        <div class="form-field">
                            <label for="city">City</label>
                            <input type="text"
                                name="city"
                                id="city"
                                class="regular-text">
                        </div>

                        <div class="form-field">
                            <label for="description">Description</label>
                            <textarea name="description"
                                id="description"
                                rows="3"
                                class="regular-text"></textarea>
                        </div>
                    </div>

                    <div class="form-column">
                        <div class="form-field">
                            <label for="bg_img">Background Image</label>
                            <div class="media-upload">
                                <input type="hidden" name="bg_img" id="bg_img">
                                <div id="bg_img_preview" class="image-preview"></div>
                                <div class="button-group">
                                    <button type="button" class="button" id="upload_bg_img">
                                        <span class="dashicons dashicons-upload"></span>
                                        Select Image
                                    </button>
                                    <button type="button"
                                        class="button remove-btn"
                                        id="remove_bg_img"
                                        style="display: none;">
                                        <span class="dashicons dashicons-trash"></span>
                                        Remove
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="button button-primary">Save Year</button>
                    <button type="button" class="button" onclick="toggleYearForm()">Cancel</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Year grid layout for user-friendly navigation -->
    <div class="years-grid-container">
        <?php foreach ($years as $year): 
            // echo '<pre>';
            // print_r($year);
            // echo '</pre>';
            ?>
            <div class="year-card"
                hx-get="<?php echo admin_url('admin-ajax.php'); ?>"
                hx-vals='{"action": "load_presentation_contents", "key": "list", "year_filter": "<?php echo esc_attr($year->year); ?>"}'
                hx-target=".taes-content-main">
                <div class="year-card-img" <?php if (!empty($year->bg_img_url)): ?>style="background-image: url('<?php echo esc_url($year->bg_img_url); ?>');" <?php endif; ?>>
                    <div class="year-overlay">
                        <h3 class="year-title"><?php echo esc_html($year->year); ?></h3>
                        <?php if (!empty($year->city)): ?>
                            <div class="year-location"><?php echo esc_html($year->city); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="year-card-content">
                    <?php if (!empty($year->description)): ?>
                        <p class="year-description"><?php echo esc_html($year->description); ?></p>
                    <?php endif; ?>
                    <div class="presentation-count">
                        <?php echo isset($year->presentation_count) ? esc_html($year->presentation_count) : '0'; ?> Presentations
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php //if (current_user_can('manage_options')): ?>
        <div class="content-box mt-4" id="years-table-container">
            <h3>Manage Years</h3>
            <table class="wp-list-table widefat fixed striped" id="years-table">
                <thead>
                    <tr>
                        <!-- <th class="column-thumb">Background</th> -->
                        <th class="column-year">Year</th>
                        <th>City</th>
                        <th>Description</th>
                        <th class="column-count">Presentations</th>
                        <th class="column-actions">Actions</th>
                    </tr>
                </thead>
                <tbody id="years-table-body">
                    <?php foreach ($years as $year): ?>
                        <tr id="year-row-<?php echo esc_attr($year->year_id); ?>">
                            <!-- <td class="thumb-cell">
                                <?php if (!empty($year->bg_img)): ?>
                                    <?php $img_url = wp_get_attachment_image_url($year->bg_img, 'thumbnail'); ?>
                                    <?php if ($img_url): ?>
                                        <img src="<?php echo esc_url($img_url); ?>"
                                            alt="Background"
                                            class="thumb">
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td> -->
                            <td><?php echo esc_html($year->year); ?></td>
                            <td><?php echo esc_html($year->city); ?></td>
                            <td><?php echo esc_html($year->description); ?></td>
                            <td class="text-center"><?php echo isset($year->presentation_count) ? esc_html($year->presentation_count) : '0'; ?></td>
                            <td>
                                <div class="row-actions">
                                    <button class="action-button"
                                        onclick="editYear(<?php echo esc_js(json_encode($year)); ?>)">
                                        <span class="dashicons dashicons-edit"></span>
                                        Edit
                                    </button>
                                    <span class="action-separator">|</span>
                                    <button class="action-button delete"
                                        hx-post="<?php echo admin_url('admin-ajax.php'); ?>"
                                        hx-confirm="Are you sure you want to delete this year? This will only work if there are no presentations associated with it."
                                        hx-vals='{"action": "delete_presentation_year", "nonce": "<?php echo wp_create_nonce('taes_portal'); ?>", "year_id": <?php echo esc_js($year->year_id); ?>}'
                                        hx-swap="none"
                                        hx-on::after-request="handleDeleteResponse(event, <?php echo esc_js($year->year_id); ?>)">
                                        <span class="dashicons dashicons-trash"></span>
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php //endif; ?>
</div>
 
<!-- <script type="text/javascript" src="https://cdn.datatables.net/1.10.8/js/jquery.dataTables.min.js"></script> -->
<!-- Datatable plugin CSS file -->
    <link rel="stylesheet" href=
"https://cdn.datatables.net/1.10.22/css/jquery.dataTables.min.css" />

     <!-- jQuery library file -->
     <!-- <script type="text/javascript" 
     src="https://code.jquery.com/jquery-3.5.1.js">
     </script> -->

      <!-- Datatable plugin JS library file -->
     <script type="text/javascript" src=
"https://cdn.datatables.net/1.10.22/js/jquery.dataTables.min.js">
     </script>

<script>
    jQuery(document).ready(function($) {
        var mediaUploader;

        $('#upload_bg_img').click(function(e) {
            e.preventDefault();

            if (mediaUploader) {
                mediaUploader.open();
                return;
            }

            mediaUploader = wp.media({
                title: 'Choose Background Image',
                button: {
                    text: 'Use this image'
                },
                multiple: false
            });

            mediaUploader.on('select', function() {
                var attachment = mediaUploader.state().get('selection').first().toJSON();
                $('#bg_img').val(attachment.id);
                $('#bg_img_preview').html('<img src="' + attachment.url + '" alt="Preview">');
                $('#remove_bg_img').show();
            });

            mediaUploader.open();
        });

        $('#remove_bg_img').click(function() {
            $('#bg_img').val('');
            $('#bg_img_preview').html('');
            $(this).hide();
        });
    });

    function toggleYearForm() {
        var formContainer = document.getElementById('year-form-container');
        if (formContainer.style.display === 'none') {
            formContainer.style.display = 'block';
        } else {
            formContainer.style.display = 'none';
            resetYearForm();
        }
    }

    function resetYearForm() {
        document.getElementById('year_form').reset();
        document.getElementById('year_id').value = '';
        document.getElementById('bg_img_preview').innerHTML = '';
        document.getElementById('remove_bg_img').style.display = 'none';
    }

    function validateForm() {
        var year = document.getElementById('year').value;
        if (!year) {
            alert('Year is required');
            return false;
        }
        return true;
    }

    function editYear(yearData) {
        // Fill the form with year data
        document.getElementById('year_id').value = yearData.year_id;
        document.getElementById('year').value = yearData.year;
        document.getElementById('city').value = yearData.city || '';
        document.getElementById('description').value = yearData.description || '';

        // Show the form
        document.getElementById('year-form-container').style.display = 'block';

        // Handle the background image
        if (yearData.bg_img) {
            document.getElementById('bg_img').value = yearData.bg_img;
            if (yearData.bg_img_url) {
                document.getElementById('bg_img_preview').innerHTML =
                    `<img src="${yearData.bg_img_url}" alt="Preview">`;
                document.getElementById('remove_bg_img').style.display = 'block';
            }
        } else {
            document.getElementById('bg_img').value = '';
            document.getElementById('bg_img_preview').innerHTML = '';
            document.getElementById('remove_bg_img').style.display = 'none';
        }

        // Scroll to the form
        document.getElementById('year-form-container').scrollIntoView({
            behavior: 'smooth'
        });
    }

    function handleFormResponse(event) {
        if (event.detail.successful) {
            const response = JSON.parse(event.detail.xhr.response);
            console.log('Response:', response);

            if (response.success && response.data && response.data.data) {
                const yearData = response.data.data;

                const bgImgHtml = yearData.bg_img_url ?
                    `<img src="${yearData.bg_img_url}" alt="Background" class="thumb">` :
                    '';

                const row = `
                <tr id="year-row-${yearData.year_id}">
                    <td class="thumb-cell">${bgImgHtml}</td>
                    <td>${yearData.year}</td>
                    <td>${yearData.city || ''}</td>
                    <td>${yearData.description || ''}</td>
                    <td class="text-center">0</td>
                    <td>
                        <div class="row-actions">
                            <button class="action-button" onclick='editYear(${JSON.stringify(yearData)})'>
                                <span class="dashicons dashicons-edit"></span>
                                Edit
                            </button>
                            <span class="action-separator">|</span>
                            <button class="action-button delete" 
                                    hx-post="<?php echo admin_url('admin-ajax.php'); ?>"
                                    hx-confirm="Are you sure you want to delete this year?"
                                    hx-vals='{"action": "delete_presentation_year", "nonce": "<?php echo wp_create_nonce('taes_portal'); ?>", "year_id": ${yearData.year_id}}'
                                    hx-swap="none"
                                    hx-on::after-request="handleDeleteResponse(event, ${yearData.year_id})">
                                <span class="dashicons dashicons-trash"></span>
                                Delete
                            </button>
                        </div>
                    </td>
                </tr>
            `;

                // Update the table row
                const existingRow = document.getElementById(`year-row-${yearData.year_id}`);
                if (existingRow) {
                    existingRow.outerHTML = row;
                } else {
                    const tbody = document.getElementById('years-table-body');
                    tbody.insertAdjacentHTML('afterbegin', row);
                }

                // Reload the page to update the grid view
                htmx.ajax('GET', '<?php echo admin_url('admin-ajax.php'); ?>?action=load_presentation_contents&key=years', '.taes-content-main');

                resetYearForm();
                toggleYearForm();
                window.location.reload();
            } else {
                alert(response.data ? response.data.message : 'Failed to save presentation year');
            }
        } else {
            alert('Failed to save presentation year');
        }
    }

    function handleDeleteResponse(event, yearId) {
        if (event.detail.successful) {
            const response = JSON.parse(event.detail.xhr.response);
            if (response.success) {
                const row = document.getElementById(`year-row-${yearId}`);
                if (row) {
                    row.style.transition = 'opacity 0.3s ease-out';
                    row.style.opacity = '0';
                    setTimeout(() => {
                        row.remove();
                        // Reload the page to update the grid view
                        htmx.ajax('GET', '<?php echo admin_url('admin-ajax.php'); ?>?action=load_presentation_contents&key=years', '.taes-content-main');
                    }, 300);
                }
                window.location.reload();
            } else {
                alert(response.data.message);
            }
        } else {
            alert('Failed to delete presentation year');
        }
    }
/*new code added june 5*/
    jQuery(".page-title-action").click(function () {
    jQuery("#year-form-container").css("display", "block");
});

//  jQuery('.wp-list-table').DataTable({
//         "paging": true,
//         "searching": true,
//         "ordering": true,
//         "info": false,
//         "lengthChange": false,
//     });



jQuery(document).ready(function($) {
  $('#years-table').DataTable({
    paging: true,
    searching: true,
    ordering: true,
    info: false,
    lengthChange: false,
    autoWidth: false
  });
});
</script>


<style>
    .years-grid-container {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
        margin: 20px 0;
    }

    .year-card {
        border-radius: 6px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        background-color: #fff;
        cursor: pointer;
    }

    .year-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.15);
    }

    .year-card-img {
        height: 160px;
        background-color: #f0f0f0;
        background-size: cover;
        background-position: center;
        position: relative;
    }

    .year-overlay {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        background: linear-gradient(transparent, rgba(0, 0, 0, 0.7));
        color: white;
        padding: 15px;
    }

    .year-title {
        margin: 0;
        font-size: 24px;
        font-weight: 700;
        color:#fff;
        margin-bottom: 12px;
    }

    .year-location {
        font-size: 16px;
        opacity: 0.9;
        margin-top: 5px;
    }

    .year-card-content {
        padding: 15px;
    }

    .year-description {
        margin: 0 0 10px;
        color: #555;
        font-size: 14px;
        line-height: 1.4;
    }

    .presentation-count {
        color: #0073aa;
        font-weight: 500;
        font-size: 13px;
    }

    .mt-4 {
        margin-top: 20px;
    }
    
	h3 {
        font-size: 23px;
        font-weight: 400;
    }
</style>