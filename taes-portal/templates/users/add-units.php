<?php
$htmx_url = Utils::htmx_ajax_url(['action' => 'add_units_user']);
?>
<div class="assign-units">
    <h1>Assigned Units for <?php echo esc_html($user->user_login); ?></h1>
    <form
        method="post"
        hx-post="<?php echo esc_attr($htmx_url); ?>"
        hx-swap="none"
        hx-on::after-request="afterAssignUnits(event);">
        <input type="hidden" name="user_id" value="<?php echo esc_attr($user_id); ?>">
        <p>
            <label for="account_manager">Assigned Units as Account Manager</label>
            <?php echo $account_manager; ?>
        </p>
        <p>
            <label for="technical_support_engineer">Assigned Units as Technical Support Engineer</label>
            <?php echo $technical_support_engineer; ?>
        </p>
        <button type="submit">Save</button>
    </form>

</div>