<?php
// File Share Top Header
echo TAES_Utils::render_top_header('file-share', 'file-share', 'File Share', 'Share A File');

// post query
$current_user_id = get_current_user_id();
$posts = get_posts(array(
    'post_type' => 'file-share',
    'posts_per_page' => -1,
    'post_status' => 'publish',
    'orderby' => 'date',
    'order' => 'DESC',
    'author' => $current_user_id,
    'meta_query' => array(
        array(
            'key' => 'unit_id',
            'value' => $unit_id,
            'compare' => 'LIKE'
        )
    )
));
$all_data = [];
if ($posts) {
    foreach ($posts as $post) {

        $id = $post->ID;
        $title = $post->post_title;
        $description = get_field('description', $id);
        $date = get_the_date('m/d/Y', $id);
        $file = get_field('file_url', $id);
        if (!empty($file) && is_array($file)) {
            $file_url = $file['url'];
            $file_size = size_format($file['filesize'], 2);
            $size = $file_size ? $file_size : '0 KB';
        } else {
            // get file by id then calculate file data
            $file_url = wp_get_attachment_url($file);

            // Get the file path from URL
            $file_path = get_attached_file($file);

            // Get file size from path
            $file_size = file_exists($file_path) ? filesize($file_path) : 0;
            $size = size_format($file_size, 2);
        }
        $download_link = TAES_Utils::get_download_link($file_url);
        $all_data[] = [
            '<input type="checkbox" class="select-item" name="selectItems[]" data-post_id="' . $id . '" value="' . $file_url . '">',
            $title,
            // $description,
             "$file_type/$size",
            $date,
            $download_link
        ];
    }
    $fs_headers = ['Select All', 'Name', 'Size', 'Upload Date', ''];
    $fs_headers[0] = '<label for="select-file-share"><input type="checkbox" id="select-file-share" class="select-all">Select All</label>'; // make the first column checkbox header
    echo TAES_Utils::create_table($fs_headers, $all_data, ['id' => 'file-share_table'], []);
    echo TAES_Utils::footerPerPage_pagination('file-share');
} else {
    echo TAES_Utils::get_template('not-found', ['content' => 'No shared files found for this unit.']);
}
?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const btn = document.querySelector('.file-share_export');
// alert("hello");
// alert(btn);
  if (btn) {
    btn.addEventListener('click', function (e) {
      // Stop download
      e.preventDefault();
      e.stopPropagation();
      if (e.stopImmediatePropagation) e.stopImmediatePropagation();

      if (window.elementorProFrontend && elementorProFrontend.modules.popup) {
        elementorProFrontend.modules.popup.showPopup({ id: 57433 });
      } else {
        console.error("Elementor Pro popup module not loaded yet");
      }
    }, true); // capture phase
  }
});
</script>