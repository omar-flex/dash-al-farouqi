{{--
    Bulk approval of records whose manifest figures equal the system figures.
    Expects $payload->resource ('inbounds' or 'outbounds') and $payload->tableId.
--}}
@php
    $approveMatchingBody = $payload->resource === 'inbounds'
        ? __(':matching of :waiting waiting inbounds have manifest figures equal to the system figures. Approve them all? The invoicing date will be the warehouse entry date unless one was already entered.')
        : __(':matching of :waiting waiting outbounds have manifest figures equal to the system figures. Approve them all?');
@endphp
<script>
    $(document).on('click', '#approve_matching_btn', function (e) {
        e.preventDefault();
        const button = $(this);
        const customerId = $('#customer_filter').val() || '';
        const confirmTexts = {
            title: @js(__('Approve matching manifests?')),
            body: @js($approveMatchingBody),
            none: @js(__('No waiting record has manifest figures equal to the system figures.')),
        };

        button.prop('disabled', true);
        $.get(@js(route('manifest-authorizations.'.$payload->resource.'.matching')), {customer_id: customerId})
            .done(function (counts) {
                button.prop('disabled', false);
                if (!counts.matching) {
                    Swal.fire({icon: 'info', text: confirmTexts.none, confirmButtonText: @js(__('OK'))});
                    return;
                }

                Swal.fire({
                    title: confirmTexts.title,
                    text: confirmTexts.body
                        .replace(':matching', counts.matching.toLocaleString('en'))
                        .replace(':waiting', counts.waiting.toLocaleString('en')),
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: @js(__('Approval')),
                    cancelButtonText: @js(__('Cancel')),
                    reverseButtons: true
                }).then(function (result) {
                    if (!result.isConfirmed) {
                        return;
                    }

                    Swal.fire({
                        title: @js(__('Approving...')),
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });

                    $.ajax({
                        url: @js(route('manifest-authorizations.'.$payload->resource.'.approve-matching')),
                        method: 'POST',
                        data: {_token: @js(csrf_token()), customer_id: customerId},
                        success: function (response) {
                            Swal.fire({icon: 'success', text: response.message, confirmButtonText: @js(__('OK'))});
                            window.LaravelDataTables[@js($payload->tableId)].ajax.reload();
                        },
                        error: function (xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: @js(__('Error!')),
                                text: xhr.responseJSON?.message || (xhr.status + ''),
                                confirmButtonText: @js(__('OK'))
                            });
                        }
                    });
                });
            })
            .fail(function (xhr) {
                button.prop('disabled', false);
                toastr.error(xhr.status + ' : ' + (xhr.responseJSON?.message || ''));
            });
    });
</script>
