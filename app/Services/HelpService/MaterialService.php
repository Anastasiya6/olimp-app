<?php

namespace App\Services\HelpService;

use App\Models\MaterialCoefficient;
use App\Models\MaterialPurchase;
use App\Models\Purchase;
use App\Models\Specification;
use App\Repositories\Interfaces\DepartmentRepositoryInterface;

class MaterialService
{
    public array $all_materials;

    public int $type_report;

    public $type_group = null;

    public  $order_name_id = null;

    public int $sender_department_number;

    public int $sender_department_id;

    public $coefficients = null;

    private DepartmentRepositoryInterface $departmentRepository;

    public function __construct(DepartmentRepositoryInterface $departmentRepository)
    {
        $this->departmentRepository = $departmentRepository;

    }

    public function material($records,$type_report,$sender_department_id,$type_group = null, $order_name_id = null)
    {
        $this->coefficients = MaterialCoefficient::all();

        $this->order_name_id = $order_name_id;

        $this->sender_department_number = $this->departmentRepository->getByDepartmentIdFirst($sender_department_id)?->number;

        $this->sender_department_id = $sender_department_id;

        $this->type_report = $type_report;

        $this->all_materials = [];

        $this->type_group = $type_group;

        foreach($records as $item){

            $item->materials = collect();

            $array_materials = $this->checkMaterial($item->designationMaterial,$item->designation_id,$item->designation_id,$item->with_purchased,$item->quantity,$item->with_material_purchased);

            $this->fillMaterials($item->materials,$item->designation,$item->quantity,$array_materials);

            $this->node($item->materials,$item->designation_id,$item->quantity,$item->with_purchased,$item->with_material_purchased,$item->quantity);

        }

        $records->materials = $this->all_materials;

        return $this->sortByGroup($records);
    }

    public function getTypeMaterial($type,$material=''): array
    {

        if($type == 'detail' || $type == 'purchase' ) {

            return ["", 1];

        }else{
            foreach ($this->coefficients as $coefficient) {

                if (str_starts_with($material, $coefficient->keyword)) {

                    $value = rtrim(rtrim(number_format($coefficient->coefficient, 2, '.', ''), '0'), '.');

                    return [
                        "* {$value}",
                        (float) $coefficient->coefficient
                    ];
                }
            }

            return ["* 1.1", 1.1];
        }
    }

    private function checkMaterial($designationMaterial,$designation_id, $designation_entry_id, $with_purchased,$quantity,$with_material_purchased,$array_designation_id = array())
    {
        if($with_purchased == 1) {

            $purchase = $this->getPurchase($designation_id, $designation_entry_id, $quantity,$array_designation_id);

            if(!empty($purchase)){

                return $purchase;
            }
        }
        if($with_material_purchased == 1) {

            $material_purchase = $this->getMaterialPurchase($designation_id, $designation_entry_id,$quantity,$array_designation_id);

            if(!empty($material_purchase)){

                return $material_purchase;
            }
        }
        return $this->getMaterial($designationMaterial,$quantity);

    }

    private function getMaterial($designationMaterial,$quantity)
    {
        $array = array();
        if($designationMaterial->isNotEmpty()) {
            foreach ($designationMaterial as $material) {
                if($this->sender_department_id != $material->department_id ){
                    $material->load('designation');
                    $array[] = [
                        'type' => 'detail',
                        'material_id' => $material->designation->id,
                        'material' => $material->designation->name,
                        'norm' => 1,
                        'quantity' => $quantity,
                        'unit' => "",
                        'code_1c' => ""
                    ];
                }else {
                    $array[] = [
                        'type' => 'material',
                        'material_id' => $material->material->id,
                        'material' => $material->material->name,
                        'norm' => $material->norm,
                        'quantity' => $quantity,
                        'unit' => $material->material->unit->unit ?? "",
                        'code_1c' => $material->material->code_1c
                    ];
                }
            }
            return $array;
        }

    }

    private function getPurchase($designation_id, $designation_entry_id,$quantity,$array_designation_id)
    {

        $purchases = Purchase::with('order_names')->where('designation_id', $designation_id)->where('designation_entry_id', $designation_entry_id)->get();

        if ($purchases->isEmpty() && !empty($array_designation_id)) {

            $purchases = Purchase::with('order_names')->whereIn('designation_id', $array_designation_id)->where('designation_entry_id', $designation_entry_id)->get();

        }
        $purchase = $purchases->first(function ($purchase) {
            return $this->order_name_id === null
                || $purchase->order_names->isEmpty()
                || $purchase->order_names->contains('id', $this->order_name_id);
        });
        if ($purchase) {
            return array([
                'type' => 'purchase',
                'material_id' => $this->type_group === 'issuance' ? $designation_entry_id . 'p' . $purchase->id : $purchase->purchase,
                'designation_id' => $designation_entry_id,
                'purchase_id' => $purchase->id,
                'material' => $purchase->purchase,
                'norm' => 1,
                'quantity' => $quantity,
                'unit' => '',
                'code_1c' => $purchase->code_1c
            ]);

        }

        return array();
    }
    private function getMaterialPurchase($designation_id, $designation_entry_id,$quantity,$array_designation_id)
    {
        $material_purchase = MaterialPurchase::where('designation_id', $designation_id)->where('designation_entry_id', $designation_entry_id)->first();

        if (!$material_purchase && !empty($array_designation_id)) {

            $material_purchase = MaterialPurchase::whereIn('designation_id', $array_designation_id)->where('designation_entry_id', $designation_entry_id)->first();
        }
        if ($material_purchase) {
            if (($this->order_name_id === null) ||
                $material_purchase->order_names->isEmpty() ||
                $material_purchase->order_names->contains('id', $this->order_name_id)) {

                return array([
                    'type' => 'material_purchase',
                    'material_id' => $material_purchase->material_id,
                    'material' => $material_purchase->material->name,
                    'norm' => $material_purchase->norm,
                    'quantity' => $quantity,
                    'unit' => $material_purchase->material->unit->unit,
                    'code_1c' => $material_purchase->code_1c
                ]);
            }
        }

        return array();
    }

    private function node($materials,$designation_id,$quantity_node,$with_purchased,$with_material_purchased,$pred_quantity_node=1,$array_pred_quantity_node=array(),$array_designation_id=array())
    {

        $array_pred_quantity_node[] = $quantity_node;

        $specifications = Specification
            ::where('designation_id', $designation_id)
            ->join('designations', 'designations.id', '=', 'designation_entry_id')
            ->with(['designations', 'designationEntry', 'designationMaterial.material.unit'])
            ->get();

        if ($specifications->isNotEmpty()) {

            $array_designation_id[] = $designation_id;

            foreach ($specifications as $specification) {

                $tm = StatementService::getTm($specification);

                $route = SpecificationService::getRoute($specification,$tm,$this->sender_department_number);

                $array_material = array();

                if ($route == 0 || $route == $this->sender_department_number) {
                    $array_material = $this->checkMaterial($specification->designationMaterial, $specification->designation_id, $specification->designation_entry_id, $with_purchased, $specification->quantity, $with_material_purchased, $array_designation_id);
                }else{
                    if(SpecificationService::checkSameRoute($tm)){
                        continue;
                    }

                    $array_material[]  = [
                        'type' => 'detail',
                        'material_id' => $specification->id,
                        'material' => $specification->name,
                        'norm' => 1,
                        'quantity' => $specification->quantity,
                        'unit' => "",
                        'code_1c' => ""
                        ];
                }

                if (!empty($array_material)) {

                    $this->fillMaterials($materials,$specification->designationEntry,$specification->quantity,$array_material,$pred_quantity_node,$array_pred_quantity_node/*,$specification->designations->designation*/);

                } else {

                    if ($route == 0 || $route == $this->sender_department_number) {
                        if (str_starts_with($specification->designationEntry->designation, 'КР') || str_starts_with($specification->designationEntry->designation, 'ПИ0')) {

                            $type = str_starts_with($specification->designationEntry->designation, 'КР') ? 'kr' : 'pki';

                            $allFactors = array_merge([
                                $specification->quantity,
                            ], $array_pred_quantity_node);

                            if ($this->type_report == 0) {
                                $materials[] = array(
                                    'type' => $type,
                                    'detail' => $specification->designationEntry->designation,
                                    'detail_name' => $specification->designationEntry->name,
                                    'quantity_per_product' => $specification->quantity
                                        * array_product(array_slice($array_pred_quantity_node, 1)),
                                    'material' => $specification->designationEntry->name,
                                    'material_id' => '',
                                    'norm' => $specification->quantity,
                                    'pred_quantity_node' => $quantity_node,
                                    'quantity_node' => $quantity_node,
                                    //'print_number' => $specification->quantity . ' * ' . $quantity_node,
                                    //'print_value' => $specification->quantity * $quantity_node,
                                    'print_number' => implode(' * ', $allFactors),
                                    'print_value' => array_product($allFactors),
                                    'multiplier_str' => "",
                                    'multiplier' => "",
                                    'unit' => $type == 'kr' ? 'шт' : $specification->designationEntry->unit->unit ?? "",
                                    'code_1c' => $specification->designationEntry->code_1c,
                                    'sort' => $type == 'kr' || 'pki' ? 1 : 2);

                            } elseif ($this->type_report == 1) {

                                $this->all_materials[] = array(
                                    'type' => $type,
                                    'detail' => $this->type_group == 'detail' ? $specification->designations->designation : $specification->designationEntry->designation,
                                    'detail_name' => $specification->designationEntry->name,
                                    'material' => $specification->designationEntry->name,
                                    'material_id' => $this->type_group == 'detail' ? $specification->designationEntry->name : $specification->designationEntry->id . $type,
                                    'designation_id' => $specification->designationEntry->id,
                                    'quantity_per_product' => $specification->quantity
                                        * array_product(array_slice($array_pred_quantity_node, 1)),
                                    'norm' => $specification->quantity,
                                    'pred_quantity_node' => $pred_quantity_node,
                                    'quantity_node' => $quantity_node,
                                    //'print_number' => $specification->quantity . ' * ' . $quantity_node,
                                    //'print_value' => $specification->quantity * $quantity_node,
                                    'print_number' => implode(' * ', $allFactors),
                                    'print_value' => array_product($allFactors),
                                    'multiplier_str' => "",
                                    'multiplier' => "",
                                    'unit' => $type == 'kr' ? 'шт' : $specification->designationEntry->unit->unit ?? "",
                                    'code_1c' => $specification->designationEntry->code_1c,
                                    'sort' => $type == 'kr' || 'pki' ? 1 : 2);
                            }
                        }
                    }
                }
                if ($route == 0 || $route == $this->sender_department_number) {
                    $this->node($materials, $specification->designationEntry->id, $specification->quantity, $with_purchased, $with_material_purchased, $quantity_node, $array_pred_quantity_node, $array_designation_id);
                }
            }
        }
        return $materials;
    }

    private function fillMaterials($materials,$designation,$quantity_node,$array_materials,$pred_quantity_node=1,$array_pred_quantity_node=[]/*,$designation_name=null*/)
    {
        if (empty($array_materials)) {
            return;
        }

        // Calculate once per detail, excluding the root document/plan quantity.
        $quantityPerProduct = empty($array_pred_quantity_node)
            ? 1
            : $quantity_node * array_product(array_slice($array_pred_quantity_node, 1));

        foreach ($array_materials as $array_material){

            if($array_material['unit']  == 'шт'){
                $multiplier_str = '';
                $multiplier = 1;
            }else {
                list($multiplier_str, $multiplier) = $this->getTypeMaterial($array_material['type'], $array_material['material']);
            }
            $allFactors = array_merge([
                $array_material['norm'],
                $array_material['quantity'],
            ], $array_pred_quantity_node);

            if ($this->type_report == 1) {
                $this->all_materials[] = array(
                    'type' => $array_material['type'],
                    'detail' => $designation->designation,
                    'detail_name' => $designation->name,
                    'designation_id' => $array_material['designation_id'] ?? null,
                    'purchase_id' => $array_material['purchase_id'] ?? null,
                    'quantity_per_product' => $quantityPerProduct,
                    'material' => $array_material['material'],
                    'material_id' => $array_material['material_id'],
                    'norm' => $array_material['norm'],
                    'pred_quantity_node' => $pred_quantity_node,
                    'array_pred_quantity_node' => $array_pred_quantity_node,
                    'quantity_node' => $quantity_node,
                    'print_number' => implode(' * ', $allFactors),
                    'print_value' => array_product($allFactors),
                    'multiplier_str' => $multiplier_str,
                    'multiplier' => $multiplier,
                    'unit' => $array_material['unit'] ?? "",
                    'code_1c' => $array_material['code_1c'],
                    'sort' => 0);

            } elseif ($this->type_report == 0) {

                $materials[] = array(
                    'type' => $array_material['type'],
                    'detail' => $designation,
                    'quantity_per_product' => $quantityPerProduct,
                    //'designation_name' => $designation_name.$designation ?? '',
                    'material' => $array_material['material'],
                    'material_id' => $array_material['material_id'],
                    'norm' => $array_material['norm'],
                    'pred_quantity_node' => $pred_quantity_node,
                    'array_pred_quantity_node' => $array_pred_quantity_node,
                    'quantity_node' => $quantity_node,
                    'print_number' => implode(' * ', $allFactors),
                    'print_value' => array_product($allFactors),
                    'multiplier_str' => $multiplier_str,
                    'multiplier' => $multiplier,
                    'unit' => $array_material['unit'] ?? "",
                    'code_1c' => $array_material['code_1c'],
                    'sort' => 0
                );
           }
        }
        return $materials;
    }

    private function sortByGroup($records)
    {
        if($this->type_report == 1) {

            $records = collect($records->materials);

            if(in_array($this->type_group, ['material_id', 'issuance'], true)){
                //for plan-task-specification-norm
                return $records->groupBy('material_id')->map(function ($group) {
                    return [
                            'type' => $group->first()['type'],
                            'detail' => $group->pluck('detail')->unique()->implode(', '),
                            'detail_names' => $group->pluck('detail_name', 'detail')->toArray(),
                            'designation_id' => $group->first()['designation_id'],
                            'purchase_id' => $group->first()['purchase_id'] ?? null,
                            'material' => $group->first()['material'],
                            'material_id' => $group->first()['material_id'],
                            'norm' => $group->sum('norm'),
                            'norm_list' => $group
                                                ->pluck('norm', 'detail')
                                                ->toArray(),
                            'pred_quantity_node' => $group->sum('pred_quantity_node'),

                            'specification_quantity' => $group
                                ->groupBy('detail')
                                ->map(fn ($items) => $items->sum('quantity_per_product'))
                                ->toArray(),
                            'quantity_node' => $group->sum('quantity_node'),
                            'print_number' => $group->sum('print_value'),
                            'print_value' => $group->sum('print_value'),
                            'multiplier_str' => $group->first()['multiplier_str'],
                            'multiplier' => $group->first()['multiplier'],
                            'unit' => $group->first()['unit'],
                            'code_1c' => $group->first()['code_1c'],
                            'sort' => $group->first()['sort'],

                    ];
                })->sortBy('material')->sortBy('sort');

            }elseif($this->type_group == 'detail'){

                $details = $this->getSortItems($records->filter(fn($item) => $item['sort'] == 0)->values());

                $pki = $this->getSortItems($records->filter(fn($item) => $item['sort'] == 1)->values());

                return $details->merge($pki);
            }
        }
        return $records;
    }

    public function getSortItems($items)
    {
        //for plan-task-detail-specification-norm
        return $items->groupBy('material')->map(function ($group) {
            // Группируем внутри каждой группы по названию материала
            //return $group->groupBy('material_name')->map(function ($materialDetails, $materialName) {
            // Группируем далее по наименованию детали

            return $group->groupBy('detail')->map(function ($details) {
                return [
                    'id' => $details->first()['material_id'],
                    'type' => $details->first()['material_id'],
                    'detail' => $details->first()['detail'],
                    //'designation_name' => $details->first()['designation_name'],
                    'material' => $details->first()['material'],
                    'material_id' => $details->first()['material_id'],
                    'norm' => $details->first()['norm'],
                    'pred_quantity_node' => $details->first()['pred_quantity_node'],
                    'quantity_node' => $details->first()['quantity_node'],
                    'print_number' =>  $details->sum('print_value'),
                    'print_value' =>  $details->sum('print_value'),
                    'multiplier_str' => $details->first()['multiplier_str'],
                    'multiplier' => $details->first()['multiplier'],
                    'unit' => $details->first()['unit'],
                    'code_1c' => $details->first()['code_1c'],
                    'sort' => $details->first()['sort'],
                ];
            })->sortBy('detail'); // Затем сортируем по sort (0 в начале, 1 в конце)
        })->sortKeys();
    }

    private function getRoute($specification,$tm)
    {
        if (str_starts_with($specification->designationEntry->designation, 'КР') || $specification->designationEntry->type == 1) {
            // Строка начинается с 'КР' или это ПИ0

            return $this->sender_department_number == 0 ? 0 : substr($tm, -2);

        }else {

            return $this->sender_department_number == 0 ? 0 : substr($specification->designationEntry->route, 0, 2);
        }
    }

}
