<?php


function profileTabHeader($icon = '', $title = '', $slug = '') {
    ob_start(); ?>
    <div class="profile-head">
        <div class="profile-name">
			<div class="profile-icon">
				<span class="dashicons dashicons-<?php echo esc_attr($icon); ?>"></span>
			</div>
			<div class="profile-name">
				<h2><?php echo __($title) ?></h2>
			</div>
		</div>
        <div data-slug="<?php echo esc_attr($slug) ?>" class="profile-edit">
            <div class="edit-icon">
                <span class="dashicons dashicons-edit"></span>
            </div>
            <div style="display: none;" class="action-icons">
                <span data-slug="<?php echo esc_attr($slug) ?>" data-type="submit" class="dashicons dashicons-yes"></span>
                <span data-type="cancel" class="dashicons dashicons-no-alt"></span>
            </div>
        </div>
    </div> <?php
            return ob_get_clean();
        }
