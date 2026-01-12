<?php
$htmx_url = Utils::htmx_ajax_url([
    'action' => 'create_support_ticket',
]);
?>

<div class="ticket-form-container">
    <h1>Add Support Ticket</h1>
    <form id="supportTicketForm" hx-post="<?php echo esc_attr($htmx_url); ?>" hx-swap="none">
        <input type="hidden" name="ticket_id" value="">

        <div class="ticket-group">
            <div class="support-left">
                <div class="form-group">
                    <label for="ticket_title">Ticket Title:</label>
                    <input type="text" id="ticket_title" name="ticket_title" value="" required>
                </div>
            </div>
            <div class="support-right">

            </div>
        </div>

        <div class="form-group">
            <label for="taes_tt_term">Select Ticket Type:</label>
            <?php echo Utils::select_ticket_type(); ?>
        </div>

        <div class="form-group">
            <label for="unit_code">Unit Code:</label>
            <?php echo Utils::select_unit_code(); ?>
        </div>
        <div class="form-group">
            <label for="unit_code">Support Member:</label>
            <?php echo Utils::get_user_dropdown('', 'support_member'); ?>
        </div>
        <div class="form-group">
            <label for="unit_code">User:</label>
            <?php echo Utils::get_user_dropdown('', 'user'); ?>
        </div>
        <div class="form-group">
            <label for="unit_code">Status</label>
            <?php // echo Utils::ticket_status(); 
            ?>
        </div>
        <div class="form-group">
            <button type="submit">Create Ticket</button>
        </div>
    </form>
</div>