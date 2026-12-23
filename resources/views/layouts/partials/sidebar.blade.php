<aside class="main-sidebar elevation-4">
    <!-- Logo -->
    <div class="brand mb-2">
        <img src="{{ \App\Support\Settings::logoUrl() }}" alt="AssuredRent Logo" style="max-width: 175px; height: auto; display: block; margin: 0 auto;">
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
                    {{-- add/update by tanmay das 19-10-26: Super Admin and system-role users; each menu shows only when the role may open it --}}
                    @if(\App\Support\AdminAccess::isPanelUser(auth()->user()))
                        @php $__acc = \App\Support\AdminAccess::class; @endphp
                        @if($__acc::can('admin.dashboard'))
                        <li class="nav-item">
                            <a href="{{ route('admin.dashboard') }}"
                               class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-tachometer-alt"></i>
                                <p>Dashboard</p>
                            </a>
                        </li>
                        @endif

                        {{-- add/update by tanmay das 01-11-26: moved up, right under Dashboard --}}
                        @if($__acc::can('admin.banners.index'))
                        <li class="nav-item">
                            <a href="{{ route('admin.banners.index') }}"
                               class="nav-link {{ request()->routeIs('admin.banners.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-images"></i>
                                <p>Banners</p>
                            </a>
                        </li>
                        @endif

                        {{-- Sponsors & Ads --}}
                        @if($__acc::canAny(['admin.sponsors.index', 'admin.ads.index']))
                        <li class="nav-item has-treeview {{ request()->routeIs('admin.sponsors.*') || request()->routeIs('admin.ads.*') ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ request()->routeIs('admin.sponsors.*') || request()->routeIs('admin.ads.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-handshake"></i>
                                <p>
                                    Sponsors & Ads
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                @if($__acc::can('admin.sponsors.index'))
                                <li class="nav-item">
                                    <a href="{{ route('admin.sponsors.index') }}"
                                       class="nav-link {{ request()->routeIs('admin.sponsors.*') && !request()->routeIs('admin.ads.*') ? 'active' : '' }}">
                                        <i class="fas fa-users nav-icon"></i>
                                        <p>Sponsors</p>
                                    </a>
                                </li>
                                @endif
                                @if($__acc::can('admin.ads.index'))
                                <li class="nav-item">
                                    <a href="{{ route('admin.ads.index') }}"
                                       class="nav-link {{ request()->routeIs('admin.ads.*') ? 'active' : '' }}">
                                        <i class="fas fa-ad nav-icon"></i>
                                        <p>Ads Management</p>
                                    </a>
                                </li>
                                @endif
                            </ul>
                        </li>
                        @endif

                        @if($__acc::can('admin.users.index'))
                        <li class="nav-item">
                            <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.index', 'admin.system-users.*') ? 'active' : '' }}">
                                <i class="nav-icon fa fa-users"></i>
                                <p>Users</p>
                            </a>
                        </li>
                        @endif
                        {{-- add/update by tanmay das 19-10-26: Super Admin only --}}
                        @if($__acc::isSuperAdmin(auth()->user()))
                        <li class="nav-item">
                            <a href="{{ route('admin.roles.index') }}" class="nav-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-user-lock"></i>
                                <p>Roles &amp; Permissions</p>
                            </a>
                        </li>
                        @endif

                        @if($__acc::can('admin.properties.index'))
                        <li class="nav-item">
                            {{-- add/update by tanmay das 19-10-26: the applicants cards page belongs to "All Applications" --}}
                            <a href="{{ route('admin.properties.index') }}"
                               class="nav-link {{ request()->routeIs('admin.properties.*') && !request()->routeIs('admin.properties.applicants') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-home"></i>
                                <p>Landlord Properties</p>
                            </a>
                        </li>
                        @endif

                        {{-- add/update by tanmay das 01-11-26: properties shown on the public homepage --}}
                        @if($__acc::can('admin.homepage-properties.index'))
                        <li class="nav-item">
                            <a href="{{ route('admin.homepage-properties.index') }}" class="nav-link {{ request()->routeIs('admin.homepage-properties.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-star"></i>
                                <p>Homepage Properties</p>
                            </a>
                        </li>
                        @endif

                        {{-- add/update by tanmay das 19-10-26: every tenant application (detail pages count as this menu) --}}
                        @if($__acc::can('admin.applications.all'))
                        <li class="nav-item">
                          <a href="{{ route('admin.applications.all') }}" class="nav-link {{ request()->routeIs('admin.applications.all', 'admin.applications.show', 'admin.properties.applicants') ? 'active' : '' }}">
                            <i class="fas fa-file-signature nav-icon"></i>
                            <p>Property Applications</p>{{-- add/update by tanmay das 22-10-26: was "All Applications" --}}
                          </a>
                        </li>
                        @endif

                        @if($__acc::can('admin.tenant.applications.index'))
                        <li class="nav-item">
                          <a href="{{ route('admin.tenant.applications.index') }}" class="nav-link {{ request()->routeIs('admin.tenant.applications.*') ? 'active' : '' }}">
                            <i class="fas fa-id-card-alt nav-icon"></i>
                            <p>Tenant Profiles</p>
                          </a>
                        </li>
                        @endif

                        {{-- add/update by tanmay das 30-11-26: Landlord Profiles approval queue --}}
                        @if($__acc::can('admin.landlord.profiles.index'))
                        <li class="nav-item">
                          <a href="{{ route('admin.landlord.profiles.index') }}" class="nav-link {{ request()->routeIs('admin.landlord.profiles.*') ? 'active' : '' }}">
                            <i class="fas fa-user-tie nav-icon"></i>
                            <p>Landlord Profiles</p>
                          </a>
                        </li>
                        @endif


                        @if($__acc::can('admin.kyc_reviews.index'))
                        <li class="nav-item">
                            <a href="{{ route('admin.kyc_reviews.index') }}" class="nav-link {{ request()->routeIs('admin.kyc_reviews.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-id-card"></i>
                                <p>KYC Reviews</p>
                            </a>
                        </li>
                        @endif


                        {{-- add/update by tanmay das 01-07-26 --}}
                        @if($__acc::can('admin.background.pending.index'))
                        <li class="nav-item">
                            <a href="{{ route('admin.background.pending.index') }}" class="nav-link {{ request()->routeIs('admin.background.*') || request()->routeIs('admin.applications.background.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-user-shield"></i>
                                <p>Background Check</p>
                            </a>
                        </li>
                        @endif

                        {{-- add/update by tanmay das 07-07-26 --}}
                        @if($__acc::can('admin.income_verifications.index'))
                        <li class="nav-item">
                            <a href="{{ route('admin.income_verifications.index') }}" class="nav-link {{ request()->routeIs('admin.income_verifications.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-file-invoice-dollar"></i>
                                <p>Income Verification</p>
                            </a>
                        </li>
                        @endif

                        {{-- add/update by tanmay das 11-12-26 --}}
                        @if($__acc::can('admin.criminal_record_checks.index'))
                        <li class="nav-item">
                            <a href="{{ route('admin.criminal_record_checks.index') }}" class="nav-link {{ request()->routeIs('admin.criminal_record_checks.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-fingerprint"></i>
                                <p>Criminal Record Check</p>
                            </a>
                        </li>
                        @endif

                        {{-- add/update by tanmay das 22-12-26: Rent Payment Reporting (FrontLobby) --}}
                        @if($__acc::can('admin.rent_payment_reports.index'))
                        <li class="nav-item">
                            <a href="{{ route('admin.rent_payment_reports.index') }}" class="nav-link {{ request()->routeIs('admin.rent_payment_reports.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-file-invoice-dollar"></i>
                                <p>Rent Payment Reporting</p>
                            </a>
                        </li>
                        @endif

                        {{-- Complaints --}}
                        @if($__acc::canAny(['admin.complaints.landlord.index', 'admin.complaints.tenant.index']))
                        <li class="nav-item has-treeview {{ request()->routeIs('admin.complaints.*') ? 'menu-open' : '' }}">
                          <a href="#" class="nav-link {{ request()->routeIs('admin.complaints.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-exclamation-circle"></i>
                            <p>
                              Complaints
                              <i class="right fas fa-angle-left"></i>
                            </p>
                          </a>
                          <ul class="nav nav-treeview">
                            @if($__acc::can('admin.complaints.landlord.index'))
                            <li class="nav-item">
                              <a href="{{ route('admin.complaints.landlord.index') }}"
                                 class="nav-link {{ request()->routeIs('admin.complaints.landlord.*') ? 'active' : '' }}">
                                <i class="fas fa-user-shield nav-icon"></i>
                                <p>Against Landlord</p>
                              </a>
                            </li>
                            @endif
                            @if($__acc::can('admin.complaints.tenant.index'))
                            <li class="nav-item">
                              <a href="{{ route('admin.complaints.tenant.index') }}"
                                 class="nav-link {{ request()->routeIs('admin.complaints.tenant.*') ? 'active' : '' }}">
                                <i class="fas fa-user-tag nav-icon"></i>
                                <p>Against Tenants</p>
                              </a>
                            </li>
                            @endif
                          </ul>
                        </li>
                        @endif

                        @if($__acc::can('admin.tickets.index'))
                        <li class="nav-item">
                            <a href="{{ route('admin.tickets.index') }}"
                               class="nav-link {{ request()->routeIs('admin.tickets.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-ticket-alt"></i>
                                <p>Support Tickets</p>
                            </a>
                        </li>
                        @endif


                        <!-- Billing & Payments (ADMIN) -->
                        @if($__acc::can('admin.payments.index'))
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
                        @endif

                        {{-- add/update by tanmay das 22-09-26: Helpful (ADMIN) --}}
                        @if($__acc::can('admin.sample-forms.index'))
                        <li class="nav-item has-treeview {{ request()->routeIs('admin.sample-forms.*') ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ request()->routeIs('admin.sample-forms.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-hands-helping"></i>
                                <p>
                                    Helpful
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="{{ route('admin.sample-forms.index') }}"
                                       class="nav-link {{ request()->routeIs('admin.sample-forms.index') ? 'active' : '' }}">
                                        <i class="fas fa-file-alt nav-icon"></i>
                                        <p>Sample Forms</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        @endif

                        {{-- add/update by tanmay das 01-08-26 --}}
                        @if($__acc::can('admin.required-documents.index'))
                        <li class="nav-item">
                          <a href="{{ route('admin.required-documents.index') }}" class="nav-link {{ request()->routeIs('admin.required-documents.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-clipboard-check"></i>
                            <p>Acknowledgement Details</p>
                          </a>
                        </li>
                        @endif

                        {{-- add/update by tanmay das 09-10-26 --}}
                        @if($__acc::can('admin.relationships.index'))
                        <li class="nav-item">
                          <a href="{{ route('admin.relationships.index') }}" class="nav-link {{ request()->routeIs('admin.relationships.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-user-friends"></i>
                            <p>Reference Relations</p>
                          </a>
                        </li>
                        @endif

                        {{-- add/update by tanmay das 06-11-26 --}}
                        @if($__acc::can('admin.legal-pages.index'))
                        <li class="nav-item">
                          <a href="{{ route('admin.legal-pages.index') }}" class="nav-link {{ request()->routeIs('admin.legal-pages.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-balance-scale"></i>
                            <p>Legal Pages</p>
                          </a>
                        </li>
                        @endif

                        @if($__acc::can('admin.settings.edit'))
                        <li class="nav-item">
                          <a href="{{ route('admin.settings.edit') }}" class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-cog"></i>
                            <p>Settings</p>
                          </a>
                        </li>
                        @endif

                    {{-- Landlord Sidebar --}}
                    @elseif(auth()->user()->role === 'landlord')
                        {{-- add/update by tanmay das 30-11-26: lock Landlord menus until Admin approves profile; Create Property stays locked until KYC is verified --}}
                        @php
                            $llProfile   = auth()->user()->landlordProfile;
                            $llStatus    = $llProfile->status ?? 'Incomplete';
                            $llApproved  = $llStatus === 'Approved';
                            $llKycOk     = auth()->user()->hasApprovedKyc();
                        @endphp

                        <!-- Dashboard -->
                        <li class="nav-item">
                            <a href="{{ $llApproved ? route('landlord.dashboard') : '#' }}"
                               class="nav-link {{ request()->routeIs('landlord.dashboard') ? 'active' : '' }} {{ !$llApproved ? 'nav-disabled' : '' }}"
                               @if(!$llApproved) onclick="return false;" @endif>
                                <i class="nav-icon {{ $llApproved ? 'fas fa-tachometer-alt' : 'fas fa-lock' }}"></i>
                                <p>Dashboard</p>
                            </a>
                        </li>

                        <!-- My Profile (Always enabled so landlord can view status / upload Govt ID / complete KYC) -->
                        <li class="nav-item">
                            <a href="{{ route('landlord.profile.show') }}"
                               class="nav-link {{ request()->routeIs('landlord.profile.*', 'landlord.onboarding.*', 'landlord.kyc.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-file-alt"></i>
                                <p>My Profile</p>
                            </a>
                        </li>

                        {{-- add/update by tanmay das 05-11-26: the applications list has its own page; the applicants list, application
                             detail, agreement and background / income check pages are reached from it, so this stays highlighted there --}}
                        <li class="nav-item">
                            {{-- add/update by tanmay das 06-11-26: new-applications count removed from the menu on request
                            @php $sidebarNewApplications = auth()->user()->landlordNewApplicationsCount(); @endphp --}}
                            @php $sidebarNewApplications = 0; @endphp
                            <a href="{{ $llApproved ? route('landlord.applications.received') : '#' }}"
                               class="nav-link {{ request()->routeIs('landlord.applications.*', 'landlord.properties.applicants', 'landlord.background.*', 'landlord.financial.*') ? 'active' : '' }} {{ !$llApproved ? 'nav-disabled' : '' }}"
                               @if(!$llApproved) onclick="return false;" @endif>
                                <i class="nav-icon {{ $llApproved ? 'fas fa-inbox' : 'fas fa-lock' }}"></i>
                                <p>
                                    Applications
                                    @if($llApproved && $sidebarNewApplications > 0)
                                    <span class="badge badge-danger right">{{ $sidebarNewApplications }}<span class="sr-only"> new</span></span>
                                    @endif
                                </p>
                            </a>
                        </li>

                        {{-- add/update by tanmay das 06-11-26: Current Tenants --}}
                        <li class="nav-item">
                            <a href="{{ $llApproved ? route('landlord.current-tenants.index') : '#' }}"
                               class="nav-link {{ request()->routeIs('landlord.current-tenants.*') ? 'active' : '' }} {{ !$llApproved ? 'nav-disabled' : '' }}"
                               @if(!$llApproved) onclick="return false;" @endif>
                                <i class="nav-icon {{ $llApproved ? 'fas fa-user-friends' : 'fas fa-lock' }}"></i>
                                <p>Current Tenants</p>
                            </a>
                        </li>

                        <!-- Properties Treeview -->
                        @if(!$llApproved)
                            <li class="nav-item">
                                <a href="#" class="nav-link nav-disabled" onclick="return false;">
                                    <i class="nav-icon fas fa-lock"></i>
                                    <p>Properties</p>
                                </a>
                            </li>
                        @else
                            @php $landlordPropertiesMenu = request()->routeIs('landlord.properties.*') && !request()->routeIs('landlord.properties.applicants'); @endphp {{-- add/update by tanmay das 06-10-26 --}}
                            <li class="nav-item has-treeview {{ $landlordPropertiesMenu ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $landlordPropertiesMenu ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-building"></i>
                                    <p>
                                        Properties
                                        <i class="right fas fa-angle-left"></i>
                                    </p>
                                </a>
                                <ul class="nav nav-treeview">
                                    <!-- Add Property (Requires KYC after Admin approval) -->
                                    <li class="nav-item">
                                        <a href="{{ route('landlord.properties.create') }}"
                                           class="nav-link {{ request()->routeIs('landlord.properties.create') ? 'active' : '' }}"
                                           @if(!$llKycOk) title="Complete KYC verification to create a property" @endif>
                                            <i class="{{ $llKycOk ? 'fas fa-plus-circle' : 'fas fa-lock text-warning' }} nav-icon"></i>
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
                        @endif

                        <!-- Support Tickets (Disabled until approved) -->
                        <li class="nav-item">
                            <a href="{{ $llApproved ? route('tickets.index') : '#' }}"
                               class="nav-link {{ request()->routeIs('tickets.*') ? 'active' : '' }} {{ !$llApproved ? 'nav-disabled' : '' }}"
                               @if(!$llApproved) onclick="return false;" @endif>
                                <i class="nav-icon {{ $llApproved ? 'fas fa-ticket-alt' : 'fas fa-lock' }}"></i>
                                <p>Support Tickets</p>
                            </a>
                        </li>

                        <!-- Billing & Payments (LANDLORD) -->
                        @if(!$llApproved)
                            <li class="nav-item">
                                <a href="#" class="nav-link nav-disabled" onclick="return false;">
                                    <i class="nav-icon fas fa-lock"></i>
                                    <p>Billing &amp; Payments</p>
                                </a>
                            </li>
                        @else
                            <li class="nav-item has-treeview {{ request()->routeIs('landlord.payments.*', 'landlord.financial.payments.*') ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ request()->routeIs('landlord.payments.*', 'landlord.financial.payments.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-credit-card"></i>
                                    <p>
                                        Billing &amp; Payments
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
                        @endif

                        {{-- add/update by tanmay das 22-09-26: Helpful (LANDLORD) --}}
                        @if(!$llApproved)
                            <li class="nav-item">
                                <a href="#" class="nav-link nav-disabled" onclick="return false;">
                                    <i class="nav-icon fas fa-lock"></i>
                                    <p>Helpful</p>
                                </a>
                            </li>
                        @else
                            <li class="nav-item has-treeview {{ request()->routeIs('landlord.sample-forms.*') ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ request()->routeIs('landlord.sample-forms.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-hands-helping"></i>
                                    <p>
                                        Helpful
                                        <i class="right fas fa-angle-left"></i>
                                    </p>
                                </a>
                                <ul class="nav nav-treeview">
                                    <li class="nav-item">
                                        <a href="{{ route('landlord.sample-forms.index') }}"
                                           class="nav-link {{ request()->routeIs('landlord.sample-forms.index') ? 'active' : '' }}">
                                            <i class="fas fa-file-alt nav-icon"></i>
                                            <p>Sample Forms</p>
                                        </a>
                                    </li>
                                    {{-- add/update by tanmay das 14-10-26: the blank move-in inspection form admin uploaded
                                         (moved here from the Move-in Checklist header). Shown only when the file is on disk. --}}
                                    @php
                                        $sidebarInspectionUrl = \App\Support\Settings::moveInInspectionPath()
                                            ? \App\Models\Province::leaseFormUrl(\App\Support\Settings::get('MOVE_IN_INSPECTION_FILE'))
                                            : null;
                                    @endphp
                                    @if ($sidebarInspectionUrl)
                                    <li class="nav-item">
                                        <a href="{{ $sidebarInspectionUrl }}" target="_blank" rel="noopener" class="nav-link"
                                           title="Opens in a new tab">
                                            <i class="fas fa-clipboard-check nav-icon"></i>
                                            <p>Move-in Inspection Form</p>
                                        </a>
                                    </li>
                                    @endif
                                </ul>
                            </li>
                        @endif

                    {{-- Tenant Sidebar --}}
                    @elseif(auth()->user()->role === 'tenant')
                        @php
                            $profile  = auth()->user()->tenantProfile;
                            $status   = $profile->status ?? 'Draft';
                            $approved = $status === 'Approved';
                        @endphp

                        {{-- Dashboard (add/update by tanmay das 06-11-26: moved first, above My Profile) --}}
                        <li class="nav-item">
                            <a href="{{ $approved ? route('tenant.dashboard') : '#' }}"
                               class="nav-link {{ request()->routeIs('tenant.dashboard') ? 'active' : '' }} {{ !$approved ? 'nav-disabled' : '' }}"
                               @if(!$approved) onclick="return false;" @endif>
                                <i class="nav-icon {{ $approved ? 'fas fa-tachometer-alt' : 'fas fa-lock' }}"></i>
                                <p>Dashboard</p>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('tenant.app.show') }}"
                               class="nav-link {{ request()->routeIs('tenant.app.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-file-alt"></i>
                                <p>My Profile</p>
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
                               class="nav-link {{ request()->routeIs('tenant.property_applications.*', 'tenant.applications.*') ? 'active' : '' }} {{ !$approved ? 'nav-disabled' : '' }}"
                               @if(!$approved) onclick="return false;" @endif>
                                <i class="nav-icon {{ $approved ? 'fas fa-folder-open' : 'fas fa-lock' }}"></i>
                                <p>My Applications</p>
                            </a>
                        </li>

                        <!-- Support Tickets (Disabled until approved) -->
                        <li class="nav-item">
                            <a href="{{ $approved ? route('tickets.index') : '#' }}"
                               class="nav-link {{ request()->routeIs('tickets.*') ? 'active' : '' }} {{ !$approved ? 'nav-disabled' : '' }}"
                               @if(!$approved) onclick="return false;" @endif>
                                <i class="nav-icon {{ $approved ? 'fas fa-ticket-alt' : 'fas fa-lock' }}"></i>
                                <p>Support Tickets</p>
                            </a>
                        </li>

                    @endif
                @endauth

            </ul>
        </nav>
    </div>
</aside>
