<?php

namespace Tests\Feature\Server;

use App\Http\Requests\Admin\ServerSave;
use App\Models\Server;
use App\Models\User;
use App\Services\ServerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class NodeCompatibilityTest extends TestCase
{
    public function test_mieru_accepts_a_blank_pattern_but_still_checks_non_null_values(): void
    {
        $request = ServerSave::create('/', 'POST', ['type' => 'mieru']);
        $rule = $request->rules()['protocol_settings.traffic_pattern'];
        foreach ([null, '', 'YWJj'] as $pattern) {
            $this->assertTrue(Validator::make(['pattern' => $pattern], ['pattern' => $rule])->passes());
        }
        $this->assertFalse(Validator::make(['pattern' => 42], ['pattern' => $rule])->passes());
    }

    public function test_only_naive_receives_email_and_uuid_as_proxy_password(): void
    {
        config(['database.default' => 'node_test', 'database.connections.node_test' => [
            'driver' => 'sqlite', 'database' => ':memory:',
        ]]);
        $table = (new User())->getTable();
        DB::statement("CREATE TABLE $table (id INTEGER, group_id INTEGER, uuid TEXT, email TEXT,
            password TEXT, speed_limit INTEGER, device_limit INTEGER, u INTEGER DEFAULT 0,
            d INTEGER DEFAULT 0, transfer_enable INTEGER DEFAULT 10, expired_at INTEGER, banned INTEGER DEFAULT 0)");
        DB::table($table)->insert([
            'id' => 1, 'group_id' => 3, 'uuid' => 'proxy-uuid',
            'email' => 'test@example.org', 'password' => 'unrelated-login-hash',
        ]);
        $node = new Server(['type' => Server::TYPE_NAIVE, 'group_ids' => [3]]);
        $naive = ServerService::getAvailableUsers($node)->sole();
        $this->assertSame('test@example.org', $naive->email);
        $this->assertSame('proxy-uuid', $naive->password);
        $node->type = 'vless';
        $other = ServerService::getAvailableUsers($node)->sole();
        $this->assertObjectNotHasProperty('email', $other);
        $this->assertObjectNotHasProperty('password', $other);
    }
}
