<?php

use App\Contracts\Sms\SmsGateway;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\NewOrderPlacedNotification;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\OrderStatusUpdatedNotification;
use App\Services\Cart\CartService;
use App\Services\Orders\OrderLifecycleService;
use App\Services\Orders\OrderService;
use App\Support\Sms\SmsMessage;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed();
    config()->set('bitmart.notifications.mail', true);
    config()->set('bitmart.notifications.sms.enabled', false);
});

final class FakeSmsGateway implements SmsGateway
{
    /** @var array<int, array{to: string, message: SmsMessage}> */
    public array $sent = [];

    public function send(string $to, SmsMessage $message): void
    {
        $this->sent[] = ['to' => $to, 'message' => $message];
    }
}

function placeTestOrder(array $overrides = []): Order
{
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $variant = $product->variants()->where('stock', '>=', 1)->firstOrFail();

    app(CartService::class)->add($product, $variant, 1);

    return app(OrderService::class)->place([
        'name' => 'Arif Hossain',
        'email' => 'arif@example.com',
        'phone' => '01712-345678',
        'address_phone' => '01712-345678',
        'address' => 'House 42, Road 7, Dhanmondi',
        'area' => 'Dhanmondi',
        'district' => 'Dhaka',
        'postal_code' => '1209',
        'delivery_method' => 'standard',
        'payment_method' => 'cod',
        'note' => null,
        ...$overrides,
    ]);
}

test('placing an order notifies the customer and the admin', function () {
    Notification::fake();

    $order = placeTestOrder();

    Notification::assertSentOnDemand(
        OrderPlacedNotification::class,
        fn ($notification, $channels, $notifiable) => in_array('mail', $channels, true)
            && $notifiable->routes['mail'] === 'arif@example.com',
    );

    Notification::assertSentOnDemand(NewOrderPlacedNotification::class);
});

test('order status changes notify the customer', function () {
    Notification::fake();

    $order = placeTestOrder();

    app(OrderLifecycleService::class)->confirm($order, 'Confirmed by admin.');

    Notification::assertSentOnDemand(
        OrderStatusUpdatedNotification::class,
        fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'arif@example.com'
            && $notification->status === OrderStatus::Confirmed,
    );
});

test('sms is added as a channel only when enabled', function () {
    $order = Order::factory()->create();
    $notification = new OrderPlacedNotification($order);
    $notifiable = new AnonymousNotifiable;

    expect($notification->via($notifiable))->not->toContain(SmsChannel::class);

    config()->set('bitmart.notifications.sms.enabled', true);

    expect($notification->via($notifiable))->toContain(SmsChannel::class);
});

test('the sms channel dispatches through the configured gateway', function () {
    $gateway = new FakeSmsGateway;
    $channel = new SmsChannel($gateway);
    $order = Order::factory()->create(['number' => 'BM-2026-000123']);

    $notifiable = (new AnonymousNotifiable)->route('sms', '01712-345678');
    $channel->send($notifiable, new OrderPlacedNotification($order));

    expect($gateway->sent)->toHaveCount(1)
        ->and($gateway->sent[0]['to'])->toBe('01712-345678')
        ->and($gateway->sent[0]['message']->body)->toContain('BM-2026-000123');
});

test('the sms channel skips notifiables without a phone number', function () {
    $gateway = new FakeSmsGateway;
    $channel = new SmsChannel($gateway);
    $order = Order::factory()->create();

    $channel->send(new AnonymousNotifiable, new OrderPlacedNotification($order));

    expect($gateway->sent)->toBeEmpty();
});

test('no notifications are sent when every channel is disabled', function () {
    Notification::fake();
    config()->set('bitmart.notifications.mail', false);
    config()->set('bitmart.notifications.sms.enabled', false);

    placeTestOrder();

    Notification::assertNothingSent();
});

test('guests without an email still receive sms status updates', function () {
    Notification::fake();
    config()->set('bitmart.notifications.mail', false);
    config()->set('bitmart.notifications.sms.enabled', true);

    $order = placeTestOrder();
    app(OrderLifecycleService::class)->confirm($order);

    Notification::assertSentOnDemand(
        OrderStatusUpdatedNotification::class,
        fn ($notification, $channels, $notifiable) => in_array(SmsChannel::class, $channels, true)
            && $notifiable->routes['sms'] === '01712-345678',
    );
});

test('registered customers are notified through their user record', function () {
    Notification::fake();

    $user = User::factory()->create(['email' => 'member@example.com', 'phone' => '01911-000000']);
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $variant = $product->variants()->where('stock', '>=', 1)->firstOrFail();

    app(CartService::class)->add($product, $variant, 1);

    $order = app(OrderService::class)->place([
        'name' => $user->name,
        'email' => $user->email,
        'phone' => $user->phone,
        'address_phone' => $user->phone,
        'address' => 'House 1, Road 1',
        'area' => 'Gulshan',
        'district' => 'Dhaka',
        'postal_code' => '1212',
        'delivery_method' => 'standard',
        'payment_method' => 'cod',
        'note' => null,
    ], $user);

    Notification::assertSentOnDemand(
        OrderPlacedNotification::class,
        fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'member@example.com',
    );
});
