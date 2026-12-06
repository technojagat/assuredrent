<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('users', function (Blueprint $t) {
      $t->string('registration_ip', 45)->nullable()->after('mobile');
      $t->text('registration_user_agent')->nullable()->after('registration_ip');
      $t->string('last_login_ip', 45)->nullable()->after('registration_user_agent');
      $t->text('last_login_user_agent')->nullable()->after('last_login_ip');
      $t->timestamp('last_login_at')->nullable()->after('last_login_user_agent');
      $t->string('last_otp_request_ip', 45)->nullable()->after('otp_last_sent_at');
    });
  }
  public function down(): void {
    Schema::table('users', function (Blueprint $t) {
      $t->dropColumn([
        'registration_ip','registration_user_agent',
        'last_login_ip','last_login_user_agent','last_login_at',
        'last_otp_request_ip'
      ]);
    });
  }
};
