<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function index()
    {
        $coupons = Coupon::orderBy('expires_at')->get();
        return view('coupons.index', compact('coupons'));
    }

    public function create() { return view('coupons.create'); }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code'        => 'required|string|max:30|unique:coupons,code',
            'description' => 'nullable|string',
            'type'        => 'required|in:fixed,percentage',
            'value'       => 'required|numeric|min:0',
            'max_uses'    => 'nullable|integer|min:1',
            'expires_at'  => 'nullable|date',
        ]);

        Coupon::create($data);
        return redirect()->route('coupons.index')->with('success', 'Coupon créé.');
    }

    public function edit(Coupon $coupon) { return view('coupons.edit', compact('coupon')); }

    public function update(Request $request, Coupon $coupon)
    {
        $coupon->update($request->validate([
            'description' => 'nullable|string',
            'value'       => 'required|numeric|min:0',
            'max_uses'    => 'nullable|integer|min:1',
            'expires_at'  => 'nullable|date',
            'is_active'   => 'boolean',
        ]));

        return back()->with('success', 'Coupon mis à jour.');
    }

    public function destroy(Coupon $coupon)
    {
        $coupon->delete();
        return redirect()->route('coupons.index')->with('success', 'Coupon supprimé.');
    }

    public function check(Request $request, string $code)
    {
        $coupon = Coupon::where('code', $code)->first();
        if (!$coupon || !$coupon->is_valid) {
            return response()->json(['valid' => false, 'message' => 'Coupon invalide ou expiré']);
        }
        return response()->json([
            'valid'   => true,
            'type'    => $coupon->type,
            'value'   => $coupon->value,
            'message' => "Coupon: -{$coupon->value}".($coupon->type==='percentage' ? '%' : ' Dh'),
        ]);
    }
}
