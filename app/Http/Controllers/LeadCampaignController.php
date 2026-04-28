<?php

namespace App\Http\Controllers;

use App\Models\LeadCampaign;
use App\Models\LeadCampaignEntry;
use App\Models\Lead;
use App\Models\Group;
use Illuminate\Http\Request;

class LeadCampaignController extends Controller
{
    public function index()
    {
        $campaigns = LeadCampaign::with('group')
            ->withCount('entries')
            ->latest()
            ->paginate(20);

        return view('campaigns.index', compact('campaigns'));
    }

    public function create()
    {
        // Groups that don't yet have a campaign
        $groups = Group::doesntHave('campaign')->orderBy('code')->get();
        return view('campaigns.create', compact('groups'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'group_id'   => 'required|exists:groups,id',
            'name'       => 'required|string|max:100',
            'started_at' => 'nullable|date',
            'notes'      => 'nullable|string',
        ]);

        $campaign = LeadCampaign::create($data + ['status' => 'open']);

        return redirect()->route('campaigns.show', $campaign)
                         ->with('success', 'Campagne créée.');
    }

    public function show(LeadCampaign $campaign)
    {
        $campaign->load('group.teacher');

        // Lead entries with their lead data
        $entries = LeadCampaignEntry::where('lead_campaign_id', $campaign->id)
            ->with(['lead.statusHistories', 'lead.campaignEntries.campaign.group'])
            ->get();

        // Group by status
        $byStatus = $entries->groupBy('status');

        $statusCounts = Lead::allStatuses();

        return view('campaigns.show', compact('campaign', 'entries', 'byStatus', 'statusCounts'));
    }

    public function destroy(LeadCampaign $campaign)
    {
        $campaign->delete();
        return redirect()->route('campaigns.index')->with('success', 'Campagne supprimée.');
    }

    /** Launch campaign: set active, auto-add warm leads from previous campaigns */
    public function launch(LeadCampaign $campaign)
    {
        $campaign->update(['status' => LeadCampaign::STATUS_ACTIVE, 'started_at' => today()]);
        $added = $campaign->autoAddWarmLeads();

        return back()->with('success', "Campagne activée. {$added} leads chauds ajoutés automatiquement.");
    }

    public function addLead(Request $request, LeadCampaign $campaign)
    {
        $request->validate([
            'lead_id' => 'required|exists:leads,id',
        ]);

        LeadCampaignEntry::firstOrCreate([
            'lead_id'          => $request->lead_id,
            'lead_campaign_id' => $campaign->id,
        ], ['status' => 'contact']);

        return back()->with('success', 'Lead ajouté à la campagne.');
    }

    public function updateEntryStatus(Request $request, LeadCampaignEntry $entry)
    {
        $request->validate([
            'status' => 'required|in:paid,confirmed,introsession,neugierig,contact,annule,phoneissues,misc',
            'note'   => 'nullable|string',
        ]);

        $entry->updateStatus($request->status, $request->note);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Statut mis à jour.');
    }
}
