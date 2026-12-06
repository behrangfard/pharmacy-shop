<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payments\FakeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * مسیر پرداخت آنلاین با لایهٔ درگاه:
 * - کارت به کارت (manual): نمایش شمارهٔ کارت، اعلام پرداخت، تایید/رد مدیر
 * - درایور آزمایشی (fake): شبیه‌سازی بازگشت از درگاه و idempotency
 */
class PaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_gateway_returns_card_instructions(): void
    {
        $this->configureManualGateway();

        $user = User::factory()->create(['role' => 'user']);
        $order = $this->createOrder($user, 'ORD-MANUAL-001');

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/orders/'.$order->order_number.'/pay');

        $response->assertOk()
            ->assertJsonPath('data.payment_mode', 'manual')
            ->assertJsonPath('data.payment.gateway', 'manual')
            ->assertJsonPath('data.payment.status', 'pending')
            ->assertJsonPath('data.instructions.card_number', '6037 9912 3456 7890');

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'gateway' => 'manual',
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'unpaid',
            'payment_gateway' => 'manual',
        ]);
    }

    public function test_customer_claim_and_admin_approval_complete_payment(): void
    {
        $this->configureManualGateway();

        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $order = $this->createOrder($user, 'ORD-MANUAL-002');

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/orders/'.$order->order_number.'/pay')->assertOk();

        $this->postJson(
            '/api/v1/orders/'.$order->order_number.'/pay/manual/claim',
            ['payer_reference' => '123456789']
        )->assertOk()
            ->assertJsonPath('data.payment.status', 'awaiting_review');

        // سفارش تا تایید مدیر پرداخت‌شده نیست.
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'unpaid',
        ]);

        Sanctum::actingAs($admin);

        $this->patchJson(
            '/api/v1/admin/orders/'.$order->order_number.'/payment',
            ['payment_status' => 'paid', 'ref_id' => 'BANK-777']
        )->assertOk();

        $order->refresh();

        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('processing', $order->status);
        $this->assertNotNull($order->paid_at);

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'status' => 'paid',
            'ref_id' => 'BANK-777',
        ]);
    }

    public function test_admin_can_reject_manual_claim(): void
    {
        $this->configureManualGateway();

        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $order = $this->createOrder($user, 'ORD-MANUAL-003');

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/orders/'.$order->order_number.'/pay')->assertOk();
        $this->postJson(
            '/api/v1/orders/'.$order->order_number.'/pay/manual/claim',
            ['payer_reference' => '999888777']
        )->assertOk();

        Sanctum::actingAs($admin);

        $this->patchJson(
            '/api/v1/admin/orders/'.$order->order_number.'/payment',
            ['payment_status' => 'unpaid']
        )->assertOk();

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'status' => 'failed',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'unpaid',
        ]);
    }

    public function test_claim_after_deadline_is_rejected(): void
    {
        $this->configureManualGateway();
        config(['payment.gateways.manual.deadline_minutes' => 30]);

        $user = User::factory()->create(['role' => 'user']);
        $order = $this->createOrder($user, 'ORD-MANUAL-004');

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/orders/'.$order->order_number.'/pay')->assertOk();

        $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();
        $payment->forceFill(['created_at' => now()->subHours(3)])->save();

        $this->postJson(
            '/api/v1/orders/'.$order->order_number.'/pay/manual/claim',
            ['payer_reference' => '555444']
        )->assertStatus(422);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'expired',
        ]);
    }

    public function test_fake_gateway_callback_settles_order_only_once(): void
    {
        $this->configureFakeGateway();

        $user = User::factory()->create(['role' => 'user']);
        $order = $this->createOrder($user, 'ORD-FAKE-001');

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/orders/'.$order->order_number.'/pay');

        $response->assertOk()->assertJsonPath('data.payment_mode', 'redirect');

        $paymentUrl = (string) $response->json('data.payment_url');

        $this->assertStringContainsString('/api/v1/payments/', $paymentUrl);

        $start = $this->get($paymentUrl);
        $start->assertRedirect();

        $callbackUrl = (string) $start->headers->get('Location');

        $this->get($callbackUrl)->assertRedirect();

        $order->refresh();

        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('processing', $order->status);

        // بازگشت دوباره از درگاه نباید پرداخت دوم بسازد.
        $this->get($callbackUrl)->assertRedirect();

        $this->assertSame(
            1,
            Payment::query()->where('order_id', $order->id)->where('status', 'paid')->count()
        );
    }

    public function test_callback_rejects_invalid_token(): void
    {
        $this->configureFakeGateway();

        $user = User::factory()->create(['role' => 'user']);
        $order = $this->createOrder($user, 'ORD-FAKE-002');

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/orders/'.$order->order_number.'/pay')->assertOk();

        $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();

        $this->get('/api/v1/payments/callback/fake?payment='.$payment->id.'&token=wrong')
            ->assertStatus(403);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'pending',
        ]);
    }

    public function test_fake_gateway_is_never_enabled_in_production(): void
    {
        config(['payment.gateways.fake.enabled' => true]);

        $this->app['env'] = 'production';

        $this->assertFalse((new FakeGateway())->isEnabled());
    }

    public function test_cod_order_cannot_start_online_payment(): void
    {
        $this->configureManualGateway();

        $user = User::factory()->create(['role' => 'user']);
        $order = $this->createOrder($user, 'ORD-COD-001', [
            'payment_method' => 'cod',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/orders/'.$order->order_number.'/pay')
            ->assertStatus(422);
    }

    public function test_guest_without_login_cannot_start_payment(): void
    {
        $this->configureManualGateway();

        $user = User::factory()->create(['role' => 'user']);
        $order = $this->createOrder($user, 'ORD-GUEST-001');

        $this->postJson('/api/v1/orders/'.$order->order_number.'/pay')
            ->assertStatus(401);
    }

    public function test_online_payment_is_disabled_when_no_gateway_is_configured(): void
    {
        config([
            'payment.gateway' => 'manual',
            'payment.gateways.manual.enabled' => true,
            'payment.gateways.manual.card_number' => '',
            'payment.gateways.fake.enabled' => false,
        ]);

        $response = $this->getJson('/api/v1/store-settings');

        $response->assertOk()->assertJsonPath('data.payment_online_enabled', false);
    }

    public function test_release_abandoned_skips_orders_with_open_payment(): void
    {
        $this->configureManualGateway();

        $user = User::factory()->create(['role' => 'user']);
        $order = $this->createOrder($user, 'ORD-RELEASE-001');

        Sanctum::actingAs($user);
        $this->postJson('/api/v1/orders/'.$order->order_number.'/pay')->assertOk();

        $order->forceFill(['created_at' => now()->subHours(6)])->save();

        $this->artisan('orders:release-abandoned', ['--minutes' => 30])
            ->assertSuccessful();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'pending',
        ]);
    }

    private function configureManualGateway(): void
    {
        config([
            'payment.mode' => 'disabled',
            'payment.demo_enabled' => false,
            'payment.gateway' => 'manual',
            'payment.gateways.manual.enabled' => true,
            'payment.gateways.manual.card_number' => '6037991234567890',
            'payment.gateways.manual.card_holder' => 'داروخانه بهرنگ',
            'payment.gateways.manual.deadline_minutes' => 120,
        ]);
    }

    private function configureFakeGateway(): void
    {
        config([
            'payment.mode' => 'disabled',
            'payment.demo_enabled' => false,
            'payment.gateway' => 'fake',
            'payment.gateways.fake.enabled' => true,
            'payment.gateways.manual.enabled' => false,
        ]);
    }

    /** @param  array<string, mixed>  $overrides */
    private function createOrder(User $user, string $number, array $overrides = []): Order
    {
        return Order::query()->create(array_merge([
            'user_id' => $user->id,
            'order_number' => $number,
            'subtotal' => 250000,
            'shipping_cost' => 0,
            'discount' => 0,
            'tax_percent' => 0,
            'tax_amount' => 0,
            'total' => 250000,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'payment_method' => 'online',
            'recipient_name' => 'مشتری آزمایشی',
            'phone' => '09120000001',
            'address' => 'تهران، خیابان آزمایشی',
            'postal_code' => null,
            'notes' => null,
        ], $overrides));
    }
}
