<?php
/**
 * Template for file share submission form
 *
 * @param array $args Template arguments
 */

// Extract variables
$unit_id = isset($args['unit_id']) ? intval($args['unit_id']) : 0;
$units = get_posts([
    'post_type' => 'taes_units',
    'posts_per_page' => -1,
    'post_status' => 'publish',
    'orderby' => 'title',
    'order' => 'ASC',
]);

// Define file share categories
$categories = [
    'outage-report' => 'Outage Reports',
    'oemmanual' => 'O&M Manuals',
    'technical-bulletin' => 'Technical Bulletins',
    'unit-parts-list' => 'Unit Part Lists',
];
print_r($categories);
$nonce = wp_create_nonce('taes_file_share_nonce');
?>

<div class="taes-form-container">
    <h2>Share a File</h2>
    <form id="file-share-form" enctype="multipart/form-data">
        <input type="hidden" name="action" value="submit_file_share">
        <input type="hidden" name="nonce" value="<?php echo $nonce; ?>">
        
        <div class="form-group">
            <label for="file_title">File Title <span class="required">*</span></label>
            <input type="text" id="file_title" name="file_title" required>
        </div>
        
        <div class="form-group">
            <label for="unit_id">Select Unit <span class="required">*</span></label>
            <select id="unit_id" name="unit_id" required>
                <option value="">-- Select Unit --</option>
                <?php foreach ($units as $unit) : ?>
                    <option value="<?php echo $unit->ID; ?>" <?php selected($unit_id, $unit->ID); ?>>
                        <?php echo esc_html($unit->post_title); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="file_category">File Category <span class="required">*</span></label>
            <select id="file_category" name="file_category" required>
                <option value="">-- Select Category --</option>
                <?php foreach ($categories as $key => $label) : ?>
                    <option value="<?php echo esc_attr($key); ?>">
                        <?php echo esc_html($label); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="file_description">Description</label>
            <textarea id="file_description" name="file_description" rows="4"></textarea>
        </div>
        
        <div class="form-group">
            <label for="file_upload">Upload File <span class="required">*</span></label>
            <input type="file" id="file_upload" name="file_upload" required>
            <p class="description">
                Allowed file types: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, ZIP, RAR (Max size: <?php echo size_format(wp_max_upload_size()); ?>)
            </p>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="button button-primary">Submit File</button>
            <button type="button" class="button button-secondary" onclick="closeModal()">Cancel</button>
        </div>
        
        <div id="submission-message" class="hidden"></div>
    </form>
</div>

<script>
jQuery(document).ready(function($) {
    $('#file-share-form').on('submit', function(e) {
        e.preventDefault();
        
        var formData = new FormData(this);
        
        // Show loading indicator
        $('#submission-message').removeClass('hidden error success').addClass('loading').html('Submitting file share...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    $('#submission-message').removeClass('loading error').addClass('success').html(response.data.message);
                    
                    // Reset form
                    $('#file-share-form')[0].reset();
                    
                    // Close modal after a delay and refresh the file shares list
                    setTimeout(function() {
                        closeModal();
                        
                        // Reload the file shares list
                        var htmxUrl = '<?php echo Utils::htmx_ajax_url(['action' => 'load_file_share_contents', 'key' => 'file-share']); ?>';
                        htmx.ajax('GET', htmxUrl, {target: '.taes-content-main', swap: 'innerHTML'});
                    }, 2000);
                } else {
                    $('#submission-message').removeClass('loading success').addClass('error').html(response.data.message);
                }
            },
            error: function() {
                $('#submission-message').removeClass('loading success').addClass('error').html('An error occurred. Please try again.');
            }
        });
    });
});
</script>

<style>
.taes-form-container {
    padding: 20px;
    max-width: 800px;
    margin: 0 auto;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
}

.form-group input[type="text"],
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.form-actions {
    display: flex;
    gap: 10px;
    margin-top: 30px;
}

#submission-message {
    margin-top: 20px;
    padding: 10px;
    border-radius: 4px;
}

#submission-message.loading {
    background-color: #f0f0f0;
    color: #333;
}

#submission-message.success {
    background-color: #d4edda;
    color: #155724;
}

#submission-message.error {
    background-color: #f8d7da;
    color: #721c24;
}

.hidden {
    display: none;
}

.required {
    color: #dc3545;
}

.description {
    font-size: 0.85em;
    color: #6c757d;
    margin-top: 5px;
}
</style> 