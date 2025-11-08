<?php

declare(strict_types=1);

namespace Tetthys\CollectionPagination\Core\Data;

/** Computed pagination result */
final readonly class PageMeta
{
    public function __construct(
        public int $total,
        public int $perPage,
        public int $page,
        public int $lastPage,
        public int $offset,
        public int $length,
    ) {}
}
