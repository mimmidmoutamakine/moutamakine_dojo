<?php

namespace App\Http\Controllers;

use App\Models\HrProfile;
use App\Models\HrDocument;
use Illuminate\Http\Request;

class HrController extends Controller
{
    public function index()
    {
        $profiles = HrProfile::with('documents')->orderBy('full_name')->get();
        $expiringDocs = HrDocument::whereNotNull('expires_at')
            ->where('expires_at', '<=', now()->addDays(30))
            ->with('profile')
            ->get();

        return view('hr.index', compact('profiles', 'expiringDocs'));
    }

    public function create() { return view('hr.create'); }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name'     => 'required|string|max:100',
            'phone'         => 'nullable|string|max:30',
            'email'         => 'nullable|email',
            'cin'           => 'nullable|string|max:20',
            'cnss'          => 'nullable|string|max:30',
            'rib'           => 'nullable|string|max:50',
            'address'       => 'nullable|string',
            'birth_date'    => 'nullable|date',
            'role_title'    => 'nullable|string|max:50',
            'contract_type' => 'nullable|string|max:30',
            'hire_date'     => 'nullable|date',
            'contract_end'  => 'nullable|date',
            'base_salary'   => 'nullable|numeric|min:0',
            'notes'         => 'nullable|string',
        ]);

        $profile = HrProfile::create($data);
        return redirect()->route('hr.show', $profile)->with('success', 'Profil RH créé.');
    }

    public function show(HrProfile $hr)
    {
        $hr->load('documents', 'user');
        return view('hr.show', compact('hr'));
    }

    public function edit(HrProfile $hr) { return view('hr.edit', compact('hr')); }

    public function update(Request $request, HrProfile $hr)
    {
        $hr->update($request->validate([
            'full_name'     => 'required|string|max:100',
            'phone'         => 'nullable|string|max:30',
            'email'         => 'nullable|email',
            'cin'           => 'nullable|string|max:20',
            'role_title'    => 'nullable|string|max:50',
            'contract_type' => 'nullable|string|max:30',
            'hire_date'     => 'nullable|date',
            'contract_end'  => 'nullable|date',
            'base_salary'   => 'nullable|numeric|min:0',
            'status'        => 'in:active,inactive,on_leave,terminated',
            'notes'         => 'nullable|string',
        ]));

        return back()->with('success', 'Profil mis à jour.');
    }

    public function destroy(HrProfile $hr)
    {
        $hr->delete();
        return redirect()->route('hr.index')->with('success', 'Profil supprimé.');
    }

    public function storeDocument(Request $request, HrProfile $profile)
    {
        $request->validate([
            'type'       => 'required|string|max:30',
            'label'      => 'required|string|max:100',
            'file'       => 'nullable|file|max:5120',
            'issued_at'  => 'nullable|date',
            'expires_at' => 'nullable|date',
            'notes'      => 'nullable|string',
        ]);

        $path = null;
        if ($request->hasFile('file')) {
            $path = $request->file('file')->store("hr/{$profile->id}", 'public');
        }

        $profile->documents()->create([
            'type'       => $request->type,
            'label'      => $request->label,
            'file_path'  => $path,
            'issued_at'  => $request->issued_at,
            'expires_at' => $request->expires_at,
            'notes'      => $request->notes,
        ]);

        return back()->with('success', 'Document ajouté.');
    }

    public function deleteDocument(HrDocument $document)
    {
        $document->delete();
        return back()->with('success', 'Document supprimé.');
    }
}
