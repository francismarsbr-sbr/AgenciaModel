<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permisos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('slug')->unique();
            $table->text('descripcion')->nullable();
            $table->timestamps();
        });

        Schema::create('permiso_rol', function (Blueprint $table) {
            $table->foreignId('rol_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permiso_id')->constrained('permisos')->cascadeOnDelete();
            $table->primary(['rol_id', 'permiso_id']);
        });

        Schema::create('direcciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('pais')->nullable();
            $table->string('ciudad_estado')->nullable();
            $table->string('zona_cobertura')->nullable();
            $table->timestamps();
        });

        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->decimal('balance_fiat', 14, 2)->default(0);
            $table->decimal('binance_crypto', 18, 8)->default(0);
            $table->string('wallet_address')->nullable();
            $table->timestamps();
        });

        Schema::create('categorias', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->text('descripcion')->nullable();
            $table->timestamps();
        });

        Schema::create('perfiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('categoria_id')->nullable()->constrained('categorias')->nullOnDelete();
            $table->string('medidas')->nullable();
            $table->string('color_ojos')->nullable();
            $table->string('color_cabello')->nullable();
            $table->string('etnia')->nullable();
            $table->string('estilo')->nullable();
            $table->json('idiomas')->nullable();
            $table->text('portafolio_url')->nullable();
            $table->timestamps();
        });

        Schema::create('disponibilidades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modelo_id')->constrained('users')->cascadeOnDelete();
            $table->json('dias_semana');
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('servicios', function (Blueprint $table) {
            $table->id();
            $table->string('descripcion');
            $table->decimal('precio_base', 12, 2);
            $table->unsignedInteger('duracion_minutos');
            $table->foreignId('categoria_id')->nullable()->constrained('categorias')->nullOnDelete();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('reservas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modelo_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('cliente_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('servicio_id')->constrained('servicios')->restrictOnDelete();
            $table->foreignId('disponibilidad_id')->nullable()->constrained('disponibilidades')->nullOnDelete();
            $table->dateTime('programado_en');
            $table->enum('estatus', ['pendiente', 'confirmada', 'completada', 'cancelada'])->default('pendiente');
            $table->decimal('precio_total', 12, 2);
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        Schema::create('historiales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('wallet_id')->nullable()->constrained('wallets')->nullOnDelete();
            $table->foreignId('reserva_id')->nullable()->constrained('reservas')->nullOnDelete();
            $table->decimal('cantidad', 18, 8);
            $table->enum('tipo', ['USD', 'USDT', 'BTC']);
            $table->enum('estatus', ['pendiente', 'completado', 'fallido', 'reembolsado'])->default('pendiente');
            $table->string('referencia')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historiales');
        Schema::dropIfExists('reservas');
        Schema::dropIfExists('servicios');
        Schema::dropIfExists('disponibilidades');
        Schema::dropIfExists('perfiles');
        Schema::dropIfExists('categorias');
        Schema::dropIfExists('wallets');
        Schema::dropIfExists('direcciones');
        Schema::dropIfExists('permiso_rol');
        Schema::dropIfExists('permisos');
    }
};
