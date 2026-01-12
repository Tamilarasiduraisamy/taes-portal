<div class="wrap">
    <div class="presentation-form">
        <h1><?php echo isset($presentation) ? 'Edit' : 'Add New'; ?> Presentation</h1>
        <form id="presentation_form"
              class="wp-admin-form"
              hx-post="<?php echo admin_url('admin-ajax.php'); ?>"
              hx-swap="none"
              hx-on::before-request="return validateForm()"
              hx-on::after-request="handlePresentationResponse(event)">
            <input type="hidden" name="action" value="save_presentation">
            <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('taes_portal'); ?>">
            <input type="hidden" name="id" value="<?php echo isset($presentation) ? esc_attr($presentation->id) : ''; ?>">
            
            <div class="form-row">
                <!-- <div class="form-field">
                    <label for="documentid">Document ID</label>
                    <input type="text" name="documentid" id="documentid" class="regular-text" required 
                           value="<?php //echo isset($presentation) ? esc_attr($presentation->documentid) : ''; ?>">
                </div> -->

                <div class="form-field">
                    <label for="name">Name</label>
                    <input type="text" name="name" id="name" class="regular-text" required
                           value="<?php echo isset($presentation) ? esc_attr($presentation->name) : ''; ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-field">
                    <label for="year_id">Year</label>
                    <select name="year_id" id="year_id" class="regular-text" required>
                        <option value="">Select Year</option>
                        <?php foreach ($years as $year): ?>
                            <option value="<?php echo esc_attr($year->year_id); ?>"
                                    <?php echo (isset($presentation) && $presentation->year_id == $year->year_id) ? 'selected' : ''; ?>>
                                <?php echo esc_html($year->year); ?> - <?php echo esc_html($year->city); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-field">
                    <label for="status">Status</label>
                    <select name="status" id="status" class="regular-text" required>
                        <option value="active" <?php echo (isset($presentation) && $presentation->status == 'inactive') ? '' : 'selected'; ?>>Active</option>
                        <option value="inactive" <?php echo (isset($presentation) && $presentation->status == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
            </div>

            <div class="form-field document-upload">
                <label>Document</label>
                <div class="file-upload-wrapper">
                    <input type="hidden" name="url" id="url" value="<?php echo isset($presentation) ? esc_url($presentation->url) : ''; ?>">
                    <div class="upload-ui">
                        <button type="button" class="button upload-btn" id="upload_file">
                            <span class="dashicons dashicons-upload"></span> Select File
                        </button>
                        <div id="file-info" class="<?php echo isset($presentation) && $presentation->url ? 'has-file' : ''; ?>">
                            <span id="selected_file"><?php 
                                if (isset($presentation) && $presentation->url) {
                                    echo esc_html(basename($presentation->url));
                                } else {
                                    echo 'No file selected';
                                }
                            ?></span>
                        </div>
                    </div>
                    <p class="description">Allowed file types: PDF, DOC, DOCX</p>
                </div>
            </div>

            <div class="form-field submit-buttons">
                <button type="submit" class="button button-primary">Save Presentation</button>
                <button type="button" class="button" onclick="loadPresentations()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<style>
.wp-admin-form {
    max-width: 800px;
    background: #fff;
    padding: 20px;
    border: 1px solid #ccd0d4;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
    margin-top: 20px;
}

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
}

.form-row .form-field {
    flex: 1;
}

.form-field {
    margin-bottom: 20px;
}

.form-field label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #1d2327;
}

.form-field input[type="text"],
.form-field select {
    width: 100%;
    padding: 8px;
    border: 1px solid #8c8f94;
    border-radius: 4px;
    font-size: 14px;
}

.form-field input[type="text"]:focus,
.form-field select:focus {
    border-color: #2271b1;
    box-shadow: 0 0 0 1px #2271b1;
    outline: 2px solid transparent;
}

.document-upload {
    background: #f6f7f7;
    padding: 20px;
    border-radius: 4px;
    border: 1px solid #dcdcde;
}

.file-upload-wrapper {
    margin-top: 10px;
}

.upload-ui {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 10px;
}

.upload-btn {
    display: flex !important;
    align-items: center;
    gap: 5px;
}

.upload-btn .dashicons {
    font-size: 18px;
    width: 18px;
    height: 18px;
}

#file-info {
    padding: 8px 12px;
    background: #fff;
    border: 1px solid #dcdcde;
    border-radius: 4px;
    min-width: 200px;
}

#file-info:not(.has-file) #selected_file {
    color: #8c8f94;
    font-style: italic;
}

.description {
    color: #646970;
    font-size: 13px;
    margin-top: 8px;
    margin-bottom: 0;
}

.submit-buttons {
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #dcdcde;
}

.button + .button {
    margin-left: 10px;
}

/* Responsive Design */
@media screen and (max-width: 782px) {
    .form-row {
        flex-direction: column;
        gap: 0;
    }
    
    .wp-admin-form {
        margin: 10px;
    }
}
  /* Hide media library thumbnails */
    .media-frame.mode-grid .attachments-browser .attachments {
        display: none !important;
    }

</style>

<script>
// Ensure WordPress media library is loaded
if (typeof wp !== 'undefined' && wp.media && wp.media.editor) {
    jQuery(document).ready(function($) {
        // Initialize WordPress media uploader
        var file_frame;
        
        $('#upload_file').on('click', function(e) {
            e.preventDefault();
            
            // If frame exists, reopen it
            if (file_frame) {
                file_frame.open();
                return;
            }
            
            // Create WP media frame
            file_frame = wp.media({
                title: 'Select Document',
                button: {
                    text: 'Use this document'
                },
                library: {
                    type: ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']
                },
                multiple: false
            });
            
            // When document is selected
            file_frame.on('select', function() {
                var attachment = file_frame.state().get('selection').first().toJSON();
                console.log('Selected file:', attachment);
                
                // Check file type
                var fileType = attachment.mime;
                var allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
                
                if (!allowedTypes.includes(fileType)) {
                    alert('Please select a PDF or Word document.');
                    return;
                }
                
                // Update hidden URL field and display filename
                $('#url').val(attachment.url);
                $('#selected_file').text(attachment.filename);
                $('#file-info').addClass('has-file');
                
                // If no document ID is set, use the filename (without extension) as document ID
                if (!$('#documentid').val()) {
                    var docId = attachment.filename.replace(/\.[^/.]+$/, "");
                    $('#documentid').val(docId);
                }
                
                // If no name is set, use the filename as name
                if (!$('#name').val()) {
                    $('#name').val(attachment.filename);
                }
            });
            
            file_frame.open();
        });
    });
} else {
    console.error('WordPress Media Library not loaded');
    alert('Error: Media Library not available. Please refresh the page.');
}

function validateForm() {
    const requiredFields = ['documentid', 'name', 'url', 'year_id', 'status'];
    let isValid = true;
    let missingFields = [];

    requiredFields.forEach(field => {
        const element = document.getElementById(field);
        const value = element?.value;
        if (!value) {
            isValid = false;
            missingFields.push(field.replace('_', ' '));
            // Add visual feedback
            if (element) {
                element.classList.add('error');
                element.addEventListener('input', function() {
                    this.classList.remove('error');
                }, { once: true });
            }
        }
    });

    // if (!isValid) {
    //     alert('Please fill in all required fields: ' + missingFields.join(', '));
    //     return false;
    // }

    return true;
}

// Add error style
document.head.insertAdjacentHTML('beforeend', `
    <style>
        .error {
            border-color: #dc3232 !important;
            box-shadow: 0 0 2px rgba(220,50,50,.8) !important;
        }
    </style>
`);

function handlePresentationResponse(event) {
    console.log('Response event:', event);
    
    if (event.detail.successful) {
        try {
            const response = JSON.parse(event.detail.xhr.response);
            console.log('Parsed response:', response);
            
            if (response.success) {
                loadPresentations();
            } else {
                alert(response.data?.message || 'Failed to save presentation');
            }
        } catch (error) {
            console.error('Error parsing response:', error);
            console.log('Raw response:', event.detail.xhr.response);
            alert('Error processing server response. Please try again.');
        }
    } else {
        console.error('Request failed:', event.detail.xhr);
        if (event.detail.xhr.status === 403) {
            alert('Permission denied. Please refresh the page and try again.');
        } else {
            alert('Failed to save presentation. Please try again.');
        }
    }
}

function loadPresentations() {
    const params = new URLSearchParams({
        action: 'load_presentation_contents',
        key: 'list'
    });
    
    const url = `<?php echo admin_url('admin-ajax.php'); ?>?${params.toString()}`;
    htmx.ajax('GET', url, '.taes-content-main');
}
</script>
 <script>
        jQuery(document).ready(function ($) {
            // Function to remove the Media Library tab if it exists
            function removeMediaTab() {
                $('#menu-item-browse').remove();
            }

            // Initial run in case it's already present
            removeMediaTab();

            // Set up a MutationObserver to watch for the media modal being added
            const observer = new MutationObserver(function (mutationsList) {
                for (const mutation of mutationsList) {
                    if (mutation.type === 'childList') {
                        // Run every time something is added to DOM
                        removeMediaTab();
                    }
                }
            });

            // Observe the body or specific media-modal container
            observer.observe(document.body, {
                childList: true,
                subtree: true
            });
        });
    </script>
