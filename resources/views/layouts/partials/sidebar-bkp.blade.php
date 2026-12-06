<aside class="main-sidebar elevation-4">
    <!-- Logo -->
    <div class="brand mb-2">
        <!-- <img src="{{ asset('public/images/logo.png') }}" alt="Logo" width="80%"> -->
        <img src="{{ config('assured.brand.logo_url') ?? asset('public/images/logo.png') }}" alt="Logo" width="80%">
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <nav>
            <ul class="nav nav-pills nav-sidebar flex-column"
                data-widget="treeview"
                role="menu"
                data-accordion="false">

                @auth
                    {{-- Admin Sidebar --}}
                    @if(auth()->user()->role === 'admin')
                        <li class="nav-item">
                            <a href="{{ route('admin.dashboard') }}"
                               class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-tachometer-alt"></i>
                                <p>Dashboard</p>
                            </a>
                        </li>

                        {{-- Sponsors & Ads --}}
                        <li class="nav-item has-treeview {{ request()->routeIs('admin.sponsors.*') || request()->routeIs('admin.ads.*') ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ request()->routeIs('admin.sponsors.*') || request()->routeIs('admin.ads.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-handshake"></i>
                                <p>
                                    Sponsors & Ads
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="{{ route('admin.sponsors.index') }}"
                                       class="nav-link {{ request()->routeIs('admin.sponsors.*') && !request()->routeIs('admin.ads.*') ? 'active' : '' }}">
                                        <i class="fas fa-users nav-icon"></i>
                                        <p>Sponsors</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('admin.ads.index') }}"
                                       class="nav-link {{ request()->routeIs('admin.ads.*') ? 'active' : '' }}">
                                        <i class="fas fa-ad nav-icon"></i>
                                        <p>Ads Management</p>
                                    </a>
                                </li>
                            </ul>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.index') ? 'active' : '' }}">
                                <i class="nav-icon fa fa-users"></i>
                                <p>Users</p>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('admin.properties.index') }}"
                               class="nav-link {{ request()->routeIs('admin.properties.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-home"></i>
                                <p>Landlord Properties</p>
                            </a>
                        </li>

                        <li class="nav-item">
                          <a href="{{ route('admin.tenant.applications.index') }}" class="nav-link {{ request()->routeIs('admin.tenant.applications.*') ? 'active' : '' }}">
                            <i class="fas fa-id-card-alt nav-icon"></i>
                            <p>Tenant Profiles</p>
                          </a>
                        </li>


                        <li class="nav-item">
                            <a href="{{ route('admin.kyc_reviews.index') }}" class="nav-link {{ request()->routeIs('admin.kyc_reviews.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-id-card"></i>
                                <p>Tenant KYC</p>
                            </a>
                        </li>

                        {{-- Complaints --}}
                        <li class="nav-item has-treeview {{ request()->routeIs('admin.complaints.*') ? 'menu-open' : '' }}">
                          <a href="#" class="nav-link {{ request()->routeIs('admin.complaints.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-exclamation-circle"></i>
                            <p>
                              Complaints
                              <i class="right fas fa-angle-left"></i>
                            </p>
                          </a>
                          <ul class="nav nav-treeview">
                            <li class="nav-item">
                              <a href="{{ route('admin.complaints.landlord.index') }}"
                                 class="nav-link {{ request()->routeIs('admin.complaints.landlord.*') ? 'active' : '' }}">
                                <i class="fas fa-user-shield nav-icon"></i>
                                <p>Against Landlord</p>
                              </a>
                            </li>
                            <li class="nav-item">
                              <a href="{{ route('admin.complaints.tenant.index') }}"
                                 class="nav-link {{ request()->routeIs('admin.complaints.tenant.*') ? 'active' : '' }}">
                                <i class="fas fa-user-tag nav-icon"></i>
                                <p>Against Tenants</p>
                              </a>
                            </li>
                          </ul>
                        </li>

                         <li class="nav-item">
                            <a href="{{ route('admin.banners.index') }}"
                               class="nav-link {{ request()->routeIs('admin.banners.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-images"></i>
                                <p>Banners</p>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('admin.tickets.index') }}"
                               class="nav-link {{ request()->routeIs('admin.tickets.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-ticket-alt"></i>
                                <p>Support Tickets</p>
                            </a>
                        </li>


                        <!-- Billing & Payments (ADMIN) -->
                        <li class="nav-item has-treeview {{ request()->routeIs('admin.payments.*') ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-credit-card"></i>
                                <p>
                                    Billing & Payments
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="{{ route('admin.payments.index') }}"
                                       class="nav-link {{ request()->routeIs('admin.payments.index') ? 'active' : '' }}">
                                        <i class="fas fa-file-invoice nav-icon"></i>
                                        <p>All Transactions</p>
                                    </a>
                                </li>
                            </ul>
                        </li>

                        <li class="nav-item">
                          <a href="{{ route('admin.settings.edit') }}" class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-cog"></i>
                            <p>Settings</p>
                          </a>
                        </li>

                    {{-- Landlord Sidebar --}}
                    @elseif(auth()->user()->role === 'landlord')
                        <!-- Dashboard -->
                        <li class="nav-item">
                            <a href="{{ route('landlord.dashboard') }}"
                               class="nav-link {{ request()->routeIs('landlord.dashboard') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-tachometer-alt"></i>
                                <p>Dashboard</p>
                            </a>
                        </li>

                        <!-- Properties Treeview -->
                        <li class="nav-item has-treeview {{ request()->routeIs('landlord.properties.*') ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ request()->routeIs('landlord.properties.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-building"></i>
                                <p>
                                    Properties
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                <!-- Add Property -->
                                <li class="nav-item">
                                    <a href="{{ route('landlord.properties.create') }}"
                                       class="nav-link {{ request()->routeIs('landlord.properties.create') ? 'active' : '' }}">
                                        <i class="fas fa-plus-circle nav-icon"></i>
                                        <p>Create Property</p>
                                    </a>
                                </li>
                                <!-- My Properties -->
                                <li class="nav-item">
                                    <a href="{{ route('landlord.properties.index') }}"
                                       class="nav-link {{ request()->routeIs('landlord.properties.index') ? 'active' : '' }}">
                                        <i class="fas fa-list nav-icon"></i>
                                        <p>My Properties</p>
                                    </a>
                                </li>
                            </ul>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('tickets.index') }}"
                               class="nav-link {{ request()->routeIs('tickets.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-ticket-alt"></i>
                                <p>Support Tickets</p>
                            </a>
                        </li>

                        <!-- Billing & Payments (LANDLORD) -->
                        <li class="nav-item has-treeview {{ request()->routeIs('landlord.payments.*') ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ request()->routeIs('landlord.payments.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-credit-card"></i>
                                <p>
                                    Billing & Payments
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="{{ route('landlord.payments.index') }}"
                                       class="nav-link {{ request()->routeIs('landlord.payments.index') ? 'active' : '' }}">
                                        <i class="fas fa-file-invoice nav-icon"></i>
                                        <p>All Transactions</p>
                                    </a>
                                </li>
                            </ul>
                        </li>

                    {{-- Tenant Sidebar --}}
                    @elseif(auth()->user()->role === 'tenant')
                        @php
                            $profile  = auth()->user()->tenantProfile;
                            $status   = $profile->status ?? 'Draft';
                            $approved = $status === 'Approved';
                        @endphp

                        <li class="nav-item">
                            <a href="{{ route('tenant.app.show') }}"
                               class="nav-link {{ request()->routeIs('tenant.app.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-file-alt"></i>
                                <p>My Profile</p>
                            </a>
                        </li>

                        {{-- Dashboard --}}
                        <li class="nav-item">
                            <a href="{{ $approved ? route('tenant.dashboard') : '#' }}"
                               class="nav-link {{ request()->routeIs('tenant.dashboard') ? 'active' : '' }} {{ !$approved ? 'nav-disabled' : '' }}"
                               @if(!$approved) onclick="return false;" @endif>
                                <i class="nav-icon {{ $approved ? 'fas fa-tachometer-alt' : 'fas fa-lock' }}"></i>
                                <p>Dashboard</p>
                            </a>
                        </li>

                        {{-- View Properties --}}
                        <li class="nav-item">
                            <a href="{{ $approved ? route('tenant.properties.index') : '#' }}"
                               class="nav-link {{ request()->routeIs('tenant.properties.*') ? 'active' : '' }} {{ !$approved ? 'nav-disabled' : '' }}"
                               @if(!$approved) onclick="return false;" @endif>
                                <i class="nav-icon {{ $approved ? 'fas fa-home' : 'fas fa-lock' }}"></i>
                                <p>View Properties</p>
                            </a>
                        </li>

                        {{-- My Applications --}}
                        <li class="nav-item">
                            <a href="{{ $approved ? route('tenant.property_applications.index') : '#' }}"
                               class="nav-link {{ request()->routeIs('tenant.property_applications.*') ? 'active' : '' }} {{ !$approved ? 'nav-disabled' : '' }}"
                               @if(!$approved) onclick="return false;" @endif>
                                <i class="nav-icon {{ $approved ? 'fas fa-folder-open' : 'fas fa-lock' }}"></i>
                                <p>My Applications</p>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('tickets.index') }}"
                               class="nav-link {{ request()->routeIs('tickets.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-ticket-alt"></i>
                                <p>Support Tickets</p>
                            </a>
                        </li>

                    @endif
                @endauth

            </ul>
        </nav>
    </div>
</aside>
