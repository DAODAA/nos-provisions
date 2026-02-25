<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPayerInfoToSharedCartPaymentsTable extends Migration
{
    public function up()
    {
        Schema::table('shared_cart_payments', function (Blueprint $table) {
            $table->string('payer_name')->nullable()->after('payment_method');
            $table->string('payer_email')->nullable()->after('payer_name');
        });
    }

    public function down()
    {
        Schema::table('shared_cart_payments', function (Blueprint $table) {
            $table->dropColumn(['payer_name', 'payer_email']);
        });
    }
}