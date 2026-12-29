<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_notes', function (Blueprint $table) {
            $table->foreignId('plan_task_id')
                ->nullable()
                ->after('order_name_id')
                ->constrained('plan_tasks')
                ->nullOnDelete();
        });

        DB::table('delivery_notes')
            ->whereNull('plan_task_id')
            ->select(['id', 'order_name_id', 'designation_id'])
            ->orderBy('id')
            ->chunkById(500, function ($deliveryNotes): void {
                foreach ($deliveryNotes as $deliveryNote) {
                    if ($deliveryNote->order_name_id === null || $deliveryNote->designation_id === null) {
                        continue;
                    }

                    $planTaskId = DB::table('plan_tasks')
                        ->where('order_name_id', $deliveryNote->order_name_id)
                        ->where('designation_id', $deliveryNote->designation_id)
                        ->orderBy('id')
                        ->value('id');

                    if ($planTaskId !== null) {
                        DB::table('delivery_notes')
                            ->where('id', $deliveryNote->id)
                            ->update(['plan_task_id' => $planTaskId]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('delivery_notes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_task_id');
        });
    }
};
