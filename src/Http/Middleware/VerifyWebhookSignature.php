<?php

declare(strict_types=1);

namespace Airbox\Laravel\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets an event through only when its Standard Webhooks signature matches the secret and the time is fresh.
 */
final class VerifyWebhookSignature
{
    /**
     * @throws \RuntimeException When `AIRBOX_WEBHOOK_SECRET` is not set or is not a `whsec_` secret.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = $this->key((string) config('airbox.webhook.secret'));

        $id = (string) $request->header('webhook-id', '');
        $timestamp = (string) $request->header('webhook-timestamp', '');
        $signatures = (string) $request->header('webhook-signature', '');

        if ($id === '' || $timestamp === '' || $signatures === '' || ! ctype_digit($timestamp)) {
            return $this->refuse();
        }

        $tolerance = (int) config('airbox.webhook.tolerance', 300);

        if (abs(time() - (int) $timestamp) > $tolerance) {
            return $this->refuse();
        }

        $expected = base64_encode(hash_hmac('sha256', $id.'.'.$timestamp.'.'.$request->getContent(), $key, true));

        foreach (explode(' ', $signatures) as $candidate) {
            [$version, $signature] = array_pad(explode(',', $candidate, 2), 2, '');

            if ($version === 'v1' && hash_equals($expected, $signature)) {
                return $next($request);
            }
        }

        return $this->refuse();
    }

    private function key(string $secret): string
    {
        if ($secret === '') {
            throw new \RuntimeException('Set AIRBOX_WEBHOOK_SECRET to the signing secret of your webhook, it starts with whsec_.');
        }

        $key = base64_decode(str_starts_with($secret, 'whsec_') ? substr($secret, 6) : $secret, true);

        if ($key === false || $key === '') {
            throw new \RuntimeException('AIRBOX_WEBHOOK_SECRET is not a valid signing secret. Copy it again from the Airbox area, it starts with whsec_.');
        }

        return $key;
    }

    private function refuse(): Response
    {
        return response('', 400);
    }
}
