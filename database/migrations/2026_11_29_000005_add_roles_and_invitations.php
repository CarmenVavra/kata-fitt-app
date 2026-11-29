<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('user')->after('email');
        });

        // Bestehende Installationen: das älteste Konto wird Admin, damit niemand ausgesperrt ist
        $firstId = DB::table('users')->orderBy('id')->value('id');
        if ($firstId !== null) {
            DB::table('users')->where('id', $firstId)->update(['role' => 'admin']);
        }

        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('role', 20)->default('user');
            $table->string('note', 120)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('used_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('used_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
