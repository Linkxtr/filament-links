<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Linkxtr\FilamentLinks\DTOs\CachedLink;
use Linkxtr\FilamentLinks\Exceptions\LinkExpiredException;
use Linkxtr\FilamentLinks\Exceptions\LinkLimitReachedException;
use Linkxtr\FilamentLinks\Exceptions\LinkNotFoundException;
use Linkxtr\FilamentLinks\Exceptions\LinkPasswordRequiredException;
use Linkxtr\FilamentLinks\Jobs\ProcessLinkClickJob;
use Linkxtr\FilamentLinks\Services\LinkRedirectionEngine;

final class RedirectController extends Controller
{
    public function __invoke(
        string $slug,
        Request $request,
        LinkRedirectionEngine $engine
    ): RedirectResponse|Response {
        try {
            $cachedLink = $engine->resolveBySlug($slug);
            $destinationUrl = $engine->resolveDestinationUrl($cachedLink, $request);
        } catch (LinkNotFoundException $exception) {
            abort(404, $exception->getMessage());
        } catch (LinkExpiredException|LinkLimitReachedException $exception) {
            abort(410, $exception->getMessage());
        } catch (LinkPasswordRequiredException) {
            return response()->view('filament-links::password-challenge', [
                'slug' => $slug,
            ], 403);
        }

        $this->dispatchClickLoggingJob($cachedLink, $request);

        return redirect()->away($destinationUrl, $cachedLink->redirectType);
    }

    private function dispatchClickLoggingJob(CachedLink $cachedLink, Request $request): void
    {
        $rawAppKey = config('app.key');
        $appKey = is_string($rawAppKey) ? $rawAppKey : 'default-salt';
        $salt = $appKey.'-'.date('Y-m');
        $clientIp = $request->ip() ?? '127.0.0.1';
        $ipHash = hash_hmac('sha256', $clientIp, $salt);

        /** @var array<string, mixed> $headers */
        $headers = $request->headers->all();

        $referrer = $request->header('referer');
        $referrerUrl = is_string($referrer) ? $referrer : null;

        $payload = [
            'link_id' => $cachedLink->id,
            'ip_hash' => $ipHash,
            'user_agent' => $request->userAgent(),
            'headers' => $headers,
            'referrer' => $referrerUrl,
            'clicked_at' => now()->toIso8601String(),
        ];

        $job = new ProcessLinkClickJob($payload);

        /** @var string|null $queueConnection */
        $queueConnection = config('filament-links.queue.connection');
        if ($queueConnection !== null) {
            $job->onConnection($queueConnection);
        }

        /** @var string|null $queueName */
        $queueName = config('filament-links.queue.queue');
        if ($queueName !== null) {
            $job->onQueue($queueName);
        }

        dispatch($job);
    }
}
