<?php

namespace App\Mail;

use App\Models\LandlordComplaint;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class NewComplaintSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $typeLabel;  // 'Against Tenant' OR 'Against Landlord/Property'
    public $complaint;         // Complaint model instance (with relations eager-loaded)

    public function __construct(string $typeLabel, $complaint)
    {
        $this->typeLabel = $typeLabel;
        // Make sure relations exist in the view (avoid N+1)
        $this->complaint = $complaint->loadMissing(['tenant','landlord','property']);
    }

    public function build()
    {
        $isLandlordComplaint = $this->complaint instanceof LandlordComplaint;

        $subject   = 'New Complaint Submitted — ' . $this->typeLabel;
        $heading   = 'New Complaint Submitted';
        $subheading= $this->typeLabel;

        $adminUrl = $isLandlordComplaint
            ? route('admin.complaints.landlord.show', $this->complaint)
            : route('admin.complaints.tenant.show',   $this->complaint);

        // Safe formatted date
        $dateStr = null;
        if (!empty($this->complaint->complaint_date)) {
            $dateStr = Carbon::parse($this->complaint->complaint_date)->format('d M Y');
        } elseif (!empty($this->complaint->created_at)) {
            $dateStr = Carbon::parse($this->complaint->created_at)->timezone(config('app.timezone'))->format('d M Y');
        }

        $data = [
            'subject'       => $subject,
            'heading'       => $heading,
            'subheading'    => $subheading,
            'actionUrl'     => $adminUrl,
            'actionText'    => 'Open in Admin',
            'preheader'     => 'Complaint ID: ' . ($this->complaint->complaint_id ?? '-'),

            // payload to the view
            'typeLabel'     => $this->typeLabel,
            'complaint'     => $this->complaint,
            'isLandlordCase'=> $isLandlordComplaint,
            'dateStr'       => $dateStr,
        ];

        return $this->subject($subject)
            ->view('emails.admin.complaints.new_complaint', $data)        // HTML
            ->text('emails.admin.complaints.new_complaint_plain', $data); // Plain text
    }
}
