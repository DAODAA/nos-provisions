<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Soit vous changez le nom de la classe pour correspondre au fichier :
class MakeUserIdNonNullableInSharedCartPayments extends Migration
{
    public function up()
    {
        Schema::table('shared_cart_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });
    }

    public function down()
    {
        Schema::table('shared_cart_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });
    }
}