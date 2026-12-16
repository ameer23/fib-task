<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payout;
use App\Services\FibPayoutService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;
use App\Exceptions\FibAuthenticationException;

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
                'required',
                'string',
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

        // STEP 1: Reserve this payout exactly once locally.
        $reserved = Payout::query()
            ->whereKey($payout->id)
            ->where('status', 'REVIEW')
            ->update([
                'status' => 'CREATING',
            ]);

        if ($reserved !== 1) {
            return redirect()
                ->route('payouts.show', $payout)
                ->with(
                    'error',
                    'This payout has already been submitted.'
                );
        }

        // STEP 2: Create the payout at FIB.
        try {
            $data = $fib->create(
                (int) $payout->amount,
                $payout->target_iban,
                $payout->description
            );

            $payout->update([
                'fib_payout_id' => $data['payoutId'],
                'status' => 'CREATED',
            ]);


        } catch (FibAuthenticationException $e) {

            $payout->update([
                'status' => 'CREATE_AUTH_FAILED',
            ]);

            report($e);

            return redirect()
                ->route('payouts.show', $payout)
                ->with(
                    'error',
                    'FIB authentication failed. ' .
                    'Payout creation was not initiated.'
                );


        } catch (RequestException $e) {

            $rejected = $e->response->clientError();

            $payout->update([
                'status' => $rejected
                    ? 'CREATE_REJECTED'
                    : 'CREATE_UNKNOWN',
            ]);

            return redirect()
                ->route('payouts.show', $payout)
                ->with(
                    'error',
                    $rejected
                        ? 'FIB rejected the payout creation request.'
                        : 'Payout creation could not be confirmed.'
                );

        } catch (Throwable $e) {

            report($e);

            // A network or unexpected failure may leave
            // the transaction outcome uncertain.
            $payout->update([
                'status' => 'CREATE_UNKNOWN',
            ]);

            return redirect()
                ->route('payouts.show', $payout)
                ->with(
                    'error',
                    'Payout creation could not be confirmed.'
                );
        }


        // STEP 3: Reserve payout authorization.
        // Only a successfully created payout can be authorized.
        $reserved = Payout::query()
            ->whereKey($payout->id)
            ->where('status', 'CREATED')
            ->where('fib_payout_id', $payout->fib_payout_id)
            ->update([
                'status' => 'AUTHORIZING',
            ]);

        if ($reserved !== 1) {
            return redirect()
                ->route('payouts.show', $payout)
                ->with(
                    'error',
                    'Payout authorization could not be reserved.'
                );
        }

        // STEP 4: Send authorization to FIB.
        try {
            $fib->authorize($payout->fib_payout_id);

            // The authorization request was accepted.
            // We still need to verify the final status.
            $payout->update([
                'status' => 'VERIFYING',
            ]);

        } catch (FibAuthenticationException $e) {
            report($e);

            // No authorization request was sent.
            $payout->update([
                'status' => 'AUTHORIZE_AUTH_FAILED',
            ]);

        } catch (RequestException $e) {

            // 4xx means FIB explicitly rejected the request.
            // 5xx leaves the outcome uncertain.
            $payout->update([
                'status' => $e->response->clientError()
                    ? 'AUTHORIZATION_REJECTED'
                    : 'AUTHORIZE_UNKNOWN',
            ]);

        } catch (Throwable $e) {
            report($e);

            // The request may have reached FIB.
            // Never automatically retry authorization.
            $payout->update([
                'status' => 'AUTHORIZE_UNKNOWN',
            ]);
        }

        // STEP 5: Show the result.

        return redirect()
            ->route('payouts.show', $payout)
            ->with(
                'success',
                $payout->status === 'VERIFYING'
                    ? 'FIB accepted the authorization request. Verify the final status.'
                    : null
            )
            ->with(
                'error',
                $payout->status !== 'VERIFYING'
                    ? 'Authorization was not confirmed. Check the payout status with FIB.'
                    : null
            );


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

                if (in_array($locked->status, ['AUTHORIZED', 'FAILED'], true)) {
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
