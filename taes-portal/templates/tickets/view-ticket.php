<div class="taes-message-wrap">
    <h1><?= $title; ?></h1>
    <div class="message-title-wrap">
        <h2 type="type">Ticket Type: <?php echo Utils::get_ticket_type($ticket_id)[0]->name ?: ''; ?></h2>
        <span class="created-date">Ticket Created On: <?= $created_date ?></span>
        <span class="ticket-id">Ticket ID <?= $ticket_id ?></span>
        <span class="user">User : <?php echo Utils::get_user($user_id)->display_name; ?></span>
        <span class="Unit">Units: <?= get_field('unit_code', $unit_id); ?></span>
    </div>
    <div id="messageBox" class="messages">
        <?php if ($messages) :
            foreach ($messages as $message) :
                echo Utils::message_box($message, $support_member_id);
            endforeach;
        else :
            echo "No messages found for this ticket.";
        endif; ?>
    </div>
    <?php
    $form_data = [
        'ticket_id' => $ticket_id,
        'user_id' => $user_id,
        'unit_id' => $unit_id,
        'support_member_id' => $support_member_id,
    ];
    echo Utils::get_template('message-form', $form_data);
    ?>

</div>