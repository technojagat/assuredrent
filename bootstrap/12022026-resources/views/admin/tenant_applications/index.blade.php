@extends('layouts.admin')
@section('title','Tenant Applications')

@section('content')
<div class="card">
  <div class="card-header d-flex align-items-center">
  <h4 class="mb-0"><i class="fas fa-file-alt mr-2"></i> Tenant Applications</h4>
  <form method="GET" class="form-inline ml-auto">
    <select name="status" class="form-control" onchange="this.form.submit()">
      <option value="">All</option>
      <option value="Pending"  {{ request('status')=='Pending'?'selected':'' }}>Pending</option>
      <option value="Approved" {{ request('status')=='Approved'?'selected':'' }}>Approved</option>
      <option value="Rejected" {{ request('status')=='Rejected'?'selected':'' }}>Rejected</option>
    </select>
  </form>
</div>

  <div class="card-body p-0">
   <div class="table-responsive"> 
    <table class="table table-striped mb-0">
      <thead>
        <tr>
          <th>#</th>
          <th>Tenant ID</th>
          <th>Tenant Name</th>
          <th>Email</th>
          <th>Status</th>
          <th>Date</th>
          <th>Updated</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
      @forelse($applications as $idx => $p)
        <tr>
          <td>{{ $applications->firstItem() + $idx }}</td>
          <td>{{ $p->user->tenant_id}}</td>
          <td>{{ $p->user->name }}</td>
          <td>{{ $p->user->email }}</td>
          <td>
            <span class="badge 
              @if($p->status=='Approved') badge-success 
              @elseif($p->status=='Rejected') badge-danger 
              @else badge-warning @endif">
              {{ $p->status }}
            </span>
          </td>
          <td>{{ $p->created_at->format('d M Y') }}</td>
          <td>{{ $p->updated_at->format('d M Y') }}</td>
          <td>
            <a href="{{ route('admin.tenant.applications.show',$p) }}" class="btn btn-sm btn-primary">
             <i class="fas fa-eye"></i>
            </a>
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="text-center py-4">No applications found.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  </div>
  @if($applications->hasPages())
    <div class="card-footer d-flex justify-content-center">{{ $applications->withQueryString()->links() }}</div>
  @endif
</div>
@endsection
