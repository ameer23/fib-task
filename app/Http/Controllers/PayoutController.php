<?php

namespace App\Http\Controllers;

use App\Models\Payout;
use App\Services\FibPayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;
use Illuminate\Http\Client\RequestException;

class PayoutController extends Controller
{
    public function create(): View
    {
        return view('payouts.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'target_iban' => [
                'required', 'string',
                'regex:/^IQ[0-9]{2}[A-Z0-9]{19}$/',
            ],
            'amount' => ['required', 'integer', 'min:1', 'max:10000000'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $payout = Payout::create([
            'reference' => (string) Str::uuid(),
            'target_iban' => strtoupper($data['target_iban']),
            'amount' => $data['amount'],
            'currency' => 'IQD',
            'description' => $data['description'],
            'status' => 'REVIEW',
        ]);

        $request->session()->put(
            "admin_payout_{$payout->id}",
            true
        );

        return redirect()->route('payouts.show', $payout);
    }

    public function show(Payout $payout): View
    {
        return view('payouts.show', compact('payout'));
    }

    public function confirm(
        Payout $payout,
        FibPayoutService $fib
    ): RedirectResponse {

        // Only one request can reserve this payout.
        $reserved = Payout::whereKey($payout->id)
            ->where('status', 'REVIEW')
            ->update(['status' => 'CREATING']);

        try {
            $fib->authorize($payout->fib_payout_id);

            // FIB accepted the authorization request.
            // We still need to verify the final bank status.
            $payout->update([
                'status' => 'VERIFYING',
            ]);

        } catch (RequestException $e) {

            if ($e->response->clientError()) {
                // FIB explicitly rejected the request.
                // We must still retrieve the transaction status.
                $payout->update([
                    'status' => 'AUTHORIZATION_REJECTED',
                ]);
            } else {
                // A server-side failure may have occurred
                // after the bank received the request.
                $payout->update([
                    'status' => 'AUTHORIZE_UNKNOWN',
                ]);
            }

        } catch (Throwable $e) {

            report($e);

            // Network failure or another uncertain error.
            // Never automatically retry authorization.
            $payout->update([
                'status' => 'AUTHORIZE_UNKNOWN',
            ]);
        }

        return redirect()->route('payouts.show', $payout);
    }

    public function refresh(
        Payout $payout,
        FibPayoutService $fib
    ): RedirectResponse {

        if (!$payout->fib_payout_id) {
            return back()->with(
                'error',
                'No FIB payout reference is available for verification.'
            );
        }

        try {
            $data = $fib->details($payout->fib_payout_id);

            // Reconcile the bank transaction with our record.
            if (
                !hash_equals(
                    $payout->fib_payout_id,
                    (string) $data['payoutId']
                ) ||
                !in_array(
                    $data['status'],
                    ['CREATED', 'AUTHORIZED', 'FAILED'],
                    true
                ) ||
                ($data['targetAccountIban'] ?? null) !== $payout->target_iban
            ) {
                throw new \RuntimeException(
                    'Payout reconciliation mismatch.'
                );
            }

            // Also compare the amount/currency if present.
            $bankAmount = data_get($data, 'amount.amount');
            $bankCurrency = data_get($data, 'amount.currency');

            if (is_scalar($data['amount'] ?? null)) {
                $bankAmount = $data['amount'];
            }

            if (
                ($bankAmount !== null &&
                    (string) $bankAmount !== (string) $payout->amount) ||
                ($bankCurrency !== null &&
                    $bankCurrency !== $payout->currency)
            ) {
                throw new \RuntimeException(
                    'Payout amount mismatch.'
                );
            }

            // Avoid downgrading a finalized successful payout.
            DB::transaction(function () use ($payout, $data) {
                $locked = Payout::lockForUpdate()
                    ->findOrFail($payout->id);

                if ($locked->status === 'AUTHORIZED') {
                    return;
                }

                $locked->status = $data['status'];

                if ($data['status'] === 'AUTHORIZED') {
                    $locked->authorized_at = now();
                }

                if ($data['status'] === 'FAILED') {
                    $locked->failed_at = now();
                }

                $locked->save();
            });

            return back()->with(
                'success',
                'Payout status checked successfully.'
            );
        } catch (Throwable $e) {
            report($e);

            return back()->with(
                'error',
                'Could not verify the payout with FIB.'
            );
        }
    }

    private function checkAccess(Payout $payout): void
    {
        abort_unless(
            session("admin_payout_{$payout->id}", false),
            403
        );
    }
}
