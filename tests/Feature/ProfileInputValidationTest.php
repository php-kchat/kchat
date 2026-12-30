<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProfileInputValidationTest extends TestCase
{
    public function test_profile_update_ignores_unlisted_role_fields(): void
    {
        require_once base_path('bootstrap/Activity.php');

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.prefix' => '',
        ]);
        DB::purge('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email');
            $table->string('password');
            $table->string('phone')->nullable();
            $table->string('department')->nullable();
            $table->string('about')->nullable();
            $table->string('photo')->nullable();
            $table->integer('role')->default(1);
            $table->timestamps();
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('uid');
            $table->string('title');
            $table->string('notification');
            $table->timestamps();
        });

        $userId = DB::table('users')->insertGetId([
            'first_name' => 'Mallory',
            'last_name' => 'User',
            'email' => 'mallory@example.test',
            'password' => bcrypt('password'),
            'photo' => '/missing-profile-validation-image.png',
            'role' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs(User::findOrFail($userId))
            ->post('/profile', [
                'first_name' => 'Mallory',
                'last_name' => 'User',
                'email' => 'mallory@example.test',
                'about' => 'Updated profile',
                'Role' => '0',
            ])
            ->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $userId,
            'role' => 1,
            'about' => 'Updated profile',
        ]);
    }
}
