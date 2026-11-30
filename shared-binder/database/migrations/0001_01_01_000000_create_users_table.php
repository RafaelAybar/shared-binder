<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Compara sin distinguir mayúsculas, pero sí tildes. IF NOT EXISTS porque migrate:fresh
        // borra las tablas, no las colaciones.
        DB::statement("CREATE COLLATION IF NOT EXISTS ignora_mayusculas (provider = icu, locale = 'und-u-ks-level2', deterministic = false)");

        Schema::create('usuarios', function (Blueprint $table) {
            $table->id();
            $table->text('nombre');
            $table->text('apellidos');
            $table->text('nombre_usuario')->collation('ignora_mayusculas')->unique();
            $table->text('email')->collation('ignora_mayusculas')->unique();
            $table->timestampTz('email_verified_at')->nullable();
            $table->text('password');
            $table->boolean('es_administrador')->default(false);
            $table->rememberToken();
            $table->timestampsTz();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('usuarios');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
