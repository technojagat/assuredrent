<?php

namespace App\Mail;

use App\Models\BackgroundCheckPayment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BackgroundCheckInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public BackgroundCheckPayment $payment,
        public $landlord, // User model
        public $tenantName,
        public $applicationId
    ) {}

    public function build()
    {
        $amtCents   = (int) $this->payment->amount_cents;
        $amount     = round($amtCents / 100, 2);
        $hstRate    = (float) config('billing.hst_rate', 0.13);
        $inclusive  = (bool) config('billing.tax_inclusive', true);

        if ($inclusive) {
            // back-out subtotal from tax-inclusive amount
            $subtotal = round($amount / (1 + $hstRate), 2);
            $hst      = round($amount - $subtotal, 2);
            $total    = $amount;
        } else {
            // add tax on top (if you ever switch to pre-tax Stripe price)
            $subtotal = $amount;
            $hst      = round($subtotal * $hstRate, 2);
            $total    = round($subtotal + $hst, 2);
        }

        $method = $this->payment->payment_method_type ?: 'card';

        // -------- Short, branded subject --------
        $brand   = config('app.name', 'AssuredRent');
        $subject = sprintf('%s Receipt: %s (App %s)', $brand, $this->payment->invoice_no, $this->applicationId);

        $data = [
            'title'          => 'Invoice: '.$this->payment->invoice_no,
            'heading'        => 'Payment Receipt / Invoice',
            'preheader'      => 'Your invoice for Background Check',
            'landlordName'   => $this->landlord->name ?? 'Landlord',
            'invoiceDate'    => now()->format('Y-m-d'),
            'invoiceNo'      => $this->payment->invoice_no,
            'orderId'        => $this->payment->txn_no,
            'tenantName'     => $this->tenantName,
            'qty'            => 1,
            'price'          => number_format($subtotal, 2),
            'subtotal'       => number_format($subtotal, 2),
            'hstRatePct'     => (int) round($hstRate * 100),
            'hst'            => number_format($hst, 2),
            'total'          => number_format($total, 2),
            'issuerLine'     => config('billing.issuer_line'),
            'paidWith'       => ucfirst($method).' $'.number_format($total,2).' (CAD)',
            'receiptUrl'     => $this->payment->receipt_url,
            'actionUrl'      => $this->payment->receipt_url,   // button in layout
            'actionText'     => 'View Stripe Receipt',
        ];

        return $this->subject($subject)
            ->view('emails.background_check.invoice', $data);
    }
}
