<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SignOnTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.prefix' => '',
        ]);
        DB::purge('sqlite');

        $this->artisan('migrate');
    }

    public function test_only_the_first_registered_user_becomes_super_admin(): void
    {
        $this->signOn('first@example.test')->assertRedirect('login');
        $this->signOn('second@example.test')->assertRedirect('login');

        $this->assertDatabaseHas('users', ['email' => 'first@example.test', 'role' => 0]);
        $this->assertDatabaseHas('users', ['email' => 'second@example.test', 'role' => 1]);
    }

    private function signOn(string $email)
    {
        return $this->post('/sign-on', [
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => $email,
            'password' => 'password',
        ]);
    }
}
