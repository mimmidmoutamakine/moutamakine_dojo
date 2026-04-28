<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use Illuminate\Http\Request;

class ClassroomController extends Controller
{
    public function index()
    {
        $classrooms = Classroom::withCount(['groups', 'sessions'])->orderBy('name')->get();
        return view('classrooms.index', compact('classrooms'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:50|unique:classrooms,name',
            'capacity' => 'required|integer|min:1|max:200',
        ]);

        Classroom::create($data + ['is_active' => true]);
        return back()->with('success', 'Salle ajoutée.');
    }

    public function update(Request $request, Classroom $classroom)
    {
        $data = $request->validate([
            'name'      => 'required|string|max:50|unique:classrooms,name,'.$classroom->id,
            'capacity'  => 'required|integer|min:1|max:200',
            'is_active' => 'boolean',
        ]);

        $classroom->update($data + ['is_active' => $request->boolean('is_active', true)]);
        return back()->with('success', 'Salle mise à jour.');
    }

    public function destroy(Classroom $classroom)
    {
        // Detach from groups and sessions before deleting
        $classroom->groups()->update(['classroom_id' => null]);
        $classroom->sessions()->update(['classroom_id' => null]);
        $classroom->delete();
        return back()->with('success', 'Salle supprimée.');
    }

    public function toggle(Classroom $classroom)
    {
        $classroom->update(['is_active' => !$classroom->is_active]);
        return back()->with('success', 'Statut mis à jour.');
    }

    /** Set this classroom as the center-wide default (unsets all others). */
    public function setDefault(Classroom $classroom)
    {
        Classroom::query()->update(['is_default' => false]);
        $classroom->update(['is_default' => true]);
        return back()->with('success', "\"{$classroom->name}\" est maintenant la salle par défaut.");
    }
}
