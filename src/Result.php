<?php

namespace PerfWatch\Laravel;

use ArrayAccess;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use JsonSerializable;
use LogicException;

/**
 * One answer from PerfWatch. Read it like an array: $result['metrics']['lcp']['lcp_p75_ms'].
 *
 * @implements ArrayAccess<string, mixed>
 * @implements Arrayable<string, mixed>
 */
final class Result implements Arrayable, ArrayAccess, JsonSerializable
{
    /** @param array<string, mixed> $data */
    public function __construct(
        public readonly array $data,
        /** When PerfWatch worked the figures out. */
        public readonly ?CarbonImmutable $generatedAt = null,
        /** True when PerfWatch couldn't be reached and these are the last known figures. */
        public readonly bool $stale = false,
    ) {}

    /** Read a nested value with dots, such as metrics.lcp.rating. */
    public function get(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->data, $key, $default);
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->data[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->data[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new LogicException('PerfWatch results are read-only.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new LogicException('PerfWatch results are read-only.');
    }

    public function toArray(): array
    {
        return $this->data;
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->data;
    }
}
