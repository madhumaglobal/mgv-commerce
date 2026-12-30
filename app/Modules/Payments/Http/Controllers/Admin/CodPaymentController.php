<?php

namespace App\Modules\Payments\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Exceptions\PaymentProcessingException;
use App\Modules\Payments\Gateways\CodPaymentGateway;
use App\Modules\Payments\Models\CodSettlement;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\CodCollectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CodPaymentController extends Controller
{
    public function __construct(
        private readonly CodCollectionService $collections,
    ) {}

    public function index(): View
    {
        abort_unless(auth('web')->user()?->can('payments.view'), 403);

        $payments = Payment::query()
            ->with(['order'])
            ->where('gateway', CodPaymentGateway::IDENTIFIER)
            ->latest()
            ->paginate(25);

        return view('admin.payments.cod.index', [
            'payments' => $payments,
            'breadcrumbs' => [['label' => 'COD collections']],
        ]);
    }

    public function collect(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('payments.manage'), 403);
        abort_unless($payment->gateway === CodPaymentGateway::IDENTIFIER, 404);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->collections->collect(
                $payment,
                auth('web')->id(),
                $validated['notes'] ?? null,
            );
        } catch (PaymentProcessingException $exception) {
            return back()->withErrors(['cod' => $exception->getMessage()]);
        }

        return back()->with('status', 'COD payment marked as collected.');
    }

    public function settle(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('payments.manage'), 403);
        abort_unless($payment->gateway === CodPaymentGateway::IDENTIFIER, 404);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
            'amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
        ]);

        try {
            $this->collections->settle(
                $payment,
                auth('web')->id(),
                $validated['notes'] ?? null,
                isset($validated['amount']) ? (string) $validated['amount'] : null,
            );
        } catch (PaymentProcessingException $exception) {
            return back()->withErrors(['cod' => $exception->getMessage()]);
        }

        return back()->with('status', 'COD settlement recorded.');
    }

    public function settlements(): View
    {
        abort_unless(auth('web')->user()?->can('payments.view'), 403);

        $settlements = CodSettlement::query()
            ->with(['payment', 'order', 'recorder'])
            ->latest('recorded_at')
            ->paginate(25);

        return view('admin.payments.cod.settlements', [
            'settlements' => $settlements,
            'breadcrumbs' => [
                ['label' => 'COD collections', 'url' => route('admin.payments.cod.index')],
                ['label' => 'Settlements'],
            ],
            'pendingCount' => Payment::query()
                ->where('gateway', CodPaymentGateway::IDENTIFIER)
                ->where('status', PaymentStatus::Pending)
                ->count(),
        ]);
    }
}
