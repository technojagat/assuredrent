<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// add/update by tanmay das 28-10-26: when the tenant uploaded the signed agreement, and the time zone they
// uploaded from, so the Agreement tab can show "Signed & Uploaded Date & Time" in that zone.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_applications', 'signed_agreement_uploaded_at')) {
                $table->timestamp('signed_agreement_uploaded_at')->nullable()->after('signed_agreement_file');
            }
            if (!Schema::hasColumn('tenant_applications', 'signed_agreement_timezone')) {
                $table->string('signed_agreement_timezone', 64)->nullable()->after('signed_agreement_uploaded_at');
            }
        });

        // Existing signed copies: the stored file name carries the upload time in the app's time zone
        // (signed_agreement_YYYYmmdd_His.pdf). The zone they uploaded from was never recorded, so it stays NULL
        // and those rows are shown in the tenant's province zone.
        DB::table('tenant_applications')
            ->whereNotNull('signed_agreement_file')
            ->whereNull('signed_agreement_uploaded_at')
            ->get(['id', 'signed_agreement_file'])
            ->each(function ($row) {
                if (preg_match('/signed_agreement_(\d{8}_\d{6})/', (string) $row->signed_agreement_file, $m)) {
                    try {
                        $at = Carbon::createFromFormat('Ymd_His', $m[1], config('app.timezone'));
                        DB::table('tenant_applications')->where('id', $row->id)
                            ->update(['signed_agreement_uploaded_at' => $at->format('Y-m-d H:i:s')]);
                    } catch (\Throwable $e) {
                        // unparseable name -- leave it NULL
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('tenant_applications', function (Blueprint $table) {
            foreach (['signed_agreement_timezone', 'signed_agreement_uploaded_at'] as $col) {
                if (Schema::hasColumn('tenant_applications', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
