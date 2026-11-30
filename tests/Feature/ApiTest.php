<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function customer(): User
    {
        return User::factory()->create(['role' => 'customer']);
    }

    private function authenticate(User $user): self
    {
        // Each API request in production starts with fresh guards; mimic that here
        // so switching users inside one test does not reuse a cached guard user.
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('test-token')->plainTextToken);
    }

    private function food(array $overrides = []): Food
    {
        return Food::create(array_merge([
            'name' => 'Test Food',
            'description' => 'A test item',
            'price' => 10,
            'category' => 'Main Course',
            'available' => true,
        ], $overrides));
    }

    public function test_registration_issues_token_and_never_exposes_password(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'New Student',
            'email' => 'new@university.edu',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']])
            ->assertJsonPath('user.role', 'customer')
            ->assertJsonMissingPath('user.password');

        $this->assertDatabaseHas('users', ['email' => 'new@university.edu', 'role' => 'customer']);
        $this->assertNotEquals('password123', User::where('email', 'new@university.edu')->first()->password);
    }

    public function test_login_and_logout_work_with_tokens(): void
    {
        $user = User::factory()->create([
            'email' => 'login@university.edu',
            'password' => Hash::make('password123'),
        ]);

        $this->postJson('/api/login', ['email' => 'wrong@university.edu', 'password' => 'password123'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $token = $this->postJson('/api/login', [
            'email' => 'login@university.edu',
            'password' => 'password123',
        ])->assertOk()->assertJsonStructure(['token'])->json('token');

        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('id', $user->id);

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // A fresh request with the deleted token must be rejected.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_menu_is_public_but_only_admins_can_change_it(): void
    {
        $this->food();

        $this->getJson('/api/foods')->assertOk()->assertJsonCount(1);

        $this->postJson('/api/foods', ['name' => 'Nope', 'price' => 5])
            ->assertUnauthorized();

        $this->authenticate($this->customer())
            ->postJson('/api/foods', ['name' => 'Nope', 'price' => 5])
            ->assertForbidden();
    }

    public function test_admin_can_perform_full_food_crud(): void
    {
        $this->authenticate($this->admin());

        $foodId = $this->postJson('/api/foods', [
            'name' => 'Pizza Margherita',
            'description' => 'Tomato and mozzarella',
            'price' => 8.50,
            'category' => 'Main Course',
            'available' => true,
        ])->assertCreated()->assertJsonPath('name', 'Pizza Margherita')->json('id');

        $this->getJson("/api/foods/{$foodId}")->assertOk()->assertJsonPath('id', $foodId);

        $this->putJson("/api/foods/{$foodId}", ['price' => 9.00])
            ->assertOk()
            ->assertJsonPath('price', '9.00');

        $this->deleteJson("/api/foods/{$foodId}")->assertOk();
        $this->getJson("/api/foods/{$foodId}")->assertNotFound();
    }

    public function test_food_validation_rejects_bad_payloads(): void
    {
        $this->authenticate($this->admin())
            ->postJson('/api/foods', ['name' => '', 'price' => -5])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'price']);
    }

    public function test_user_crud_and_authorization_rules(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $other = $this->customer();

        $this->authenticate($customer)->getJson('/api/users')->assertForbidden();
        $this->authenticate($admin)->getJson('/api/users')->assertOk()->assertJsonCount(3);

        $newId = $this->authenticate($admin)->postJson('/api/users', [
            'name' => 'Sara Student',
            'email' => 'sara@university.edu',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'customer',
        ])->assertCreated()->assertJsonPath('role', 'customer')->assertJsonMissingPath('password')->json('id');

        $this->authenticate($admin)->getJson("/api/users/{$newId}")->assertOk()->assertJsonMissingPath('password');

        $this->authenticate($customer)->putJson("/api/users/{$other->id}", ['name' => 'Hacked'])
            ->assertForbidden();

        // A customer may edit their own account but cannot promote themselves.
        $this->authenticate($customer)->putJson("/api/users/{$customer->id}", [
            'name' => 'Renamed Student',
            'role' => 'admin',
        ])->assertOk()->assertJsonPath('role', 'customer');

        $this->authenticate($admin)->deleteJson("/api/users/{$newId}")->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $newId]);

        // Admins cannot delete their own account.
        $this->authenticate($admin)->deleteJson("/api/users/{$admin->id}")->assertForbidden();
    }

    public function test_order_crud_calculates_total_and_respects_ownership(): void
    {
        $food = $this->food(['price' => 10]);
        $customer = $this->customer();
        $other = $this->customer();

        $orderId = $this->authenticate($customer)->postJson('/api/orders', [
            'items' => [
                ['food_id' => $food->id, 'quantity' => 2],
            ],
            'status' => 'pending',
        ])->assertCreated()
            ->assertJsonPath('total', '20.00')
            ->assertJsonPath('items.0.subtotal', '20.00')
            ->json('id');

        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderId,
            'food_id' => $food->id,
            'quantity' => 2,
            'unit_price' => 10,
        ]);

        $this->authenticate($customer)->getJson('/api/orders')->assertOk()->assertJsonCount(1);
        $this->authenticate($other)->getJson('/api/orders')->assertOk()->assertJsonCount(0);
        $this->authenticate($other)->getJson("/api/orders/{$orderId}")->assertForbidden();

        $this->authenticate($customer)->getJson("/api/orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('user.id', $customer->id);

        $this->authenticate($customer)->putJson("/api/orders/{$orderId}", ['status' => 'preparing'])
            ->assertOk()
            ->assertJsonPath('status', 'preparing');

        $this->authenticate($customer)->deleteJson("/api/orders/{$orderId}")->assertOk();
        $this->assertDatabaseMissing('orders', ['id' => $orderId]);
        $this->assertDatabaseMissing('order_items', ['order_id' => $orderId]);
    }

    public function test_order_validation_checks_foreign_keys_and_availability(): void
    {
        $food = $this->food(['available' => false]);
        $customer = $this->customer();

        $this->authenticate($customer)->postJson('/api/orders', [
            'items' => [['food_id' => 99999, 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('items.0.food_id');

        $this->authenticate($customer)->postJson('/api/orders', [
            'items' => [['food_id' => $food->id, 'quantity' => 0]],
        ])->assertUnprocessable()->assertJsonValidationErrors('items.0.quantity');

        $this->authenticate($customer)->postJson('/api/orders', [
            'items' => [['food_id' => $food->id, 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('items');
    }

    public function test_admin_can_place_order_for_another_user(): void
    {
        $food = $this->food(['price' => 4.25]);
        $customer = $this->customer();

        $this->authenticate($this->admin())->postJson('/api/orders', [
            'user_id' => $customer->id,
            'items' => [['food_id' => $food->id, 'quantity' => 3]],
        ])->assertCreated()
            ->assertJsonPath('user.id', $customer->id)
            ->assertJsonPath('total', '12.75');

        $this->assertDatabaseHas('orders', ['user_id' => $customer->id, 'total' => 12.75]);
    }

    public function test_deleting_a_food_keeps_old_order_item_history(): void
    {
        $food = $this->food(['name' => 'Old Burger', 'price' => 6]);
        $order = Order::create(['user_id' => $this->customer()->id, 'status' => 'pending', 'total' => 6]);
        $order->items()->create([
            'food_id' => $food->id,
            'food_name' => $food->name,
            'quantity' => 1,
            'unit_price' => 6,
        ]);

        $food->delete();

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'food_id' => null,
            'food_name' => 'Old Burger',
        ]);
    }
}
