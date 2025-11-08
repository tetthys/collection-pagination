<?php

declare(strict_types=1);

namespace Tetthys\CollectionPagination\Core\Data;

/**
 * Immutable input for pagination meta computation.
 */
final readonly class PageInput
{
    public function __construct(
        public int $total,
        public int $perPage,
        public int $page,
    ) {
        // Normalize negatives early to keep math simple.
        // (Other clamping is handled in Calc\compute_meta)
        if ($this->total < 0) {
            throw new \InvalidArgumentException('total must be >= 0');
        }
        // perPage/page may be <= 0 here by design (handled later).
    }
}
