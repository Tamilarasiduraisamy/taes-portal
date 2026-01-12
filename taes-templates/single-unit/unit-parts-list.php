<?php 
// Unit Parts Top Header
echo TAES_Utils::render_top_header('unit-parts-list', 'unit-parts-list', 'Unit Parts');

// post query
// $posts = get_posts(array(
//     'post_type' => 'unit-parts-list',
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
    'post_type'      => 'unit-parts-list',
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
             "$file_type/$size",
            $date,
            $download_link
        ];
    }
    $up_headers = ['Select All', 'Name', 'Size', 'Upload Date', ''];
    $up_headers[0] = '<label for="select-unit-parts-list"><input type="checkbox" id="select-unit-parts-list" class="select-all">Select All</label>';
    echo TAES_Utils::create_table($up_headers, $all_data, ['id' => 'unit-parts-list_table'], []);
    echo TAES_Utils::footerPerPage_pagination('unit-parts-list');
} else {
    echo TAES_Utils::get_template('not-found', ['content' => 'No unit parts found for this unit.']);
}
