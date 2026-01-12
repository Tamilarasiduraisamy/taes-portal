jQuery(document).ready(function($) {
    // Initialize DataTables
    var tables = {};
    
    function initializeTable(type) {
        if (tables[type]) {
            tables[type].destroy();
        }
        
        tables[type] = $('#' + type + '_table').DataTable({
            pageLength: 8,
            lengthChange: false,
            order: [], // No default ordering
            // by default disable or table sorting
            columnDefs: [
                { orderable: false, targets: [0] }, // Disable sorting for the first column (checkbox) and last column (download)
                { orderable: false, targets: -1 }, // Disable sorting for the last column (download)
                { searchable: false, targets: [0] } // Disable searching for the first column (checkbox)
            ],
            drawCallback: function() {
                // Re-bind events after table redraw
                bindTableEvents(type);
               
            }
        });

        // Initial binding of events
        bindTableEvents(type);

        // Bind export button click
        $('.' + type + '_export').off('click').on('click', function() {
            // Get table data excluding checkbox and download columns
            var data = [];
            var headers = [];
            
            // Get headers (excluding checkbox and download columns)
            tables[type].columns().every(function(index) {
                var header = $(this.header()).text().trim();
                if (header && !['Select All', ''].includes(header)) {
                    headers.push(header);
                }
            });
            data.push(headers);

            // Get visible filtered data
            tables[type].rows({ search: 'applied' }).every(function(rowIdx) {
                var rowData = [];
                $(this.node()).find('td').each(function(colIdx) {
                    var header = $(tables[type].column(colIdx).header()).text().trim();
                    if (header && !['Select All', ''].includes(header)) {
                        rowData.push($(this).clone().children().remove().end().text().trim());
                    }
                });
                if (rowData.length > 0) {
                    data.push(rowData);
                }
            });

            // Convert to CSV
            var csvContent = data.map(function(row) {
                return row.map(function(cell) {
                    if (cell.includes('"') || cell.includes(',')) {
                        return '"' + cell.replace(/"/g, '""') + '"';
                    }
                    return cell;
                }).join(',');
            }).join('\n');

            // Create and trigger download
            var blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            var link = document.createElement('a');
            var fileName = type + '_export_' + new Date().toISOString().split('T')[0] + '.csv';

            if (navigator.msSaveBlob) { // IE 10+
                navigator.msSaveBlob(blob, fileName);
            } else {
                link.href = URL.createObjectURL(blob);
                link.download = fileName;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            }
        });
    }

    function bindTableEvents(type) {
        // Search functionality - using existing search field
        $('.' + type + '-search').off('keyup').on('keyup', function() {
            tables[type].search(this.value).draw();
        });

        // Per page change - using existing footer pagination
        $('#' + type + '_per_page').off('change').on('change', function() {
            tables[type].page.len($(this).val()).draw();
        });
    }

    // Initialize tables when page loads
    ['outage-report', 'oemmanual', 'technical-bulletin', 'unit-parts-list', 'file-share', 'tugp_db_table'].forEach(function(type) {
        if ($('#' + type + '_table').length) {
            initializeTable(type);
        }
    });

    // Re-initialize tables when tab is clicked
    $('.tablinks').on('click', function() {
        setTimeout(function() {
            $('.tabcontent:visible table').each(function() {
                var type = $(this).attr('id').replace('_table', '');
                if (type) {
                    initializeTable(type);
                }
            });
        }, 100);
    });

    // Filter functionality
    $('.filter-btn').on('click', function() {
        var type = $(this).data('type');
        if (!tables[type]) return;
        
        var table = tables[type];
        var columns = table.columns().indexes().toArray();
        var filterHtml = '<div class="filter-modal">';
        filterHtml += '<h3>Filter By</h3>';
        
        // Add filter options for each column (except checkbox and download)
        columns.forEach(function(index) {
            var columnHeader = $(table.column(index).header()).text();
            if (columnHeader && !['Select All', ''].includes(columnHeader)) {
                var values = table.column(index).data().unique().sort().toArray();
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
                var column = table.column($(this).data('column'));
                column.search($(this).val()).draw();
            });
            modal.modal('hide');
        });

        modal.find('.clear-filters').on('click', function() {
            modal.find('.filter-select').val('');
            table.search('').columns().search('').draw();
            modal.modal('hide');
        });
    });

    // Sort functionality
    $('.sort-btn').on('click', function() {
        var type = $(this).data('type');
        if (!tables[type]) return;
        
        var table = tables[type];
        var columns = table.columns().indexes().toArray();
        var sortHtml = '<div class="sort-modal">';
        sortHtml += '<h3>Sort By</h3>';
        
        columns.forEach(function(index) {
            var columnHeader = $(table.column(index).header()).text();
            if (columnHeader && !['Select All', ''].includes(columnHeader)) {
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
                table.order(sortOrders).draw();
            }
            modal.modal('hide');
        });

        modal.find('.clear-sort').on('click', function() {
            modal.find('.sort-select').val('');
            table.order([]).draw();
            modal.modal('hide');
        });
    });

    // Download Selected functionality
    $('.download-all-selected').on('click', function() {
        var type = $(this).data('type');
        var selectedFiles = [];
        
        $('#' + type + '_table').find('.select-item:checked').each(function() {
            selectedFiles.push($(this).val());
        });

        if (selectedFiles.length === 0) {
            alert('Please select files to download');
            return;
        }

        $('#loader-loading').css({
            opacity: 1,
            width: '100%',
            height: '100%',
            display: 'flex'
        });

        var zip = new JSZip();
        var folder = zip.folder(type + '-files');
        
        Promise.all(selectedFiles.map(function(url) {
            return fetch(url)
                .then(response => response.blob())
                .then(blob => {
                    var fileName = url.split('/').pop();
                    folder.file(fileName, blob);
                });
        }))
        .then(function() {
            zip.generateAsync({type: 'blob'})
                .then(function(content) {
                    saveAs(content, type + '-files.zip');
                    $('#loader-loading').css({
                        opacity: 0,
                        width: '0',
                        height: '0'
                    });
                });
        })
        .catch(function(error) {
            console.error('Error creating zip:', error);
            alert('Error downloading files. Please try again.');
            $('#loader-loading').css({
                opacity: 0,
                width: '0',
                height: '0'
            });
        });
    });

    // Select All functionality
    $('table').on('change', 'thead input[type="checkbox"]', function() {
        var table = $(this).closest('table');
        var checked = $(this).prop('checked');
        table.find('tbody input[type="checkbox"]').prop('checked', checked);
    });
});
