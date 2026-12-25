<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Notes from before this change have no language until the user chooses one. */
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table): void {
            $table->string('language', 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table): void {
            $table->dropColumn('language');
        });
    }
};
