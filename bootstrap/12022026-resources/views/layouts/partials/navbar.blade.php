<nav class="main-header navbar navbar-expand navbar-dark"
     style="background: var(--primary); box-shadow: 0 2px 6px rgba(0,0,0,0.1);">

    <!-- Left navbar links -->
    <ul class="navbar-nav">
        <!-- Sidebar toggle -->
        <li class="nav-item">
            <a class="nav-link text-white" data-widget="pushmenu" href="#" role="button">
                <i class="fas fa-bars"></i>
            </a>
        </li>
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto align-items-center">

        @auth
        <li class="nav-item dropdown user-dropdown">
            <a class="nav-link dropdown-toggle text-white font-weight-bold" href="#" data-toggle="dropdown">
                @if(Auth::user()->avatar)
                    <img src="{{ asset('public/' . Auth::user()->avatar) }}" width="20" height="20" class="img-circle">
                @else
                    <i class="fas fa-user-circle"></i>
                @endif
                <span style="text-transform: capitalize;">{{ Auth::user()->name }} 
                    @if(Auth::user()->landlord_id !== null)
                            (Landlord)
                        @elseif(Auth::user()->tenant_id !== null)
                            (Tenant)
                        @else
                            (Admin)
                    @endif
                </span>
            </a>

            <div class="dropdown-menu dropdown-menu-right shadow custom-dropdown">

                <!-- ✅ Edit Profile -->
                <a class="dropdown-item" href="{{ route('profile.edit') }}">
                    <i class="fas fa-user-edit mr-2 text-primary"></i> Edit Profile
                </a>

                <div class="dropdown-divider"></div>

                <!-- 🔓 Logout -->
                @php
                    // Choose logout route based on role
                    $logoutRoute = Auth::user()->role == 'admin'
                        ? route('admin.logout')
                        : route('logout');
                @endphp

                <form method="POST" action="{{ $logoutRoute }}">
                    @csrf
                    <button type="submit" class="dropdown-item text-danger">
                        <i class="fas fa-sign-out-alt mr-2"></i> Logout
                    </button>
                </form>

            </div>
        </li>
        @endauth

    </ul>
</nav>
