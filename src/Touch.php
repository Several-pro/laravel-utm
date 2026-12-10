<?php

namespace Several\Utm;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use JsonSerializable;

/**
 * One visit that brought the visitor to the site: its tags, landing page,
 * referrer and time.
 *
 * @implements Arrayable<string, mixed>
 */
final class Touch implements Arrayable, JsonSerializable
{
    /**
     * @param  array<string, string>  $parameters
     */
    public function __construct(
        public readonly array $parameters,
        public readonly ?string $landingPage = null,
        public readonly ?string $referrer = null,
        public readonly ?string $at = null,
        public readonly bool $fromReferrer = false,
    ) {
    }

    /**
     * Build a touch from the tagged query string of a request, or from its
     * referrer when the link had no tags. Returns null when there is nothing
     * worth recording (internal navigation, direct visit, bots...).
     *
     * @param  array<int, string>  $tracked
     * @param  array<int, string>  $searchEngines
     */
    public static function fromRequest(Request $request, array $tracked, bool $captureReferrer, array $searchEngines = []): ?self
    {
        $parameters = [];

        foreach ($tracked as $name) {
            $value = $request->query($name);

            if (is_string($value) && trim($value) !== '') {
                $parameters[$name] = Str::limit(trim(strip_tags($value)), 255, '');
            }
        }

        $referrer = self::externalReferrer($request);
        $fromReferrer = false;

        if ($parameters === [] && $captureReferrer && $referrer !== null) {
            $fromReferrer = true;
            $host = (string) parse_url($referrer, PHP_URL_HOST);
            $isSearch = Str::contains($host, $searchEngines);

            $parameters = [
                'utm_source' => preg_replace('/^www\./', '', $host),
                'utm_medium' => $isSearch ? 'organic' : 'referral',
            ];
        }

        if ($parameters === []) {
            return null;
        }

        return new self(
            parameters: $parameters,
            landingPage: Str::limit($request->getPathInfo(), 255, ''),
            referrer: $referrer !== null ? Str::limit($referrer, 255, '') : null,
            at: now()->toIso8601String(),
            fromReferrer: $fromReferrer,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): ?self
    {
        $parameters = array_filter(
            (array) ($data['parameters'] ?? []),
            fn ($value, $key) => is_string($key) && is_scalar($value) && $value !== '',
            ARRAY_FILTER_USE_BOTH,
        );

        if ($parameters === []) {
            return null;
        }

        return new self(
            parameters: array_map('strval', $parameters),
            landingPage: isset($data['landing_page']) ? (string) $data['landing_page'] : null,
            referrer: isset($data['referrer']) ? (string) $data['referrer'] : null,
            at: isset($data['at']) ? (string) $data['at'] : null,
            fromReferrer: (bool) ($data['from_referrer'] ?? false),
        );
    }

    public function get(string $name, ?string $default = null): ?string
    {
        return $this->parameters[$name] ?? $default;
    }

    public function source(): ?string
    {
        return $this->get('utm_source') ?? ($this->hasClickId() ? $this->clickIdNetwork() : null);
    }

    public function medium(): ?string
    {
        return $this->get('utm_medium') ?? ($this->hasClickId() ? 'cpc' : null);
    }

    public function campaign(): ?string
    {
        return $this->get('utm_campaign');
    }

    public function hasClickId(): bool
    {
        return $this->clickIdNetwork() !== null;
    }

    /**
     * Ad network that added the click ID, if any.
     */
    public function clickIdNetwork(): ?string
    {
        return match (true) {
            isset($this->parameters['gclid']), isset($this->parameters['gbraid']), isset($this->parameters['wbraid']) => 'google',
            isset($this->parameters['fbclid']) => 'facebook',
            isset($this->parameters['msclkid']) => 'bing',
            isset($this->parameters['li_fat_id']) => 'linkedin',
            default => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'parameters' => $this->parameters,
            'landing_page' => $this->landingPage,
            'referrer' => $this->referrer,
            'at' => $this->at,
            'from_referrer' => $this->fromReferrer,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    private static function externalReferrer(Request $request): ?string
    {
        $referrer = $request->headers->get('referer');

        if (! is_string($referrer) || $referrer === '') {
            return null;
        }

        $host = parse_url($referrer, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return null;
        }

        $own = preg_replace('/^www\./', '', $request->getHost());
        $theirs = preg_replace('/^www\./', '', strtolower($host));

        return $theirs === $own ? null : $referrer;
    }
}
