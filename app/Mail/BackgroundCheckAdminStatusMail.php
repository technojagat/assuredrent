<?php

namespace App\Mail;

use App\Models\BackgroundCheckPayment;
use App\Models\TenantApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BackgroundCheckAdminStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public BackgroundCheckPayment $payment,
        public ?TenantApplication $application,
        public string $landlordName,
        public string $tenantName,
        public string $applicationIdText,
        public string $paymentStatus,
        public string $backgroundCheckStatus
    ) {}

    public function build()
    {
        $subject = sprintf(
            'Background Check Pending: %s → %s | App %s',
            $this->landlordName ?: 'Landlord',
            $this->tenantName ?: 'Tenant',
            $this->applicationIdText
        );

        return $this->subject($subject)
            ->view('emails.background_check.admin_status_notification', [
                'landlordName'          => $this->landlordName,
                'tenantName'            => $this->tenantName,
                'applicationIdText'     => $this->applicationIdText,
                'paymentStatus'         => $this->paymentStatus,
                'backgroundCheckStatus' => $this->backgroundCheckStatus,
                'invoiceNo'             => $this->payment->invoice_no,
                'orderId'               => $this->payment->txn_no,
            ]);
    }
}
