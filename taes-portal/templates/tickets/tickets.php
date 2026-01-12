<?php

// Initialize the filters array with "All Tickets" as the default filter
$filters = [
    'all' => 'All Tickets',
    'open' => 'Open',
    // 'resolved' => 'Resolved',
    'in-review' => 'In Review',
    'closed' => 'Closed',
];

?>


<div class="ticket-wrap">
    <h1>Support Tickets</h1>
    <!-- List of Filters -->
    <div class="wrap">
    <ul class="ticket-filter-list">
        <?php foreach ($filters as $filter => $label):
            $htmx_url = Utils::htmx_ajax_url([
                'action' => 'load_ticket_contents',
                'key' => 'tickets',
                'status' => $filter,
            ]);

        ?>
            <li><a href="javascript:void(0)" hx-get="<?php echo esc_attr($htmx_url); ?>" hx-swap="innerHTML" hx-target=".taes-content-main" onclick="ticketFilterClick(this)" hx-trigger="click" class="<?php echo $filter === 'all' ? 'active' : ''; ?>"><?php echo $label; ?></a></li>
        <?php endforeach; ?>
    </ul>

    <?php
    if (empty($table_data)) { ?>
        <div class="taes-ticket-table">
            <p>No tickets found.</p>
            <?php echo Utils::loader('table-loader'); ?>
        </div>

    <?php
    } else {
    ?>
        <!-- Main Ticket Table -->
        <div class="taes-ticket-table">
            <table id="supportTicketsTable" class="display dataTable widefat fixed striped dataTable tablesorter ">
                <thead>
                    <tr>
                        <?php foreach ($headers as $key => $value): ?>
                            <th><?php echo esc_html($value); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    
                    <!-- Ticket content will be loaded here dynamically -->
                    <?php
                  
                    foreach ($table_data as $key => $value) {
                       
                        echo '<tr>';
                        foreach ($value as $cell) {
                            echo '<td>' . $cell . '</td>';
                        }
                        echo '</tr>';
                    }

                    ?>
                </tbody>
            </table>
            <?php echo Utils::loader('table-loader'); ?>
        </div>
    <?php
    }

    ?>

</div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.18.1/moment.min.js"></script>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.tablesorter/2.32.0/js/jquery.tablesorter.min.js



"></script>

<script>

    function ticketFilterClick($this) {
        document.querySelector('.table-loader').classList.add('active');

    }
   


    function removeRow(event) {
        let response = JSON.parse(event.detail.xhr.response);
        if (response.success) {
            // Remove the row from the table
            let row = event.detail.target.closest('tr');
            row.parentNode.removeChild(row);
            // Display a success message
            alert(response.data.message);
        } else {
            alert(response.data.message);
        }
    }
    
</script>

<style>
ul.ticket-filter-list
 {
    gap: 20px;
    margin-bottom: 20px;
    align-items: flex-end;
    flex-wrap: wrap;
    background: #fff;
    padding: 35px 0px 35px 0px;
    border: 1px solid #ddd;
    border-radius: 4px;
    margin-top: 30px;
    padding-left: 15px;
}
.ticket-wrap
{
    margin-top: 20px;
}
.dt-search {
    margin-top: -10.5em;
    padding: 15px 20px 9px;

}
div.dt-container .dt-search input {
    border-radius: 3px !important;
    margin-left: 20px;
    }
.comment-ays, .feature-filter, .popular-tags, .stuffbox, .widgets-holder-wrap, .wp-editor-container, p.popular-tags, table.widefat
 {
    background: #fff;
}

.dt-layout-row.dt-layout-table
 {
 background: #fff;
    border: 1px solid #c3c4c7;
    box-shadow: 0 1px 1px rgba(0, 0, 0, .04);
    border-radius: 4px;
    overflow: hidden;
    margin-bottom: 1.5rem;
}
table.dataTable>tbody>tr {
    background-color: #fff;
}
/* style done on 25 july */
a.menu-item.menu-ticket_type
 {
    display: none;
}
td {
    text-transform: capitalize;
}
</style>
<script>
window.addEventListener("load", function () {
    if (sessionStorage.getItem("reloadAfterBack") === "yes") {
        sessionStorage.removeItem("reloadAfterBack");
        window.location.reload(); // Reload the page
    }
});



jQuery(document).ready(function($) {
    $('.saviorclasstest').on('click', function(e) {
        e.preventDefault();
        var supportID = $(this).data('supportid');
        //  alert(supportID);
console.log(supportID);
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
                // alert('AJAX Error: ' + error);
            }
        });
    });
});




jQuery(document).ready(function($) {
    var table = $('#ticketsTable').DataTable({
        // columnDefs: [
        //     { targets: [7], visible: false } // assuming messages is column 7
        // ]
         columnDefs: [
        { targets: [8], visible: false, searchable: true } // index 8 = messages column
    ]
    });

    // Auto redirect if only one search match
    table.on('search.dt', function() {
        var data = table.rows({ filter: 'applied' }).data();

        if (data.length === 1) {
            var row = $('#ticketsTable tbody tr:visible').first();
            var link = row.find('a.saviorclasstest').attr('hx-get');
            if (link) {
                window.location.href = link;
            }
        }
    });
});




</script>