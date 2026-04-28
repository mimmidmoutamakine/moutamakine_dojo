<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Student;
use App\Models\FrozenBalanceLedger;
use App\Models\Coupon;
use App\Models\GroupPack;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function generateForMonth()
    {
        $today      = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd   = $today->copy()->endOfMonth();

        $studentsWithRecord = Payment::whereBetween('due_date', [$monthStart, $monthEnd])
            ->pluck('student_id')
            ->unique();

        $students = Student::with('group')
            ->where('status', 'active')
            ->whereHas('group', fn($q) => $q->where('monthly_price', '>', 0))
            ->whereNotIn('id', $studentsWithRecord)
            ->get();

        $dueDate = $monthStart->copy()->day(5);

        foreach ($students as $student) {
            $p = Payment::create([
                'student_id'  => $student->id,
                'group_id'    => $student->group_id,
                'period_start'=> $monthStart,
                'period_end'  => $monthEnd,
                'due_date'    => $dueDate,
                'amount_due'  => $student->group->monthly_price,
                'amount_paid' => 0,
                'status'      => Payment::STATUS_PENDING,
                'recorded_by' => auth()->id(),
            ]);
            $p->recalculateStatus();
        }

        return back()->with('success', $students->count() . ' paiement(s) générés pour ' . $today->translatedFormat('F Y') . '.');
    }

    public function index(Request $request)
    {
        Payment::syncAllActiveStudents();

        $query = Payment::forActiveStudents()->with(['student.group', 'group']);

        // Default: hide paid/waived unless a status filter or show_all is active
        if ($request->filled('status')) {
            if ($request->status === 'overdue') {
                // Catch both explicitly-marked overdue AND past-due pending/partial
                $query->where(fn($q) =>
                    $q->where('status', 'overdue')
                      ->orWhere(fn($q2) =>
                          $q2->whereIn('status', ['pending', 'partial'])
                             ->where('due_date', '<', now())
                      )
                );
            } else {
                $query->where('status', $request->status);
            }
        } elseif (!$request->show_all && !$request->has('status')) {
            $query->whereNotIn('status', ['paid', 'waived']);
        }

        if ($request->filled('group_id')) {
            $query->where('group_id', $request->group_id);
        }
        if ($request->filled('search')) {
            $query->whereHas('student', fn($q) =>
                $q->where('full_name', 'like', '%'.$request->search.'%')
            );
        }
        if ($request->filled('due_from')) {
            $query->where('due_date', '>=', $request->due_from);
        }
        if ($request->filled('due_to')) {
            $query->where('due_date', '<=', $request->due_to);
        }

        $payments = $query->orderBy('due_date')->paginate(30)->withQueryString();

        $today = Carbon::today();
        $stats = [
            'due_today'      => Payment::forActiveStudents()->whereDate('due_date', $today)->whereNotIn('status',['paid','frozen','waived'])->count(),
            'due_soon'       => Payment::forActiveStudents()->whereBetween('due_date', [$today->copy()->addDay(), $today->copy()->addDays(3)])->whereNotIn('status',['paid','frozen','waived'])->count(),
            'overdue'        => Payment::forActiveStudents()->where('due_date', '<', $today)->whereNotIn('status',['paid','frozen','waived'])->count(),
            'overdue_3d'     => Payment::forActiveStudents()->where('due_date', '<', $today->copy()->subDays(3))->whereNotIn('status',['paid','frozen','waived'])->count(),
            'partial'        => Payment::forActiveStudents()->where('status','partial')->count(),
            'frozen'         => Payment::forActiveStudents()->where('status','frozen')->count(),
            'frozen_amount'  => Payment::forActiveStudents()->where('status','frozen')->sum('amount_due'),
            'collected_month'=> Payment::whereMonth('paid_at', $today->month)->whereYear('paid_at', $today->year)->where('status','paid')->sum('amount_paid'),
        ];

        return view('payments.index', compact('payments', 'stats', 'today'));
    }

    /** Record a payment (Pay Now dialog) */
    public function pay(Request $request)
    {
        $data = $request->validate([
            'student_id'         => 'required|exists:students,id',
            'group_pack_id'      => 'nullable|exists:group_packs,id',
            'coupon_code'        => 'nullable|string',
            'amount_paid'        => 'required|numeric|min:0',
            'method'             => 'required|in:cash,bank,mobile,cheque',
            'period_start'       => 'required|date',
            'period_end'         => 'required|date|after_or_equal:period_start',
            'due_date'           => 'required|date',
            'completion_deadline'=> 'nullable|date',
            'use_frozen_balance' => 'boolean',
            'notes'              => 'nullable|string',
        ]);

        $student = Student::findOrFail($data['student_id']);

        $amountDue = $data['amount_paid']; // recalculated below
        $couponDiscount = 0;
        $couponId = null;

        // Pack
        if (!empty($data['group_pack_id'])) {
            $pack = GroupPack::findOrFail($data['group_pack_id']);
            $amountDue = (float) $pack->price;
        } else {
            $amountDue = (float) ($student->group?->monthly_price ?? $data['amount_paid']);
        }

        // Coupon
        if (!empty($data['coupon_code'])) {
            $coupon = Coupon::where('code', $data['coupon_code'])->first();
            if ($coupon && $coupon->is_valid) {
                $couponDiscount = $coupon->calculateDiscount($amountDue);
                $couponId = $coupon->id;
                $amountDue -= $couponDiscount;
                $coupon->increment('times_used');
            }
        }

        // Apply frozen balance if requested
        $amountPaid = (float) $data['amount_paid'];
        if ($request->boolean('use_frozen_balance')) {
            $frozen = $student->frozen_balance;
            if ($frozen > 0) {
                $use = min($frozen, $amountDue - $amountPaid);
                if ($use > 0) {
                    $amountPaid += $use;
                    FrozenBalanceLedger::create([
                        'student_id'    => $student->id,
                        'type'          => 'use',
                        'amount_frozen' => $use,
                        'effective_date'=> today(),
                        'reason'        => 'Used for payment',
                        'recorded_by'   => auth()->id(),
                    ]);
                }
            }
        }

        // Determine status
        $status = 'pending';
        if ($amountPaid >= $amountDue) $status = 'paid';
        elseif ($amountPaid > 0) $status = 'partial';

        $payment = Payment::create([
            'student_id'         => $student->id,
            'group_id'           => $student->group_id,
            'group_pack_id'      => $data['group_pack_id'] ?? null,
            'coupon_id'          => $couponId,
            'period_start'       => $data['period_start'],
            'period_end'         => $data['period_end'],
            'amount_due'         => $amountDue,
            'amount_paid'        => $amountPaid,
            'coupon_discount'    => $couponDiscount,
            'status'             => $status,
            'due_date'           => $data['due_date'],
            'completion_deadline'=> $data['completion_deadline'] ?? null,
            'method'             => $data['method'],
            'paid_at'            => $status === 'paid' ? today() : null,
            'recorded_by'        => auth()->id(),
            'notes'              => $data['notes'] ?? null,
        ]);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'payment' => $payment]);
        }

        return back()->with('success', 'Paiement enregistré avec succès.');
    }

    /** Collect (update) an existing pending/partial/overdue payment */
    public function collect(Request $request, Payment $payment)
    {
        $data = $request->validate([
            'amount_paid' => 'required|numeric|min:0',
            'method'      => 'required|in:cash,bank,mobile,cheque',
            'coupon_code' => 'nullable|string',
            'notes'       => 'nullable|string',
        ]);

        $amountDue      = (float) $payment->amount_due;
        $couponDiscount = (float) $payment->coupon_discount;
        $couponId       = $payment->coupon_id;

        if (!empty($data['coupon_code'])) {
            $coupon = Coupon::where('code', $data['coupon_code'])->first();
            if ($coupon && $coupon->is_valid) {
                $couponDiscount = $coupon->calculateDiscount($amountDue);
                $couponId       = $coupon->id;
                $amountDue     -= $couponDiscount;
                $coupon->increment('times_used');
            }
        }

        // Add the new payment to whatever was already paid
        $totalPaid = (float) $payment->amount_paid + (float) $data['amount_paid'];

        $payment->update([
            'amount_paid'     => $totalPaid,
            'amount_due'      => $amountDue,
            'coupon_id'       => $couponId,
            'coupon_discount' => $couponDiscount,
            'method'          => $data['method'],
            'notes'           => $data['notes'] ?? $payment->notes,
            'paid_at'         => $totalPaid >= $amountDue ? today() : $payment->paid_at,
            'recorded_by'     => auth()->id(),
        ]);

        $payment->recalculateStatus();
        $payment->refresh();

        if ($payment->status === Payment::STATUS_PAID) {
            $this->generateNextMonthPayment($payment);
        }

        return back()->with('success', 'Paiement encaissé.');
    }

    private function generateNextMonthPayment(Payment $payment): void
    {
        $student = Student::with('group')->find($payment->student_id);
        if (!$student || !in_array($student->status, ['active', 'paused'])) {
            return;
        }
        if (!$student->group || (float) $student->group->monthly_price <= 0) {
            return;
        }

        $nextStart = $payment->period_end->copy()->addDay()->startOfMonth();

        $exists = Payment::where('student_id', $student->id)
            ->where('period_start', '>=', $nextStart->toDateString())
            ->where('period_start', '<', $nextStart->copy()->addMonth()->toDateString())
            ->exists();

        if (!$exists) {
            Payment::create([
                'student_id'  => $student->id,
                'group_id'    => $student->group_id,
                'period_start'=> $nextStart,
                'period_end'  => $nextStart->copy()->endOfMonth(),
                'due_date'    => $nextStart,
                'amount_due'  => $student->group->monthly_price,
                'amount_paid' => 0,
                'status'      => Payment::STATUS_PENDING,
                'recorded_by' => auth()->id(),
            ]);
        }
    }

    /** Freeze a payment and calculate consumed portion */
    public function freeze(Request $request, Payment $payment)
    {
        $request->validate([
            'sessions_consumed' => 'required|numeric|min:0',
            'consumed_amount'   => 'required|numeric|min:0',
            'reason'            => 'nullable|string',
        ]);

        $consumed = (float) $request->consumed_amount;
        $remaining = max(0, (float) $payment->amount_paid - $consumed);

        // Record in frozen ledger
        FrozenBalanceLedger::create([
            'student_id'       => $payment->student_id,
            'payment_id'       => $payment->id,
            'type'             => FrozenBalanceLedger::TYPE_FREEZE,
            'amount_consumed'  => $consumed,
            'amount_frozen'    => $remaining,
            'sessions_consumed'=> $request->sessions_consumed,
            'effective_date'   => today(),
            'reason'           => $request->reason ?? 'Student paused',
            'recorded_by'      => auth()->id(),
        ]);

        // Update payment status
        $payment->update(['status' => Payment::STATUS_FROZEN]);

        return back()->with('success', "Paiement gelé. Solde crédit: {$remaining} Dh conservé pour l'étudiant.");
    }

    public function show(Payment $payment)
    {
        $payment->load(['student', 'group', 'pack', 'coupon', 'recordedBy']);
        return view('payments.show', compact('payment'));
    }

    public function edit(Payment $payment)
    {
        return view('payments.edit', compact('payment'));
    }

    public function update(Request $request, Payment $payment)
    {
        $data = $request->validate([
            'amount_due'         => 'nullable|numeric|min:0',
            'amount_paid'        => 'nullable|numeric|min:0',
            'method'             => 'nullable|in:cash,bank,mobile,cheque',
            'due_date'           => 'nullable|date',
            'completion_deadline'=> 'nullable|date',
            'notes'              => 'nullable|string',
        ]);

        $payment->update(array_filter($data, fn($v) => $v !== null));
        $payment->recalculateStatus();

        return back()->with('success', 'Paiement mis à jour.');
    }

    public function destroy(Payment $payment)
    {
        $payment->delete();
        return back()->with('success', 'Paiement supprimé.');
    }

    public function history(Payment $payment)
    {
        $payment->load(['student', 'group', 'pack', 'coupon', 'recordedBy']);
        $frozenEntries = FrozenBalanceLedger::where('payment_id', $payment->id)->get();
        return view('payments.history', compact('payment', 'frozenEntries'));
    }

    public function studentPayments(Student $student)
    {
        $payments = $student->payments()->with('group','pack','coupon')->get();
        $frozenBalance = $student->frozen_balance;
        return view('payments.student', compact('student', 'payments', 'frozenBalance'));
    }
}
