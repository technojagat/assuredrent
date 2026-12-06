{{ $heading }}
{{ $subheading }}

Ticket Number: {{ $ticket->ticket_number }}
Submitted By: {{ $ticket->user->name ?? '—' }} ({{ ucfirst($ticket->user_role) }})
Email: {{ $ticket->user->email ?? '—' }}
Phone: {{ $ticket->user->mobile ?? '—' }}
Issue Type: {{ $ticket->issue_type }}
Submitted Date: {{ $dateStr }}
Status: {{ ucfirst($ticket->status) }}

Description:
{{ $ticket->description }}

@if(!empty($ticket->document_path))
Document: {{ asset('public/'.$ticket->document_path) }}
@endif

---
View this ticket in the admin panel:
{{ $actionUrl }}