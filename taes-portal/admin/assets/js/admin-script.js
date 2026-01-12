
// jQuery(document).ready(function ($) {
//     function initializeDataTable() {
//         $('#supportTicketsTable').DataTable({
//             "paging": true,
//             "pageLength": 20,
//             "lengthChange": false,
//             "searching": true,
//             "ordering": true,
//             "order": [[7, 'desc']],
//             "destroy": true, // Allow reinitialization
//             "columnDefs": [
//                 { "orderable": false, "targets": [2] }
//             ],
//             "language": {
//                 "search": "Search Tickets:",
//                 "lengthMenu": "Show _MENU_ tickets per page",
//                 "info": "Showing _START_ to _END_ of _TOTAL_ tickets"
//             }
//         });

//         // initialize the datatables all tables units, oemmanual, and others
//         $('.wp-list-table').DataTable({
//             "paging": false,
//             "pageLength": 20,
//             "lengthChange": false,
//             "searching": false,
//             "ordering": true,
//             "destroy": true,
//             "columnDefs": [
//                 { "orderable": false, "targets": [-1] } // last column sorting disable
//             ],
//         });
//     }

//     // Initialize DataTables when the page first loads
//     initializeDataTable();

//     // Reinitialize DataTables after HTMX content load
//     document.body.addEventListener('htmx:afterSettle', function (event) {
//         if ($('#supportTicketsTable').hasClass('dataTable')) {
//             $('#supportTicketsTable').DataTable().destroy();
//         }
//         if($('.wp-list-table').hasClass('dataTable')) {
//             $('.wp-list-table').DataTable().destroy();
//         }
//         initializeDataTable();
//     });
// });


jQuery(document).ready(function ($) {
    function initializeDataTable() {
        $('#supportTicketsTable').DataTable({
            "paging": true,
            "pageLength": 20,
            "lengthChange": false,
            "searching": true,
            "ordering": true,
            "order": [[7, 'desc']], // order by Last Message column
            "destroy": true,
            "columnDefs": [
                { "orderable": false, "targets": [2] },   // disable ordering on User col
                { "visible": false, "targets": [-1] }     // hide last column (messages)
            ],
            "language": {
                "search": "Search Tickets:",
                "lengthMenu": "Show _MENU_ tickets per page",
                "info": "Showing _START_ to _END_ of _TOTAL_ tickets"
            }
        });
    }

    initializeDataTable();

    document.body.addEventListener('htmx:afterSettle', function () {
        if ($('#supportTicketsTable').hasClass('dataTable')) {
            $('#supportTicketsTable').DataTable().destroy();
        }
        if ($('.wp-list-table').hasClass('dataTable')) {
            $('.wp-list-table').DataTable().destroy();
        }
        initializeDataTable();
    });
});
