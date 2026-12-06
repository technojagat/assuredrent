<?php

namespace App\Mail;

use App\Models\LandlordComplaint;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class ComplaintStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $party;          // 'tenant' | 'landlord'
    public string $status;         // 'Approved' | 'Rejected'
    public $complaint;             // Model instance (with relations eager-loaded)
    public ?string $rejectReason;  // reason if Rejected

    // computed for the view
    public bool $isLandlordCase;   // true if complaint is App\Models\LandlordComplaint
    public ?string $dateStr = null;
    public ?string $actionUrl = null;
    public ?string $actionText = null;
    public string $subjectLine;

    public function __construct(string $party, string $status, $complaint, ?string $rejectReason = null)
    {
        $this->party = $party;
        $this->status = $status;
        $this->rejectReason = $rejectReason;
        // Ensure relations are available to the view
        $this->complaint = $complaint->loadMissing(['tenant','landlord','property','application']);
        $this->isLandlordCase = $this->complaint instanceof LandlordComplaint;

        // Safe, timezone-aware date formatting
        if (!empty($this->complaint->complaint_date)) {
            $this->dateStr = Carbon::parse($this->complaint->complaint_date)->format('d M Y');
        } elseif (!empty($this->complaint->created_at)) {
            $this->dateStr = Carbon::parse($this->complaint->created_at)
                ->timezone(config('app.timezone'))
                ->format('d M Y');
        }

        // Build a deep-link for the recipient IF a route exists for them
        // Landlord complaints (tenant → complains about landlord/property)
        if ($this->isLandlordCase) {
            if ($this->party === 'tenant') {
                // Tenants can open their own complaint
                $this->actionUrl  = route('tenant.complaints.show', $this->complaint->id);
                $this->actionText = 'View Your Complaint';
            } elseif ($this->party === 'landlord') {
                // Landlords generally don’t have a direct “show one complaint” route;
                // if you later add one, swap it in here. For now: omit action.
                $this->actionUrl = null;
            }
        }
        // Tenant complaints (landlord → complains about tenant)
        else {
            if ($this->party === 'landlord') {
                // Landlord can open the tenant-complaint page via application context
                $appId = $this->complaint->tenant_application_id;
                if ($appId) {
                    $this->actionUrl  = route('landlord.tenants.complaints.show', $appId);
                    $this->actionText = 'View Complaint';
                }
            } elseif ($this->party === 'tenant') {
                // Tenants do not have a “view complaints against myself” page → no action
                $this->actionUrl = null;
            }
        }

        $this->subjectLine = "Complaint {$this->status}";
    }

    public function build()
    {
        $data = [
            'subject'       => $this->subjectLine,
            'heading'       => $this->subjectLine,
            'subheading'    => $this->isLandlordCase ? 'Against Landlord/Property' : 'Against Tenant',
            'preheader'     => 'Complaint ID: ' . ($this->complaint->complaint_id ?? '-'),
            'actionUrl'     => $this->actionUrl,
            'actionText'    => $this->actionText ?? 'Open',

            // payload for the template
            'party'         => $this->party,
            'status'        => $this->status,
            'complaint'     => $this->complaint,
            'rejectReason'  => $this->rejectReason,
            'dateStr'       => $this->dateStr,
            'isLandlordCase'=> $this->isLandlordCase,
        ];

        return $this->subject($this->subjectLine)
            ->view('emails.complaints.status_updated', $data)        // HTML
            ->text('emails.complaints.status_updated_plain', $data); // Plain text
    }
}
