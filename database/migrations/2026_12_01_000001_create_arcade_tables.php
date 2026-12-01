<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Esquema completo del MVP. Un evento tiene estaciones (una consola o arcade
 * con un juego y su QR); la gente se registra escaneando el QR y queda con un
 * código corto; el operador anota partidas y duelos por estación; los torneos
 * agrupan inscritos y, en los de uno contra uno, generan el cuadro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
        });

        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('platform', 80)->nullable();          // "Arcade", "PlayStation 5", "Nintendo Switch"
            $table->string('scoring_type', 20);                   // high_score | low_time | versus
            $table->string('unit', 30)->default('puntos');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->string('venue', 160)->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->string('status', 20)->default('activo');      // borrador | activo | finalizado
            $table->timestamps();
        });

        Schema::create('stations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_id')->constrained()->restrictOnDelete();
            $table->string('name', 80);
            $table->string('token', 40)->unique();                // va en el QR
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('phone', 30);
            $table->string('code', 8);                            // lo que dicta al operador
            $table->string('token', 40)->unique();                // cookie del celular
            $table->timestamps();
            $table->unique(['event_id', 'code']);
            $table->unique(['event_id', 'phone']);
        });

        Schema::create('tournaments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_id')->constrained()->restrictOnDelete();
            $table->string('name', 160);
            $table->string('type', 20);                           // copia del scoring_type del juego
            $table->string('status', 20)->default('inscripcion'); // inscripcion | en_curso | finalizado
            $table->timestamps();
        });

        Schema::create('tournament_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('seed')->nullable();
            $table->unsignedSmallInteger('final_position')->nullable();
            $table->timestamps();
            $table->unique(['tournament_id', 'participant_id']);
        });

        // Partidas individuales: puntos o tiempo. value guarda puntos, o
        // milisegundos cuando el juego es de menor tiempo.
        Schema::create('scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_id')->constrained()->restrictOnDelete();
            $table->foreignId('station_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tournament_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('value');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['event_id', 'game_id', 'participant_id']);
        });

        // Duelos uno contra uno: sueltos (tournament_id nulo) o de cuadro.
        Schema::create('matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_id')->constrained()->restrictOnDelete();
            $table->foreignId('station_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('tournament_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('round')->nullable();
            $table->unsignedSmallInteger('position')->nullable();
            $table->foreignId('participant1_id')->nullable()->constrained('participants')->cascadeOnDelete();
            $table->foreignId('participant2_id')->nullable()->constrained('participants')->cascadeOnDelete();
            $table->foreignId('winner_id')->nullable()->constrained('participants')->nullOnDelete();
            $table->foreignId('next_match_id')->nullable()->constrained('matches')->nullOnDelete();
            $table->unsignedTinyInteger('next_slot')->nullable(); // 1 o 2: casilla del siguiente cruce
            $table->string('status', 20)->default('pendiente');   // pendiente | jugado
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['event_id', 'game_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matches');
        Schema::dropIfExists('scores');
        Schema::dropIfExists('tournament_entries');
        Schema::dropIfExists('tournaments');
        Schema::dropIfExists('participants');
        Schema::dropIfExists('stations');
        Schema::dropIfExists('events');
        Schema::dropIfExists('games');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
    }
};
