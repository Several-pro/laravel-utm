<?php

namespace Several\Utm\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Several\Utm\Touch;
use Several\Utm\UtmManager;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reads the stored touches, records a new one when the visit comes from a
 * tagged link or another site, and keeps everything in a cookie.
 */
class CaptureUtm
{
    public function __construct(private readonly UtmManager $utm)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $config = config('utm');
        $cookieName = $config['cookie']['name'];

        $this->restore($request->cookie($cookieName));

        $touch = null;

        if ($request->isMethod('GET') && ! $request->ajax() && ! $request->prefetch()) {
            $touch = Touch::fromRequest(
                $request,
                $config['parameters'],
                (bool) $config['capture_referrer'],
                $config['search_engines'] ?? [],
            );
        }

        // A plain referral never overrides a stored touch: only tagged links do.
        if ($touch !== null && $touch->fromReferrer && $this->utm->has()) {
            $touch = null;
        }

        if ($touch !== null) {
            $this->utm->record($touch);
        }

        $response = $next($request);

        if ($touch !== null) {
            $response->headers->setCookie(Cookie::create(
                $cookieName,
                json_encode($this->utm->toCookiePayload(), JSON_UNESCAPED_SLASHES),
                now()->addMinutes($config['cookie']['lifetime']),
                config('session.path', '/'),
                config('session.domain'),
                config('session.secure'),
                true,
                false,
                config('session.same_site', 'lax'),
            ));
        }

        return $response;
    }

    private function restore(mixed $raw): void
    {
        if (! is_string($raw) || $raw === '') {
            return;
        }

        $data = json_decode($raw, true);

        if (! is_array($data)) {
            return;
        }

        $this->utm->restore(
            is_array($data['first'] ?? null) ? Touch::fromArray($data['first']) : null,
            is_array($data['last'] ?? null) ? Touch::fromArray($data['last']) : null,
        );
    }
}
