// Add click event listener to delete buttons
document.querySelectorAll('[data-kt-action="delete_row"]').forEach(function (element) {
    element.addEventListener('click', function (e) {
        Swal.fire({
            text: i18n.confirmRemove,
            icon: 'warning',
            buttonsStyling: false,
            showCancelButton: true,
            confirmButtonText: i18n.yes,
            cancelButtonText: i18n.no,
            customClass: {
                confirmButton: 'btn btn-danger',
                cancelButton: 'btn btn-secondary',
            }
        }).then((result) => {
            if (result.isConfirmed) {
                Livewire.dispatch('delete_permission', [this.getAttribute('data-permission-id')]);
            }
        });
    });
});
