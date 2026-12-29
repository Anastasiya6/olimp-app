<?php

namespace App\Livewire;

use App\Models\Designation;
use App\Models\Department;
use App\Models\MaterialIssuance;
use App\Models\MaterialIssuanceItem;
use App\Models\OrderName;
use App\Models\PlanTask;
use App\Models\User;
use App\Services\HelpService\MaterialService;
use App\Services\HelpService\PlanService;
use Livewire\Component;

class IssuanceMaterialPage extends Component
{
    public $route = 'issuance-materials';

    public bool $inModal = false;

    public $generated = false;

    public $order_name_id;

    public $department_id;

    public $with_purchased = 0;

    public $with_material_purchased = 0;

    public $designation_id;

    public $quantity;

    public $all_materials;

    public $materialIssuanceId = null;

    public $currentIndex = null;

    public $planDesignationName=null;

    public array $selectedMaterials =  [
        'material_id' => [],
        'designation_id' => [],
    ];

    public array $selectedBalances = [];

    public $designationName = null;

    public $isEdit = false;

    public $users = [];

    public $received_by_user_id;

    public $issued_by_user_id;

    public $planDetails = [];

    public $selectedPlanTask = null;


    protected $listeners = [
        'materialUpdated' => 'loadSelectedMaterials',
        'designationSelected' => 'designationSelected',
    ];

    public function mount($id = null)
    {
        $this->planDetails = collect();
        $this->users = User::orderBy('name')->get();
        if ($id) {
            $this->isEdit = true;

            $issuance = MaterialIssuance::byDesignation()->findOrFail($id);
            abort_if($issuance->status !== 'draft', 403);
            $this->designationName = $issuance->designation->designation;
            $this->materialIssuanceId = $issuance->id;
            $this->order_name_id = $issuance->order_name_id;
            $this->department_id = $issuance->department_id;
            $this->with_purchased = (int) $issuance->with_purchased;
            $this->with_material_purchased = (int) $issuance->with_material_purchased;
            $this->designation_id = $issuance->designation_id;
            $this->quantity = $issuance->quantity;
            $this->received_by_user_id = $issuance->received_by_user_id;
            $this->issued_by_user_id = $issuance->issued_by_user_id;

            $materialService = app(MaterialService::class);
            $this->all_materials = $materialService->material(collect([$issuance]),1,5,'issuance',$this->order_name_id);

            $this->generated = true;
            $this->selectedPlanTask = $issuance->plan_task_id
                ?? PlanTask::query()
                    ->where('order_name_id', $issuance->order_name_id)
                    ->where('designation_id', $issuance->plan_task_designation_id)
                    ->value('id');
            $this->planDesignationName = $issuance->planTask?->designation?->designation
                ?? $issuance->planTaskDesignation?->designation;
            $this->loadSelectedMaterials();
        } else {
            $lastIssuance = MaterialIssuance::byDesignation()->latest('id')->first();
            if ($lastIssuance) {
                $this->order_name_id = $lastIssuance->order_name_id;
                $this->department_id = $lastIssuance->department_id;
            }
        }
    }

    public function loadPlanDesignation(){

        $this->planDesignationName = null;
        $this->selectedPlanTask = null;
        $this->planDetails = collect();
        if (
            $this->designation_id &&
            $this->order_name_id
        ) {

            $this->planDetails = PlanService::getDetailFromPlan(
                    $this->designation_id,
                    $this->order_name_id
                ) ?? collect();
        }
    }

    public function designationSelected($value)
    {
        $this->designation_id = $value;
        $this->loadPlanDesignation();
    }

    public function updateSearch()
    {
        $this->loadPlanDesignation();
    }

    public function openModal($material_id)
    {
        $material = collect($this->all_materials)->get($material_id);
        abort_unless($material, 404);

        $this->dispatch('openMaterialModal', $material['material_id'], $material['detail'],
            $material['material'], $this->materialIssuanceId, $material['print_value'],
            $material['type'], $material['designation_id'] ?? null, $material['purchase_id'] ?? null);
    }

    public function openEditModal($material_id)
    {
        $material = collect($this->all_materials)->get($material_id);
        abort_unless($material, 404);

        $this->dispatch('openEditMaterialModal', $material['material_id'], $material['detail'],
            $material['material'], $this->materialIssuanceId,
            $material['type'], $material['designation_id'] ?? null, $material['purchase_id'] ?? null);
    }

    public function removeMaterial($materialId)
    {
        $query = MaterialIssuanceItem::where('material_issuance_id', $this->materialIssuanceId);
 
        if (preg_match('/^(\d+)p(\d+)$/', (string) $materialId, $matches)) {
            $query->where('designation_id', $matches[1])->where('purchase_id', $matches[2]);
        } elseif (is_numeric($materialId)) {
            // це material
            $query->where('material_id', $materialId);
        } else {
            // це designation → чистимо id
            $query->where('designation_id', (int) $materialId)->whereNull('purchase_id');
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($query) {
            $document = MaterialIssuance::lockForUpdate()->findOrFail($this->materialIssuanceId);
            abort_unless($document->status === 'draft', 403);
            if ($query->delete()) {
                $document->touch();
            }
        });

        $this->loadSelectedMaterials();
    }

    public function generate(MaterialService $materialService)
    {

        $this->validate([
            'received_by_user_id' => 'required|exists:users,id',
            'issued_by_user_id' => 'required|exists:users,id',
            'order_name_id' => 'required',
            'department_id' => 'required|exists:departments,id',
            'designation_id' => 'required',
            'quantity' => 'required|numeric|min:1',
        ]);

        $planTask = null;

        if ($this->planDetails->isNotEmpty()) {

            // якщо знайшлася лише одна деталь
            if ($this->planDetails->count() === 1) {
                $planTask = $this->planDetails->first();
            } else {
                // якщо декілька — беремо вибір користувача
                $this->validate([
                    'selectedPlanTask' => ['required', 'integer', 'in:'.$this->planDetails->pluck('id')->implode(',')],
                ]);
                $planTask = $this->planDetails->firstWhere('id', (int) $this->selectedPlanTask);
            }
        }
        $this->selectedPlanTask = $planTask?->id;

        $materialIssuance = MaterialIssuance::create([
            'order_name_id' => $this->order_name_id,
            'department_id' => $this->department_id,
            'with_purchased' => (int) $this->with_purchased,
            'with_material_purchased' => (int) $this->with_material_purchased,
            'designation_id' => $this->designation_id,
            'quantity' => $this->quantity,
            'received_by_user_id' => $this->received_by_user_id,
            'issued_by_user_id' => $this->issued_by_user_id,
            'plan_task_designation_id' => $planTask?->designation_id,
            'plan_task_id' => $planTask?->id,
        ]);
        $this->materialIssuanceId = $materialIssuance->id;

        $this->all_materials = $materialService->material(collect([$materialIssuance]),1,5,'issuance',$this->order_name_id);
       // dd($this->all_materials);
        $this->generated = true;

    }

    public function updatedDesignationId()
    {
        $this->loadPlanDesignation();
    }

    public function loadSelectedMaterials()
    {
        $items = MaterialIssuanceItem::where('material_issuance_id', $this->materialIssuanceId)->get();

        $result = [
            'material_id' => [],
            'designation_id' => [],
        ];

        foreach ($items as $item) {
            if ($item->purchase_id) {
                $result['purchase'][$item->designation_id . 'p' . $item->purchase_id] = $item->quantity;
            } elseif ($item->designation_id) {

                $result['designation_id'][$item->designation_id] = $item->quantity;
            }elseif ($item->material_id) {

                $result['material_id'][$item->material_id] = $item->quantity;
            }
        }
        $this->selectedMaterials = $result;
    }

    public function closeDocument()
    {
        return redirect()->route('issuance-materials.index');
    }

    public function render()
    {
        return view('livewire.issuance-material-page',[
            'order_names' => OrderName::where('is_order',1)->orderBy('name')->get(),
            'departments' => Department::orderBy('number')->get(),
            'materials' => $this->all_materials
        ]);
    }
}
