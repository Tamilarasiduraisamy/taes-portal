jQuery(document).ready(function ($) {
    var timeout;
    var ajaxUrl = saviorPro.ajax_url;
    var nonce = saviorPro.nonce;
    $(".username").hover(function () {
        $(".dropdown-menu").css("display", "block");
    }, function () {
        timeout = setTimeout(function () {
            $(".dropdown-menu").css("display", "none");
        }, 300);
    });

    $(".dropdown-menu").hover(function () {
        clearTimeout(timeout);
        $(this).css("display", "block");
    }, function () {
        timeout = setTimeout(function () {
            $(this).css("display", "none");
        }, 300);
    });

    $(document).mousemove(function (e) {
        var dropdownOffset = $(".dropdown-menu").offset();
        if (dropdownOffset) {
            var dropdownHeight = $(".dropdown-menu").outerHeight();
            var dropdownWidth = $(".dropdown-menu").outerWidth();
            var nearDistance = 200;

            if (e.pageX < dropdownOffset.left - nearDistance ||
                e.pageX > dropdownOffset.left + dropdownWidth + nearDistance ||
                e.pageY < dropdownOffset.top - nearDistance ||
                e.pageY > dropdownOffset.top + dropdownHeight + nearDistance) {
                $(".dropdown-menu").css("display", "none");
            }
        }
    });

    //
    function ss_ajax(action, data = {}) {
        return new Promise((resolve, reject) => {
            $.ajax({
                url: saviorPro.ajax_url,
                type: 'POST',
                data: {
                    action: action,
                    nonce: saviorPro.nonce,
                    ...data
                },
                success: function (response) {
                    console.log('Success:', response);
                    resolve(response);
                },
                error: function (xhr, status, error) {
                    console.log('Error:', error);
                    reject(error);
                }
            });
        });
    }


    // // Initialize a DataTable with the provided options
    // function initializeDataTable(tableId, perPageId, searchClass, exportButtonClass = '', csvClass = '') {
    //     var table = $(tableId).DataTable({
    //         "pageLength": 8,
    //         "lengthChange": false,
    //         "paging": true,
    //         "ordering": false,
    //         "infoCallback": function (settings, start, end, max, total, pre) {
    //             return start + " - " + end + " / " + total;
    //         },
    //         "dom": 'Bfrtip',
    //         "buttons": [
    //             {
    //                 extend: 'csvHtml5',
    //                 text: 'Export File List',
    //                 className: csvClass,
    //                 exportOptions: {
    //                     columns: ':visible'
    //                 }
    //             }
    //         ],
    //     });

    //     // Handle change in items per page
    //     $(perPageId).on('change', function () {
    //         var newPerPage = parseInt($(this).val());
    //         table.page.len(newPerPage).draw();
    //     });

    //     // Handle custom search
    //     $(searchClass).on('keyup', function () {
    //         table.search($(this).val()).draw();
    //     });

    //     // Handle custom export button click
    //     if (exportButtonClass !== '') {
    //         $(exportButtonClass).on('click', function () {
    //             table.button('.' + csvClass).trigger();
    //         });
    //     }


    //     return table;
    // }

    // // Get current page id from body class and check if 424 exists
    // var currentPageId = $('body').attr('class').match(/page-id-(\d+)/);
    // if (currentPageId && currentPageId[1] === '424') {
    //     // Initialize all tables
    //     var reportTable = initializeDataTable('#report_table', '#report_per_page', '.report-search', '.report_export', 'report-csv-export');
    //     var omManualsTable = initializeDataTable('#om_manuals_table', '#om_manuals_per_page', '.om_manuals-search', '.om_manuals_export', 'om_manuals-csv-export');
    //     var technicalBulletins = initializeDataTable('#technical_bulletins_table', '#technical_bulletins_per_page', '.technical_bulletins-search', '.technical_bulletins_export', 'technical_bulletins-csv-export');
    //     var unitPartsList = initializeDataTable('#unit_parts_list_table', '#unit_parts_list_per_page', '.unit_parts_list-search', '.unit_parts_list_export', 'unit_parts_list-csv-export');
    //     var fileShare = initializeDataTable('#file_share_table', '#file_share_per_page', '.file_share-search');
    // }
    // if (currentPageId && currentPageId[1] === '426') {
    //     // Initialize DataTable
    //     var tugp = initializeDataTable('#tugp_table', '#tugp_per_page', '.search-field-tugp');
    // }







    // Handle form submission for search
    $('form#search-tugp').on('submit', function (event) {
        event.preventDefault();
        // Get the search term from the input field within the form
        let searchTerm = $(this).find('input[type="search"]').val();
        console.log('Form search term:', searchTerm);

        // Perform the search and redraw the table
        tugp.search(searchTerm).draw();
    });



    $('body').on('change', '.select-item', function () {
        let type = $(this).data('type');
        let itemValue = $(this).val();
        let isChecked = $(this).is(':checked');
        setItemToDownload(type, itemValue, isChecked);
    });

    function setItemToDownload(type, value, isChecked) {
        if (type) {
            let hiddenField = $(`.temp_hidden [name="${type}"]`);
            let currentValue = hiddenField.val();
            let valuesArray = currentValue ? currentValue.split(',') : [];

            if (isChecked) {
                // Add value if it's not already in the array
                if (!valuesArray.includes(value)) {
                    valuesArray.push(value);
                }
            } else {
                // Remove value if it's in the array
                valuesArray = valuesArray.filter(item => item !== value);
                $(`.select-item[data-type="${type}"][value="${value}"]`).prop('checked', false);
            }

            // Update the hidden field value
            hiddenField.val(valuesArray.join(','));
        }
    }

    // $('.download-all-selected').on('click', function () {
    //     $('#loader-loading').css({
    //         opacity: 1,
    //         width: '100%',
    //         height: '100%',
    //         display: 'flex',
    //     });

    //     let type = $(this).data('type');
    //     let fileInputValue = $(`.temp_hidden [name="${type}"]`).val();

    //     // Check if fileInputValue is empty or contains only empty strings after split
    //     if (!fileInputValue || !fileInputValue.split(',').filter(Boolean).length) {
    //         alert('No files selected.');
    //         $('#loader-loading').css({
    //             opacity: 0,
    //             width: '0',
    //             height: '0',
    //             display: 'none',
    //         });
    //         return;
    //     }

    //     let allFiles = fileInputValue.split(',').filter(Boolean);

    //     let zip = new JSZip();
    //     let folder = zip.folder(`${type}-files`);

    //     let downloadPromises = allFiles.map(function (url) {
    //         return fetch(url)
    //             .then(response => response.blob())
    //             .then(blob => {
    //                 let fileName = url.split('/').pop();
    //                 folder.file(fileName, blob);
    //             });
    //     });

    //     Promise.all(downloadPromises).then(function () {
    //         zip.generateAsync({ type: "blob" })
    //             .then(function (content) {
    //                 let zipFileName = `${type}-files.zip`;
    //                 let link = document.createElement('a');
    //                 link.href = URL.createObjectURL(content);
    //                 link.download = zipFileName;
    //                 link.click();
    //                 $('#loader-loading').css({
    //                     opacity: 0,
    //                     width: '0',
    //                     height: '0',
    //                 });
    //             });
    //     }).catch(function (error) {
    //         console.error("Error creating ZIP file:", error);
    //     });
    // });


    $('body').on('click', '.unitnamelist .unitname', function () {
        let id = $(this).data('id');
        toggleUnitSelection(id, $(this));
        updateSelectAllText();
    });

    // Handle select/unselect all
    $('body').on('click', '.select-all-region', function () {
        if ($(this).text() === 'Select All') {
            selectAllUnits();
        } else {
            unselectAllUnits();
        }
        updateSelectAllText();
    });

    // Toggle individual unit selection
    function toggleUnitSelection(id, element) {
        let unitIdsArray = getUnitIdsArray();

        if (unitIdsArray.includes(id.toString())) {
            unitIdsArray = unitIdsArray.filter(unitId => unitId !== id.toString());
            element.removeClass('selected');
        } else {
            unitIdsArray.push(id);
            element.addClass('selected');
        }

        setUnitIdsValue(unitIdsArray);
    }

    // Select all units
    function selectAllUnits() {
        let unitIdsArray = getUnitIdsArray();

        $('.unitnamelist .unitname').each(function () {
            let id = $(this).data('id');
            if (!unitIdsArray.includes(id.toString())) {
                unitIdsArray.push(id);
                $(this).addClass('selected');
            }
        });

        setUnitIdsValue(unitIdsArray);
        $('.select-all-region').text('Unselect All');
    }

    // Unselect all units
    function unselectAllUnits() {
        $('.unitnamelist .unitname').removeClass('selected');
        setUnitIdsValue([]);
        $('.select-all-region').text('Select All');
    }

    // Update the select/unselect all button text
    function updateSelectAllText() {
        if ($('.unitnamelist .unitname').length === $('.unitnamelist .unitname.selected').length) {
            $('.select-all-region').text('Unselect All');
        } else {
            $('.select-all-region').text('Select All');
        }
    }

    // Get the current unit IDs as an array
    function getUnitIdsArray() {
        return $("#unit_ids").val().split(',').map(id => id.trim()).filter(id => id !== "");
    }

    // Set the unit IDs field value
    function setUnitIdsValue(unitIdsArray) {
        $("#unit_ids").val(unitIdsArray.join(','));
    }



    // Open Popup
    $('body').on('click', '.file_share_export', function (event) {
        event.preventDefault();
        // Get Content 
        $('#filesharepopup .modal-content').html(saviorPro.loading_icon)
        $.ajax({
            url: ajaxUrl,
            type: 'GET',
            data: {
                action: 'popup_content',
                nonce: nonce,
            },
            success: function (response) {
                $('#filesharepopup .modal-content').html(response.data);
            }
        })
    })

    $('body').on('click', '#addShareReport', function (event) {
        event.preventDefault();
        let unitIds = $('#unit_id').val();
        let fileIds = $('#file_ids').val();
        let fs_category = $('#fs_category').val();

        if (unitIds && fileIds) {
            // Loader display
            $("#loader-share").css({
                'opacity': 1,
                "width": "100%",
                "height": "100%",
                "z-index": "99"
            }).show();
            let data = {
                action: 'add_share_report',
                nonce: nonce,
                unit_id: unitIds,
                file_ids: fileIds,
                fs_category: fs_category
            }

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: data,
                success: function (response) {
                    if (response.success) {
                        $("#loader-share").css({
                            'opacity': 10,
                            "width": "0",
                            "height": "0",
                        }).hide();
                        $('.step1').hide();
                        $('.step2').hide();
                        $('.step3').hide();
                        $('.showAfterSuccess').show();
                        $('.popup-title').text('File Shared');
                    } else {
                        alert('Error adding report');
                        $("#loader-share").css({
                            'opacity': 10,
                            "width": "0",
                            "height": "0",
                        }).hide();
                    }
                }
            })
        } else {
            // alert('Please select units and files');
        }
    });

  // Notification functionality
    function handleBellNotification() {
        // Show notification on hover
        $(".bell-icon").hover(function () {
            $(".bell-notification").addClass("show");
        }, function () {
            // Only hide if the mouse is outside the notification area
            setTimeout(function () {
                if (!$(".bell-notification:hover").length) {
                    $(".bell-notification").removeClass("show");
                }
            }, 300);
        });

        // Mousemove functionality to hide bell notification
        $(document).mousemove(function (e) {
            var $notification = $(".bell-notification");
            var notificationOffset = $notification.offset();
            var notificationHeight = $notification.outerHeight();
            var notificationWidth = $notification.outerWidth();
            var bellIconOffset = $(".bell-icon").offset();
            var nearDistance = 200;

            // Check if the mouse is outside the bell icon and notification
            if (
                (e.pageX < bellIconOffset.left - nearDistance) ||
                (e.pageX > bellIconOffset.left + $(".bell-icon").outerWidth() + nearDistance) ||
                (e.pageY < bellIconOffset.top - nearDistance) ||
                (e.pageY > bellIconOffset.top + $(".bell-icon").outerHeight() + nearDistance) &&
                (
                    e.pageX < notificationOffset.left - nearDistance ||
                    e.pageX > notificationOffset.left + notificationWidth + nearDistance ||
                    e.pageY < notificationOffset.top - nearDistance ||
                    e.pageY > notificationOffset.top + notificationHeight + nearDistance
                )
            ) {
                $notification.removeClass("show");
            }
        });
    }

    // Call the notification handler
    handleBellNotification();
	
	
	// ✅ Runs on page load and resize.
	function setSidebarHeight() {
	  // Get the window height
	  const windowHeight = window.innerHeight;

	  // Get the height of the header
	  const header = document.querySelector('.header-sec');
	  const headerHeight = header ? header.offsetHeight : 0;

	  // Calculate the remaining height
	  const sidebarHeight = windowHeight - headerHeight - 1;

	  // Set the height of the sidebar for error404 pages
	  const sidebar404 = document.querySelector('.error404 .sidebar');
	  if (sidebar404) {
		sidebar404.style.height = sidebarHeight + 'px';
	  }
	}

	// ✅ Runs on page load and resize on Mobile menu.
	function setSidebarHeightMobile() {
	  // Check if window width is greater than 1024px
	  if (window.innerWidth < 1024) {
		const windowHeight = window.innerHeight;
		const sidebarHeight = windowHeight - 91;

		const sidebar = document.querySelector('.pp-offcanvas-body .sidebar-col');
		if (sidebar) {
		  sidebar.style.height = sidebarHeight + 'px';
		}
	  } else {
		// Reset the sidebar height to auto if under 1024px
		const sidebar = document.querySelector('.pp-offcanvas-body .sidebar-col');
		if (sidebar) {
		  sidebar.style.height = 'auto';
		}
	  }
	}

	// ✅ Combined handler to run both functions
	function updateSidebarHeights() {
	  setSidebarHeight();
	  setSidebarHeightMobile();
	}

	// Run on load
	window.addEventListener('load', updateSidebarHeights);

	// Run on resize
	window.addEventListener('resize', updateSidebarHeights);
	
});

jQuery(window).on('load', function() {
	const ajaxUrl = saviorPro.ajax_url;
	const nonce = saviorPro.nonce;
	// Functions
	// function messageRead(event) {
	// 	let response = JSON.parse(event.detail.xhr.response);
	// 	console.log(response);
	// 	if (response.success === true) {
	// 		showNotificationsCounter(response.unread_count);
	// 	}
	// }


window.messageRead = function(event) {
    let response = JSON.parse(event.detail.xhr.response);
    console.log(response);
    if (response.success === true) {
        showNotificationsCounter(response.unread_count);
    }
};



	// show Notifications
	function showNotificationsCounter(totalNotifications = 0) {
		let parentDiv = document.getElementById('notifications_count');
		// check if notifications_counter exists, then update the content; else create and add content
		if (document.getElementById('notifications_counter')) {
			document.getElementById('notifications_counter').textContent = totalNotifications;
		} else {
			parentDiv.insertAdjacentHTML('afterbegin', '<span id="notifications_counter">' + totalNotifications + '</span>');
		}
	}

	window.onload = function () {
		fetch(ajaxUrl + '?action=get_unread_notifications_count', {
			method: 'GET',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded',
			}
		})
			.then(response => response.json())
			.then(data => {
				let notificationsCount = data.data ?? 0;
				showNotificationsCounter(notificationsCount);
			})
			.catch(error => {
				console.error('Error fetching notifications:', error);
				showNotificationsCounter(0); // Show 0 in case of error
			});
	};

	function updateElementForNextIteration(event) {
		console.log(event);
	}
});


jQuery(document).ready(function($){
  if ($('body').hasClass('page-id-89')) {
    $('.elementor-element.elementor-element-94a24db a').removeAttr('href');
  }
});

// (function($) {

//     function initUnitsDataTable() {
//         let table = $(".units_new-pagination");

//         if (!table.length) return;

//         if ($.fn.DataTable.isDataTable(table)) {
//             table.DataTable().destroy();
//         }

//         // Set to a high number to show all page numbers
//         $.fn.DataTable.ext.pager.numbers_length = 20; // More than your total pages

//         table.DataTable({
//             pageLength: 10,
//             ordering: false,
//             searching: true,
//             lengthChange: false,
//             info: true,
//             // pagingType: "full_numbers"
//         });
//     }

//     $(document).ready(function() {
//         initUnitsDataTable();
//     });

// })(jQuery);




(function ($) {

    $.fn.DataTable.ext.pager.fullNumbersNoEllipses = function (page, pages) {

        var numbers = [];
        var btns = [];

        for (var i = 0; i < pages; i++) {
            numbers.push(i);
        }

        btns.push('first');
        btns.push('previous');
        btns.push(numbers);
        btns.push('next');
        btns.push('last');

        return btns;
    };


    function initUnitsDataTable() {
        let table = $(".units_new-pagination");

        if (!table.length) return;

        if ($.fn.DataTable.isDataTable(table)) {
            table.DataTable().destroy();
        }

        table.DataTable({
            pageLength: 10,
            ordering: false,
            searching: true,
            lengthChange: false,
            info: true,

            // IMPORTANT for DataTables 2.x
            pager: $.fn.DataTable.ext.pager.fullNumbersNoEllipses
        });
    }

    $(document).ready(function () {
        initUnitsDataTable();
    });

})(jQuery);
