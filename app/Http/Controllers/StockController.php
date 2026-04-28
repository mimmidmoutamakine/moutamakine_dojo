<?php

namespace App\Http\Controllers;

use App\Models\StockItem;
use App\Models\Formation;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $query = StockItem::with('formation');

        if ($request->category) $query->where('category', $request->category);
        if ($request->language)  $query->where('book_language', $request->language);
        if ($request->search)    $query->where('name', 'like', '%'.$request->search.'%');
        if ($request->low_stock) $query->whereRaw('quantity <= low_stock_threshold');
        if (!$request->show_inactive) $query->where('is_active', true);

        $items  = $query->orderBy('category')->orderBy('name')->paginate(30)->withQueryString();
        $formations = Formation::active()->get();

        $stats = [
            'total'      => StockItem::active()->count(),
            'low_stock'  => StockItem::active()->whereRaw('quantity <= low_stock_threshold AND quantity > 0')->count(),
            'out_stock'  => StockItem::active()->where('quantity', 0)->count(),
            'books'      => StockItem::active()->where('category','book')->count(),
        ];

        return view('stock.index', compact('items', 'formations', 'stats'));
    }

    public function create()
    {
        $formations = Formation::active()->get();
        return view('stock.create', compact('formations'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'               => 'required|string|max:150',
            'category'           => 'required|in:book,supplies,printed,service,misc',
            'type'               => 'nullable|string|max:50',
            'code'               => 'nullable|string|max:50|unique:stock_items,code',
            'unit_price'         => 'required|numeric|min:0',
            'quantity'           => 'required|integer|min:0',
            'low_stock_threshold'=> 'integer|min:0',
            'supplier'           => 'nullable|string',
            'book_language'      => 'nullable|string|max:10',
            'book_level'         => 'nullable|string|max:20',
            'book_author'        => 'nullable|string',
            'book_publisher'     => 'nullable|string',
            'formation_id'       => 'nullable|exists:formations,id',
            'notes'              => 'nullable|string',
        ]);

        StockItem::create($data);
        return redirect()->route('stock.index')->with('success', 'Article ajouté au stock.');
    }

    public function show(StockItem $stock)
    {
        $stock->load('movements.recordedBy', 'formation');
        return view('stock.show', compact('stock'));
    }

    public function edit(StockItem $stock)
    {
        $formations = Formation::active()->get();
        return view('stock.edit', compact('stock', 'formations'));
    }

    public function update(Request $request, StockItem $stock)
    {
        $data = $request->validate([
            'name'               => 'required|string|max:150',
            'unit_price'         => 'required|numeric|min:0',
            'low_stock_threshold'=> 'integer|min:0',
            'supplier'           => 'nullable|string',
            'book_language'      => 'nullable|string|max:10',
            'book_level'         => 'nullable|string|max:20',
            'notes'              => 'nullable|string',
        ]);

        $stock->update($data);
        return back()->with('success', 'Article mis à jour.');
    }

    public function destroy(StockItem $stock)
    {
        $stock->delete();
        return redirect()->route('stock.index')->with('success', 'Article supprimé.');
    }

    public function restock(Request $request, StockItem $stock)
    {
        $request->validate(['quantity' => 'required|integer|min:1', 'notes' => 'nullable|string']);
        $stock->restock($request->quantity, $request->notes);
        return back()->with('success', "Stock réapprovisionné: +{$request->quantity} unités.");
    }

    public function toggle(StockItem $stock)
    {
        $stock->update(['is_active' => !$stock->is_active]);
        return back()->with('success', $stock->is_active ? 'Article activé.' : 'Article désactivé.');
    }

    public function ajaxSearch(Request $request)
    {
        $items = StockItem::active()
            ->where('name', 'like', '%'.$request->q.'%')
            ->where('quantity', '>', 0)
            ->limit(15)
            ->get(['id','name','category','unit_price','quantity']);

        return response()->json($items);
    }
}
