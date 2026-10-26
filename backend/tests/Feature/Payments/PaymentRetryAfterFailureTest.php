<?php

namespace Tests\Feature\Payments;

use App\Models\User;
use Core\Services\Contracts\PaymentGatewayInterface;
use Core\Services\Gateways\GatewayDriverInterface;
use Core\Services\Gateways\GatewayDriverResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Payments\Entities\Payment;
use Tests\TestCase;

/**
 * Plan 012 (checkout honesty): a failed charge is never replayed as a
 * success, and a retry after a failed attempt can still settle the same
 * payment instead of dead-ending on the stored failure.
 */
class PaymentRetryAfterFailureTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A driver that fails the first attempt and succeeds afterwards.
     */
    private function bindFlakyDriver(object $state): void
    {
        $this->app->bind(GatewayDriverResolver::class, fn () => new class($state) extends GatewayDriverResolver
        {
            public function __construct(private object $state) {}

            public function resolve(?string $driver = null): GatewayDriverInterface
            {
                $state = $this->state;
                $state->calls++;

                return new class($state->calls) implements GatewayDriverInterface
                {
                    public function __construct(private int $attempt) {}

                    public function name(): string
                    {
                        return 'flaky';
                    }

                    public function charge(array $data): array
                    {
                        if ($this->attempt === 1) {
                            throw new \RuntimeException('Gateway timeout');
                        }

                        return [
                            'transaction_id' => 'txn_'.uniqid(),
                            'status' => 'completed',
                            'provider' => 'flaky',
                            'amount' => $data['amount'] ?? 0,
                            'currency' => $data['currency'] ?? 'USD',
                        ];
                    }

                    public function refund(array $payment, float $amount, array $context = []): array
                    {
                        return [
                            'refund_id' => 'rf_'.uniqid(),
                            'status' => 'completed',
                            'amount' => $amount,
                            'provider' => 'flaky',
                        ];
                    }
                };
            }
        });
    }

    public function test_a_failed_charge_is_recorded_as_failed_and_never_as_a_success(): void
    {
        config(['payments.driver' => 'mock']);
        $state = new class {
            public int $calls = 0;
        };
        $this->bindFlakyDriver($state);

        $user = User::factory()->create();
        $key = 'checkout-failure-1';

        $result = app(PaymentGatewayInterface::class)->charge([
            'user_id' => $user->id,
            'amount' => 25,
            'method' => 'card',
            'idempotency_key' => $key,
        ]);

        $this->assertFalse($result['success']);
        $this->assertSame('Gateway timeout', $result['error']);

        $payment = Payment::where('idempotency_key', $key)->first();
        $this->assertNotNull($payment);
        $this->assertSame(Payment::STATUS_FAILED, $payment->status);
    }

    public function test_a_retry_after_a_failure_settles_the_same_payment_row(): void
    {
        config(['payments.driver' => 'mock']);
        $state = new class {
            public int $calls = 0;
        };
        $this->bindFlakyDriver($state);

        $user = User::factory()->create();
        $key = 'checkout-failure-2';

        $gateway = app(PaymentGatewayInterface::class);
        $first = $gateway->charge([
            'user_id' => $user->id,
            'amount' => 40,
            'method' => 'card',
            'idempotency_key' => $key,
        ]);
        $this->assertFalse($first['success']);

        $failed = Payment::where('idempotency_key', $key)->firstOrFail();
        $this->assertSame(Payment::STATUS_FAILED, $failed->status);

        $retry = $gateway->charge([
            'user_id' => $user->id,
            'amount' => 40,
            'method' => 'card',
            'idempotency_key' => $key,
        ]);

        $this->assertTrue($retry['success']);
        $this->assertSame($failed->id, $retry['payment_id']);
        // One row only: the retry settles the original attempt.
        $this->assertSame(1, Payment::where('idempotency_key', $key)->count());
        $this->assertSame(Payment::STATUS_SUCCEEDED, Payment::find($failed->id)->status);
    }

    public function test_a_retry_cannot_charge_more_than_the_original_amount(): void
    {
        config(['payments.driver' => 'mock']);
        $state = new class {
            public int $calls = 0;
        };
        $this->bindFlakyDriver($state);

        $user = User::factory()->create();
        $key = 'checkout-failure-3';

        $gateway = app(PaymentGatewayInterface::class);
        $gateway->charge([
            'user_id' => $user->id,
            'amount' => 15,
            'method' => 'card',
            'idempotency_key' => $key,
        ]);

        $retry = $gateway->charge([
            'user_id' => $user->id,
            'amount' => 999,
            'method' => 'card',
            'idempotency_key' => $key,
        ]);

        $this->assertTrue($retry['success']);
        $payment = Payment::where('idempotency_key', $key)->firstOrFail();
        $this->assertSame(15.0, (float) $payment->amount);
    }

    public function test_the_http_charge_endpoint_never_answers_a_failure_with_success(): void
    {
        config(['payments.driver' => 'mock']);
        $state = new class {
            public int $calls = 0;
        };
        $this->bindFlakyDriver($state);

        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/payments/charge', [
            'amount' => 25,
            'method' => 'card',
            'idempotency_key' => 'checkout-failure-http',
        ]);

        $response->assertStatus(422);
        $this->assertSame('Gateway timeout', $response->json('message'));
    }
}
