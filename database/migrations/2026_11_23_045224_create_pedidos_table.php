<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('codigo_qr', 25)->unique();
            $table->unsignedBigInteger('total');
            $table->string('estado', 20)->default('Pagado'); // Pagado | Verificado
            $table->string('metodo', 30)->default('Tarjeta SICOF');
            $table->timestamp('verificado_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};