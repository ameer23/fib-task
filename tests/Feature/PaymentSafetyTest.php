<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Services\FibPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class PaymentSafetyTest extends TestCase
{
    use RefreshDatabase;

    private function createOrder(): Order
    {
        $key = (string) Str::uuid();

        $this->post(route('checkout.store'), [
            'product_id' => 3,
            'checkout_key' => $key,
        ])->assertRedirect();

        return Order::where('checkout_key', $key)
            ->firstOrFail();
    }

    private function fakePaymentService(): \Mockery\MockInterface
    {
        $fib = Mockery::mock(FibPaymentService::class);

        $this->app->instance(FibPaymentService::class, $fib);

        return $fib;
    }

    private function fakePaymentResponse(): array
    {
        return [
            'paymentId' => 'fake-payment-123',
            'qrCode' => 'data:image/png;base64,dGVzdA==',
            'readableCode' => 'TEST123',
        ];
    }

    public function test_duplicate_checkout_creates_one_order(): void
    {
        $key = (string) Str::uuid();

        $data = [
            'product_id' => 3,
            'checkout_key' => $key,
        ];

        $this->post(route('checkout.store'), $data)
            ->assertRedirect();

        $this->post(route('checkout.store'), $data)
            ->assertRedirect();

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_double_payment_click_creates_one_attempt(): void
    {
        $order = $this->createOrder();

        $fib = $this->fakePaymentService();

        $fib->shouldReceive('createPayment')
            ->once()
            ->andReturn($this->fakePaymentResponse());

        $this->post(route('payments.store', $order))
            ->assertRedirect();

        $this->post(route('payments.store', $order))
            ->assertRedirect();

        $this->assertDatabaseCount('payment_attempts', 1);

        $this->assertEquals(
            'UNPAID',
            PaymentAttempt::firstOrFail()->status
        );
    }

    public function test_paid_order_cannot_be_paid_again(): void
    {
        $order = $this->createOrder();

        $fib = $this->fakePaymentService();

        $fib->shouldReceive('createPayment')
            ->once()
            ->andReturn($this->fakePaymentResponse());

        $fib->shouldReceive('getPaymentStatus')
            ->once()
            ->andReturn([
                'paymentId' => 'fake-payment-123',
                'status' => 'PAID',
                'amount' => [
                    'amount' => 35000,
                    'currency' => 'IQD',
                ],
            ]);

        $this->post(route('payments.store', $order))
            ->assertRedirect();

        $attempt = PaymentAttempt::firstOrFail();

        $this->post(route('payments.refresh', $attempt))
            ->assertOk()
            ->assertJsonPath('status', 'PAID');

        $this->assertEquals('PAID', $order->fresh()->status);

        $this->post(route('payments.store', $order))
            ->assertStatus(409);

        $this->assertDatabaseCount('payment_attempts', 1);
    }

    public function test_wrong_payment_amount_is_rejected(): void
    {
        $order = $this->createOrder();

        $fib = $this->fakePaymentService();

        $fib->shouldReceive('createPayment')
            ->once()
            ->andReturn($this->fakePaymentResponse());

        $fib->shouldReceive('getPaymentStatus')
            ->once()
            ->andReturn([
                'paymentId' => 'fake-payment-123',
                'status' => 'PAID',
                'amount' => [
                    'amount' => 1000,
                    'currency' => 'IQD',
                ],
            ]);

        $this->post(route('payments.store', $order))
            ->assertRedirect();

        $attempt = PaymentAttempt::firstOrFail();

        $this->post(route('payments.refresh', $attempt))
            ->assertStatus(409)
            ->assertJsonPath(
                'status',
                'VERIFICATION_ERROR'
            );

        $this->assertEquals('PENDING', $order->fresh()->status);

        $this->assertEquals(
            'UNPAID',
            $attempt->fresh()->status
        );
    }


    public function test_wrong_fib_payment_id_is_rejected(): void
    {
        $order = $this->createOrder();
        $fib = $this->fakePaymentService();

        $fib->shouldReceive('createPayment')
            ->once()
            ->andReturn($this->fakePaymentResponse());

        $fib->shouldReceive('getPaymentStatus')
            ->once()
            ->andReturn([
                'paymentId' => 'different-payment-id',
                'status' => 'PAID',
                'amount' => [
                    'amount' => 35000,
                    'currency' => 'IQD',
                ],
            ]);

        $this->post(route('payments.store', $order));

        $attempt = PaymentAttempt::firstOrFail();

        $this->post(route('payments.refresh', $attempt))
            ->assertStatus(409)
            ->assertJsonPath('status', 'VERIFICATION_ERROR');

        $this->assertSame('PENDING', $order->fresh()->status);
        $this->assertSame('UNPAID', $attempt->fresh()->status);
    }

    public function test_expired_payment_is_not_marked_paid(): void
    {
        $order = $this->createOrder();
        $fib = $this->fakePaymentService();

        $fib->shouldReceive('createPayment')
            ->once()
            ->andReturn($this->fakePaymentResponse());

        $fib->shouldReceive('getPaymentStatus')
            ->once()
            ->andReturn([
                'paymentId' => 'fake-payment-123',
                'status' => 'DECLINED',
                'decliningReason' => 'PAYMENT_EXPIRATION',
                'amount' => [
                    'amount' => 35000,
                    'currency' => 'IQD',
                ],
            ]);

        $this->post(route('payments.store', $order));

        $attempt = PaymentAttempt::firstOrFail();

        $this->post(route('payments.refresh', $attempt))
            ->assertOk()
            ->assertJsonPath('status', 'EXPIRED');

        $this->assertSame('PENDING', $order->fresh()->status);
        $this->assertSame('EXPIRED', $attempt->fresh()->status);
    }

    public function test_paid_status_is_not_reverified_or_downgraded(): void
    {
        $order = $this->createOrder();
        $fib = $this->fakePaymentService();

        $fib->shouldReceive('createPayment')
            ->once()
            ->andReturn($this->fakePaymentResponse());

        // Only one FIB verification request should happen.
        $fib->shouldReceive('getPaymentStatus')
            ->once()
            ->andReturn([
                'paymentId' => 'fake-payment-123',
                'status' => 'PAID',
                'amount' => [
                    'amount' => 35000,
                    'currency' => 'IQD',
                ],
            ]);

        $this->post(route('payments.store', $order));

        $attempt = PaymentAttempt::firstOrFail();

        $this->post(route('payments.refresh', $attempt))
            ->assertOk()
            ->assertJsonPath('status', 'PAID');

        // Repeat verification for the same completed payment.
        $this->post(route('payments.refresh', $attempt))
            ->assertOk()
            ->assertJsonPath('status', 'PAID');

        $this->assertSame('PAID', $order->fresh()->status);
        $this->assertSame('PAID', $attempt->fresh()->status);
    }

}
