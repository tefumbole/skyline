<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class PayoutStaffAndApproval extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('campay_payout_requests')) {
            return;
        }
        Schema::table('campay_payout_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('campay_payout_requests', 'requested_by_user_id')) {
                $table->unsignedInteger('requested_by_user_id')->nullable();
            }
            if (! Schema::hasColumn('campay_payout_requests', 'approved_by_user_id')) {
                $table->unsignedInteger('approved_by_user_id')->nullable();
            }
        });
    }

    public function down()
    {
        if (! Schema::hasTable('campay_payout_requests')) {
            return;
        }
        Schema::table('campay_payout_requests', function (Blueprint $table) {
            if (Schema::hasColumn('campay_payout_requests', 'approved_by_user_id')) {
                $table->dropColumn('approved_by_user_id');
            }
            if (Schema::hasColumn('campay_payout_requests', 'requested_by_user_id')) {
                $table->dropColumn('requested_by_user_id');
            }
        });
    }
}
