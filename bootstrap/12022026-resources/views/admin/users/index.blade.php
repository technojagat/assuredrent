
@extends('layouts.admin')

@section('title', 'Manage Users')

@section('content')
	<div class="card">
	    <div class="card-header d-flex justify-content-between align-items-center">
	    <h4 class="mb-0">Users</h4>
	    <form method="GET" class="form-inline ml-auto">
	        <input type="text" name="keyword" value="{{ request('keyword') }}" class="form-control mr-2" placeholder="Search name/email">
	        <select name="role" class="form-control mr-2">
	            <option value="">All Roles</option>
	            <option value="landlord" {{ request('role') == 'landlord' ? 'selected' : '' }}>Landlord</option>
	            <option value="tenant" {{ request('role') == 'tenant' ? 'selected' : '' }}>Tenant</option>
                <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admin</option>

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
                        $avg = $user->role === 'admin' ? null : ($user->avg_rating ?? null);
                        $count = $user->role === 'admin' ? 0 : ($user->ratings_count ?? 0);
                        $filled = (int) floor($avg ?? 0);
                        $half   = ($avg && $avg - $filled >= 0.25 && $avg - $filled < 0.75) ? 1 : 0;
                        $empty  = 5 - $filled - $half;

                        // target route:
                        $ratingsUrl = $user->role !== 'admin'
                          ? route('admin.users.ratings.index', $user)
                          : null;
                      @endphp

                      @if($user->role === 'admin')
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
                    <td>{{ ucfirst($user->role) }}</td>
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
                        'house_no' => $user->house_no,
                        'street_name' => $user->street_name,
                        'is_verified' => $user->is_verified,

                        // Use "optional()" or null check before format
                        'last_login_at' => $user->last_login_at
                            ? $user->last_login_at->timezone(config('app.timezone'))->format('d M Y')
                            : null,
                        'last_login_ip' => $user->last_login_ip,

                        'created_at' => $user->created_at
                            ? $user->created_at->timezone(config('app.timezone'))->format('d M Y')
                            : null,
                        'updated_at' => $user->updated_at
                            ? $user->updated_at->timezone(config('app.timezone'))->format('d M Y')
                            : null,

                        'country' => optional($user->countryRelation)->name,
                        'province' => optional($user->provinceRelation)->name,
                        'city' => optional($user->cityRelation)->name,
                    ];
                @endphp



						<button class="btn btn-sm btn-info view-user btn-compact" data-user='@json($userData)'>
						    <i class="fas fa-eye"></i>
						</button>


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
						    @if (!$user->trashed())
						        <button class="btn btn-sm btn-danger delete-user" data-id="{{ $user->id }}">
						            <i class="fas fa-trash"></i>
						        </button>
						    @else
						        <button class="btn btn-sm btn-success restore-user" data-id="{{ $user->id }}">
						            <i class="fas fa-undo"></i>
						        </button>
						        <button class="btn btn-sm btn-danger force-delete-user" data-id="{{ $user->id }}">
						            <i class="fas fa-times"></i>
						        </button>
						    @endif
						@endif

                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center">No users found.</td></tr>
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
        <table class="table table-bordered table-striped mb-0">
          <tbody id="userDetailsTable"></tbody>
        </table>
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
            error: function () {
              Swal.fire('Error', 'Failed to delete user.', 'error');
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
            error: () => Swal.fire('Error', 'Could not delete user.', 'error')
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
