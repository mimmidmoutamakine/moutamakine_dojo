<?php

namespace App\Http\Controllers;

use App\Models\GroupBreak;
use App\Models\Group;
use Illuminate\Http\Request;

class GroupBreakController extends Controller
{
    public function create(Request $request)
    {
        $groups = Group::active()->orderBy('code')->get();
        $selectedGroup = $request->group_id ? Group::find($request->group_id) : null;
        return view('breaks.create', compact('groups', 'selectedGroup'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'group_id'           => 'nullable|exists:groups,id',
            'label'              => 'required|string|max:100',
            'starts_at'          => 'required|date',
            'ends_at'            => 'required|date|after_or_equal:starts_at',
            'scope'              => 'in:group,center',
            'sessions_missed'    => 'integer|min:0',
            'needs_compensation' => 'boolean',
            'notes'              => 'nullable|string',
        ]);

        GroupBreak::create($data);

        $redirect = $data['group_id']
            ? route('groups.show', $data['group_id'])
            : route('calendar.index');

        return redirect($redirect)->with('success', 'Pause/vacances enregistrée.');
    }

    public function edit(GroupBreak $break)
    {
        $groups = Group::orderBy('code')->get();
        return view('breaks.edit', compact('break', 'groups'));
    }

    public function update(Request $request, GroupBreak $break)
    {
        $data = $request->validate([
            'label'              => 'required|string|max:100',
            'starts_at'          => 'required|date',
            'ends_at'            => 'required|date|after_or_equal:starts_at',
            'sessions_missed'    => 'integer|min:0',
            'needs_compensation' => 'boolean',
            'notes'              => 'nullable|string',
        ]);

        $break->update($data);
        return back()->with('success', 'Pause mise à jour.');
    }

    public function destroy(GroupBreak $break)
    {
        $groupId = $break->group_id;
        $break->delete();

        return redirect(
            $groupId ? route('groups.show', $groupId) : route('calendar.index')
        )->with('success', 'Pause supprimée.');
    }
}
