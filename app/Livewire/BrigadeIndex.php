<?php

namespace App\Livewire;

use App\Models\Brigade;
use App\Models\Section;
use Livewire\Component;
use Livewire\WithPagination;

class BrigadeIndex extends Component
{
    use WithPagination;

    public ?Brigade $editingBrigade = null;

    public int $editFormVersion = 0;

    public function mount(): void
    {
        if ((old('_brigade_create') || old('_brigade_edit')) && session()->has('errors')) {
            $this->setErrorBag(session('errors')->getBag('default'));
        }

        if (old('_brigade_edit')) {
            $this->editingBrigade = Brigade::find(old('_brigade_edit'));
        }
    }

    public function editBrigade(int $id): void
    {
        $this->editingBrigade = Brigade::findOrFail($id);
        $this->editFormVersion++;
        $this->resetValidation();
        $this->dispatch('brigade-edit-open');
    }

    public function render()
    {
        return view('livewire.brigade-index', [
            'items' => Brigade::with('section.department')->orderBy('section_id')->orderBy('number')->paginate(25),
            'sections' => Section::with('department')->orderBy('department_id')->orderBy('number')->get(),
        ]);
    }
}
