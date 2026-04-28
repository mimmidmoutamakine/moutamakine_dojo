<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\LeadCampaignEntry;
use App\Models\LeadStatusHistory;
use App\Models\Student;
use App\Models\Group;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    public function index(Request $request)
    {
        $query = Lead::with(['groupInterest', 'student']);

        if ($request->filled('language')) {
            $query->where('language_interest', $request->language);
        }
        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } elseif (!$request->filled('show_all')) {
            $query->whereNotIn('status', ['enrolled', 'dropped']);
        }
        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('full_name', 'like', '%'.$request->search.'%')
                  ->orWhere('phone', 'like', '%'.$request->search.'%');
            });
        }

        $leads = $query->latest()->paginate(40)->withQueryString();

        $stats = [
            'total'     => Lead::count(),
            'new'       => Lead::where('status', 'new')->count(),
            'contacted' => Lead::where('status', 'contacted')->count(),
            'intro'     => Lead::where('status', 'intro')->count(),
            'confirmed' => Lead::where('status', 'confirmed')->count(),
            'enrolled'  => Lead::where('is_converted', true)->count(),
        ];

        $groups = Group::orderBy('code')->get();

        return view('leads.index', compact('leads', 'stats', 'groups'));
    }

    public function create()
    {
        $groups = Group::orderBy('code')->get();
        return view('leads.create', compact('groups'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name'         => 'required|string|max:100',
            'phone'             => 'required|string|max:30',
            'whatsapp'          => 'nullable|string|max:30',
            'email'             => 'nullable|email',
            'age_range'         => 'nullable|string|max:20',
            'language_interest' => 'nullable|string|max:10',
            'desired_level'     => 'nullable|string|max:20',
            'source'            => 'nullable|string|max:30',
            'group_interest_id' => 'nullable|exists:groups,id',
            'notes'             => 'nullable|string',
        ]);

        $lead = Lead::create($data + ['status' => 'new']);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'lead' => $lead]);
        }

        return redirect()->route('leads.index')->with('success', 'Lead ajouté.');
    }

    public function show(Lead $lead)
    {
        $lead->load([
            'campaignEntries.campaign.group',
            'statusHistories.campaign.group',
            'student.group',
        ]);

        return view('leads.show', compact('lead'));
    }

    public function edit(Lead $lead)
    {
        return view('leads.edit', compact('lead'));
    }

    public function update(Request $request, Lead $lead)
    {
        $data = $request->validate([
            'full_name'         => 'required|string|max:100',
            'phone'             => 'required|string|max:30',
            'whatsapp'          => 'nullable|string|max:30',
            'email'             => 'nullable|email',
            'age_range'         => 'nullable|string|max:20',
            'language_interest' => 'nullable|string|max:10',
            'desired_level'     => 'nullable|string|max:20',
            'source'            => 'nullable|string|max:30',
            'group_interest_id' => 'nullable|exists:groups,id',
            'notes'             => 'nullable|string',
        ]);

        $lead->update($data);
        return back()->with('success', 'Lead mis à jour.');
    }

    public function destroy(Lead $lead)
    {
        $lead->delete();
        return redirect()->route('leads.index')->with('success', 'Lead supprimé.');
    }

    /** Direct lead status update */
    public function updateStatus(Request $request, Lead $lead)
    {
        $request->validate([
            'status' => 'required|in:new,contacted,intro,confirmed,enrolled,dropped',
            'note'   => 'nullable|string',
        ]);

        $old = $lead->status;
        $lead->update(['status' => $request->status]);

        LeadStatusHistory::create([
            'lead_id'         => $lead->id,
            'lead_campaign_id'=> null,
            'from_status'     => $old,
            'to_status'       => $request->status,
            'changed_by'      => auth()->id(),
            'changed_by_name' => auth()->user()?->name,
            'note'            => $request->note,
        ]);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'status' => $request->status]);
        }

        return back()->with('success', 'Statut mis à jour.');
    }

    /** Convert lead to student */
    public function convert(Request $request, Lead $lead)
    {
        $request->validate([
            'group_id'   => 'required|exists:groups,id',
            'enrolled_at'=> 'nullable|date',
        ]);

        $student = Student::create([
            'full_name'   => $lead->full_name,
            'phone'       => $lead->phone,
            'whatsapp'    => $lead->whatsapp,
            'email'       => $lead->email,
            'age_range'   => $lead->age_range,
            'status'      => 'active',
            'group_id'    => $request->group_id,
            'lead_id'     => $lead->id,
            'enrolled_at' => $request->enrolled_at ?? today(),
        ]);

        $lead->update(['is_converted' => true, 'status' => 'enrolled', 'student_id' => $student->id]);

        $lead->campaignEntries()
             ->whereHas('campaign', fn($q) => $q->where('group_id', $request->group_id))
             ->update(['status' => 'paid']);

        \App\Models\Payment::generateForNewStudent($student->load('group'));

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'redirect' => route('students.show', $student)]);
        }

        return redirect()->route('students.show', $student)
                         ->with('success', 'Lead converti en étudiant.');
    }

    /** AJAX quick status update (kept for campaign module compatibility) */
    public function ajaxStatus(Request $request)
    {
        $request->validate([
            'entry_id' => 'required|exists:lead_campaign_entries,id',
            'status'   => 'required',
        ]);

        $entry = LeadCampaignEntry::findOrFail($request->entry_id);
        $entry->updateStatus($request->status);

        return response()->json(['ok' => true, 'status' => $request->status]);
    }
}
