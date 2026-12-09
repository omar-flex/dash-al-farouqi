<x-default-layout>

    @section('title')
        {{ __('Users') }}
    @endsection

    @section('breadcrumbs')
        {{ Breadcrumbs::render('user-management.users.index') }}
    @endsection

    <div class="card">
        <!--begin::Card header-->
        <div class="card-header border-0 pt-6">
            <!--begin::Card title-->
            <div class="card-title">
                <!--begin::Search-->
                <div class="d-flex align-items-center position-relative my-1">
                    {!! getIcon('magnifier', 'fs-3 position-absolute ms-5') !!}
                    <input type="text" data-kt-user-table-filter="search"
                           class="form-control form-control-solid w-250px ps-13" placeholder="{{ __('Search user') }}"
                           id="mySearchInput"/>
                </div>
                <!--end::Search-->
            </div>
            <!--begin::Card title-->

            <!--begin::Card toolbar-->
            <div class="card-toolbar">
                <!--begin::Toolbar-->
                <div class="d-flex justify-content-end">
                    <button type="button" class="btn btn-light-primary" id="add_user">
                        {!! getIcon('plus', 'fs-2', '', 'i') !!}
                        {{ __('Add User') }}
                    </button>
                </div>

            </div>
            <!--end::Card toolbar-->
        </div>
        <!--end::Card header-->

        <!--begin::Card body-->
        <div class="card-body py-4">
            <!--begin::Table-->
            <div class="table-responsive">
                {{ $dataTable->table() }}
            </div>
            <!--end::Table-->
        </div>
        <!--end::Card body-->
    </div>

    @push('scripts')
        {{ $dataTable->scripts() }}
        <script>
            document.getElementById('mySearchInput').addEventListener('keyup', function () {
                window.LaravelDataTables['users-table'].search(this.value).draw();
            });
            addModal('add_user', '{{ route('user-management.users.create') }}', @js(__('Add User')), 'UserForm', 'users-table');
            editModal('edit_btn', 'user-management/users', @js(__('Edit User')), 'UserForm', 'users-table')
            remove('remove_btn', 'user-management/users', 'users-table', '{{ csrf_token() }}')
        </script>
    @endpush

</x-default-layout>
