<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * The MCP server of the audit log over HTTP (/audit/mcp): a client authenticates with the Sanctum token of a user
 * (php artisan app:mcp-token) and reads as that user, without the redacted fields.
 */
class McpTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_client_without_token_is_asked_for_one(): void
    {
        $response = $this->mcp(null, ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list']);

        $response->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Bearer');
    }

    public function test_an_unknown_token_is_refused(): void
    {
        $this->mcp('1|not-a-token', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertUnauthorized();
    }

    public function test_a_viewer_is_forbidden(): void
    {
        $token = $this->token(User::factory()->create(['email' => 'viewer@blog.com']));

        // auditor.mcp.http.required_ability: the "readAuditWithMcp" gate, administrators and editors
        $this->mcp($token, ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertForbidden();
    }

    public function test_an_editor_reads_the_audit_log_without_the_redacted_fields(): void
    {
        $editor = User::factory()->create(['email' => 'editor@blog.com', 'role' => UserRole::Editor]);
        $token = $this->token($editor);
        $author = Author::factory()->create(['name' => 'Alice Martin', 'email' => 'alice@example.com']);
        $tag = Tag::factory()->create(['name' => 'before']);
        $this->actingAs($editor)->put(route('tags.update', $tag), ['name' => 'renamed in the form', 'color' => $tag->color])->assertRedirect();

        $tools = $this->resultOf($this->mcp($token, ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list']));
        $this->assertContains('search_entries', array_column($tools['tools'], 'name'));
        $this->assertContains('count_entries', array_column($tools['tools'], 'name'));

        $history = $this->resultOf($this->mcp($token, $this->tool('get_entity_history', ['entity' => 'Author', 'id' => (string) $author->id])));
        $this->assertFalse($history['isError'] ?? false);
        $this->assertStringContainsString('created author “Alice Martin”', (string) $history['content'][0]['text']);
        // redacted_fields: ['email'] (the address is not even in the audit table: #[Mask] stores "***")
        $this->assertSame('[redacted]', $history['structuredContent']['entries'][0]['changes']['email']['new'] ?? null);
        $this->assertStringNotContainsString('alice@example.com', (string) json_encode($history));

        $search = $this->resultOf($this->mcp($token, $this->tool('search_entries', ['values' => [['field' => 'email', 'value' => 'alice@example.com']]])));
        $this->assertTrue($search['isError']);

        // expose_extra_data: the route of the request can be searched
        $byRoute = $this->resultOf($this->mcp($token, $this->tool('search_entries', ['extraData' => ['route' => 'tags.update']])));
        $this->assertFalse($byRoute['isError'] ?? false, (string) json_encode($byRoute));
        $this->assertSame(['tags.update'], array_column(array_column($byRoute['structuredContent']['entries'], 'extra_data'), 'route'));
    }

    public function test_the_token_command_replaces_the_previous_token(): void
    {
        $editor = User::factory()->create(['email' => 'editor@blog.com', 'role' => UserRole::Editor]);
        $first = $this->token($editor);
        $second = $this->token($editor);

        $this->mcp($first, ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertUnauthorized();
        $this->mcp($second, ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertOk();
    }

    public function test_the_token_command_refuses_an_unknown_user(): void
    {
        $this->artisan('app:mcp-token', ['email' => 'nobody@blog.com'])->assertFailed();
    }

    /**
     * A new token of the user, made by app:mcp-token.
     */
    private function token(User $user): string
    {
        $this->assertSame(0, Artisan::call('app:mcp-token', ['email' => $user->email]));
        $this->assertSame(1, preg_match('/^(\d+\|\w{40,})$/m', Artisan::output(), $matches));

        return $matches[1];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function tool(string $name, array $arguments): array
    {
        return ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => $name, 'arguments' => (object) $arguments]];
    }

    /**
     * Posts a JSON-RPC message, as an MCP client: no session, no cookie, the token as a bearer.
     *
     * @param  array<string, mixed>  $message
     */
    private function mcp(?string $token, array $message): TestResponse
    {
        // a new application state per call: the guards keep the user of the previous request otherwise
        $this->app['auth']->forgetGuards();

        return $this->call('POST', '/audit/mcp', server: array_filter([
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json, text/event-stream',
            'HTTP_MCP_PROTOCOL_VERSION' => '2025-11-25',
            'HTTP_AUTHORIZATION' => $token === null ? null : 'Bearer '.$token,
        ]), content: json_encode($message, JSON_THROW_ON_ERROR));
    }

    /**
     * The "result" of an answer.
     *
     * @return array<string, mixed>
     */
    private function resultOf(TestResponse $response): array
    {
        $response->assertOk();
        $body = (string) $response->getContent();
        if (str_starts_with((string) $response->headers->get('Content-Type'), 'text/event-stream')) {
            preg_match('/^data: (.+)$/m', $body, $matches);
            $body = $matches[1] ?? '';
        }
        $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($decoded['result'] ?? null, $body);

        return $decoded['result'];
    }
}
