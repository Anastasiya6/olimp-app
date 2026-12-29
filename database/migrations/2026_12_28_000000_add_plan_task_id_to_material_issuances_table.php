<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('material_issuances', function (Blueprint $table) {
            $table->foreignId('plan_task_id')
                ->nullable()
                ->after('plan_task_designation_id')
                ->constrained('plan_tasks')
                ->nullOnDelete();
        });

        DB::table('material_issuances')
            ->whereNotNull('order_name_id')
            ->whereNotNull('plan_task_designation_id')
            ->orderBy('id')
            ->chunkById(500, function ($issuances): void {
                foreach ($issuances as $issuance) {
                    $planTaskId = DB::table('plan_tasks')
                        ->where('order_name_id', $issuance->order_name_id)
                        ->where('designation_id', $issuance->plan_task_designation_id)
                        ->orderBy('id')
                        ->value('id');

                    if ($planTaskId !== null) {
                        DB::table('material_issuances')
                            ->where('id', $issuance->id)
                            ->update(['plan_task_id' => $planTaskId]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('material_issuances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_task_id');
        });
    }
};
