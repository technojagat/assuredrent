{{-- add/update by tanmay das 19-10-26: a system user whose role allows no admin page lands here --}}
@extends('layouts.admin')

@section('title', 'No Access')

@section('content')
<div class="card shadow-sm">
    <div class="card-body text-center py-5">
        <i class="fas fa-user-lock fa-3x text-muted mb-3" aria-hidden="true"></i>
        <h4>No pages are allowed for your role yet</h4>
        <p class="text-muted mb-0">Ask the Super Admin to give your role access on Roles &amp; Permissions.</p>
    </div>
</div>
@endsection
