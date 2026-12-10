<?php
namespace Tests\Feature;
use App\Livewire\PlanTaskTable;
use App\Repositories\PlanTaskRepository;
use App\Services\Reports\PlanTaskDetailSpecificationNormService;
use App\Services\Reports\PlanTaskSpecificationNormService;
use App\Services\Reports\ReportPlanTaskService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class PlanModalHarness extends PlanTaskTable
{
    protected function planTasks() { return $this->getPlanTasks(); }
}
class PlanTaskModalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('order_names', function (Blueprint $t) { $t->id(); $t->string('name'); $t->integer('quantity'); $t->boolean('is_order'); });
        Schema::create('departments', function (Blueprint $t) { $t->id(); $t->string('number'); });
        Schema::create('sections', function (Blueprint $t) {
            $t->id();
            $t->integer('department_id');
            $t->string('number');
        });
        Schema::create('type_units', function (Blueprint $t) { $t->id(); $t->string('name'); });
        Schema::create('designations', function (Blueprint $t) { $t->id(); $t->string('designation'); });
        Schema::create('designation_materials', function (Blueprint $t) { $t->id(); $t->integer('designation_id'); });
        Schema::create('plan_tasks', function (Blueprint $t) {
            $t->id();
            foreach (['order_name_id', 'designation_id', 'sender_department_id', 'receiver_department_id', 'quantity', 'quantity_total'] as $field) $t->integer($field);
            $t->boolean('with_purchased')->default(0); $t->string('comment')->nullable();
            $t->integer('section_id')->nullable();
            $t->integer('category_code')->nullable();
            $t->string('order_designationEntry')->nullable();
            $t->string('order_designationEntry_letters')->nullable();
            $t->timestamps();
        });
        DB::table('order_names')->insert(['id' => 1, 'name' => 'Order 1', 'quantity' => 4, 'is_order' => 1]);
        DB::table('departments')->insert([['id' => 2, 'number' => '02'], ['id' => 3, 'number' => '03']]);
        DB::table('designations')->insert(['id' => 1, 'designation' => 'ABC-123']);
        DB::table('sections')->insert([
            ['id' => 11, 'department_id' => 2, 'number' => 'СВОЯ-1'],
            ['id' => 12, 'department_id' => 3, 'number' => 'ІНША-2'],
        ]);
        DB::table('plan_tasks')->insert(['id' => 1, 'order_name_id' => 1, 'designation_id' => 1, 'sender_department_id' => 2, 'receiver_department_id' => 3, 'quantity' => 5, 'quantity_total' => 20, 'with_purchased' => 1, 'section_id' => 11]);
    }
    public function test_create_and_edit_forms_preserve_context_and_routes(): void
    {
        Livewire::test(PlanModalHarness::class, ['selectedOrder' => 1, 'sender_department_id' => 2, 'receiver_department_id' => 3])
            ->call('openPlanForm')
            ->assertDispatched('plan-form-open')
            ->assertSet('planFormData.order_name_quantity', 4)
            ->assertSeeHtml('action="'.route('plan-tasks.store').'"')
            ->assertSeeHtml('name="sender_department_id" value="2"')
            ->assertSee('Ділянка відправника')
            ->assertSee('СВОЯ-1')
            ->assertDontSee('ІНША-2')
            ->call('openPlanForm', 1)
            ->assertSet('editingPlanTask.id', 1)
            ->assertSeeHtml('action="'.route('plan-tasks.update', 1).'"')
            ->assertSeeHtml('value="ABC-123"')
            ->assertSeeHtml('value="20"')
            ->assertSeeHtml('value="11" selected')
            ->call('openPlanForm')
            ->assertSet('editingPlanTask', null)
            ->assertSet('planFormVersion', 3);
    }

    public function test_create_and_update_only_accept_sections_from_the_sender_department(): void
    {
        $data = [
            'order_name_id' => 1,
            'designation_designation' => 'ABC-123',
            'sender_department_id' => 2,
            'receiver_department_id' => 3,
            'quantity' => 5,
            'quantity_total' => 20,
            'with_purchased' => 0,
        ];

        $this->postJson(route('plan-tasks.store'), $data + ['section_id' => 12])
            ->assertUnprocessable()->assertJsonValidationErrors('section_id');
        $this->post(route('plan-tasks.store'), $data + ['section_id' => 11])
            ->assertRedirect(route('plan-tasks.index'));
        $this->assertDatabaseHas('plan_tasks', ['id' => 2, 'section_id' => 11]);

        $update = route('plan-tasks.update', 1);
        $this->putJson($update, array_replace($data, ['sender_department_id' => 3, 'section_id' => 12]))
            ->assertUnprocessable()->assertJsonValidationErrors('section_id');
        $this->assertDatabaseHas('plan_tasks', ['id' => 1, 'section_id' => 11]);
        $this->put($update, $data + ['section_id' => ''])->assertRedirect(route('plan-tasks.index'));
        $this->assertDatabaseHas('plan_tasks', ['id' => 1, 'section_id' => null]);
        $this->put($update, $data + ['section_id' => 11])->assertRedirect(route('plan-tasks.index'));
        $this->assertDatabaseHas('plan_tasks', ['id' => 1, 'section_id' => 11]);
    }
    public function test_quantity_calculator_keeps_existing_calculation(): void
    {
        Livewire::test(\App\Livewire\QuantityCalculator::class, ['order_name_quantity' => 4])
            ->call('updateQuantityTotal', 5)
            ->assertSet('quantity_total', 20);
    }

    public function test_sender_section_filter_resets_when_the_sender_department_changes(): void
    {
        $unassignedTask = (array) DB::table('plan_tasks')->where('id', 1)->first();
        DB::table('plan_tasks')->insert(array_replace($unassignedTask, ['id' => 2, 'section_id' => null]));

        Livewire::test(PlanModalHarness::class, ['selectedOrder' => 1, 'sender_department_id' => 2])
            ->assertSee('Усі ділянки')
            ->assertSee('СВОЯ-1')
            ->assertDontSee('ІНША-2')
            ->assertSee('Записів: 2')
            ->set('senderSectionId', '11')
            ->assertSee('Записів: 1')
            ->set('searchTerm', 'ABC')
            ->assertSee('Записів: 1')
            ->set('senderSectionId', '')
            ->assertSee('Записів: 2')
            ->set('senderSectionId', '11')
            ->set('sender_department_id', 3)
            ->assertSet('senderSectionId', '')
            ->assertSee('ІНША-2')
            ->assertDontSee('СВОЯ-1');
    }
    public function test_delete_confirmation_and_deleting_loaded_record(): void
    {
        Livewire::test(PlanModalHarness::class)
            ->assertSeeHtml('aria-labelledby="delete-plan-task-title"')
            ->call('openPlanForm', 1)
            ->call('deletePlanTask', 1)
            ->assertSet('editingPlanTask', null)
            ->assertSet('planFormLoaded', false);
        $this->assertDatabaseMissing('plan_tasks', ['id' => 1]);
    }

    public function test_report_links_and_endpoints_use_the_selected_sender_section(): void
    {
        $this->actingAs(new \App\Models\User);

        $filters = ['order_name_id' => 1, 'sender_department' => 2, 'receiver_department' => 3];
        $normFilters = $filters + ['with_purchased' => 0, 'with_material_purchased' => 0];
        $links = [
            route('plan-tasks.all', $filters + ['section_id' => 11]),
            route('plan-task.specification.norm', $normFilters + ['type_report_in' => 'Pdf', 'section_id' => 11]),
            route('plan-task.detail.specification.norm', $normFilters + ['type_report_in' => 'Pdf', 'section_id' => 11]),
            route('plan-task.specification.norm', $normFilters + ['type_report_in' => 'Excel', 'section_id' => 11]),
        ];

        $page = Livewire::test(PlanModalHarness::class, ['selectedOrder' => 1, 'sender_department_id' => 2, 'receiver_department_id' => 3])
            ->set('senderSectionId', '11')
            ->assertSee('План у PDF')
            ->assertSee('Специфіковані норми у PDF')
            ->assertSee('Подетально-специфіковані норми у PDF')
            ->assertSee('Специфіковані норми в Excel')
            ->assertSee('Кількість комплектів')
            ->assertSeeHtml('name="kit_quantity"')
            ->assertSeeHtml('name="section_id" value="11"');
        foreach ($links as $link) {
            $page->assertSeeHtml('formaction="' . strtok($link, '?') . '"');
            $this->getJson(str_replace('section_id=11', 'section_id=12', $link))
                ->assertUnprocessable()->assertJsonValidationErrors('section_id');
        }

        $this->mock(ReportPlanTaskService::class)->shouldReceive('plan_task')->once()->with('1', '2', '3', 11, 5);
        $this->getJson($links[1] . '&kit_quantity=0')->assertUnprocessable()->assertJsonValidationErrors('kit_quantity');
        $this->mock(PlanTaskSpecificationNormService::class)->shouldReceive('specificationNorm')->once()->with('1', '2', '3', 'Pdf', '0', '0', 11, 9);
        $this->mock(PlanTaskDetailSpecificationNormService::class)->shouldReceive('detailSpecificationNorm')->once()->with('1', '2', '3', 'Pdf', '0', '0', 11, 5);
        $this->get($links[0] . '&kit_quantity=5')->assertOk();
        $this->get($links[1] . '&kit_quantity=9')->assertOk();
        $this->get($links[2] . '&kit_quantity=5')->assertOk();
    }

    public function test_report_records_are_filtered_before_material_totals_are_calculated(): void
    {
        $task = (array) DB::table('plan_tasks')->where('id', 1)->first();
        DB::table('plan_tasks')->insert([
            array_replace($task, ['id' => 2, 'section_id' => null]),
            array_replace($task, ['id' => 3, 'receiver_department_id' => 2]),
        ]);

        $repository = new PlanTaskRepository();
        $this->assertSame([1, 2], $repository->getByOrderDepartments(1, 2, 3)->modelKeys());
        $this->assertSame([1], $repository->getByOrderDepartments(1, 2, 3, 11)->modelKeys());
        $this->assertSame([1, 3], $repository->getByOrderDepartments(1, 2, 0, 11)->modelKeys());
    }
}
