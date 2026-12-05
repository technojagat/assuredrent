{{ $heading }}
{{ $subheading }}

Ticket Number: {{ $ticket->ticket_number }}
Issue Type: {{ $ticket->issue_type }}
Submitted Date: {{ $dateStr }}
Closed Date: {{ $closedAtStr }}

Your Description:
{{ $ticket->description }}

Admin Reply:
{{ $ticket->admin_reply }}

Resolved By: {{ $ticket->repliedBy->name ?? 'Admin' }}
Status: Closed

---
View your ticket:
{{ $actionUrl }}

Need further assistance? Please create a new ticket.