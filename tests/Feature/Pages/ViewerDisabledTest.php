<?php

namespace Tests\Feature\Pages;

use App\Models\Post;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The pages with the audit viewer turned off (AUDITOR_VIEWER_ENABLED=false): its routes do not exist, the histories
 * and last changes are still shown, without links to it.
 */
class ViewerDisabledTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication(): Application
    {
        $app = require Application::inferBasePath().'/bootstrap/app.php';
        // before the service provider of auditor-laravel reads it to register the viewer routes
        $app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
            $app['config']->set('auditor.viewer.enabled', false);
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    public function test_the_pages_show_the_audits_without_links_to_the_viewer(): void
    {
        $this->assertFalse(Route::has('auditor.index'));
        $post = Post::factory()->create(['title' => 'No viewer']);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('data-dh-auditor-history', false)
            ->assertDontSee('Audit Viewer')
            ->assertDontSee('/audit/', false)
            ->assertDontSee('href=""', false);
        $this->assertPageReads($response, 'drafted the post “No viewer”', 'Title set at creation by System, just now');
    }
}
