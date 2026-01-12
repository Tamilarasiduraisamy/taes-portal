<style>
   #share_file_upload span.upload-icon img {
      height: 35px;
   }

   #share_file_upload .dz-message p {
      font-size: 16px !important;
   }

   #share_file_upload .dz-message {
      margin: 0 !important;
      padding: 0;
   }

   .elementor-shortcode .step3 {
      margin-top: 20px;
   }
</style>
<?php
$fs_categories = [
   '' => 'Select File Type',
   'oemmanual' => 'O&M Manuals',
   'outage-report' => 'Outage Reports',
   'technical-bulletin' => 'Technical Bulletins',
   'unit-parts-list' => 'Unit Parts List',
];
$unit_id = !empty($data['unit_id']) ? $data['unit_id'] : $_GET['unit_id'];

?>
<div class="popup-content">
   <h3 class="popup-title">File Share</h3>
   <div class="step1">
      <p class="comm-step-text"><b>Step 1.</b> Select File Type:</p>
      <select class="unitnamelist" id="fs_categories">
         <?php
         foreach ($fs_categories as $key => $fs_category) {
            echo "<option value='{$key}'>{$fs_category}</option>";
         }
         ?>
      </select>
      <input type="hidden" id="category_item" data-name="" data-label="">
   </div>
   <div class="step2">
      <!-- <p class="comm-step-text"><b>Step 2.</b> Select the files you would like to share.</p> -->
      <p class="comm-step-text"><b>Step 1.</b> Select the files you would like to share.</p>
      <form
         class="fileupload dropzone"
         enctype="multipart/form-data"
         id="share_file_upload">
         <div class="dz-message"> <span class="upload-icon">
               <img src="/wp-content/uploads/2024/08/fileupload.png" alt="Upload Icon">
            </span>
            <p>Drag & Drop to Upload File</p>
            <p>or</p>
            <button class="file-btn" type="button" id="btn">Browse Files</button>
         </div>
      </form>
      <!-- File list container -->
      <?php echo TAES_Utils::loader_spinner('share') ?>
   </div>
   <div class="step4">
      <div class="uploaded_success showAfterSuccess" style="display: none;">
         <h3><span class="complete_share">File Share Complete.</span>You’ve shared the following files:</h3>
      </div>
      <div id="file-list" style="margin-top: 20px;">
      </div>
      <div class="success-button showAfterSuccess" style="display: none;">
         <a href="javascript:void(0)" onclick="window.location.reload()" class="close-popup">Cancel</a>
         <a href="javascript:void(0)" data-type="file_share" class="export-btn file_share_export taes_template">Share Again</a>
      </div>
   </div>
   <div class="step3">
      <!-- Unit Hidden field -->
      <form method="post" id="addShareReport">
         <input type="hidden" name="unit_id" id="unit_id" value="<?php echo $unit_id; ?>">
         <input type="hidden" name="fs_category" id="fs_category" value="">
         <input type="hidden" name="file_ids" id="file_ids" value="">
         <button type="submit" class="sharebtn unitShareButton">Share Files</button>
      </form>
      <!-- After Success Buttons -->
   </div>
</div>

<script>
   // fs category added on hidden field
   document.querySelector('#fs_categories').addEventListener('change', function() {
      let fs_category = this.value;
      document.querySelector('#fs_category').value = fs_category;
      document.querySelector('#category_item').setAttribute('data-name', fs_category);
      document.querySelector('#category_item').setAttribute('data-label', this.options[this.selectedIndex].text);
   });



   Dropzone.autoDiscover = false;

   // new Dropzone("#share_file_upload", {
   //    url: "<?php echo $data['ajax_url']; ?>",
   //    maxFiles: 1,
   //    maxFilesize: 100, // Maximum file size in MB
   //    acceptedFiles: ".pdf,.docx", // Accepted file types
   //    dictDefaultMessage: "Drag & Drop files here or click to select",
   //    addRemoveLinks: true, // Add a remove link to each file preview
   //    previewsContainer: "#file-list", // Specify where previews should be rendered
   //    init: function() {
   //       this.on("addedfile", function(file) {
   //          // Extract the file extension and size
   //          let fileName = file.name;
   //          let fileExtension = fileName.split('.').pop().toUpperCase(); // Get file extension and convert to uppercase
   //          let fileSizeMB = (file.size / 1024 / 1024).toFixed(2) + ' MB'; // Convert file size to MB

   //          // Update the .dz-size element with the file type and size
   //          let sizeElement = file.previewElement.querySelector('.dz-size');
   //          let fsCategoryNae = document.querySelector('#category_item').getAttribute('data-label');
   //          if (sizeElement) {
   //             sizeElement.innerHTML = `<strong>${fileExtension} / ${fileSizeMB}</strong> <strong style="margin-left: 30px;">${fsCategoryNae}</strong>`;
   //          }
   //       });
   //    },
   //    success: function(file, response) {
   //       console.log(response);
   //       setFileToQueue(response.data.attachment_id);
   //    },
   //    error: function(file, response) {
   //       alert(response);
   //    },
   //    removedfile: function(file) {
   //       let response = JSON.parse(file.xhr.response);
   //       let file_id = response.data.attachment_id;
   //       if (file_id && confirm("Are you sure you want to delete this file?")) {
   //          removeFileFromQueue(file_id, file);
   //       } else {
   //          file.previewElement.remove();
   //       }
   //    }
   // });



new Dropzone("#share_file_upload", {
    url: "<?php echo $data['ajax_url']; ?>",
    maxFiles: 1,
    maxFilesize: 100, // Maximum file size in MB
    acceptedFiles: ".pdf,.docx,.zip", // ✅ Added .zip
    dictDefaultMessage: "Drag & Drop files here or click to select",
    addRemoveLinks: true,
    previewsContainer: "#file-list",
    init: function() {
        this.on("addedfile", function(file) {
            let fileName = file.name;
            let fileExtension = fileName.split('.').pop().toUpperCase();
            let fileSizeMB = (file.size / 1024 / 1024).toFixed(2) + ' MB';

            let sizeElement = file.previewElement.querySelector('.dz-size');
            let fsCategoryName = document.querySelector('#category_item').getAttribute('data-label');
            if (sizeElement) {
                sizeElement.innerHTML = `<strong>${fileExtension} / ${fileSizeMB}</strong> <strong style="margin-left: 30px;">${fsCategoryName}</strong>`;
            }
        });
    },
    success: function(file, response) {
        console.log(response);
        setFileToQueue(response.data.attachment_id);
    },
    error: function(file, response) {
        alert(response);
    },
    removedfile: function(file) {
        let response = JSON.parse(file.xhr.response);
        let file_id = response.data.attachment_id;
        if (file_id && confirm("Are you sure you want to delete this file?")) {
            removeFileFromQueue(file_id, file);
        } else {
            file.previewElement.remove();
        }
    }
});




   function setFileToQueue(attachmentId) {
      let fileIdsField = document.querySelector('#file_ids');
      let currentIds = fileIdsField.value.split(',').filter(id => id !== ""); // Get current IDs as an array
      currentIds.push(attachmentId); // Add the new ID
      fileIdsField.value = currentIds.join(','); // Set the new comma-separated list of IDs
   }

   function removeFileFromQueue(attachmentId, fileElement) {
      fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
            method: 'POST',
            headers: {
               'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({
               action: 'delete_uploaded_file',
               attachment_id: attachmentId,
               security: '<?php echo wp_create_nonce("delete_file_nonce"); ?>' // Include nonce for security
            })
         })
         .then(response => response.json())
         .then(data => {
            if (data.success) {
               let fileIdsField = document.querySelector('#file_ids');
               let currentIds = fileIdsField.value.split(',').filter(id => id !== "");
               currentIds = currentIds.filter(id => id !== attachmentId.toString()); // Remove the ID
               fileIdsField.value = currentIds.join(',');

               // Remove the file preview from Dropzone
               if (fileElement && fileElement.previewElement) {
                  fileElement.previewElement.remove();
               }
            } else {
               console.error('Error:', data.error);
               alert("Failed to delete the file from the server.");
            }
         })
         .catch(error => {
            console.error('Error:', error);
            alert("An error occurred while deleting the file.");
         });
   }




jQuery(document).ready(function($) {
    // Dropzone instance
    var myDropzone = Dropzone.forElement("#share_file_upload");

    $('.unitShareButton').click(function(event) {
      //   var inputValue = $('#fs_categories').val(); // category select field
        var files = myDropzone.getAcceptedFiles(); // files in dropzone

      //   if (!inputValue) {
      //       alert('Please select the file type');
      //       event.preventDefault();
      //       return;
      //   }

        if (files.length === 0) {
            alert('Please select the file to upload');
            event.preventDefault();
            return;
        }

        alert(' file uploaded successfully');
    });
});



</script>
<style>
   .complete_share {
margin-right: 12px;

   }
   .step1 {
    display: none;
}
   </style>