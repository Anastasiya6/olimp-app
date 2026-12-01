<?php

namespace App\Livewire;

use App\Models\Designation;
use Livewire\Component;
use Livewire\WithPagination;

class DesignationSearch extends Component
{
    use WithPagination;

    public $searchTerm;

    public $searchTermChto;

    public ?Designation $editingDesignation = null;

    public int $editFormVersion = 0;

    public function mount()
    {
        if ((old('_designation_create') || old('_designation_edit')) && session()->has('errors')) {
            $this->setErrorBag(session('errors')->getBag('default'));
        }
        if (old('_designation_edit')) {
            $this->editingDesignation = Designation::where('type', 0)->find(old('_designation_edit'));
        }
    }

    public function editDesignation($id)
    {
        $this->editingDesignation = Designation::where('type', 0)->findOrFail($id);
        $this->editFormVersion++;
        $this->resetValidation();
        $this->dispatch('designation-edit-open');
    }

    public function updatedSearchTerm()
    {
        $this->resetPage();
    }

    public function updatedSearchTermChto()
    {
        $this->resetPage();
    }

    public function updateSearch()
    {
        $this->resetPage();
    }

    protected function designations()
    {
        $searchTerm = '%' . trim($this->searchTerm) . '%';

        $searchTermChto = '%' . trim($this->searchTermChto) . '%';

        $query = Designation::where('type', 0)->with('creator:id,name', 'updater:id,name');

        if ($searchTerm === '%%' && $searchTermChto === '%%') {
            return $query->orderByDesc('updated_at')->paginate(25);
        }

        return $query
            ->when($searchTerm !== '%%', fn ($query) => $query->where('name', 'like', $searchTerm))
            ->when($searchTermChto !== '%%', fn ($query) => $query->where('designation', 'like', $searchTermChto))
            ->orderByRaw('CAST(designation AS SIGNED)')
            ->paginate(50);
    }

    public function render()
    {
        return view('livewire.designation-search',[
            'items' => $this->designations(),
            'route'=> 'designations'
        ]);
    }
}
