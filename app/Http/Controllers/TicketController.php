<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Mail\NewTicketSubmittedMail;
use App\Mail\NewTicketConfirmationMail;
use App\Mail\TicketClosedMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    /**
     * Display a listing of tickets for the authenticated user.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $tickets = Ticket::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $hasOpenTicket = Ticket::where('user_id', $user->id)
            ->where('status', 'open')
            ->exists();

        // add/update by tanmay das 19-10-26: "Raise New Ticket" and "View" are popups on this page now.
        // ?open=<id> opens a ticket's popup (tickets/{id} redirects here); it is loaded separately when it isn't
        // on this page, and only if it belongs to this user.
        $issueTypes = self::ISSUE_TYPES;
        $openTicket = null;
        if (ctype_digit((string) $request->input('open')) && !$tickets->getCollection()->contains('id', (int) $request->input('open'))) {
            $openTicket = Ticket::where('user_id', $user->id)->find((int) $request->input('open'));
        }

        return view('tickets.index', compact('tickets', 'hasOpenTicket', 'issueTypes', 'openTicket'));
    }

    /** add/update by tanmay das 19-10-26: one list for the popup form and the validation rule */
    private const ISSUE_TYPES = [
        'Technical' => 'Technical Issue',
        'Process Understanding' => 'Process Understanding',
        'KYC Verification issue' => 'KYC Verification Issue',
        'Payment Issue' => 'Payment Issue',
        'Other' => 'Other',
    ];

    /**
     * Show the form for creating a new ticket.
     */
    public function create()
    {
        $user = Auth::user();
        
        // Check if user already has an open ticket
        $hasOpenTicket = Ticket::where('user_id', $user->id)
            ->where('status', 'open')
            ->exists();
        
        if ($hasOpenTicket) {
            return redirect()->route('tickets.index')
                ->with('error', 'You already have an open ticket. Please wait for it to be closed before creating a new one.');
        }

        // add/update by tanmay das 19-10-26: the form is the "Raise New Ticket" popup on the list now
        return redirect()->route('tickets.index', ['new' => 1]);
    }

    /**
     * Store a newly created ticket in storage.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        
        // Double-check for existing open ticket
        $hasOpenTicket = Ticket::where('user_id', $user->id)
            ->where('status', 'open')
            ->exists();
        
        if ($hasOpenTicket) {
            return redirect()->route('tickets.index')
                ->with('error', 'You already have an open ticket. Please wait for it to be closed before creating a new one.');
        }
        
        // Validation rules
        // description min/max aligned to match the UI (was min:40/max:150) - add/update by tanmay das 18-07-26
        // add/update by tanmay das 19-10-26: errors return to the list in the "raiseTicket" bag, which reopens the
        // popup with the typed values (the file input can't be refilled). issue_type must be one of the options.
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'issue_type' => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys(self::ISSUE_TYPES))],
            'description' => [
                'required',
                'string',
                'min:50',
                'max:500',
                function ($attribute, $value, $fail) {
                    if (str_word_count($value) > 2000) {
                        $fail('Description must be within 2000 words.');
                    }
                }
            ],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'], // 10MB
        ], [
            'description.min' => 'Description must be at least 50 characters.',
            'description.max' => 'Description cannot exceed 500 characters.',
            'issue_type.required' => 'Please choose an issue type.',
            'issue_type.in' => 'Please choose an issue type from the list.',
            'document.mimes' => 'The document must be a PDF, JPG or PNG.',
            'document.max' => 'The document must be 10 MB or smaller.',
        ]);
        if ($validator->fails()) {
            return redirect()->route('tickets.index')->withErrors($validator, 'raiseTicket')->withInput($request->except('document'));
        }

        // Handle document upload
        $documentPath = null;
        if ($request->hasFile('document')) {
            $file = $request->file('document');
            
            // Build safe filename
            $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $ext = strtolower($file->getClientOriginalExtension());
            $base = Str::limit(Str::slug($original, '-'), 80, '');
            $stamp = now()->format('YmdHis');
            $rand = Str::random(6);
            $filename = "ticket_doc_{$stamp}_{$base}_{$rand}.{$ext}";
            
            // Create directory if needed
            $relativeDir = 'upload/tickets/user_' . $user->id;
            $targetDir = public_path($relativeDir);
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }
            
            $file->move($targetDir, $filename);
            $documentPath = $relativeDir . '/' . $filename;
        }
        
        // Create ticket
        $ticket = Ticket::create([
            'user_id' => $user->id,
            'user_role' => $user->role,
            'issue_type' => $request->issue_type,
            'description' => $request->description,
            'document_path' => $documentPath,
            'status' => 'open',
        ]);
        
        // Send email notification to admins
        $this->sendNewTicketEmailToAdmins($ticket);

        // Send confirmation email to the user who submitted the ticket
        // add/update by tanmay das 18-07-26
        $this->sendNewTicketConfirmationEmail($ticket);

        return redirect()->route('tickets.index')
            ->with('success', 'Ticket #' . $ticket->ticket_number . ' has been created successfully.');
    }

    /**
     * Send new ticket notification to admins
     */
    protected function sendNewTicketEmailToAdmins(Ticket $ticket)
    {
        $adminEmails = $this->getAdminEmails();

        if (!empty($adminEmails)) {
            try {
                Mail::to($adminEmails)->send(new NewTicketSubmittedMail($ticket));
            } catch (\Exception $e) {
                \Log::error('Failed to send new ticket email to admins', [
                    'ticket_id' => $ticket->id,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Send new ticket confirmation email to the submitting user (landlord/tenant)
     * add/update by tanmay das 18-07-26
     */
    protected function sendNewTicketConfirmationEmail(Ticket $ticket)
    {
        if ($ticket->user && $ticket->user->email) {
            try {
                Mail::to($ticket->user->email)->send(new NewTicketConfirmationMail($ticket));
            } catch (\Exception $e) {
                \Log::error('Failed to send new ticket confirmation email', [
                    'ticket_id' => $ticket->id,
                    'user_email' => $ticket->user->email,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Get admin emails from .env
     */
    protected function getAdminEmails(): array
    {
        // add/update by tanmay das 19-10-26: admin/settings -> Admins & Notifications first, .env as the fallback.
        // env() alone returns null once the server has run config:cache.
        $raw = \App\Support\Settings::get('ADMIN_EMAILS') ?: env('ADMIN_EMAILS', '');
        if (!$raw) return [];
        $parts = preg_split('/[,\s;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);
        return collect($parts)
            ->map(fn($e) => trim($e))
            ->filter(fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Display the specified ticket.
     */
    public function show(Ticket $ticket)
    {
        $user = Auth::user();
        
        // Authorization: Only ticket owner or admin can view
        if (!\App\Support\AdminAccess::allows($user, 'admin.tickets.show') && $ticket->user_id !== $user->id) { // add/update by tanmay das 19-10-26
            abort(403, 'Unauthorized access.');
        }

        // add/update by tanmay das 19-10-26: details are a popup on the list now. Emails ("ticket received",
        // "ticket closed") and the notification bell link here, so this lands on the list with the popup open.
        // Admins have their own ticket page.
        if (\App\Support\AdminAccess::allows($user, 'admin.tickets.show')) {
            return redirect()->route('admin.tickets.show', $ticket);
        }

        return redirect()->route('tickets.index', ['open' => $ticket->id]);
    }

    /**
     * Admin: Display all tickets for admin panel.
     */
    public function adminIndex(Request $request)
    {
        // add/update by tanmay das 19-10-26: Open / Closed tabs (were a status dropdown with "All" plus two stat
        // cards). The param stays "status" -- the navbar's "View Open Tickets" and the dashboard card link
        // ?status=open -- and anything else falls back to Open. The Landlords/Tenants filter stays and also
        // scopes the tab counts.
        $tab = in_array($request->input('status'), ['open', 'closed'], true) ? $request->input('status') : 'open';
        $role = in_array($request->input('user_role'), ['landlord', 'tenant'], true) ? $request->input('user_role') : null;

        $scoped = fn () => Ticket::query()->when($role, fn ($q) => $q->where('user_role', $role));

        $tickets = $scoped()->with(['user'])
            ->where('status', $tab)
            ->orderBy('created_at', 'desc')
            ->paginate(20)
            ->withQueryString();

        $statusCounts = [
            'open'   => $scoped()->where('status', 'open')->count(),
            'closed' => $scoped()->where('status', 'closed')->count(),
        ];

        return view('admin.tickets.index', compact('tickets', 'statusCounts', 'tab', 'role'));
    }

    // add/update by tanmay das 23-07-26 - polled by the shared header notification popup so a new landlord ticket shows up without a page reload
    public function latestLandlordTicketNotification()
    {
        $latest = Ticket::with('user')
            ->where('status', 'open')
            ->where('user_role', 'landlord')
            ->latest('id')
            ->first();

        $count = $latest
            ? Ticket::where('status', 'open')->where('user_role', 'landlord')->count()
            : 0;
        $message = null;

        if ($latest) {
            $message = '<strong>' . e($latest->user->name ?? 'Unknown Landlord') . '</strong> — '
                . e($latest->issue_type ?? 'New ticket')
                . ' <span class="text-muted">(' . e($latest->ticket_number) . ')</span>';
            if ($count > 1) {
                $message .= ' <span class="text-muted">(+' . ($count - 1) . ' more open)</span>';
            }
        }

        return response()->json([
            'id'      => $latest->id ?? 0,
            'count'   => $count,
            'message' => $message,
            'time'    => $latest?->created_at?->diffForHumans(),
        ]);
    }

    /**
     * Admin: Show form to reply and close ticket.
     */
    public function adminShow(Ticket $ticket)
    {
        $ticket->load(['user', 'repliedBy']);
        
        return view('admin.tickets.show', compact('ticket'));
    }

    /**
     * Admin: Close ticket with reply.
     */
    public function adminReply(Request $request, Ticket $ticket)
    {
        $request->validate([
            'admin_reply' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        
        $ticket->close($request->admin_reply, Auth::id());
        
        // Send email notification to the user
        $this->sendTicketClosedEmail($ticket);
        
        return redirect()->route('admin.tickets.index')
            ->with('success', 'Ticket #' . $ticket->ticket_number . ' has been closed with your reply.');
    }

    /**
     * Send ticket closed notification to the user
     */
    protected function sendTicketClosedEmail(Ticket $ticket)
    {
        if ($ticket->user && $ticket->user->email) {
            try {
                Mail::to($ticket->user->email)->send(new TicketClosedMail($ticket));
            } catch (\Exception $e) {
                \Log::error('Failed to send ticket closed email', [
                    'ticket_id' => $ticket->id,
                    'user_email' => $ticket->user->email,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }
}