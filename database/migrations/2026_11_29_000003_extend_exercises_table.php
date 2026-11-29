<?php

use App\Support\CanonicalKey;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->string('canonical_key')->default('')->after('name')->index();
            $table->foreignId('equipment_id')->nullable()->after('category')->constrained('equipment')->nullOnDelete();
            $table->unsignedTinyInteger('difficulty_level')->default(2)->after('belt_level');
            $table->string('load_level', 10)->default('moderate')->after('intensity');
            $table->string('reps', 40)->nullable()->after('duration_seconds');
            $table->string('media_path')->nullable()->after('tips');
            $table->boolean('is_generated')->default(false)->after('media_path');
            $table->timestamp('archived_at')->nullable()->after('is_generated');
        });

        foreach (DB::table('exercises')->get(['id', 'name', 'intensity']) as $row) {
            DB::table('exercises')->where('id', $row->id)->update([
                'canonical_key' => CanonicalKey::make($row->name),
                'load_level' => match ((int) $row->intensity) {
                    1 => 'gentle',
                    3 => 'intense',
                    default => 'moderate',
                },
            ]);
        }
    }

    public function down(): void
    {
        DB::table('exercises')->whereNotNull('user_id')->delete();

        Schema::table('exercises', function (Blueprint $table) {
            $table->dropIndex(['canonical_key']);
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('equipment_id');
            $table->dropColumn(['canonical_key', 'difficulty_level', 'load_level', 'reps', 'media_path', 'is_generated', 'archived_at']);
        });
    }
};
