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

        // add/update by tanmay das 28-07-26: replaced the old flat config('billing.hst_rate')
        // calculation with a per-province GST/HST + PST/QST/RST lookup (canada_tax_rates),
        // keyed off the rental property's province (property_state). application->property
        // is lazy-loaded here since this Mailable isn't constructed with it eager-loaded.
        $propertyState = $this->payment->application?->property?->property_state;
        $tax      = \App\Services\CanadaTaxService::calculate($propertyState, $amount);
        $subtotal = $tax['subtotal'];
        $hst      = $tax['primary_amount'];
        $total    = $tax['total'];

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
            // add/update by tanmay das 28-07-26: dynamic GST/HST label + rate (was hardcoded "HST (13%)")
            'taxLabel'       => $tax['primary_label'],
            'taxRatePct'     => round($tax['primary_rate'] * 100, 2),
            'hstRatePct'     => round($tax['primary_rate'] * 100, 2),
            'hst'            => number_format($hst, 2),
            // add/update by tanmay das 28-07-26: PST/QST/RST row (only rendered when the province levies one)
            'pstLabel'       => $tax['pst_label'],
            'pstRatePct'     => round($tax['pst_rate'] * 100, 2),
            'pstAmount'      => number_format($tax['pst_amount'], 2),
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
