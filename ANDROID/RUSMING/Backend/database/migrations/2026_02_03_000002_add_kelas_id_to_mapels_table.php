<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('mapels', function (Blueprint $table) {
            if (!Schema::hasColumn('mapels', 'kelas_id')) {
                $table->unsignedBigInteger('kelas_id')->nullable()->after('id');
            }
        });

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('mapels', function (Blueprint $table) {
                if (Schema::hasColumn('mapels', 'kelas_id')) {
                    $table->foreign('kelas_id')
                        ->references('id')
                        ->on('kelas')
                        ->onDelete('cascade');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('mapels', function (Blueprint $table) {
                if (Schema::hasColumn('mapels', 'kelas_id')) {
                    $table->dropForeign(['kelas_id']);
                }
            });
        }

        Schema::table('mapels', function (Blueprint $table) {
            if (Schema::hasColumn('mapels', 'kelas_id')) {
                $table->dropColumn('kelas_id');
            }
        });
    }
};
