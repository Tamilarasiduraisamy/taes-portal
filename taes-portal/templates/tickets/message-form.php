<div class="file-upload-preview"></div>
<form id="taes_support_message_form" hx-post="<?php echo Utils::htmx_ajax_url(['action' => 'send_support_message']) ?>" hx-trigger="submit" hx-target="#messageBox" hx-swap="beforeend">
    <div class="message-input">
        <textarea id="taes_new_message" name="taes_new_message" placeholder="Write a Message..."></textarea>
        <input type="file" id="taes_new_attachment" name="taes_new_attachment" style="display: none;" onchange="uploadCurrentFile(this)">
        <button type="button" class="attach-button" onclick="document.getElementById('taes_new_attachment').click();">
            <img src="<?php echo get_stylesheet_directory_uri() . '/assets/images/attachment.svg'; ?>" alt="Attach">
        </button>
        <input type="hidden" name="attachment_id" id="attachment_id" value="">
        <button type="submit" class="send-button">
            <img src="<?php echo get_stylesheet_directory_uri() . '/assets/images/send.svg'; ?>" alt="Send">
        </button>
    </div>
    <input type="hidden" name="ticket_id" value="<?php echo $ticket_id; ?>">
</form>
<script>
    function uploadCurrentFile(input) {
        const file = input.files[0];
        let formData = new FormData();

        // Append the file to the FormData object
        formData.append('taes_new_attachment', file);
        formData.append('action', 'upload_attachment');

        jQuery.ajax({
            url: "<?php echo admin_url('admin-ajax.php'); ?>",
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(response) {
                console.log(response);
                jQuery(document).find('.file-upload-preview').html(response.data.html);
                jQuery('#attachment_id').val(response.data.attachment_id);
            },
            error: function(xhr, status, error) {
                console.error('Error uploading file:', error);
            }
        });
    }
</script>