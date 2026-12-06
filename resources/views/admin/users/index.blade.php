
@extends('layouts.admin')

@section('title', 'Manage Users')

@section('content')
	<div class="card">
	    <div class="card-header d-flex justify-content-between align-items-center">
	    <h4 class="mb-0">Users</h4>
	    <form method="GET" class="form-inline ml-auto">
	        <input type="hidden" name="tab" value="{{ $tab }}"> {{-- add/update by tanmay das 19-10-26: filters stay in the open tab --}}
	        <input type="text" name="keyword" value="{{ request('keyword') }}" class="form-control mr-2" placeholder="Search name/email">
	        <select name="role" class="form-control mr-2" aria-label="Role">
	            <option value="">All Roles</option>
	            {{-- add/update by tanmay das 19-10-26: only the roles of the open tab --}}
	            @foreach ($tabRoles as $r)
	                <option value="{{ $r }}" {{ $role === $r ? 'selected' : '' }}>{{ $roleLabels[$r] ?? ucfirst($r) }}</option>
	            @endforeach
	        </select>
	        <select name="status" class="form-control mr-2">
	            <option value="">All Status</option>
	            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
	            <option value="suspended" {{ request('status') == 'suspended' ? 'selected' : '' }}>Suspended</option>
	            <option value="archived" {{ request('status') == 'archived' ? 'selected' : '' }}>Archived</option>
	            <option value="deleted" {{ request('status') == 'deleted' ? 'selected' : '' }}>Deleted</option>
	        </select>
	        <button class="btn btn-primary btn-sm">Filter</button>
	    </form>
	    {{-- add/update by tanmay das 19-10-26: Super Admin adds admin-panel users; a role decides their menus --}}
	    @if ($tab === 'system' && \App\Support\AdminAccess::isSuperAdmin(auth()->user()))
	        <a href="{{ route('admin.system-users.create') }}" class="btn btn-success btn-sm ml-2"><i class="fas fa-user-plus mr-1" aria-hidden="true"></i> Add System User</a>
	        <a href="{{ route('admin.roles.index') }}" class="btn btn-light btn-sm ml-2"><i class="fas fa-user-lock mr-1" aria-hidden="true"></i> Roles</a>
	    @endif
	</div>


    {{-- add/update by tanmay das 19-10-26: Tenants & Landlords / System Users tabs; links keep the keyword + status filters --}}
    @php
        $keepUsers = array_filter(['keyword' => request('keyword'), 'status' => request('status')], fn ($v) => $v !== null && $v !== '');
        $userTabs = [
            'platform' => ['Tenants & Landlords', 'fas fa-users',      'info'],
            'system'   => ['System Users',        'fas fa-user-shield', 'dark'],
        ];
    @endphp
    <div class="card-body pb-0">
        <ul class="nav nav-tabs mb-0">
            @foreach ($userTabs as $key => [$label, $icon, $color])
                <li class="nav-item">
                    <a class="nav-link {{ $tab === $key ? 'active' : '' }}"
                       href="{{ route('admin.users.index', $key === 'platform' ? $keepUsers : $keepUsers + ['tab' => $key]) }}"
                       @if ($tab === $key) aria-current="page" @endif>
                        <i class="{{ $icon }} mr-1" aria-hidden="true"></i> {{ $label }}
                        <span class="badge badge-pill badge-{{ $color }} ml-1">{{ $tabCounts[$key] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="card-body table-responsive p-0">
       
        <table class="table table-hover table-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name (ID)</th>
                    <th>Rating</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $index => $user)
                <tr>
                    <td>{{ $users->firstItem() + $index }}</td>
                    <td>{{ $user->name }}
                      @if($user->landlord_id)
                        <br/>
                       <span class="badge badge-dark mr-2" style="font-size: 0.7rem;">
               
                        {{ $user->landlord_id }}
                      </span>

                      @elseif($user->tenant_id)

                        <br/>
                       <span class="badge badge-dark mr-2" style="font-size: 0.7rem;">
                        <i class="fas fa-hashtag"></i>
                        {{ $user->tenant_id }}
                      </span>
                      @endif
                    </td>
                    <td>
                      @php
                        // Expecting these two values to be provided by controller for non-admin users:
                        // $user->avg_rating  (float|null)
                        // $user->ratings_count (int)
                        $avg = !in_array($user->role, ['tenant', 'landlord'], true) ? null : ($user->avg_rating ?? null);
                        $count = !in_array($user->role, ['tenant', 'landlord'], true) ? 0 : ($user->ratings_count ?? 0);
                        $filled = (int) floor($avg ?? 0);
                        $half   = ($avg && $avg - $filled >= 0.25 && $avg - $filled < 0.75) ? 1 : 0;
                        $empty  = 5 - $filled - $half;

                        // target route:
                        $ratingsUrl = in_array($user->role, ['tenant', 'landlord'], true)
                          ? route('admin.users.ratings.index', $user)
                          : null;
                      @endphp

                      @if(!in_array($user->role, ['tenant', 'landlord'], true))
                        <span class="text-muted">—</span>
                      @else
                        <a href="{{ $ratingsUrl }}" class="text-decoration-none" title="View all ratings">
                          @for($i=0;$i<$filled;$i++) <i class="fas fa-star text-warning"></i> @endfor
                          @if($half) <i class="fas fa-star-half-alt text-warning"></i> @endif
                          @for($i=0;$i<$empty;$i++) <i class="far fa-star text-warning"></i> @endfor
                          <span class="ml-1 small text-muted">
                            {{ number_format($avg ?? 0, 1) }} / 5 ({{ $count }})
                          </span>
                        </a>
                      @endif
                    </td>

                    <td>{{ $user->email }}</td>
                    <td>{{ $roleLabels[$user->role] ?? ucfirst($user->role) }}</td>
                    <td>
                        <span class="badge badge-{{ $user->status === 'active' ? 'success' : ($user->status === 'suspended' ? 'warning' : ($user->status === 'archived' ? 'secondary' : 'danger')) }}">
                            {{ ucfirst($user->status) }}
                        </span>
                    </td>
                    <td class="table-actions">

                    @php
                    $userData = [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->role,
                        'status' => $user->status,
                        'mobile' => $user->mobile,
                        // add/update by tanmay das 30-11-26: date of birth entered at registration (with age)
                        'date_of_birth' => $user->date_of_birth ? $user->date_of_birth->format('d M Y').' ('.$user->date_of_birth->age.' yrs)' : null,
                        'house_no' => $user->house_no,
                        'street_name' => $user->street_name,
                        'is_verified' => $user->is_verified,

                        // add/update by tanmay das 20-08-26: full local date/time with
                        // zone + region, same format the property pages use
                        'last_login_at' => $user->last_login_at_display,
                        'last_login_ip' => $user->last_login_ip,

                        'created_at' => $user->created_at_display,
                        'updated_at' => $user->updated_at_display,

                        'country' => optional($user->countryRelation)->name,
                        'province' => optional($user->provinceRelation)->name,
                        'city' => optional($user->cityRelation)->name,
                    ];
                @endphp



						<button class="btn btn-sm btn-info view-user btn-compact" data-user='@json($userData)'>
						    <i class="fas fa-eye"></i>
						</button>


                        @php
                            // add/update by tanmay das 19-10-26: only the Super Admin may change system users
                            $rowIsSystem = !in_array($user->role, \App\Support\AdminAccess::PLATFORM_ROLES, true);
                            $rowManageable = !$rowIsSystem || \App\Support\AdminAccess::isSuperAdmin(auth()->user());
                        @endphp
                        @if ($rowIsSystem && $rowManageable && !$user->trashed())
                            <a href="{{ route('admin.system-users.edit', $user) }}" class="btn btn-sm btn-outline-primary btn-compact" title="Edit system user" aria-label="Edit {{ $user->name }}">
                                <i class="fas fa-user-edit" aria-hidden="true"></i>
                            </a>
                        @endif
                        @if ($rowManageable)
                        <div class="btn-group btn-group-sm mb-1">
                        	
                            @foreach (['active', 'suspended', 'archived'] as $status)
							    @if ($user->id !== auth()->id() && $user->status !== $status && !$user->trashed())
							        <button class="btn btn-outline-info change-status"
							                data-id="{{ $user->id }}"
							                data-status="{{ $status }}">
							            {{ ucfirst($status) }}
							        </button>
							    @endif
							@endforeach
                        </div>

                        @if ($user->id !== auth()->id())
						    {{-- add/update by tanmay das 28-10-26: no delete / permanent delete for a user with an agreement
						         number (as tenant or landlord); a disabled lock says why. Refused server-side too. --}}
						    @if (!$user->trashed())
						        @if (!empty($user->has_agreement))
						            <span class="d-inline-block" tabindex="0" data-toggle="tooltip" title="Has a rental agreement (agreement number issued) - cannot be deleted">
						                <button class="btn btn-sm btn-outline-secondary" disabled aria-label="Cannot delete: this user has a rental agreement">
						                    <i class="fas fa-lock" aria-hidden="true"></i>
						                </button>
						            </span>
						        @else
						        <button class="btn btn-sm btn-danger delete-user" data-id="{{ $user->id }}">
						            <i class="fas fa-trash"></i>
						        </button>
						        @endif
						    @else
						        <button class="btn btn-sm btn-success restore-user" data-id="{{ $user->id }}">
						            <i class="fas fa-undo"></i>
						        </button>
						        @if (empty($user->has_agreement))
						        <button class="btn btn-sm btn-danger force-delete-user" data-id="{{ $user->id }}">
						            <i class="fas fa-times"></i>
						        </button>
						        @endif
						    @endif
						@endif

                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No {{ $tab === 'system' ? 'system users' : 'tenants or landlords' }} found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer">
        <div class="d-flex justify-content-center mt-3">
            {{ $users->appends(request()->query())->links('pagination::bootstrap-4') }}
        </div>
    </div>
</div>

<!-- User Details Modal -->
<div class="modal fade" id="userDetailsModal" tabindex="-1" role="dialog" aria-labelledby="userDetailsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable modal-lg" role="document">
    <div class="modal-content" style="border-radius: 10px; overflow: hidden;">
      <div class="modal-header text-white" style="background: var(--primary);">
        <h5 class="modal-title text-white" id="userDetailsModalLabel">User Details</h5>
        <button type="button" class="btn btn-sm btn-light" data-dismiss="modal" aria-label="Close">
          <i class="fas fa-times"></i>
        </button>
      </div>
      <div class="modal-body p-4">
        {{-- add/update by tanmay das 20-08-26: custom-style.css gives every .table a
             600px min-width under 768px, so without this wrapper the table pushes
             out of the modal on mobile instead of scrolling inside it --}}
        <div class="table-responsive">
          <table class="table table-bordered table-striped mb-0">
            <tbody id="userDetailsTable"></tbody>
          </table>
        </div>
      </div>
 <!--      <div class="modal-footer justify-content-end" style="background-color: #f8f9fa;">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">
          <i class="fas fa-times mr-1"></i> Close
        </button>
      </div> -->
    </div>
  </div>
</div>



@endsection

@push('scripts')
<script>
  const baseUrl = "{{ url('/') }}";

  $(document).ready(function () {
    // Change status
    $('.change-status').on('click', function () {
      let id = $(this).data('id');
      let status = $(this).data('status');

      Swal.fire({
        title: 'Are you sure?',
        text: 'Change status to "' + status + '"?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, change it!'
      }).then((result) => {
        if (result.isConfirmed) {
          Swal.fire({ title: 'Updating...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

          $.ajax({
            url: `${baseUrl}/admin/users/${id}/status`,
            method: 'POST',
            data: {
              _token: '{{ csrf_token() }}',
              _method: 'PATCH',
              status: status
            },
            success: function () {
              Swal.fire('Success', 'User status updated!', 'success').then(() => location.reload());
            },
            error: function () {
              Swal.fire('Error', 'Failed to update status.', 'error');
            }
          });
        }
      });
    });

    // Soft delete
    $('.delete-user').on('click', function () {
      let id = $(this).data('id');

      Swal.fire({
        title: 'Delete this user?',
        text: "This will soft delete the user.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, delete!',
        cancelButtonText: 'Cancel'
      }).then((result) => {
        if (result.isConfirmed) {
          Swal.fire({ title: 'Deleting...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

          $.ajax({
            url: `${baseUrl}/admin/users/${id}`,
            method: 'POST',
            data: {
              _token: '{{ csrf_token() }}',
              _method: 'DELETE'
            },
            success: function () {
              Swal.fire('Deleted!', 'User has been soft deleted.', 'success').then(() => location.reload());
            },
            error: function (xhr) {
              // add/update by tanmay das 28-10-26: show the server's reason (e.g. the user has an agreement)
              Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.error) || 'Failed to delete user.', 'error');
            }
          });
        }
      });
    });

    // Restore user
    $('.restore-user').click(function () {
      let id = $(this).data('id');

      Swal.fire({
        title: 'Restore this user?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Restore'
      }).then(result => {
        if (result.isConfirmed) {
          $.post(`${baseUrl}/admin/users/${id}/restore`, {
            _token: '{{ csrf_token() }}'
          }, () => location.reload());
        }
      });
    });

    // Force delete user
    $('.force-delete-user').click(function () {
      let id = $(this).data('id');

      Swal.fire({
        title: 'Permanently delete this user?',
        text: 'This action cannot be undone.',
        icon: 'error',
        showCancelButton: true,
        confirmButtonText: 'Yes, delete permanently!'
      }).then(result => {
        if (result.isConfirmed) {
          $.ajax({
            url: `${baseUrl}/admin/users/${id}/force`,
            method: 'DELETE',
            data: {
              _token: '{{ csrf_token() }}'
            },
            success: () => location.reload(),
            error: (xhr) => Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.error) || 'Could not delete user.', 'error') // add/update by tanmay das 28-10-26
          });
        }
      });
    });
  });

  // View user details with loading spinner
  $(document).on('click', '.view-user', function () {
    const btn = $(this);
    const user = btn.data('user');

    const originalHtml = btn.html();
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

    $('#userDetailsTable').html(`
      <tr>
        <td colspan="2" class="text-center py-4">
          <i class="fas fa-spinner fa-spin mr-2"></i> Loading details...
        </td>
      </tr>
    `);
    $('#userDetailsModal').modal('show');

    setTimeout(function () {
      const rows = `
        <tr><th>Name</th><td>${user.name}</td></tr>
        <tr><th>Email</th><td>${user.email}</td></tr>
        <tr><th>Role</th><td>${user.role ?? '-'}</td></tr>
        <tr><th>Status</th><td>${user.status ?? '-'}</td></tr>
        <tr><th>Mobile</th><td>${user.mobile ?? '-'}</td></tr>
        <tr><th>Date of Birth</th><td>${user.date_of_birth ?? '-'}</td></tr>
        <tr><th>House No</th><td>${user.house_no ?? '-'}</td></tr>
        <tr><th>Street</th><td>${user.street_name ?? '-'}</td></tr>
        <tr><th>Country</th><td>${user.country ?? '-'}</td></tr>
        <tr><th>Province</th><td>${user.province ?? '-'}</td></tr>
        <tr><th>City</th><td>${user.city ?? '-'}</td></tr>
        <tr><th>Verified</th><td>${user.is_verified ? 'Yes' : 'No'}</td></tr>
        <tr><th>Last Login</th><td>${user.last_login_at ?? '-'}</td></tr>
        <tr><th>Login IP</th><td>${user.last_login_ip ?? '-'}</td></tr>
        <tr><th>Created At</th><td>${user.created_at ?? '-'}</td></tr>
        <tr><th>Updated At</th><td>${user.updated_at ?? '-'}</td></tr>
      `;

      $('#userDetailsTable').html(rows);

      btn.prop('disabled', false).html(originalHtml);
    }, 300);
  });
</script>

@endpush
