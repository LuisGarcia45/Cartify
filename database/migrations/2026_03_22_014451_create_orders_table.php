<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Migration: create_orders_table.php
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('table_id')->nullable()->constrained()->nullOnDelete();
            $table->string('order_number'); // #001, #002 del día
            $table->enum('status', [
                'pending',      // Cliente envió, esperando confirmación
                'confirmed',    // Restaurante confirmó
                'preparing',    // En cocina
                'ready',        // Listo para servir
                'delivered',    // Entregado a mesa
                'paid',         // Pagado y cerrado
                'cancelled'     // Cancelado
            ])->default('pending');
            $table->decimal('total', 10, 2);
            $table->text('notes')->nullable(); // Notas generales del pedido
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            // Índice compuesto para order_number único por restaurante por día
            $table->index(['restaurant_id', 'order_number', 'created_at']);
        });

        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
