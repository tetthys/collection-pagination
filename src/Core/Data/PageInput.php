<?php

declare(strict_types=1);

namespace Tetthys\CollectionPagination\Core\Data;

/** Input DTO */
final readonly class PageInput
{
    public function __construct(
        public int $total,
        public int $perPage,
        public int $page,
    ) {
        if ($total < 0) {
            throw new \InvalidArgumentException("total must be >= 0");
        }
    }
}
