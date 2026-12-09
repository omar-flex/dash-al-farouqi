<!--begin::sidebar menu-->
<div class="app-sidebar-menu overflow-hidden flex-column-fluid">
    <!--begin::Menu wrapper-->
    <div id="kt_app_sidebar_menu_wrapper" class="app-sidebar-wrapper hover-scroll-overlay-y my-5" data-kt-scroll="true"
         data-kt-scroll-activate="true" data-kt-scroll-height="auto"
         data-kt-scroll-dependencies="#kt_app_sidebar_logo, #kt_app_sidebar_footer"
         data-kt-scroll-wrappers="#kt_app_sidebar_menu" data-kt-scroll-offset="5px" data-kt-scroll-save-state="true">
        <!--begin::Menu-->
        <div class="menu menu-column menu-rounded menu-sub-indention px-3 fw-semibold fs-6" id="#kt_app_sidebar_menu"
             data-kt-menu="true" data-kt-menu-expand="false">
            <div class="menu-item {{ request()->routeIs('dashboard') ? 'here show' : '' }}">
                <a class="menu-link" href="{{ route('dashboard') }}">
                    <span class="menu-icon">
                        <i class="fa-sharp-duotone fa-solid fa-chart-network"></i>
                    </span>
                    <span class="menu-title fs-7">{{ __('Dashboards') }}</span>
                </a>
            </div>

            @hasrole('administrator')
                <div data-kt-menu-trigger="click"
                     class="menu-item menu-accordion {{ request()->routeIs('manifest-authorizations.*') ? 'here show' : '' }}">
                    <span class="menu-link">
                        <span class="menu-icon">
                            <i class="fa-sharp-duotone fa-solid fa-file-signature fa-lg"></i>
                        </span>
                        <span class="menu-title fs-7">{{ __('Manifest Authorization') }}</span>
                        <span class="menu-arrow"></span>
                    </span>
                    <div class="menu-sub menu-sub-accordion">
                        <div class="menu-item">
                            <a class="menu-link {{ request()->routeIs('manifest-authorizations.inbounds.*') ? 'active' : '' }}"
                               href="{{ route('manifest-authorizations.inbounds.index') }}">
                                 <span class="menu-icon">
                                        <i class="fa-sharp-duotone fa-solid fa-truck-arrow-right"></i>
                                 </span>
                                <span class="menu-title fs-7">{{ __('Inbounds') }}</span>
                                @if(getManifestAuthorizationsInboundsCount() > 0)
                                    <span class="badge badge-circle badge-danger"> {{getManifestAuthorizationsInboundsCount()}} </span>
                                @endif
                            </a>
                        </div>
                        <div class="menu-item">
                            <a class="menu-link {{ request()->routeIs('manifest-authorizations.outbounds.*') ? 'active' : '' }}"
                               href="{{ route('manifest-authorizations.outbounds.index') }}">
                                 <span class="menu-icon">
                                        <i class="fa-sharp-duotone fa-solid fa-truck-arrow-right fa-flip-horizontal"></i>
                                 </span>
                                <span class="menu-title fs-7">{{ __('Outbounds') }}</span>
                                @if(getManifestAuthorizationsOutboundsCount() > 0)
                                    <span class="badge badge-circle badge-danger"> {{getManifestAuthorizationsOutboundsCount()}} </span>
                                @endif
                            </a>
                        </div>
                    </div>
                </div>
            @endhasrole

                @canany(['list_enter_requests','list_outbounds'])
                    <div data-kt-menu-trigger="click"
                         class="menu-item menu-accordion {{ request()->routeIs('operation-management.*') ? 'here show' : '' }}">
                <span class="menu-link">
                    <span class="menu-icon">
                        <i class="fa-sharp-duotone fa-solid fa-cogs fa-lg"></i>
                    </span>
                    <span class="menu-title fs-7 ">{{ __('Operation Management') }}</span>
                    <span class="menu-arrow"></span>
                </span>
                        <div class="menu-sub menu-sub-accordion">

                            @can('list_enter_requests')
                                <div class="menu-item">
                                    <a class="menu-link {{ request()->routeIs('operation-management.enter_requests.*') ? 'active' : '' }}"
                                       href="{{ route('operation-management.enter_requests.index') }}">
                             <span class="menu-icon">
                                    <i class="fa-sharp-duotone fa-solid fa-truck-arrow-right"></i>
                             </span>
                                        <span class="menu-title fs-7">{{ __('Inbound') }}</span>
                                    </a>
                                </div>
                            @endcanany
                        </div>
                        <div class="menu-sub menu-sub-accordion">
                            @can('list_outbounds')
                                <div class="menu-item">
                                    <a class="menu-link {{ request()->routeIs('operation-management.outbounds.*') ? 'active' : '' }}"
                                       href="{{ route('operation-management.outbounds.index') }}">
                             <span class="menu-icon">
                                    <i class="fa-sharp-duotone fa-solid fa-truck-arrow-right fa-flip-horizontal"></i>
                             </span>
                                        <span class="menu-title fs-7">{{ __('Outbound') }}</span>
                                    </a>
                                </div>
                            @endcanany
                        </div>

                    </div>
                @endcan

                @canany(['list_warehouses','list_locations'])
                    <div data-kt-menu-trigger="click"
                         class="menu-item menu-accordion {{ request()->routeIs('warehouse-management.*') ? 'here show' : '' }}">
                <span class="menu-link">
                    <span class="menu-icon">
                        <i class="fa-sharp-duotone fa-solid fa-warehouse fa-lg"></i>
                    </span>
                    <span class="menu-title fs-7">{{ __('Warehouse Management') }}</span>
                    <span class="menu-arrow"></span>
                </span>
                        <div class="menu-sub menu-sub-accordion">
                            @can('list_warehouses')
                                <div class="menu-item">
                                    <a class="menu-link {{ request()->routeIs('warehouse-management.warehouses.*') ? 'active' : '' }}"
                                       href="{{ route('warehouse-management.warehouses.index') }}">
                             <span class="menu-icon">
                                     <i class="fa-sharp-duotone fa-solid fa-warehouse-full"></i>
                             </span>
                                        <span class="menu-title fs-7">{{ __('Warehouses') }}</span>
                                    </a>
                                </div>
                            @endcanany
                            @can('list_locations')
                                <div class="menu-item">
                                    <a class="menu-link {{ request()->routeIs('warehouse-management.locations.*') ? 'active' : '' }}"
                                       href="{{ route('warehouse-management.locations.index') }}">
                             <span class="menu-icon">
                                 <i class="fa-sharp-duotone fa-solid fa-chart-tree-map"></i>
                             </span>
                                        <span class="menu-title fs-7">{{ __('Locations') }}</span>
                                    </a>
                                </div>
                            @endcanany
                        </div>
                    </div>
                @endcan

                @can('warehouses_report')
                    <div class="menu-item">
                        <a class="menu-link {{ request()->routeIs('warehouses.report') ? 'active' : '' }}"
                           href="{{ route('warehouses.report') }}">
                             <span class="menu-icon">
                                 <i class="fa-sharp-duotone fa-solid fa-file-chart-column fa-lg"></i>
                             </span>
                            <span class="menu-title fs-7">{{ __('Warehouse Report') }}</span>
                        </a>
                    </div>
                    <div class="menu-item">
                        <a class="menu-link {{ request()->routeIs('warehouses.traceability') ? 'active' : '' }}"
                           href="{{ route('warehouses.traceability') }}">
                            <span class="menu-icon">
                                <i class="fa-solid fa-route"></i>
                            </span>
                            <span class="menu-title fs-7">{{ __('product_traceability.title') }}</span>
                        </a>
                    </div>
                @endcanany

            @canany(['list_products'])
                <div class="menu-item {{ request()->routeIs('products.*') ? 'here show' : '' }}">
                    <a class="menu-link" href="{{ route('products.index') }}">
                    <span class="menu-icon">
                          <i class="fa-sharp-duotone fa-solid fa-boxes-stacked fa-lg"></i>
                    </span>
                        <span class="menu-title fs-7">{{ __('Products') }}</span>
                    </a>
                </div>
            @endcanany

            @hasrole('administrator')
            <div class="menu-item {{ request()->routeIs('customers.*') ? 'here show' : '' }}">
                <a class="menu-link" href="{{ route('customers.index') }}">
                    <span class="menu-icon">
                        <i class="fa-sharp-duotone fa-light fa-users-rays fa-lg"></i>
                    </span>
                    <span class="menu-title fs-7">{{ __('Customers') }}</span>
                </a>
            </div>
            @endhasrole

                @hasrole('administrator')
                <div data-kt-menu-trigger="click"
                     class="menu-item menu-accordion {{ request()->routeIs('user-management.*') ? 'here show' : '' }}">
                <span class="menu-link">
                    <span class="menu-icon">
                       <i class="fa-sharp-duotone fa-solid fa-users-gear fa-lg"></i>
                    </span>
                    <span class="menu-title fs-7">{{ __('User Management') }}</span>
                    <span class="menu-arrow"></span>
                </span>
                    <div class="menu-sub menu-sub-accordion">
                        <div class="menu-item">
                            <a class="menu-link {{ request()->routeIs('user-management.users.*') ? 'active' : '' }}"
                               href="{{ route('user-management.users.index') }}">
                             <span class="menu-icon">
                                      <i class="fa-sharp-duotone fa-solid fa-users"></i>
                             </span>
                                <span class="menu-title fs-7">{{ __('Users') }}</span>
                            </a>
                        </div>
                        <div class="menu-item">
                            <a class="menu-link {{ request()->routeIs('user-management.roles.*') ? 'active' : '' }}"
                               href="{{ route('user-management.roles.index') }}">
                            <span class="menu-icon">
                              <i class="fa-sharp-duotone fa-solid fa-shield-check"></i>
                             </span>
                                <span class="menu-title fs-7">{{ __('Roles') }}</span>
                            </a>
                        </div>
                        <div class="menu-item">
                            <a class="menu-link {{ request()->routeIs('user-management.permissions.*') ? 'active' : '' }}"
                               href="{{ route('user-management.permissions.index') }}">
                            <span class="menu-icon">
                              <i class="fa-sharp-duotone fa-solid fa-key-skeleton-left-right"></i>
                            </span>
                                <span class="menu-title fs-7">{{ __('Permissions') }}</span>
                            </a>
                        </div>
                    </div>

                </div>
                @endhasrole

            </div>
        </div>
    </div>

