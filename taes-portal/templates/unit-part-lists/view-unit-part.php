<?php
if (!defined('ABSPATH')) {
    exit;
}

$list_id = isset($list_id) ? intval($list_id) : 0;
$list = get_post($list_id);

if (!$list || $list->post_type !== 'unit-parts-list') {
    echo '<div class="notice notice-error"><p>Part list not found.</p></div>';
    return;
}

$unit_ids = get_field('unit_ids', $list_id);
$file_url = get_field('file_url', $list_id);
$file_url = $file_url['url'];
$status = get_field('status', $list_id);
$status_text = Utils::get_status_text($status);
?>

<div class="taes-view-part-list">
    <div class="taes-view-header">
        <h1><?php echo esc_html($list->post_title); ?></h1>
        <div class="taes-view-actions">
            <a href="#"
                class="button button-primary"
                hx-get="<?php echo Utils::htmx_ajax_url([
                            'action' => 'load_unit_part_lists_contents',
                            'key' => 'edit_list',
                            'list_id' => $list_id
                        ]); ?>"
                hx-swap="innerHTML"
                hx-target=".taes-content-main">
                Edit List
            </a>
            <a href="#" class="button" onclick="window.history.back();">Back</a>
        </div>
    </div>

    <div class="taes-view-content">
        <div class="taes-view-meta">
            <div class="taes-view-meta-item">
                <span class="label">Status:</span>
                <span class="value"><?php echo $status_text; ?></span>
            </div>
            <div class="taes-view-meta-item">
                <span class="label">Date Created:</span>
                <span class="value"><?php echo get_the_date('', $list_id); ?></span>
            </div>
            <div class="taes-view-meta-item">
                <span class="label">Last Modified:</span>
                <span class="value"><?php echo get_the_modified_date('', $list_id); ?></span>
            </div>
            <?php if ($unit_ids): ?>
                <div class="taes-view-meta-item">
                    <span class="label">Units:</span>
                    <span class="value">
                        <?php
                        foreach ($unit_ids as $unit_id) {
                            echo esc_html(get_the_title($unit_id)) . '<br>';
                        }
                        ?>
                    </span>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($file_url): ?>
            <div class="taes-view-file">
                <h3>Attached File</h3>
                <a href="<?php echo esc_url($file_url); ?>" target="_blank" class="button">
                    View File
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .taes-view-part-list {
        padding: 20px;
    }

    .taes-view-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
    }

    .taes-view-actions {
        display: flex;
        gap: 10px;
    }

    .taes-view-content {
        background: #fff;
        padding: 20px;
        border-radius: 4px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    .taes-view-meta {
        display: grid;
        gap: 20px;
        margin-bottom: 30px;
    }

    .taes-view-meta-item {
        display: flex;
        gap: 10px;
    }

    .taes-view-meta-item .label {
        font-weight: 600;
        min-width: 120px;
    }

    .taes-view-file {
        border-top: 1px solid #eee;
        padding-top: 20px;
        margin-top: 20px;
    }

    .taes-view-file h3 {
        margin-bottom: 15px;
    }
</style>