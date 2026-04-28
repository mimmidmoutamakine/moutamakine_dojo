<?php

namespace App\Http\Controllers;

use App\Models\Formation;
use Illuminate\Http\Request;

class FormationController extends Controller
{
    public function index()
    {
        $formations = Formation::withCount(['groups'])->orderBy('language')->orderBy('level')->get();
        return view('formations.index', compact('formations'));
    }

    public function create() { return view('formations.create'); }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:100',
            'language'        => 'required|string|max:10',
            'level'           => 'nullable|string|max:20',
            'code'            => 'nullable|string|max:30',
            'description'     => 'nullable|string',
            'duration_weeks'  => 'nullable|integer|min:1',
            'reference_price' => 'nullable|numeric|min:0',
        ]);

        Formation::create($data);
        return redirect()->route('formations.index')->with('success', 'Formation créée.');
    }

    public function show(Formation $formation)
    {
        $formation->load('groups.teacher', 'stockItems');
        return view('formations.show', compact('formation'));
    }

    public function edit(Formation $formation) { return view('formations.edit', compact('formation')); }

    public function update(Request $request, Formation $formation)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:100',
            'language'        => 'required|string|max:10',
            'level'           => 'nullable|string|max:20',
            'description'     => 'nullable|string',
            'duration_weeks'  => 'nullable|integer|min:1',
            'reference_price' => 'nullable|numeric|min:0',
            'is_active'       => 'boolean',
        ]);

        $formation->update($data);
        return back()->with('success', 'Formation mise à jour.');
    }

    public function destroy(Formation $formation)
    {
        $formation->delete();
        return redirect()->route('formations.index')->with('success', 'Formation supprimée.');
    }
}
