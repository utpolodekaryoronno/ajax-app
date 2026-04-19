(function ($) {

    // =========================================================
    // Initialize all .ajax-datatable tables
    // =========================================================
    function initAllTables() {
        $('.ajax-datatable').each(function () {
            initSingleTable($(this));
        });
    }
    function initSingleTable($table) {

        if ($.fn.DataTable.isDataTable($table)) return;

        let url            = $table.data('url')            || '';
        let exportTitle    = $table.data('export-title')   || 'Export';
        let exportFilename = $table.data('export-filename')|| 'data';

        // Parse excluded columns
        let excludeCols = [];
        let excAttr     = $table.data('exclude-columns');
        if (excAttr !== undefined && excAttr !== '') {
            excludeCols = String(excAttr).split(',').map(Number);
        }

        // Build columns from thead
        let columns = [];
        $table.find('thead tr:first th').each(function () {
            let $th = $(this);
            columns.push({
                data      : $th.data('col'),
                name      : $th.data('col'),
                orderable : $th.data('orderable')  !== false,
                searchable: $th.data('searchable') !== false,
            });
        });

        $table.DataTable({
            processing: true,
            serverSide: true,
            ajax      : url,
            columns   : columns,
            deferRender: true,

            language: {
                processing : '<div class="spinner-border text-primary" role="status"></div>',
                emptyTable : 'No data available',
                zeroRecords: 'No matching records found',
                info       : 'Showing _START_ to _END_ of _TOTAL_ entries',
                infoEmpty  : 'No records available',
                search     : 'Search:',
                lengthMenu : 'Show _MENU_ entries',
                paginate   : {
                    first: '«',
                    last: '»',
                    next: 'Next',
                    previous: 'Previous'
                },
            },

            // ✅ Custom Layout: Show (Left) | Buttons (Center) | Search (Right)
            dom: "<'row mb-3' " +
                    "<'col-sm-12 col-md-4 col-lg-3 mb-2 md-mb-0'l>" +          // Show entries - Left
                    "<'col-sm-12 col-md-4 col-lg-6 text-center'B>" + // Buttons - Center
                    "<'col-sm-12 col-md-4 col-lg-3'f>" +          // Search - Right
                ">" +
                "<'row'<'col-sm-12'tr>>" +
                "<'row mt-2'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",

            buttons: buildButtons(exportTitle, exportFilename, excludeCols),
        });
    }


    // =========================================================
    // Build Buttons - Secondary Style with Dark Text
    // =========================================================
    function buildButtons(title, filename, excludeCols) {
        let today = new Date().toLocaleDateString('en-US');

        let exportOptions = {
            columns: function (idx, data, node) {
                if (excludeCols.indexOf(idx) !== -1) return false;
                if ($(node).closest('th').hasClass('not-export')) return false;
                return true;
            },

            format: {
                header: function (data, columnIdx) {
                    if (!data) return '';
                    return $('<div>' + data + '</div>').text().trim();
                },

                body: function (data, row, column, node) {
                    if (!data) return '';
                    let $node = $(node);
                    let $qty = $node.find('[data-is_quantity="true"]');
                    if ($qty.length > 0) {
                        return $qty.attr('data-orig-value') || data;
                    }

                    let text = $node.text().trim();
                    if (typeof __remove_currency_symbol === 'function') {
                        return __remove_currency_symbol(text);
                    }
                    return text;
                }
            }
        };

        return [
            {
                extend: 'csvHtml5',
                text: '<i class="fas fa-file-csv me-1"></i> CSV',
                className: 'btn btn-secondary text-dark btn-sm',
                filename: filename + '_' + today,
                exportOptions: exportOptions,
                footer: true
            },
            {
                extend: 'excelHtml5',
                text: '<i class="fas fa-file-excel me-1"></i> Excel',
                className: 'btn btn-secondary text-dark btn-sm',
                filename: filename + '_' + today,
                title: title,
                exportOptions: exportOptions,
                footer: true
            },
            {
                extend: 'pdfHtml5',
                orientation: 'landscape',
                pageSize: 'A4',
                text: '<i class="fas fa-file-pdf me-1"></i> PDF',
                className: 'btn btn-secondary text-dark btn-sm',
                filename: filename + '_' + today,
                title: title,
                exportOptions: exportOptions,
                footer: true
            },
            {
                extend: 'print',
                text: '<i class="fas fa-print me-1"></i> Print',
                className: 'btn btn-secondary text-dark btn-sm',
                title: title,
                exportOptions: exportOptions,
                footer: true,
                customize: function (win) {
                    $(win.document.body)
                        .css('font-size', '12pt')
                        .prepend('<p style="text-align:center; margin:15px 0;">Date: ' + today + '</p>');
                }
            },
            {
                extend: 'colvis',
                text: '<i class="fas fa-columns me-1"></i> Columns',
                className: 'btn btn-secondary text-dark btn-sm',
            }
        ];
    }


    $(document).ready(function () {
        initAllTables();
    });

}(jQuery));
