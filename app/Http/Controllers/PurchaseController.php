<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\RequestedItem;
use App\Models\StockItem;
use App\Models\Student;
use Illuminate\Http\Request;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $query = Student::with(['group'])
            ->withCount(['purchases as unpaid_purchases_count' => fn($q) => $q->whereIn('status',['unpaid','partial'])])
            ->withSum(['purchases as unpaid_amount' => fn($q) => $q->whereIn('status',['unpaid','partial'])], \DB::raw('total_amount - amount_paid'))
            ->withCount('requestedItems as pending_requests');

        if ($request->search) {
            $query->where('full_name', 'like', '%'.$request->search.'%');
        }
        if ($request->group_id) {
            $query->where('group_id', $request->group_id);
        }

        $students = $query->orderBy('full_name')->paginate(30)->withQueryString();
        $stockItems = StockItem::active()->orderBy('category')->orderBy('name')->get();

        $stats = [
            'total_unpaid'    => Purchase::whereIn('status',['unpaid','partial'])->sum(\DB::raw('total_amount - amount_paid')),
            'purchases_today' => Purchase::whereDate('purchased_at', today())->sum('total_amount'),
            'pending_requests'=> RequestedItem::where('status','pending')->count(),
        ];

        return view('purchases.index', compact('students', 'stockItems', 'stats'));
    }

    public function create(Request $request)
    {
        $student    = $request->student_id ? Student::findOrFail($request->student_id) : null;
        $students   = Student::active()->orderBy('full_name')->get();
        $stockItems = StockItem::active()->orderBy('category')->orderBy('name')->get();
        return view('purchases.create', compact('student', 'students', 'stockItems'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'student_id'         => 'required|exists:students,id',
            'amount_paid'        => 'numeric|min:0',
            'method'             => 'in:cash,bank,mobile,cheque',
            'purchased_at'       => 'required|date',
            'items'              => 'required|array|min:1',
            'items.*.stock_item_id' => 'nullable|exists:stock_items,id',
            'items.*.item_name'  => 'required|string',
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.is_requested' => 'boolean',
        ]);

        $total = collect($request->items)
            ->sum(fn($i) => $i['quantity'] * $i['unit_price']);

        $amountPaid = (float) $request->amount_paid;
        $status = $amountPaid >= $total ? 'paid' : ($amountPaid > 0 ? 'partial' : 'unpaid');

        $purchase = Purchase::create([
            'student_id'   => $request->student_id,
            'total_amount' => $total,
            'amount_paid'  => $amountPaid,
            'status'       => $status,
            'method'       => $request->method ?? 'cash',
            'purchased_at' => $request->purchased_at,
            'recorded_by'  => auth()->id(),
            'notes'        => $request->notes,
        ]);

        foreach ($request->items as $item) {
            $lineTotal = $item['quantity'] * $item['unit_price'];
            PurchaseItem::create([
                'purchase_id'  => $purchase->id,
                'stock_item_id'=> $item['stock_item_id'] ?? null,
                'item_name'    => $item['item_name'],
                'quantity'     => $item['quantity'],
                'unit_price'   => $item['unit_price'],
                'total_price'  => $lineTotal,
                'status'       => 'unpaid',
                'is_requested' => $item['is_requested'] ?? false,
            ]);

            // Deduct stock if available
            if (!empty($item['stock_item_id'])) {
                $stockItem = StockItem::find($item['stock_item_id']);
                if ($stockItem && !($item['is_requested'] ?? false)) {
                    $stockItem->sell($item['quantity'], $item['unit_price'], $purchase->id);
                }
            }

            // Create requested item if out of stock
            if ($item['is_requested'] ?? false) {
                RequestedItem::create([
                    'student_id'    => $request->student_id,
                    'item_name'     => $item['item_name'],
                    'quantity'      => $item['quantity'],
                    'stock_item_id' => $item['stock_item_id'] ?? null,
                    'status'        => 'pending',
                    'requested_at'  => today(),
                ]);
            }
        }

        return redirect()->route('purchases.show', $purchase)->with('success', 'Achat enregistré.');
    }

    public function show(Purchase $purchase)
    {
        $purchase->load(['student.group', 'items.stockItem', 'recordedBy']);
        return view('purchases.show', compact('purchase'));
    }

    public function edit(Purchase $purchase) { return view('purchases.edit', compact('purchase')); }

    public function update(Request $request, Purchase $purchase)
    {
        $purchase->update($request->only(['notes','method']));
        return back()->with('success', 'Achat mis à jour.');
    }

    public function destroy(Purchase $purchase)
    {
        $purchase->delete();
        return redirect()->route('purchases.index')->with('success', 'Achat supprimé.');
    }

    public function recordPayment(Request $request, Purchase $purchase)
    {
        $request->validate(['amount' => 'required|numeric|min:0.01', 'method' => 'in:cash,bank,mobile,cheque']);

        $newPaid = min($purchase->total_amount, $purchase->amount_paid + $request->amount);
        $status  = $newPaid >= $purchase->total_amount ? 'paid' : 'partial';
        $purchase->update(['amount_paid' => $newPaid, 'status' => $status]);

        return back()->with('success', 'Paiement enregistré.');
    }

    public function requestItem(Request $request, Student $student)
    {
        $request->validate([
            'item_name' => 'required|string',
            'quantity'  => 'integer|min:1',
            'notes'     => 'nullable|string',
        ]);

        RequestedItem::create([
            'student_id'  => $student->id,
            'item_name'   => $request->item_name,
            'quantity'    => $request->quantity ?? 1,
            'status'      => 'pending',
            'requested_at'=> today(),
            'notes'       => $request->notes,
        ]);

        return back()->with('success', 'Article demandé enregistré.');
    }

    public function fulfillItem(RequestedItem $item)
    {
        $item->update(['status' => 'fulfilled', 'fulfilled_at' => today()]);
        return back()->with('success', 'Article marqué comme remis.');
    }
}
