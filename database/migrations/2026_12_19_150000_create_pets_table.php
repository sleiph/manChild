<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pets', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('Man-child');

            // Todas as barras vão de 0 a 100.
            // hunger e happiness: quanto mais alto, melhor.
            // bathroom e tiredness: quanto mais alto, pior.
            $table->float('hunger')->default(70);
            $table->float('bathroom')->default(20);
            $table->float('happiness')->default(70);
            $table->float('tiredness')->default(20);

            $table->unsignedInteger('xp')->default(0);

            // Reservado para os botões sim/não: ação aguardando confirmação.
            $table->string('pending_action')->nullable();

            // Última vez que o tempo "passou" para o bichinho.
            $table->timestamp('last_tick_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pets');
    }
};
