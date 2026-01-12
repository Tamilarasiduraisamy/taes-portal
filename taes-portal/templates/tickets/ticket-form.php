<?php
// Determine if we're editing or creating a ticket
$is_editing = !empty($ticket_id); // If there's a ticket ID, we're editing
$htmx_url = Utils::htmx_ajax_url([
    'action' => 'create_support_ticket',
]);

// Pre-populate data for editing
$title = $is_editing ? $title : ''; // Use existing title or empty for new ticket
$ticket_type = $is_editing ? $taxonomy[0]->term_id : ''; // Pre-populate ticket type if editing
$unit_code = $is_editing ? $unit_id : ''; // Pre-populate unit code if editing
$support_member = $is_editing ? $support_member_id : ''; // Pre-populate support member if editing
$user = $is_editing ? $user_id : ''; // Pre-populate user if editing
$status = $is_editing ? $status : ''; // Pre-populate status if editing
?>

<div class="ticket-form-container">
    <h1><?php echo $is_editing ? 'Edit Support Ticket' : 'Add Support Ticket'; ?></h1>
    <form id="supportTicketForm" hx-post="<?php echo esc_attr($htmx_url); ?>" hx-swap="none" hx-on="htmx:afterRequest: handleHtmxResponse(event);">
        <!-- Hidden field for ticket ID if editing -->
        <input type="hidden" name="ticket_id" value="<?php echo esc_attr($ticket_id); ?>">

        <div class="ticket-group">
            <div class="support-left">
                <div class="form-group">
                    <label for="ticket_title">Ticket Title:</label>
                    <input type="text" id="ticket_title" name="ticket_title" value="<?php echo esc_attr($title); ?>" required>
                </div>
                <?php if ($is_editing): ?>
                    <span class="ticket-ic"> Ticket ID: #<?php echo esc_html($ticket_id); ?></span>
                <?php endif; ?>
            </div>
            <div class="support-right">
                <!-- Additional content can be added here if needed -->
            </div>
        </div>

        <div class="form-group">
            <label for="taes_tt_term">Select Ticket Type:</label>
            <?php echo Utils::select_ticket_type($ticket_type); ?>
        </div>

        <div class="form-group">
            <label for="unit_code">Unit Code:</label>
            <?php echo Utils::select_unit_code($unit_code); ?>
        </div>

        <div class="form-group">
            <label for="support_member">Support Member:</label>
            <?php echo Utils::get_user_dropdown($support_member, 'support_member'); ?>
        </div>

        <div class="form-group">
            <label for="user">User:</label>
            <?php echo Utils::get_user_dropdown($user, 'user'); ?>
        </div>

        <div class="form-group">
            <label for="status">Status</label>
            <?php echo Utils::ticket_status($status); ?>
        </div>

        <div class="form-group">
            <button type="submit"><?php echo $is_editing ? 'Update Ticket' : 'Create Ticket'; ?></button>
        </div>
    </form>
</div>

<script>
    function handleHtmxResponse(event) {
        // Get the modal element by ID
        const taesModal = document.getElementById('taes_modal');

        // Ensure modal exists
        if (taesModal) {
            // Clear the modal content
            const modalBody = taesModal.querySelector('.modal-body');
            if (modalBody) {
                modalBody.innerHTML = ''; // Empty the modal body content
            }

            // Hide the modal by removing the 'active' class
            taesModal.classList.remove('active');
        }

        // Simulate a click event on the 'menu-item.menu-tickets' element
        const ticketsMenuItem = document.querySelector('.menu-item.menu-tickets');
        if (ticketsMenuItem) {
            ticketsMenuItem.click(); // Trigger the click event
        }
    }


    window.addEventListener('beforeunload', function (event) {
  event.stopImmediatePropagation();
});


</script>