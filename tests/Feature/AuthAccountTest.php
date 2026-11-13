<?php

use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('a customer can register and is logged in', function () {
    $this->post(route('register'), [
        'name' => 'Arif Hossain',
        'email' => 'ARIF@example.com',
        'phone' => '01712-345678',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('account.index'));

    $user = User::where('email', 'arif@example.com')->firstOrFail();

    expect(Hash::check('password123', $user->password))->toBeTrue()
        ->and($user->phone)->toBe('01712345678');

    $this->assertAuthenticatedAs($user);
});

test('a customer can log in and log out', function () {
    $user = User::factory()->create(['password' => 'password123']);

    $this->post(route('login'), [
        'email' => '  '.strtoupper($user->email).' ',
        'password' => 'password123',
    ])->assertRedirect(route('account.index'));

    $this->assertAuthenticatedAs($user);

    $this->post(route('logout'))->assertRedirect(route('home'));

    $this->assertGuest();
});

test('invalid credentials are rejected', function () {
    $user = User::factory()->create();

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('guests are redirected to login for account pages', function () {
    $this->get(route('account.index'))->assertRedirect(route('login'));
});

test('auth and account pages render', function () {
    $this->get(route('login'))->assertOk()->assertSee('Sign in');
    $this->get(route('register'))->assertOk()->assertSee('Create account');
    $this->get(route('password.request'))->assertOk()->assertSee('Forgot password?');
    $this->get(route('password.reset', ['token' => 'test-token']))->assertOk()->assertSee('Choose a new password');

    $this->actingAs(User::factory()->create());

    $this->get(route('account.index'))->assertOk()->assertSee('Profile details');
    $this->get(route('account.profile.edit'))->assertOk()->assertSee('Profile details');
    $this->get(route('account.password.edit'))->assertOk()->assertSee('Change password');
    $this->get(route('account.addresses.index'))->assertOk()->assertSee('Delivery addresses');
});

test('a customer can update their profile and password', function () {
    $user = User::factory()->create(['password' => 'old-password']);

    $this->actingAs($user)->patch(route('account.profile.update'), [
        'name' => 'Updated Name',
        'email' => 'updated@example.com',
        'phone' => '01812-345678',
    ])->assertRedirect();

    $user->refresh();

    expect($user->name)->toBe('Updated Name')
        ->and($user->email)->toBe('updated@example.com')
        ->and($user->phone)->toBe('01812345678');

    $this->put(route('account.password.update'), [
        'current_password' => 'old-password',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertRedirect();

    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
});

test('addresses are scoped to their owner and the first address is default', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('account.addresses.store'), [
        'label' => 'Home',
        'name' => 'Arif Hossain',
        'phone' => '01712-345678',
        'address_line' => 'House 42, Road 7, Dhanmondi',
        'area' => 'Dhanmondi',
        'district' => 'Dhaka',
        'postal_code' => '1209',
    ])->assertRedirect();

    $address = $user->addresses()->firstOrFail();

    expect($address->is_default)->toBeTrue()
        ->and($address->phone)->toBe('01712345678');

    $this->actingAs($user)->patch(route('account.addresses.update', $address), [
        'label' => 'Office',
        'name' => 'Arif Hossain',
        'phone' => '01712345678',
        'address_line' => 'House 9, Road 2, Gulshan',
        'area' => 'Gulshan',
        'district' => 'Dhaka',
    ])->assertRedirect();

    expect($address->refresh()->label)->toBe('Office')
        ->and($address->is_default)->toBeTrue();

    $otherUser = User::factory()->create();
    $otherAddress = Address::factory()->for($otherUser)->create();

    $this->actingAs($user)->patch(route('account.addresses.update', $otherAddress), [
        'name' => 'Hijack',
        'phone' => '01712345678',
        'address_line' => 'Nope',
        'area' => 'Nope',
        'district' => 'Dhaka',
    ])->assertForbidden();
});

test('a customer can change their default address', function () {
    $user = User::factory()->create();
    $first = Address::factory()->for($user)->default()->create();
    $second = Address::factory()->for($user)->create();

    $this->actingAs($user)
        ->patch(route('account.addresses.default', $second))
        ->assertRedirect();

    expect($first->refresh()->is_default)->toBeFalse()
        ->and($second->refresh()->is_default)->toBeTrue();
});
