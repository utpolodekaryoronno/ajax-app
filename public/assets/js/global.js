(function ($) {

    // Global Toastr config
    toastr.options = {
        closeButton      : true,
        progressBar      : true,
        positionClass    : 'toast-top-right',
        timeOut          : 4000,
        preventDuplicates: true,
        maxOpened        : 1,
        newestOnTop      : true,
    };

    // Global AJAX CSRF
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });


    
    // =========================================================
    // Global Delete Handler
    // =========================================================
    $(document).on('click', '.btn-delete', function () {
        let $btn = $(this);

        Swal.fire({
            title            : $btn.data('title')        || 'আপনি কি নিশ্চিত?',
            text             : $btn.data('text')         || 'এই কাজটি পূর্বাবস্থায় ফেরানো যাবে না!',
            icon             : 'warning',
            showCancelButton : true,
            confirmButtonColor: '#d33',
            cancelButtonColor : '#6c757d',
            confirmButtonText: $btn.data('confirm-text') || 'হ্যাঁ, মুছুন!',
            cancelButtonText : $btn.data('cancel-text')  || 'বাতিল',
        }).then(function (result) {
            if (!result.isConfirmed) return;

            $.ajax({
                url   : $btn.data('url'),
                method: 'DELETE',
                success: function (res) {
                    if (!res.success) return;
                    toastr.success(res.message);
                    let $t = $btn.closest('table');
                    if ($t.length && $.fn.DataTable.isDataTable($t)) {
                        $t.DataTable().ajax.reload(null, false);
                    }
                },
                error: function () {
                    toastr.error('মুছতে সমস্যা হয়েছে!');
                }
            });
        });
    });



}(jQuery));
