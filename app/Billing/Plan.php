<?php

namespace App\Billing;

final class Plan
{
    /**
     * @param  array<string, int>  $prices
     * @param  list<string>  $features
     * @param  array<string, int|null>  $limits
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $description,
        public readonly array $prices,
        public readonly array $features,
        public readonly array $limits,
    ) {}

    /**
     * @param  array<string, mixed>  $config
     */
    public static function fromConfig(string $key, array $config): self
    {
        return new self(
            $key,
            $config['name'] ?? ucfirst($key),
            $config['description'] ?? '',
            $config['prices'] ?? [],
            $config['features'] ?? [],
            $config['limits'] ?? [],
        );
    }

    public function price(string $interval): int
    {
        return (int) ($this->prices[$interval] ?? 0);
    }

    public function isFree(): bool
    {
        return array_sum($this->prices) === 0;
    }

    public function limit(string $key): ?int
    {
        return array_key_exists($key, $this->limits) ? $this->limits[$key] : null;
    }
}
