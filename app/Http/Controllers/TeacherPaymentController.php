<?php

namespace App\Http\Controllers;

use App\Models\Teacher;
use App\Models\TeacherPayment;
use Illuminate\Http\Request;

class TeacherPaymentController extends Controller
{
    public function store(Request $request, Teacher $teacher)
    {
        $data = $request->validate([
            'group_id'    => 'nullable|exists:groups,id',
            'amount'      => 'required|numeric|min:0.01',
            'method'      => 'in:cash,bank,mobile,cheque',
            'period_month'=> 'required|date',
            'notes'       => 'nullable|string',
        ]);

        TeacherPayment::create($data + [
            'teacher_id' => $teacher->id,
            'paid_at'    => today(),
            'paid_by'    => auth()->id(),
        ]);

        return back()->with('success', "Paiement de {$data['amount']} Dh enregistré pour {$teacher->full_name}.");
    }
}
