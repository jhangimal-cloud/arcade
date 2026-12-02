<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Formatos de torneo de duelo: eliminación simple, doble eliminación y
 * grupos con eliminatoria.
 *
 * Cada cruce sabe adónde va su ganador y, en doble eliminación, su perdedor.
 * Las casillas se marcan "cerradas" cuando su origen ya se resolvió, aunque
 * sea sin nadie (un descanso): así un cruce sabe si espera rival o si ya no
 * vendrá ninguno y debe resolverse solo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournaments', function (Blueprint $table) {
            $table->string('formato', 20)->default('eliminacion')->after('type');
            $table->unsignedTinyInteger('grupo_tamano')->nullable()->after('formato');
            $table->unsignedTinyInteger('clasifican')->nullable()->after('grupo_tamano');
            $table->dateTime('finished_at')->nullable()->after('status');
            // Cuándo pedir el podio en la TV: al terminar, y cada vez que se repite desde el panel.
            $table->dateTime('podio_at')->nullable()->after('finished_at');
        });

        Schema::table('tournament_entries', function (Blueprint $table) {
            $table->unsignedTinyInteger('grupo')->nullable()->after('seed');
        });

        Schema::table('matches', function (Blueprint $table) {
            $table->string('llave', 2)->default('W')->after('tournament_id');   // W ganadores · L perdedores · F gran final · G grupos
            $table->unsignedTinyInteger('grupo')->nullable()->after('llave');
            $table->foreignId('loser_next_match_id')->nullable()->after('next_slot')->constrained('matches')->nullOnDelete();
            $table->unsignedTinyInteger('loser_next_slot')->nullable()->after('loser_next_match_id');
            $table->boolean('slot1_cerrado')->default(false)->after('participant2_id');
            $table->boolean('slot2_cerrado')->default(false)->after('slot1_cerrado');
        });

        // Cuadros ya generados con el motor anterior: la primera ronda siempre
        // está decidida, y en las demás una casilla con alguien sentado también.
        DB::table('matches')->whereNull('tournament_id')->update(['slot1_cerrado' => true, 'slot2_cerrado' => true]);
        DB::table('matches')->whereNotNull('tournament_id')->where('round', 1)->update(['slot1_cerrado' => true, 'slot2_cerrado' => true]);
        DB::table('matches')->whereNotNull('tournament_id')->whereNotNull('participant1_id')->update(['slot1_cerrado' => true]);
        DB::table('matches')->whereNotNull('tournament_id')->whereNotNull('participant2_id')->update(['slot2_cerrado' => true]);

        DB::table('tournaments')->where('status', 'finalizado')->update(['finished_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('loser_next_match_id');
            $table->dropColumn(['llave', 'grupo', 'loser_next_slot', 'slot1_cerrado', 'slot2_cerrado']);
        });
        Schema::table('tournament_entries', fn (Blueprint $table) => $table->dropColumn('grupo'));
        Schema::table('tournaments', fn (Blueprint $table) => $table->dropColumn(['formato', 'grupo_tamano', 'clasifican', 'finished_at', 'podio_at']));
    }
};
