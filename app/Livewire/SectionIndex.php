<?php

namespace App\Livewire;

use App\Models\Department;
use App\Models\Section;
use App\Models\User;
use Livewire\Component;

class SectionIndex extends Component
{
    public ?Section $editingSection = null;

    public ?int $deletingSectionId = null;

    public string $deletingSectionName = '';

    public int $editFormVersion = 0;

    public function mount()
    {
        if ((old('_section_create') || old('_section_edit')) && session()->has('errors')) {
            $this->setErrorBag(session('errors')->getBag('default'));
        }
        if (old('_section_edit')) {
            $this->editingSection = Section::find(old('_section_edit'));
        }
    }

    public function editSection($id)
    {
        $this->editingSection = Section::findOrFail($id);
        $this->editFormVersion++;
        $this->resetValidation();
        $this->dispatch('section-edit-open');
    }

    public function requestDeleteSection(int $id): void
    {
        $section = Section::findOrFail($id);
        $this->deletingSectionId = $section->id;
        $this->deletingSectionName = $section->number;
        $this->dispatch('open-modal', 'delete-section');
    }

    public function render()
    {
        return view('livewire.section-index', [
            'items' => Section::with('department', 'chief')->get(),
            'departments' => Department::orderBy('number')->get(['id', 'number']),
            'users' => User::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
