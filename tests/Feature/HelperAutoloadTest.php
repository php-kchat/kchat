<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use KChat\ActivityLog;
use KChat\NotificationsLog;
use KChat\SetStatus;
use Tests\TestCase;

class HelperAutoloadTest extends TestCase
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

    public function test_helper_classes_are_autoloaded_outside_public_index(): void
    {
        $this->assertTrue(class_exists(ActivityLog::class));
        $this->assertTrue(class_exists(NotificationsLog::class));
        $this->assertTrue(class_exists(SetStatus::class));
        $this->assertTrue(class_exists(\Settings::class));
    }

    public function test_login_writes_an_activity_entry(): void
    {
        $userId = $this->createUser('alice@example.test');

        $this->post('/login', ['email' => 'alice@example.test', 'password' => 'password'])
            ->assertOk();

        $this->assertAuthenticated();
        $this->assertDatabaseHas('activities', ['uid' => $userId, 'title' => 'Login']);
    }

    public function test_notification_page_marks_the_latest_notification_as_seen(): void
    {
        $userId = $this->createUser('bob@example.test');
        $this->actingAs(User::findOrFail($userId));

        // The first visit creates the status rows.
        $this->get('/notification')->assertOk();

        $notificationId = DB::table('notifications')->insertGetId([
            'uid' => $userId,
            'title' => 'Hello',
            'notification' => 'A new notification',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get('/notification')->assertOk();

        $this->assertDatabaseHas('status', [
            'uid' => $userId,
            'status' => 'notification',
            'seen' => $notificationId,
        ]);
    }

    private function createUser(string $email): int
    {
        return DB::table('users')->insertGetId([
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => $email,
            'password' => bcrypt('password'),
            'role' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
