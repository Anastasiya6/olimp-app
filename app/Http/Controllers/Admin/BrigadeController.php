<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brigade;
use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BrigadeController extends Controller
{
    public function index()
    {
        return view('admin.include.brigades.index', [
            'items' => Brigade::with('section.department')
                ->orderBy('section_id')
                ->orderBy('number')
                ->paginate(25),
        ]);
    }

    public function create()
    {
        return view('admin.include.brigades.form', [
            'brigade' => new Brigade(),
            'sections' => Section::with('department')->orderBy('department_id')->orderBy('number')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Brigade::create($this->validatedData($request));

        return redirect()->route('brigades.index')->with('status', 'Бригаду збережено.');
    }

    public function edit(Brigade $brigade)
    {
        return view('admin.include.brigades.form', [
            'brigade' => $brigade,
            'sections' => Section::with('department')->orderBy('department_id')->orderBy('number')->get(),
        ]);
    }

    public function update(Request $request, Brigade $brigade)
    {
        $brigade->update($this->validatedData($request, $brigade));

        return redirect()->route('brigades.index')->with('status', 'Бригаду оновлено.');
    }

    public function destroy(Brigade $brigade)
    {
        $brigade->delete();

        return redirect()->route('brigades.index')->with('status', 'Бригаду видалено.');
    }

    private function validatedData(Request $request, ?Brigade $brigade = null): array
    {
        return $request->validate([
            'section_id' => ['required', 'integer', 'exists:sections,id'],
            'number' => [
                'required',
                'string',
                'max:20',
                Rule::unique('brigades', 'number')
                    ->where('section_id', $request->input('section_id'))
                    ->ignore($brigade?->id),
            ],
        ], [], ['section_id' => 'ділянка', 'number' => 'номер бригади']);
    }
}
