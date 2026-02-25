<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('basket_compositions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('basket_product_id')
                ->constrained('products')
                ->onDelete('cascade');
            $table->foreignId('included_product_id')
                ->constrained('products')
                ->onDelete('cascade');
            $table->integer('quantity')->default(1);
            $table->decimal('weight_kg', 8, 2)->nullable();
            $table->timestamps();
            
            $table->unique(['basket_product_id', 'included_product_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('basket_compositions');
    }
};