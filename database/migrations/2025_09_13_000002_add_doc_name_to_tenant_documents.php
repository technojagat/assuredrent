<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('tenant_documents', function (Blueprint $table) {
            $table->string('doc_name')->nullable()->after('category');
        });
    }
    public function down(): void {
        Schema::table('tenant_documents', function (Blueprint $table) {
            $table->dropColumn('doc_name');
        });
    }
};
