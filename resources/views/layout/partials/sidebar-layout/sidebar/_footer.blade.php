@hasrole('administrator')
<div class="app-sidebar-footer flex-column-auto pt-2 pb-6 px-6" id="kt_app_sidebar_footer">
    <a class="btn btn-flex flex-center btn-custom btn-primary overflow-hidden text-nowrap px-0 h-40px w-100"
       id="check-remaining-quantity"
       data-bs-toggle="tooltip" data-bs-trigger="hover" data-bs-dismiss-="click"
       title="{{ __('Run a read-only inventory audit') }}">
        <i class="fa-sharp-duotone fa-solid fa-clipboard-check"></i>
        <span class="btn-label">{{ __('Audit Inventory') }}</span>
    </a>
</div>
@endhasrole

