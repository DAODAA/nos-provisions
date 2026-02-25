<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class FixSharedCartPaymentsTable extends Migration
{
    public function up()
    {
        // ÉTAPE 1: D'abord rendre la colonne nullable
        DB::statement('ALTER TABLE shared_cart_payments MODIFY cart_item_id BIGINT UNSIGNED NULL');
        
        // ÉTAPE 2: Supprimer la contrainte existante
        Schema::table('shared_cart_payments', function (Blueprint $table) {
            $table->dropForeign(['cart_item_id']);
        });
        
        // ÉTAPE 3: Maintenant vous pouvez la rendre NOT NULL
        DB::statement('ALTER TABLE shared_cart_payments MODIFY cart_item_id BIGINT UNSIGNED NOT NULL');
        
        // ÉTAPE 4: Recréer la contrainte avec CASCADE
        Schema::table('shared_cart_payments', function (Blueprint $table) {
            $table->foreign('cart_item_id')
                  ->references('id')
                  ->on('shared_cart_items')
                  ->onDelete('cascade');
            
            // Ajouter l'index
            $table->index(['cart_item_id', 'user_id']);
        });
    }

    public function down()
    {
        Schema::table('shared_cart_payments', function (Blueprint $table) {
            $table->dropForeign(['cart_item_id']);
            $table->dropIndex(['cart_item_id', 'user_id']);
            
            // Rendre à nouveau nullable pour le rollback
            DB::statement('ALTER TABLE shared_cart_payments MODIFY cart_item_id BIGINT UNSIGNED NULL');
            
            // Recréer la contrainte originale
            $table->foreign('cart_item_id')
                  ->references('id')
                  ->on('shared_cart_items')
                  ->onDelete('set null');
        });
    }
}