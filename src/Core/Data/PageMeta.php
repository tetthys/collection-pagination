<?php

declare(strict_types=1);

namespace Tetthys\CollectionPagination\Core\Data;

/**
 * Result of pagination math.
 */
final readonly class PageMeta
{
    public function __construct(
        public int $total,     // total items
        public int $perPage,   // normalized per-page (>0; "show-all" becomes total or 1 if empty)
        public int $page,      // clamped current page (>=1 and <= lastPage)
        public int $lastPage,  // at least 1
        public int $offset,    // 0-based slice offset
        public int $length,    // slice length for current page
    ) {}
}
