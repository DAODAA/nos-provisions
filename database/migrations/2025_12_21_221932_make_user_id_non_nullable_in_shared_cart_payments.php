<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class FixSharedCartPaymentsData extends Migration
{
    public function up()
    {
        // Supprimer les paiements invalides (cart_item_id = NULL)
        DB::table('shared_cart_payments')->whereNull('cart_item_id')->delete();
        
        // S'assurer que cart_item_id ne peut pas être NULL
        Schema::table('shared_cart_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('cart_item_id')->nullable(false)->change();
        });
    }

    public function down()
    {
        Schema::table('shared_cart_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('cart_item_id')->nullable()->change();
        });
    }
}