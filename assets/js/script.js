$(document).ready(function() {
    $('#sidebarToggle').on('click', function() {
        $('#sidebar').toggleClass('collapsed');
        $('.content').toggleClass('expanded');
    });

    if (typeof $.fn.select2 !== 'undefined') {
        $('.select2').select2({
            theme: 'bootstrap-5',
            width: '100%'
        });
    }

    if (typeof $.fn.dataTable !== 'undefined') {
        $('.datatable').DataTable({
            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
            },
            pageLength: 25,
            order: []
        });
    }

    $('[data-bs-toggle="tooltip"]').tooltip();
});

function deleteConfirm(formId, message) {
    Swal.fire({
        title: '¿Estás seguro?',
        text: message || 'Esta acción no se puede deshacer',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            $('#' + formId).submit();
        }
    });
    return false;
}

function showSuccess(message) {
    Swal.fire({
        icon: 'success',
        title: '¡Éxito!',
        text: message,
        timer: 3000,
        showConfirmButton: false
    });
}

function showError(message) {
    Swal.fire({
        icon: 'error',
        title: 'Error',
        text: message
    });
}

function printContent(elementId) {
    var content = document.getElementById(elementId).innerHTML;
    var original = document.body.innerHTML;
    document.body.innerHTML = content;
    window.print();
    document.body.innerHTML = original;
    location.reload();
}

function calcularVuelto() {
    var total = parseFloat($('#total_pagar').val()) || 0;
    var recibido = parseFloat($('#monto_recibido').val()) || 0;
    var vuelto = recibido - total;
    $('#vuelto').val(vuelto >= 0 ? vuelto.toFixed(2) : '0.00');
}

function formatMoney(n) {
    return 'S/ ' + parseFloat(n).toFixed(2);
}
