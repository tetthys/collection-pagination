<?php

declare(strict_types=1);

namespace Tetthys\CollectionPagination\Core\Action;

/** Slice iterable efficiently */
function slice_iterable(iterable $iterable, int $offset, int $length): array
{
    if ($length <= 0) {
        return [];
    }

    if (\is_array($iterable)) {
        return \array_values(\array_slice($iterable, $offset, $length, false));
    }

    $out = [];
    $i = 0;
    $t = 0;

    foreach ($iterable as $v) {
        if ($i++ < $offset) {
            continue;
        }
        $out[] = $v;
        if (++$t >= $length) {
            break;
        }
    }

    return $out;
}
