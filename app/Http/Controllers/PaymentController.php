<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Services\FibPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;
use App\Exceptions\FibAuthenticationException;

class PaymentController extends Controller
{
    public function store(
        Order $order,
        FibPaymentService $fib
    ): RedirectResponse {
        $this->authorizeOrder($order);

        // Reserve one payment attempt under a database lock.
        $reservation = DB::transaction(function () use ($order) {
            $lockedOrder = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            abort_if(
                $lockedOrder->status === 'PAID',
                409,
                'This order is already paid.'
            );

            // Reuse an existing attempt rather than
            // creating a new external payment.
            $existing = $lockedOrder->paymentAttempts()
                ->latest('id')
                ->first();

            if ($existing) {
                return [
                    'attempt' => $existing,
                    'created' => false,
                ];
            }

            return [
                'attempt' => $lockedOrder->paymentAttempts()->create([
                    'attempt_key' => (string) Str::uuid(),
                    'status' => 'CREATING',
                ]),
                'created' => true,
            ];
        });

        // Another request has already started this attempt.
        $attempt = $reservation['attempt'];

        if (!$reservation['created']) {
            return redirect()->route('payments.show', $attempt);
        }

        // Only the request which reserved the attempt
        // should be allowed to initiate the FIB call.
        // The cache lock protects concurrent requests.
        $lock = cache()->lock(
            "fib-payment-create-{$attempt->id}",
            30
        );

        if (!$lock->get()) {
            return redirect()->route(
                'payments.show',
                $attempt
            );
        }

        try {
            // Recheck to avoid an already completed call.
            $attempt->refresh();

            if ($attempt->status !== 'CREATING') {
                return redirect()->route(
                    'payments.show',
                    $attempt
                );
            }

            $data = $fib->createPayment(
                (int) $order->amount,
                "Order #{$order->id}"
            );

            $attempt->update([
                'fib_payment_id' => $data['paymentId'],
                'readable_code' => $data['readableCode'],
                'qr_code' => $data['qrCode'],
                'personal_app_link' =>
                    $data['personalAppLink'] ?? null,
                'expires_at' => $data['validUntil'] ?? null,
                'status' => 'UNPAID',
            ]);


        } catch (FibAuthenticationException $exception) {

            // Authentication failed before payment creation.
            // No protected create-payment request was sent.
            $attempt->update([
                'status' => 'AUTH_FAILED',
            ]);

            report($exception);

            return redirect()
                ->route('payments.show', $attempt)
                ->with(
                    'error',
                    'Unable to authenticate with FIB. ' .
                    'Payment was not initiated.'
                );

        } catch (Throwable $exception) {
            // Do not blindly retry. FIB may have created
            // a payment before the request failed.
            $attempt->update([
                'status' => 'UNKNOWN',
            ]);

            report($exception);

            return redirect()
                ->route('payments.show', $attempt)
                ->with(
                    'error',
                    'We could not confirm payment creation. '
                    . 'Please check the transaction status.'
                );
        } finally {
            $lock->release();
        }

        return redirect()->route(
            'payments.show',
            $attempt
        );
    }

    public function show(PaymentAttempt $paymentAttempt): View
    {
        $this->authorizeOrder($paymentAttempt->order);

        return view('payments.show', [
            'attempt' => $paymentAttempt,
            'order' => $paymentAttempt->order,
        ]);
    }

    public function refreshStatus(
        PaymentAttempt $paymentAttempt,
        FibPaymentService $fib
    ): JsonResponse {
        $this->authorizeOrder($paymentAttempt->order);

        // Never mark a payment as successful without
        // a payment ID returned by FIB.
        if (!$paymentAttempt->fib_payment_id) {
            return response()->json([
                'status' => $paymentAttempt->status,
                'message' => 'Payment verification is unavailable.',
            ]);
        }

        // Already finalized. Avoid unnecessarily calling FIB.
        if (in_array($paymentAttempt->status, ['PAID', 'DECLINED', 'EXPIRED'], true)) {
            return response()->json([
                'status' => $paymentAttempt->status,
            ]);
        }

        try {
            $data = $fib->getPaymentStatus(
                $paymentAttempt->fib_payment_id
            );

            $fibStatus = $data['status'] ?? null;
            $fibPaymentId = $data['paymentId'] ?? null;

            $bankAmount = $data['amount']['amount'] ?? null;
            $bankCurrency = $data['amount']['currency'] ?? null;

            $order = $paymentAttempt->order;

            // Reconciliation: verify the payment really
            // belongs to this order and matches its amount.
            $matches = is_string($fibPaymentId)
                && hash_equals(
                    $paymentAttempt->fib_payment_id,
                    $fibPaymentId
                )
                && in_array($fibStatus, [
                    'PAID', 'UNPAID', 'DECLINED'
                ], true)
                && (is_int($bankAmount) ||
                    (is_string($bankAmount) && ctype_digit($bankAmount)))
                && (string) $bankAmount === (string) $order->amount
                && $bankCurrency === $order->currency;

            if (!$matches) {
                report(new \RuntimeException(
                    'FIB reconciliation mismatch for attempt '
                    . $paymentAttempt->id
                ));

                return response()->json([
                    'status' => 'VERIFICATION_ERROR',
                    'message' => 'Payment verification requires review.',
                ], 409);
            }

            $newStatus = $fibStatus;

            if (
                $fibStatus === 'DECLINED' &&
                ($data['decliningReason'] ?? null) === 'PAYMENT_EXPIRATION'
            ) {
                $newStatus = 'EXPIRED';
            }

            // Lock the records while updating their statuses.
            DB::transaction(function () use (
                $paymentAttempt,
                $newStatus
            ) {
                $lockedOrder = Order::query()
                    ->lockForUpdate()
                    ->findOrFail($paymentAttempt->order_id);

                $lockedAttempt = PaymentAttempt::query()
                    ->lockForUpdate()
                    ->findOrFail($paymentAttempt->id);

                // A finalized payment cannot be overwritten
                // by a stale or repeated response.
                if (in_array(
                    $lockedAttempt->status,
                    ['PAID', 'DECLINED', 'EXPIRED'],
                    true
                )) {
                    return;
                }

                // Never downgrade an already paid order.
                if ($lockedOrder->status === 'PAID') {
                    return;
                }

                $lockedAttempt->status = $newStatus;
                $lockedAttempt->verified_at = now();
                $lockedAttempt->save();

                if ($newStatus === 'PAID') {
                    $lockedOrder->status = 'PAID';
                    $lockedOrder->paid_at = now();
                    $lockedOrder->save();
                }
            });

            $paymentAttempt->refresh();

            return response()->json([
                'status' => $paymentAttempt->status,
                'order_status' => $paymentAttempt->order->fresh()->status,
            ]);

        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => 'VERIFICATION_ERROR',
                'message' => 'Unable to verify payment right now.',
            ], 503);
        }
    }

    private function authorizeOrder(Order $order): void
    {
        abort_unless(
            session("checkout_order_{$order->id}", false),
            403
        );
    }
}
