<?php
// Reports Top Header
echo TAES_Utils::render_top_header('outage-report', 'report', 'Reports');

// post query
// $posts = get_posts(array(
//     'post_type' => 'outage-report',
//     'posts_per_page' => -1,
//     'post_status' => 'publish',
//     'orderby' => 'date',
//     'order' => 'DESC',
//     'meta_query' => array(
//         array(
//             'key' => 'unit_ids',
//             'value' => '"' . $unit_id . '"',
//             'compare' => 'LIKE'
//         )
//     )
// ));

$posts = get_posts([
    'post_type'      => 'outage-report',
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
// print_r($posts);


$all_data = [];
if ($posts) {
    foreach ($posts as $post) {
        $id = $post->ID;
        $title = $post->post_title;
        $date = get_the_date('m/d/Y', $id);
        $status = get_field('status', $id);
        $file = get_field('file_url', $id);
        $file_url = $file['url'];
        $file_type = $file['subtype'];
        $file_size = size_format($file['filesize'], 2);
        $size = $file_size ? $file_size : '0 KB';
        $download_link = TAES_Utils::get_download_link($file_url);
        $all_data[] = [
            '<input type="checkbox" class="select-item" name="selectItems[]" data-post_id="' . $id . '" value="' . $file_url . '">',
            $title,
            "$file_type/$size",
            $date,
            $download_link
        ];
    }
    $re_headers = ['Select All', 'Report Name', 'Size', ' Upload Date', '']; // make the first column checkbox header 
    $re_headers[0] = '<label for="select-outage-report"><input type="checkbox" id="select-outage-report" class="select-all">Select All</label>'; // make the first column checkbox header

    echo TAES_Utils::create_table($re_headers, $all_data, ['id' => 'outage-report_table'], []);
    echo TAES_Utils::footerPerPage_pagination('outage-report');
} else {
    echo TAES_Utils::get_template('not-found', ['content' => 'No reports found for this unit.']);
}
