<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WidgetAgentAssignmentTest extends TestCase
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

    public function test_new_chat_is_assigned_to_an_admin_of_the_department(): void
    {
        $this->createAgent('sales-user@example.test', 1, '["Sales"]');
        $this->createAgent('support-admin@example.test', 2, '["Support"]');
        $expected = $this->createAgent('sales-admin@example.test', 2, '["Sales"]');

        $this->assertChatIsAssignedTo($expected);
    }

    public function test_new_chat_falls_back_to_a_regular_user_of_the_department(): void
    {
        $this->createAgent('support-admin@example.test', 2, '["Support"]');
        $expected = $this->createAgent('sales-user@example.test', 1, '["Sales"]');

        $this->assertChatIsAssignedTo($expected);
    }

    private function assertChatIsAssignedTo(int $agentId): void
    {
        DB::table('chat_widgets')->insert([
            'token' => 'test-token',
            'title' => 'Widget',
            'department' => 'Sales',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->postJson('/widget/start-chat', [
            'token' => 'test-token',
            'visitor_uid' => 'visitor-1',
        ])->assertOk();

        $this->assertDatabaseHas('participants', ['user_id' => $agentId, 'status' => 'agent']);
        $this->assertDatabaseCount('participants', 2);
    }

    private function createAgent(string $email, int $role, string $department): int
    {
        return DB::table('users')->insertGetId([
            'first_name' => 'Test',
            'last_name' => 'Agent',
            'email' => $email,
            'password' => bcrypt('password'),
            'role' => $role,
            'status' => 'Active',
            'department' => $department,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
