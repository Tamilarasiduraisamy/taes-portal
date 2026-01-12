jQuery(document).ready(function($) {
    // Initialize DataTable for TUG presentations
    var tugTable = null;

    function initializeTugTable() {
        if (tugTable) {
            tugTable.destroy();
        }

        tugTable = $('#tugp_db_table').DataTable({
            pageLength: 8,
            lengthChange: false,
			order: false,
			ordering: true,
            columnDefs: [
    { orderable: false, targets: 3 } // disable sort on last column
],
            language: {
                info: "_START_ - _END_ / _TOTAL_",
                lengthMenu: "_MENU_ Per Page",
                search: "" // Remove search label
            },
            drawCallback: function(settings) {
                // Hide DataTables' native length menu since we're using our own
                var wrapper = $(this).closest('.dataTables_wrapper');
                wrapper.find('.dataTables_length').hide();
                
                // Update our custom per page dropdown to match the current page length
                $('#tugp_db_per_page').val(this.api().page.len());
            }
        });

        // Bind events
        bindTugTableEvents();
    }

    function bindTugTableEvents() {
        // Search functionality - using existing search field
        $('.tugp_db-search').off('keyup').on('keyup', function() {
            tugTable.search(this.value).draw();
        });

        // Search form submission
        $('form#search-tugp_db').off('submit').on('submit', function(e) {
            e.preventDefault();
            var searchTerm = $(this).find('input[type="search"]').val();
            tugTable.search(searchTerm).draw();
        });

        // Per page change - using existing footer pagination
        $('#tugp_db_per_page').off('change').on('change', function() {
            tugTable.page.len($(this).val()).draw();
        });

        // Filter functionality
        $('.filter-btn[data-type="tugp_db"]').off('click').on('click', function() {
            var columns = tugTable.columns().indexes().toArray();
            var filterHtml = '<div class="filter-modal">';
            filterHtml += '<h3>Filter By</h3>';
            
            columns.forEach(function(index) {
                var columnHeader = $(tugTable.column(index).header()).text().trim();
                if (columnHeader && columnHeader !== '') {
                    var values = tugTable.column(index).data().unique().sort().toArray();
                    filterHtml += '<div class="filter-group">';
                    filterHtml += '<label>' + columnHeader + ':</label>';
                    filterHtml += '<select class="filter-select" data-column="' + index + '">';
                    filterHtml += '<option value="">All</option>';
                    values.forEach(function(value) {
                        if (value) {
                            filterHtml += '<option value="' + value + '">' + value + '</option>';
                        }
                    });
                    filterHtml += '</select></div>';
                }
            });
            
            filterHtml += '<div class="filter-actions">';
            filterHtml += '<button class="apply-filters">Apply</button>';
            filterHtml += '<button class="clear-filters">Clear</button>';
            filterHtml += '</div></div>';

            var modal = $('<div class="modal fade"><div class="modal-dialog"><div class="modal-content"><div class="modal-body">' + filterHtml + '</div></div></div></div>');
            modal.modal('show');

            modal.find('.apply-filters').on('click', function() {
                modal.find('.filter-select').each(function() {
                    var column = tugTable.column($(this).data('column'));
                    column.search($(this).val()).draw();
                });
                modal.modal('hide');
            });

            modal.find('.clear-filters').on('click', function() {
                modal.find('.filter-select').val('');
                tugTable.search('').columns().search('').draw();
                modal.modal('hide');
            });
        });

        // Sort functionality
        $('.sort-btn[data-type="tugp_db"]').off('click').on('click', function() {
            var columns = tugTable.columns().indexes().toArray();
            var sortHtml = '<div class="sort-modal">';
            sortHtml += '<h3>Sort By</h3>';
            
            columns.forEach(function(index) {
                var columnHeader = $(tugTable.column(index).header()).text().trim();
                if (columnHeader && columnHeader !== '') {
                    sortHtml += '<div class="sort-group">';
                    sortHtml += '<label>' + columnHeader + ':</label>';
                    sortHtml += '<select class="sort-select" data-column="' + index + '">';
                    sortHtml += '<option value="">No Sort</option>';
                    sortHtml += '<option value="asc">A to Z</option>';
                    sortHtml += '<option value="desc">Z to A</option>';
                    sortHtml += '</select></div>';
                }
            });
            
            sortHtml += '<div class="sort-actions">';
            sortHtml += '<button class="apply-sort">Apply</button>';
            sortHtml += '<button class="clear-sort">Clear</button>';
            sortHtml += '</div></div>';

            var modal = $('<div class="modal fade"><div class="modal-dialog"><div class="modal-content"><div class="modal-body">' + sortHtml + '</div></div></div></div>');
            modal.modal('show');

            modal.find('.apply-sort').on('click', function() {
                var sortOrders = [];
                modal.find('.sort-select').each(function() {
                    var value = $(this).val();
                    if (value) {
                        sortOrders.push([$(this).data('column'), value]);
                    }
                });
                if (sortOrders.length > 0) {
                    tugTable.order(sortOrders).draw();
                }
                modal.modal('hide');
            });

            modal.find('.clear-sort').on('click', function() {
                modal.find('.sort-select').val('');
                tugTable.order([]).draw();
                modal.modal('hide');
            });
        });
    }

    // Initialize table if it exists on the page
    if ($('#tugp_db_table').length) {
        initializeTugTable();
    }
});
