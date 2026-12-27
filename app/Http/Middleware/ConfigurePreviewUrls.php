<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class ConfigurePreviewUrls
{
    public function handle(Request $request, Closure $next): Response
    {
        $origin = $this->previewOrigin($request);

        if ($origin) {
            $request->attributes->set('_fsmp_preview_origin', $origin);
            $this->applyOrigin($request, $origin);
        }

        $response = $next($request);

        if ($origin) {
            $this->useSameOriginUrls($response, $origin);
        }

        return $response;
    }

    private function applyOrigin(Request $request, string $origin): void
    {
        $scheme = parse_url($origin, PHP_URL_SCHEME);
        $host = parse_url($origin, PHP_URL_HOST);
        $port = parse_url($origin, PHP_URL_PORT) ?: ($scheme === 'https' ? 443 : 80);
        $authority = $host.($port === ($scheme === 'https' ? 443 : 80) ? '' : ':'.$port);

        // Livewire compares the request origin stored in component snapshots on updates.
        $request->headers->set('Host', $authority);
        $request->headers->set('X-Forwarded-Host', $authority);
        $request->headers->set('X-Forwarded-Proto', $scheme);
        $request->headers->set('X-Forwarded-Port', (string) $port);
        $request->server->set('HTTP_HOST', $authority);
        $request->server->set('SERVER_NAME', $host);
        $request->server->set('SERVER_PORT', (string) $port);
        $request->server->set('HTTPS', $scheme === 'https' ? 'on' : 'off');
        $request->server->set('REQUEST_SCHEME', $scheme);
        $request->server->set('HTTP_X_FORWARDED_HOST', $authority);
        $request->server->set('HTTP_X_FORWARDED_PROTO', $scheme);
        $request->server->set('HTTP_X_FORWARDED_PORT', (string) $port);

        URL::useOrigin($origin);
        URL::useAssetOrigin($origin);
        URL::forceScheme($scheme);
    }

    private function previewOrigin(Request $request): ?string
    {
        $configured = config('app.preview_url');

        if (is_string($configured) && $configured !== '') {
            $scheme = parse_url($configured, PHP_URL_SCHEME);
            $host = parse_url($configured, PHP_URL_HOST);

            return $scheme === 'https' && $host ? 'https://'.$host.(parse_url($configured, PHP_URL_PORT) ? ':'.parse_url($configured, PHP_URL_PORT) : '') : null;
        }

        $sandbox = config('app.preview_sandbox_id');
        $port = (int) config('app.preview_port', 8000);

        if (! is_string($sandbox) || ! preg_match('/^[a-z0-9-]+$/i', $sandbox) || $port < 1 || $port > 65535) {
            return null;
        }

        $expected = $port.'-'.strtolower($sandbox).'.e2b.app';
        $candidates = [
            $request->server('HTTP_HOST'),
            $request->header('Host'),
            $request->header('X-Original-Host'),
            $request->header('X-Forwarded-Host'),
            $request->header('X-Forwarded-Server'),
            parse_url((string) $request->header('Origin'), PHP_URL_HOST),
            parse_url((string) $request->header('Referer'), PHP_URL_HOST),
            ...$this->forwardedHosts((string) $request->header('Forwarded')),
        ];

        foreach ($candidates as $candidate) {
            if (! is_string($candidate)) {
                continue;
            }

            foreach (explode(',', $candidate) as $host) {
                $host = strtolower(trim($host));
                $authority = $host;
                if (str_contains($host, '://')) {
                    $authority = parse_url($host, PHP_URL_HOST) ?: $host;
                    if ($portNumber = parse_url($host, PHP_URL_PORT)) $authority .= ':'.$portNumber;
                }
                if ($authority === $expected || $authority === $expected.':443') {
                    return 'https://'.$expected;
                }
                $public = $this->publicPreviewHost($authority);
                if ($public) return 'https://'.$public;
            }
        }

        // Arena may replace Host without forwarding the browser hostname at all.
        $remote = (string) $request->server('REMOTE_ADDR', '');
        $host = strtolower($request->getHost());
        $isIp = filter_var($host, FILTER_VALIDATE_IP) !== false;
        $isInternalHost = in_array($host, ['localhost', '127.0.0.1', '0.0.0.0', '::1', 'e2b.local', 'e2b.app'], true)
            || str_ends_with($host, '.localhost') || str_ends_with($host, '.internal')
            || (! $isIp && ! str_contains($host, '.'))
            || ($isIp && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false);

        if ($remote !== '' && ! in_array($remote, ['127.0.0.1', '::1'], true) && $isInternalHost) {
            return 'https://'.$expected;
        }

        return null;
    }

    private function publicPreviewHost(string $authority): ?string
    {
        $host = parse_url('https://'.$authority, PHP_URL_HOST);
        if (! is_string($host) || filter_var($host, FILTER_VALIDATE_IP) !== false) return null;
        if (! preg_match('/^(?:[a-z0-9-]+\.)+(?:e2b\.app|e2b\.dev|arena\.ai|arena\.run)$/i', $host)) return null;
        $port = parse_url('https://'.$authority, PHP_URL_PORT);
        return $host.($port && $port !== 443 ? ':'.$port : '');
    }

    public function useSameOriginUrls(Response $response, string $origin): void
    {
        $origins = [$origin];
        $configured = config('app.url');
        if (is_string($configured) && preg_match('~^https?://(?:localhost|127\.0\.0\.1|0\.0\.0\.0|e2b\.local)(?::\d+)?$~i', $configured)) $origins[] = rtrim($configured, '/');

        $location = $response->headers->get('Location');
        if (is_string($location)) $response->headers->set('Location', $this->relativeLocation($location, $origins));

        $contentType = (string) $response->headers->get('Content-Type');
        if (! str_contains($contentType, 'text/html') && ! str_contains($contentType, 'application/json')) return;
        $content = $response->getContent();
        if (! is_string($content)) return;
        if (str_contains($contentType, 'application/json')) {
            if (! str_contains($content, '"redirect"')) return;
            $data = json_decode($content);
            if (! is_object($data) || ! isset($data->components) || ! is_array($data->components)) return;
            if ($this->relativeRedirects($data->components, $origins)) {
                $response->setContent(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));
            }
            return;
        }
        foreach ($origins as $candidate) {
            $content = str_replace($candidate.'/', '/', $content);
            $escaped = str_replace('/', '\\/', $candidate.'/');
            $content = str_replace($escaped, '\\/', $content);
        }
        $response->setContent($content);
    }

    private function relativeLocation(string $location, array $origins): string
    {
        foreach ($origins as $candidate) {
            if ($location === $candidate) return '/';
            if (str_starts_with($location, $candidate.'/')) return substr($location, strlen($candidate));
        }
        return $location;
    }

    private function relativeRedirects(array $components, array $origins): bool
    {
        $changed = false;
        foreach ($components as $component) {
            if (! is_object($component) || ! isset($component->effects) || ! is_object($component->effects)) continue;
            $redirect = $component->effects->redirect ?? null;
            if (! is_string($redirect)) continue;
            $relative = $this->relativeLocation($redirect, $origins);
            if ($relative !== $redirect) {
                $component->effects->redirect = $relative;
                $changed = true;
            }
        }
        return $changed;
    }

    /** @return list<string> */
    private function forwardedHosts(string $header): array
    {
        preg_match_all('/(?:^|[,;])\s*host\s*=\s*"?([^";,\s]+)"?/i', $header, $matches);

        return $matches[1];
    }
}
