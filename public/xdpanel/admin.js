/*
 * XD Panel — admin helpers (dimuat setelah jQuery, Bootstrap & SweetAlert di layouts/admin.blade.php).
 */
(function ($) {
    'use strict';

    // Form dengan data-xd-confirm="pesan" minta konfirmasi (SweetAlert) sebelum submit.
    $(document).on('submit', 'form[data-xd-confirm]', function (event) {
        var form = this;
        if (form.dataset.xdConfirmed === '1') {
            return;
        }

        event.preventDefault();
        swal({
            type: 'warning',
            title: 'Yakin?',
            text: form.getAttribute('data-xd-confirm'),
            showCancelButton: true,
            confirmButtonText: 'Ya, lanjutkan',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc2626',
            closeOnConfirm: false,
        }, function () {
            form.dataset.xdConfirmed = '1';
            form.submit();
        });
    });
})(jQuery);
