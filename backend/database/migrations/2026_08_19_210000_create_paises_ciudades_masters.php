<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paises', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('codigo_iso', 3)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('ciudades_estados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pais_id')->constrained('paises')->cascadeOnDelete();
            $table->string('nombre');
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['pais_id', 'nombre']);
        });

        Schema::table('direcciones', function (Blueprint $table) {
            $table->foreignId('pais_id')->nullable()->after('usuario_id')->constrained('paises')->nullOnDelete();
            $table->foreignId('ciudad_estado_id')->nullable()->after('pais_id')->constrained('ciudades_estados')->nullOnDelete();
        });

        Schema::table('direcciones', function (Blueprint $table) {
            $table->dropColumn(['pais', 'ciudad_estado']);
        });
    }

    public function down(): void
    {
        Schema::table('direcciones', function (Blueprint $table) {
            $table->string('pais')->nullable();
            $table->string('ciudad_estado')->nullable();
            $table->dropConstrainedForeignId('ciudad_estado_id');
            $table->dropConstrainedForeignId('pais_id');
        });

        Schema::dropIfExists('ciudades_estados');
        Schema::dropIfExists('paises');
    }
};
