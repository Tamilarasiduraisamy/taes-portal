<div class="ticket-container">
    <style>
        .message-box {
            padding: 15px;
            background-color: #f9f9f9;
            border-left: 3px solid #2271b1;
            margin-bottom: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-in-out;
            position: relative;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            width: 100%;
            box-sizing: border-box;
        }

        .message-box-cell {
            padding: 0 !important;
            background-color: #f9f9f9;
        }

        .message-box-row {
            width: 100%;
        }

        .support-action {
            cursor: pointer;
            transition: transform 0.3s ease;
            width: 40px;
            text-align: center;
        }

        .support-action i {
            transition: transform 0.3s ease;
            display: inline-block;
        }

        .support-action.closed i {
            transform: rotate(-90deg);
        }

        /* Ensure only one message box is visible at a time */
        tr+.message-box+tr+.message-box {
            display: none;
        }

        /* Improve table styles */
        .ticket-container table {
            border-collapse: collapse;
            width: 100%;
            table-layout: fixed;
        }

        .ticket-container th,
        .ticket-container td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .ticket-container tr:hover {
            background-color: #fff0;
        }

        /* Tab styles */
        .tabs {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
        }

        .tabs-group {
            display: flex;
        }

        .tab {
            padding: 10px 20px;
            cursor: pointer;
            border: 1px solid transparent;
            border-bottom: none;
            border-radius: 4px 4px 0 0;
            margin-right: 5px;
            position: relative;
            background-color: #f5f5f5;
        }

        .tab:hover {
            background-color: #e9e9e9;
        }

        .tab.active {
            border-color: #ddd;
            background-color: white;
            border-bottom: 1px solid white;
            bottom: -1px;
            font-weight: bold;
        }

        .create-ticket {
            padding: 10px 15px;
            background-color: #2271b1;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            align-self: center;
        }

        .create-ticket:hover {
            background-color: #135e96;
        }

        /* Ensure all columns have equal width except the action column */
        .ticket-container th:not(:last-child),
        .ticket-container td:not(:last-child) {
            width: calc((100% - 40px) / 7);
            /* Dividing the space equally among 7 columns, excluding the 40px action column */
        }

        .ticket-container th:last-child,
        .ticket-container td:last-child {
            width: 40px;
            /* Fixed width for action column */
        }
        /*new style on june 6*/
#closed-tickets #taes_support_message_form {
    display: none;
}
        /* end new style*/
    </style>
    <div class="tabs">
        <div class="tabs-group">
            <div class="tab active" onclick="openTab(event, 'open-tickets')">Open Tickets</div>
            <div class="tab" onclick="openTab(event, 'closed-tickets')">Closed Tickets</div>
        </div>
        <a href="?new-ticket" class="create-ticket">+ Create New Ticket</a>
    </div>
    <div id="open-tickets" class="tab-content active">
        
<?php 
// echo '<pre>';
// print_r($open_tickets);
// echo '</pre>';

?>


        <?php if (!empty($open_tickets)) : ?>
            <table>
                <thead>
                    <tr>
                        <th>Ticket ID</th>
                        <!-- <th>Ticket Type</th> -->
                        <th>Unit Name</th>
                        <th>Support Member</th>
                        <!-- <th>Customer Name</th> -->
                        <th>Status</th>
                        <th>Created Date</th>
                         <th>Latest Message</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php echo $open_tickets; ?>
                </tbody>
            </table>
        <?php
        else:
            echo '<p>No open tickets found.</p>';
        endif; ?>
    </div>

    <div id="closed-tickets" class="tab-content">
 
            </style>
        <?php if (!empty($closed_tickets)) :  ?>

            <table>
                <thead>
                    <tr>
                        <th>Ticket ID</th>
                        <!-- <th>Ticket Type</th> -->
                        <th>Unit Code</th>
                        <th>Support Member</th>
                        <!-- <th>Customer Name</th> -->
                        <th>Status</th>
                        <th>Created Date</th>
                        <th>Latest Message</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php echo $closed_tickets; ?>
                </tbody>
            </table>
        <?php else:
            echo '<p>No closed tickets found.</p>';
        endif; ?>
    </div>
</div>
<script>
    function openTab(evt, tabName) {
        var i, tabcontent, tablinks;
        tabcontent = document.getElementsByClassName("tab-content");
        for (i = 0; i < tabcontent.length; i++) {
            tabcontent[i].style.display = "none";
        }
        tablinks = document.getElementsByClassName("tab");
        for (i = 0; i < tablinks.length; i++) {
            tablinks[i].className = tablinks[i].className.replace(" active", "");
        }
        document.getElementById(tabName).style.display = "block";
        evt.currentTarget.className += " active";

        // Close any open message boxes when switching tabs
        jQuery('.support-action').addClass('closed');
        jQuery('.message-box-row').remove();
    }

    jQuery('.support-action').on('click', function(event) {
        // Loader Icon
        let loaderIcon = "<?php echo TAES_Utils::loader_spinner('message'); ?>";
        let supportID = jQuery(this).data('supportid');
        let $thisAction = jQuery(this);
        let $currentRow = $thisAction.closest('tr');
        let $existingMessageBox = jQuery(`.message-box-row[data-messageid="${supportID}"]`);

        let isAlreadyOpen = $existingMessageBox.is(':visible');

        // Close all other open message boxes
        jQuery('.message-box-row').not($existingMessageBox).fadeOut(300, function() {
            jQuery(this).remove();
        });

        // Reset toggle states for all other support actions
        jQuery('.support-action').not($thisAction).addClass('closed');

        // If already open, close it and stop here
        if (isAlreadyOpen) {
            $existingMessageBox.fadeOut(300, function() {
                jQuery(this).remove();
            });
            $thisAction.addClass('closed');
            return;
        }

        // Toggle current support action
        $thisAction.removeClass('closed');

        // If message box doesn’t exist, create it
        if ($existingMessageBox.length === 0) {
            let columnCount = $thisAction.closest('table').find('thead th').length;

            let messageBoxHtml = `
            <tr data-messageid="${supportID}" class="message-box-row" style="display:none;">
                <td colspan="${columnCount}" class="message-box-cell">
                    <div class="message-box">${loaderIcon}</div>
                </td>
            </tr>`;
            let $messageBox = jQuery(messageBoxHtml);

            // Insert and fade in
            $currentRow.after($messageBox);
            $messageBox.fadeIn(300);

            // Load content via Ajax
            jQuery.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: {
                    'support_id': supportID,
                    'action': 'get_support_messages',
                },
                success: function(response) {
                    if (response.success) {
                        $messageBox.find('.message-box').html(response.data);
                    } else {
                        $messageBox.find('.message-box').html('<div>No Message Yet</div>');
                    }
                },
                error: function(error) {
                    console.error('Error:', error);
                }
            });
        }
    });
// status update isread=1
jQuery(document).ready(function($) {
    $('.support-action').on('click', function(e) {
        e.preventDefault();

        var supportID = $(this).data('supportid');
        // alert(supportID);

        if (!supportID) {
            alert('Support ID missing.');
            return;
        }

        $.ajax({
            // url: ajaxurl, // available in admin pages
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            data: {
                action: 'update_support_status',
                ticket_id: supportID
            },
            success: function(response) {
                if (response === 'success') {
                    // alert('Marked as read!');
                    location.reload(); // or update status via DOM
                } else {
                    // alert('Update failed: ' + response);
                }
                console.log(response);
            },
            error: function(xhr, status, error) {
                alert('AJAX Error: ' + error);
            }
        });
    });
});
</script>
