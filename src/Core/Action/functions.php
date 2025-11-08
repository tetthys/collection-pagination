<?php

declare(strict_types=1);

namespace Tetthys\CollectionPagination\Core\Action;

/**
 * Efficiently slices any iterable without forcing full materialization.
 * - Arrays use array_slice (O(k))
 * - Traversables are advanced lazily (O(n + k) with n=offset)
 *
 * @param iterable<mixed> $iterable
 * @return array<int,mixed>
 */
function slice_iterable(iterable $iterable, int $offset, int $length): array
{
    if ($length <= 0) {
        return [];
    }

    // Fast path: plain array
    if (\is_array($iterable)) {
        /** @var array $iterable */
        return \array_values(\array_slice($iterable, $offset, $length, false));
    }

    // Generic path: lazy skip + take
    $out = [];
    $i = 0;
    $taken = 0;

    foreach ($iterable as $value) {
        if ($i++ < $offset) {
            continue;
        }
        $out[] = $value;
        if (++$taken >= $length) {
            break;
        }
    }

    return $out;
}
