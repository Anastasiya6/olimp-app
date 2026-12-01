<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DesignationCreateRequest;
use App\Models\Designation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DesignationController extends Controller
{
    public $route = 'designations';

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('administrator::include.designations.index', [
                'route' => 'designations',
                'livewire_search' => 'designation-search',
                'title' => 'Вироби']);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('administrator::include.designations.create',[
            'route' => $this->route ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(DesignationCreateRequest $request)
    {
        $designation = new Designation();
        $designation->designation = $request->designation;
        $designation->name = $request->name;
        $designation->route = $request->route;
        $designation->code_1c = $request->code_1c;
        $this->attachDrawing($request, $designation);
        $designation->save();

        return redirect()->route($this->route.'.index')->with('status', 'Дані успішно збережено');

    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Designation $designation)
    {
        return view('administrator::include.designations.edit',[
            'item' => $designation,
        ]);

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Designation $designation)
    {
        $validatedData = $request->validate([
            'designation' => 'required|unique:designations,designation,' . $designation->id,
            'drawing' => 'nullable|file|max:51200',
        ], [
            'designation.unique' => 'Такий креслярський номер вже є у виробах.',
        ]);
        $designation->designation = $request->designation;
        $designation->name = $request->name;
        $designation->route = $request->route;
        $designation->code_1c = $request->code_1c;
        $oldDrawingPath = $this->attachDrawing($request, $designation);
        $designation->save();
        if ($oldDrawingPath && $designation->wasChanged('drawing_path')) {
            Storage::disk('local')->delete($oldDrawingPath);
        }
        return redirect()->route($this->route.'.index')->with('status', 'Дані успішно збережено');

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function editNames(string $designations_array)
    {
        $designations = Designation::whereIn('id', explode(',',$designations_array))->get();
        //dd($designations);
        return view('administrator::include.designations.editNames', compact('designations_array','designations'));
    }

    public function updateNames(Request $request)
    {
        //dd($request->designations);

        foreach ($request->designations as $id => $designation){
          //  dd($designation);
            DB::table('designations')
                ->where('id', $id)
                ->update([
                    'designation' => $designation['designation'],
                    'name' => $designation['name'],
                    'route' => $designation['route'],
                    'updated_by' => $request->user()->id,
                ]);
        }
        return redirect()->route('specifications.index')->with('status', 'Дані успішно збережено');


    }

    private function attachDrawing(Request $request, Designation $designation): ?string
    {
        if (!$request->hasFile('drawing')) {
            return null;
        }

        $oldPath = $designation->drawing_path;
        $drawing = $request->file('drawing');
        $path = $drawing->store('designation-drawings', 'local');
        abort_if(!$path, 500, 'Не вдалося зберегти файл креслення.');

        $designation->drawing_path = $path;
        $designation->drawing_original_name = basename(str_replace('\\', '/', $drawing->getClientOriginalName()));

        return $oldPath;
    }

    public function drawing(Designation $designation)
    {
        abort_unless(
            $designation->drawing_path && Storage::disk('local')->exists($designation->drawing_path),
            404
        );

        $path = Storage::disk('local')->path($designation->drawing_path);
        $name = $designation->drawing_original_name ?: basename($path);
        $mimeType = Storage::disk('local')->mimeType($designation->drawing_path) ?: 'application/octet-stream';
        $previewable = in_array($mimeType, [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'text/plain',
        ], true);

        return response()->download($path, $name, ['Content-Type' => $mimeType], $previewable ? 'inline' : 'attachment');
    }

    public function search(Request $request)
    {
        // сюди вставляємо
        $q = trim($request->get('q')); // видаляємо пробіли

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        try {
            $results = Designation::query()
                ->where('designation', 'like', "%{$q}%")
                ->orWhere('name', 'like', "%{$q}%")
                ->limit(10)
                ->get(['id', 'designation', 'name']);

            return response()->json(
                $results->map(fn($d) => [
                    'value' => $d->id,
                    'text' => "{$d->designation} — {$d->name}",
                ])
            );
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
