<?php

namespace App\Http\Controllers;

use App\Models\Todo;
use Illuminate\Http\Request;

class TodoController extends Controller
{
    public function index()
    {
        $todos = Todo::forUser(auth()->id())
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->get()
            ->groupBy('status');

        return view('todos.index', [
            'todoItems'  => $todos['todo']  ?? collect(),
            'doingItems' => $todos['doing'] ?? collect(),
            'doneItems'  => $todos['done']  ?? collect(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'    => 'required|string|max:255',
            'quadrant' => 'nullable|in:q1,q2,q3,q4',
            'status'   => 'nullable|in:todo,doing,done',
            'due_date' => 'nullable|date',
            'notes'    => 'nullable|string|max:1000',
        ]);

        $status     = $request->status ?? 'todo';
        $sort_order = (Todo::forUser(auth()->id())->where('status', $status)->max('sort_order') ?? -1) + 1;

        Todo::create([
            'user_id'    => auth()->id(),
            'title'      => $request->title,
            'quadrant'   => $request->quadrant ?? 'q2',
            'due_date'   => $request->due_date ?: null,
            'notes'      => $request->notes,
            'status'     => $status,
            'sort_order' => $sort_order,
        ]);

        return redirect()->route('todos.index')->with('success', 'Tâche ajoutée.');
    }

    public function update(Request $request, Todo $todo)
    {
        abort_unless($todo->user_id === auth()->id(), 403);

        $request->validate([
            'status'   => 'sometimes|in:todo,doing,done',
            'quadrant' => 'sometimes|in:q1,q2,q3,q4',
            'title'    => 'sometimes|required|string|max:255',
            'due_date' => 'sometimes|nullable|date',
            'notes'    => 'sometimes|nullable|string|max:1000',
        ]);

        $todo->update($request->only(['status', 'quadrant', 'title', 'due_date', 'notes']));

        return redirect()->route('todos.index');
    }

    public function destroy(Todo $todo)
    {
        abort_unless($todo->user_id === auth()->id(), 403);
        $todo->delete();

        return redirect()->route('todos.index');
    }

    public function reorder(Request $request)
    {
        $request->validate(['ids' => 'required|array', 'ids.*' => 'integer']);

        $todos = Todo::whereIn('id', $request->ids)
            ->where('user_id', auth()->id())
            ->get()
            ->keyBy('id');

        foreach ($request->ids as $order => $id) {
            $todos[$id]?->update(['sort_order' => $order]);
        }

        return response()->json(['ok' => true]);
    }

    public function clearDone()
    {
        Todo::forUser(auth()->id())->where('status', 'done')->delete();
        return redirect()->route('todos.index')->with('success', 'Tâches terminées supprimées.');
    }
}
