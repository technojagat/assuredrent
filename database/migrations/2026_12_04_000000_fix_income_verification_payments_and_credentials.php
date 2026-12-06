<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * add/update by tanmay das 04-12-26:
 *  - income_verification_payments.invoiced_at: the code writes it to send the invoice emails only once, but the
 *    column never existed, so the write threw (500 on the Stripe webhook, which Stripe then retries).
 *    Succeeded payments are backfilled with paid_at: their invoices already went out on the success page.
 *  - report_unlocked_at was never saved (missing from $fillable): backfilled the same way.
 *  - income_verifications.username / password (Inverite credentials) are encrypted from now on; existing plain
 *    values are encrypted here.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('income_verification_payments', 'invoiced_at')) {
            Schema::table('income_verification_payments', function (Blueprint $table) {
                $table->timestamp('invoiced_at')->nullable()->after('paid_at');
            });
        }

        DB::table('income_verification_payments')
            ->where('status', 'succeeded')
            ->whereNull('invoiced_at')
            ->update(['invoiced_at' => DB::raw('COALESCE(paid_at, updated_at)')]);

        DB::table('income_verification_payments')
            ->where('status', 'succeeded')
            ->whereNull('report_unlocked_at')
            ->update(['report_unlocked_at' => DB::raw('COALESCE(paid_at, updated_at)')]);

        \App\Support\IncomeVerificationCredentials::encryptExisting();
    }

    public function down(): void
    {
        if (Schema::hasColumn('income_verification_payments', 'invoiced_at')) {
            Schema::table('income_verification_payments', function (Blueprint $table) {
                $table->dropColumn('invoiced_at');
            });
        }
        // the credentials stay encrypted: decrypting them back to plain text is not something to automate
    }
};
