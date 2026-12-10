<?php

namespace Several\Utm;

use Illuminate\Support\HtmlString;

/**
 * Keeps the first and the last touch of the current visitor.
 */
class UtmManager
{
    private ?Touch $first = null;

    private ?Touch $last = null;

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(private readonly array $config)
    {
    }

    /**
     * Record a new touch. The first one ever seen is kept as first touch;
     * every touch replaces the last one.
     */
    public function record(Touch $touch): void
    {
        $this->first ??= $touch;
        $this->last = $touch;
    }

    public function restore(?Touch $first, ?Touch $last): void
    {
        $this->first = $first ?? $last;
        $this->last = $last ?? $first;
    }

    public function first(): ?Touch
    {
        return $this->first;
    }

    public function last(): ?Touch
    {
        return $this->last;
    }

    public function has(): bool
    {
        return $this->last !== null;
    }

    /**
     * A parameter from the last touch (e.g. "utm_campaign" or "gclid").
     */
    public function get(string $name, ?string $default = null): ?string
    {
        return $this->last?->get($name, $default) ?? $default;
    }

    public function forget(): void
    {
        $this->first = null;
        $this->last = null;
    }

    /**
     * Flat array ready to save next to a lead: last-touch parameters plus
     * first-touch ones prefixed with "first_".
     *
     * @return array<string, string|null>
     */
    public function attributes(): array
    {
        $attributes = [];

        foreach ($this->config['parameters'] ?? [] as $name) {
            $attributes[$name] = $this->last?->get($name);
        }

        $attributes['landing_page'] = $this->last?->landingPage;
        $attributes['referrer'] = $this->last?->referrer;

        foreach ($this->config['parameters'] ?? [] as $name) {
            $attributes['first_'.$name] = $this->first?->get($name);
        }

        $attributes['first_landing_page'] = $this->first?->landingPage;
        $attributes['first_seen_at'] = $this->first?->at;

        return $attributes;
    }

    /**
     * Hidden inputs with every non-empty attribute, for lead forms.
     */
    public function hiddenInputs(): HtmlString
    {
        $prefix = (string) ($this->config['input_prefix'] ?? '');
        $html = '';

        foreach ($this->attributes() as $name => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $html .= sprintf(
                '<input type="hidden" name="%s" value="%s">',
                e($prefix.$name),
                e($value),
            );
        }

        return new HtmlString($html);
    }

    /**
     * @return array<string, mixed>
     */
    public function toCookiePayload(): array
    {
        return [
            'first' => $this->first?->toArray(),
            'last' => $this->last?->toArray(),
        ];
    }
}
