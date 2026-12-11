<?php

namespace App\Services\HelpService;

use App\Models\PlanTask;
use App\Models\ReportApplicationStatement;
use App\Models\Specification;

class PlanService
{
    public static function getDetailFromPlan($designation_id,$order_name_id)
    {
        $planTasks = PlanTask::where('designation_id', $designation_id)
            ->where('order_name_id', $order_name_id)
            ->get();

        $parents = ReportApplicationStatement::where('designation_entry_id', $designation_id)
            ->where('order_name_id', $order_name_id)
            ->get();

        if ($parents->isEmpty()) {
            $parents = Specification::where('designation_entry_id', $designation_id)->get();
        }

        foreach ($parents as $parent) {
            $planTasks = $planTasks->merge(
                self::getFromSpecification($parent->designation_id, $order_name_id)
            );
        }

        return $planTasks->unique('id')->values();
    }

    public static function getFromSpecification($designationId, $orderId, &$checked = [])
    {
        if (in_array($designationId, $checked)) {
            return collect();
        }

        $checked[] = $designationId;

        $tasks = collect();

        $planTasks = PlanTask::where('designation_id', $designationId)
            ->where('order_name_id', $orderId)
            ->get();

        $tasks = $tasks->merge($planTasks);

        $specifications = Specification::where('designation_entry_id', $designationId)
            ->get();

        foreach ($specifications as $specification) {
            $tasks = $tasks->merge(
                self::getFromSpecification($specification->designation_id, $orderId, $checked)
            );
        }

        return $tasks;
    }
}
