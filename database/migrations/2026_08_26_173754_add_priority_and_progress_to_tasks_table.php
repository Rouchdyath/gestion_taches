<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    Schema::table('tasks', function (Blueprint $table) {
        $table->enum('priorite', ['Haute', 'Normale', 'Basse'])->default('Normale')->after('statut');
        $table->unsignedTinyInteger('progression')->default(0)->after('priorite');
    });
}

public function down(): void
{
    Schema::table('tasks', function (Blueprint $table) {
        $table->dropColumn(['priorite', 'progression']);
    });
}
};
