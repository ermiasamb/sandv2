<?php

namespace Tests\Feature;

use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\Vite as ViteFacade;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PreviewRenderingTest extends TestCase
{
    private const ORIGIN = 'https://8000-test-sandbox.e2b.app';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.preview_url' => null,
            'app.preview_sandbox_id' => 'test-sandbox',
            'app.preview_port' => 8000,
        ]);

        $this->app->instance(Vite::class, new class extends Vite
        {
            public function isRunningHot()
            {
                return false;
            }

            protected function manifest($buildDirectory)
            {
                $manifest = [];

                foreach (['admin', 'portal'] as $panel) {
                    $source = "resources/css/filament/{$panel}/theme.css";
                    $manifest[$source] = [
                        'file' => "assets/{$panel}-theme-test.css",
                        'src' => $source,
                        'isEntry' => true,
                    ];
                }

                return $manifest;
            }
        });
        ViteFacade::clearResolvedInstance();
    }

    public static function panels(): iterable
    {
        yield 'admin' => ['admin'];
        yield 'portal' => ['portal'];
    }

    #[DataProvider('panels')]
    public function test_private_preview_proxy_uses_public_urls_for_theme_filament_and_livewire(string $panel): void
    {
        $response = $this->withServerVariables([
            'HTTP_HOST' => 'localhost:8000',
            'REMOTE_ADDR' => '10.12.0.50',
        ])->get("/{$panel}/login");

        $this->assertPanelAssets($response->getContent(), $panel, self::ORIGIN);
        $response->assertOk();
        $response->assertDontSee('http://localhost:8000', false);
        $this->assertSame(self::ORIGIN, request()->getSchemeAndHttpHost());
    }

    public static function proxyHeaders(): iterable
    {
        yield 'forwarded host' => [['HTTP_X_FORWARDED_HOST' => '8000-test-sandbox.e2b.app', 'HTTP_X_FORWARDED_PROTO' => 'https']];
        yield 'original host' => [['HTTP_X_ORIGINAL_HOST' => '8000-test-sandbox.e2b.app']];
        yield 'standard forwarded host' => [['HTTP_FORWARDED' => 'for=192.0.2.1;proto=https;host="8000-test-sandbox.e2b.app:443"']];
        yield 'origin header' => [['HTTP_ORIGIN' => 'https://8000-test-sandbox.e2b.app']];
        yield 'referer header' => [['HTTP_REFERER' => 'https://8000-test-sandbox.e2b.app/portal']];
    }

    #[DataProvider('proxyHeaders')]
    public function test_preview_host_headers_recover_the_public_origin(array $headers): void
    {
        $response = $this->withServerVariables([
            'HTTP_HOST' => 'localhost:8000',
            'REMOTE_ADDR' => '127.0.0.1',
            ...$headers,
        ])->get('/portal/login');

        $response->assertOk();
        $this->assertPanelAssets($response->getContent(), 'portal', self::ORIGIN);
    }

    public function test_preview_redirects_keep_the_public_origin(): void
    {
        $this->withServerVariables(['HTTP_HOST' => 'localhost:8000', 'REMOTE_ADDR' => '10.12.0.50']);

        $this->get('/')->assertRedirect('/admin');
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/portal')->assertRedirect('/portal/login');
    }

    public function test_local_requests_keep_their_own_origin(): void
    {
        $response = $this->withServerVariables([
            'HTTP_HOST' => 'localhost:8000',
            'REMOTE_ADDR' => '127.0.0.1',
        ])->get('/admin/login');

        $response->assertOk();
        $this->assertPanelAssets($response->getContent(), 'admin', 'http://localhost:8000');
        $response->assertDontSee(self::ORIGIN, false);
    }

    public function test_explicit_preview_origin_is_used_without_a_sandbox_id(): void
    {
        config(['app.preview_url' => 'https://preview.example.test', 'app.preview_sandbox_id' => null]);

        $response = $this->withServerVariables([
            'HTTP_HOST' => 'localhost:8000',
            'REMOTE_ADDR' => '127.0.0.1',
        ])->get('/admin/login');

        $response->assertOk();
        $this->assertPanelAssets($response->getContent(), 'admin', 'https://preview.example.test');
    }

    public function test_arena_forwarded_host_is_used_for_snapshot_but_assets_stay_same_origin(): void
    {
        $origin = 'https://8000-test-sandbox.arena.ai';
        $response = $this->withServerVariables(['HTTP_HOST' => 'localhost:8000', 'HTTP_X_FORWARDED_HOST' => '8000-test-sandbox.arena.ai', 'HTTP_X_FORWARDED_PROTO' => 'https', 'REMOTE_ADDR' => '127.0.0.1'])->get('/admin/login');
        $response->assertOk(); $this->assertPanelAssets($response->getContent(), 'admin', $origin);
    }

    public function test_livewire_json_redirects_use_the_browser_origin_without_modifying_other_data(): void
    {
        $response = new \Symfony\Component\HttpFoundation\JsonResponse([
            'components' => [['effects' => ['redirect' => self::ORIGIN.'/admin', 'data' => (object) ['redirect' => self::ORIGIN.'/unchanged', 'empty' => (object) []]]], ['effects' => ['redirect' => 'https://example.test/external']]],
            'assets' => [],
        ]);

        app(\App\Http\Middleware\ConfigurePreviewUrls::class)->useSameOriginUrls($response, self::ORIGIN);

        $data = json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('/admin', $data['components'][0]['effects']['redirect']);
        $this->assertSame('https://example.test/external', $data['components'][1]['effects']['redirect']);
        $this->assertSame(self::ORIGIN.'/unchanged', $data['components'][0]['effects']['data']['redirect']);
        $this->assertStringContainsString('"empty":{}', $response->getContent());
        $this->assertSame([], $data['assets']);
    }

    private function assertPanelAssets(string $html, string $panel, string $origin): void
    {
        $assetOrigin = str_starts_with($origin, 'https://') ? '' : $origin;
        $this->assertStringContainsString('href="'.$assetOrigin.'/build/assets/'.$panel.'-theme-test.css"', $html);
        $this->assertStringContainsString($assetOrigin.'/js/filament/filament/app.js', $html);
        $this->assertMatchesRegularExpression('~'.preg_quote($assetOrigin, '~').'/livewire-[a-f0-9]+/livewire\.js~', $html);
        $this->assertMatchesRegularExpression('~data-update-uri="'.preg_quote($assetOrigin, '~').'/livewire-[a-f0-9]+/update"~', $html);
        $this->assertStringContainsString('/css/fonts.css', $html);
        if ($assetOrigin === '') $this->assertStringNotContainsString($origin.'/build/', $html);

        $this->assertSame(1, preg_match('/wire:snapshot="([^"]+)"/', $html, $matches));
        $snapshot = json_decode(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($origin, $snapshot['memo']['origin']);
    }
}
