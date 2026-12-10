<?php

namespace App\Repositories;

use App\Models\PlanTask;
use App\Repositories\Interfaces\PlanTaskRepositoryInterface;

class PlanTaskRepository implements PlanTaskRepositoryInterface
{
    public function getByOrderDepartment($order_name_id,$sender_department_id)
    {
        return PlanTask
            ::where('order_name_id',$order_name_id)
            ->where('sender_department_id',$sender_department_id)
            ->with('designation','designationMaterial.material')
            ->get();
    }

    public function getByOrderDepartments($order_name_id, $sender_department_id, $receiver_department_id, ?int $sectionId = null, ?int $brigadeId = null)
    {
        return PlanTask
            ::where('order_name_id',$order_name_id)
            ->where('sender_department_id',$sender_department_id)
            ->when($receiver_department_id!= 0, function ($query) use ($receiver_department_id) {
                return $query->where('receiver_department_id', $receiver_department_id);
            })
            ->when($sectionId !== null, fn ($query) => $query->where('section_id', $sectionId))
            ->when($brigadeId !== null, fn ($query) => $query->where('brigade_id', $brigadeId))
            ->when($brigadeId === null, fn ($query) => $query
                ->orderByRaw('CASE WHEN plan_tasks.brigade_id IS NULL THEN 1 ELSE 0 END')
                ->orderByRaw('(SELECT CAST(brigades.number AS UNSIGNED) FROM brigades WHERE brigades.id = plan_tasks.brigade_id)')
                ->orderByRaw('(SELECT brigades.number FROM brigades WHERE brigades.id = plan_tasks.brigade_id)'))
            ->orderBy('plan_tasks.order_designationEntry')
            ->orderBy('plan_tasks.order_designationEntry_letters')
            ->with('designation','designationMaterial.material')
            ->get();
    }
}
