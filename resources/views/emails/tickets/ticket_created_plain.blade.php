{{-- add/update by tanmay das 18-07-26 --}}
{{ $heading }}
{{ $subheading }}

Ticket Number: {{ $ticket->ticket_number }}
Issue Type: {{ $ticket->issue_type }}
Submitted Date: {{ $dateStr }}

Your Description:
{{ $ticket->description }}

Status: Open

---
View your ticket:
{{ $actionUrl }}

What happens next? Our support team will review your ticket and reply as soon as possible. You'll receive an email once it's resolved.
