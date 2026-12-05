<?php

namespace App\Mail;

use App\Models\BackgroundCheckPayment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BackgroundCheckInvoiceAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public BackgroundCheckPayment $payment,
        public string $landlordName,
        public string $landlordIdText,
        public $tenantName,
        public $tenantIdText,
        public string $applicationIdText, 
        public string $propertyIdentifierText 
    ) {}

    public function build()
    {
        $amtCents  = (int) $this->payment->amount_cents;
        $amount    = round($amtCents / 100, 2);
        $hstRate   = (float) config('billing.hst_rate', 0.13);
        $inclusive = (bool) config('billing.tax_inclusive', true);

        if ($inclusive) {
            $subtotal = round($amount / (1 + $hstRate), 2);
            $hst      = round($amount - $subtotal, 2);
            $total    = $amount;
        } else {
            $subtotal = $amount;
            $hst      = round($subtotal * $hstRate, 2);
            $total    = round($subtotal + $hst, 2);
        }

        $method = $this->payment->payment_method_type ?: 'card';

        $data = [
            // shared table vars
            'tenantName'  => $this->landlordName ? '—' : 'Tenant', // not relevant for admin copy table title, but keep var
            'qty'         => 1,
            'price'       => number_format($subtotal, 2),
            'subtotal'    => number_format($subtotal, 2),
            'hstRatePct'  => (int) round($hstRate * 100),
            'hst'         => number_format($hst, 2),
            'total'       => number_format($total, 2),
            'paidWith'    => ucfirst($method).' $'.number_format($total,2).' (CAD)',
            'receiptUrl'  => $this->payment->receipt_url,

            // meta lines
            'invoiceDate' => now()->format('Y-m-d'),
            'invoiceNo'   => $this->payment->invoice_no,
            'orderId'     => $this->payment->txn_no,

            // admin context lines
            'landlordName'           => $this->landlordName,
            'landlordIdText'         => $this->landlordIdText,
            'tenantName'        => $this->tenantName,
            'tenantIdText'        => $this->tenantIdText,
            'applicationIdText'      => $this->applicationIdText,
            'propertyIdentifierText' => $this->propertyIdentifierText,
        ];

        $subject = sprintf(
            'Payment Notification: %s (%s) → Tenant %s (%s) | Property (%s)',
            $this->landlordName ?: 'Landlord',
            $this->landlordIdText,
            $this->tenantName?: 'Tenant',
            $this->tenantIdText,
            $this->applicationIdText,
            $this->propertyIdentifierText
        );

        return $this->subject($subject)
            ->view('emails.background_check.admin_invoice', $data);
    }
}
