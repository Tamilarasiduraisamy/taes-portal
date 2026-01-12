<?php 
// O&M Manuals Top Header
echo TAES_Utils::render_top_header('oemmanual', 'oemmanual', 'O&M Manuals');

// post query
// $posts = get_posts(array(
//     'post_type' => 'oemmanual',
//     'posts_per_page' => -1,
//     'post_status' => 'publish',
//     'orderby' => 'date',
//     'order' => 'DESC',
//     'meta_query' => array(
//         array(
//             'key' => 'unit_ids',
//             'value' => '"'.$unit_id.'"',
//             'compare' => 'LIKE'
//         )
//     )
// ));

$posts = get_posts([
    'post_type'      => 'oemmanual',
    'posts_per_page' => -1,
    'post_status'    => 'publish',
    'orderby'        => 'date',
    'order'          => 'DESC',
    'meta_query'     => [
        'relation' => 'OR',
        [
            'key'     => 'unit_ids',
            'value'   => $unit_id,   // direct match
            'compare' => '=',
        ],
        [
            'key'     => 'unit_ids',
            'value'   => '"' . $unit_id . '"', // serialized array match
            'compare' => 'LIKE',
        ],
    ],
]);


$all_data = [];
if($posts) {
    foreach ($posts as $post) {
        $id = $post->ID;
        $title = $post->post_title;
        $manual_code = get_field('manual_id', $id);
        $date = get_the_date('m/d/Y', $id);
        $file = get_field('file_url', $id);
        $file_url = $file['url'];
                $file_type = is_array($file) && !empty($file['subtype']) ? $file['subtype'] : '';

        $file_size = size_format($file['filesize'], 2);
        $size = $file_size ? $file_size : '0 KB';
        $download_link = TAES_Utils::get_download_link($file_url);
        $all_data[] = [
            '<input type="checkbox" class="select-item" name="selectItems[]" data-post_id="'.$id.'" value="'.$file_url.'">',
            $title,
            // $manual_code,
           "$file_type/$size",
            $date,
            $download_link
        ];
    }
    $om_headers = ['Select All', 'Name', 'Size', 'Upload Date', ''];
    $om_headers[0] = '<label for="select-oemmanual_table"><input type="checkbox" id="select-oemmanual_table" class="select-all">Select All</label>';

    // Note: The table ID must match what's expected in savior-pro-scripts.js
    echo TAES_Utils::create_table($om_headers, $all_data, ['id' => 'oemmanual_table'], []);
    echo TAES_Utils::footerPerPage_pagination('oemmanual');
} else {
    echo TAES_Utils::get_template('not-found', ['content' => 'No O&M manuals found for this unit.']);
}
