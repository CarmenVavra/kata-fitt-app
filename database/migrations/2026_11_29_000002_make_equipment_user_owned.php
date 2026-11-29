<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Geräte gehören künftig der Nutzerin (eigene Kopie des Standard-Equipments,
 * frei bearbeitbar). Zeilen mit user_id = null bilden den System-Katalog.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->dropUnique(['slug']);
        });

        Schema::table('equipment', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->text('description')->nullable()->after('short_name');
            $table->boolean('is_active')->default(true)->after('is_bodyweight');
            $table->unique(['user_id', 'slug']);
        });

        // Bisherige Zuordnungen in Nutzer-Geräte überführen
        $system = DB::table('equipment')->whereNull('user_id')->orderBy('sort_order')->get();
        foreach (DB::table('users')->pluck('id') as $userId) {
            $owned = DB::table('equipment_user')->where('user_id', $userId)->pluck('equipment_id')->all();
            foreach ($system as $item) {
                DB::table('equipment')->insert([
                    'user_id' => $userId,
                    'slug' => $item->slug,
                    'name' => $item->name,
                    'short_name' => $item->short_name,
                    'glyph' => $item->glyph,
                    'is_bodyweight' => $item->is_bodyweight,
                    'is_active' => $item->is_bodyweight || in_array($item->id, $owned),
                    'sort_order' => $item->sort_order,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::dropIfExists('equipment_user');
    }

    public function down(): void
    {
        Schema::create('equipment_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $table->primary(['user_id', 'equipment_id']);
        });

        $systemIds = DB::table('equipment')->whereNull('user_id')->pluck('id', 'slug');
        $active = DB::table('equipment')->whereNotNull('user_id')->where('is_active', true)->where('is_bodyweight', false)->get();
        foreach ($active as $row) {
            if (isset($systemIds[$row->slug])) {
                DB::table('equipment_user')->insertOrIgnore(['user_id' => $row->user_id, 'equipment_id' => $systemIds[$row->slug]]);
            }
        }
        DB::table('equipment')->whereNotNull('user_id')->delete();

        Schema::table('equipment', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'slug']);
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['description', 'is_active']);
        });

        Schema::table('equipment', function (Blueprint $table) {
            $table->unique('slug');
        });
    }
};
