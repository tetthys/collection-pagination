<?php

declare(strict_types=1);

namespace Tetthys\CollectionPagination\Core\Calc;

use Tetthys\CollectionPagination\Core\Data\PageInput;
use Tetthys\CollectionPagination\Core\Data\PageMeta;

/**
 * Pure math for pagination.
 * - perPage <= 0  => show all on a single page
 * - page out of range => clamp to [1, lastPage]
 */
function compute_meta(PageInput $in): PageMeta
{
    $total = $in->total;

    // Normalize perPage: show-all when <= 0
    $perPage = ($in->perPage <= 0)
        ? max($total, 1) // keep >0; if empty, 1 to make lastPage=1
        : $in->perPage;

    // Derive last page (minimum 1)
    $lastPage = max((int)\ceil($total / $perPage), 1);

    // Clamp page to [1, lastPage]
    $page = $in->page;
    if ($page < 1) {
        $page = 1;
    } elseif ($page > $lastPage) {
        $page = $lastPage;
    }

    // Offset/length for current page
    $offset = ($total === 0) ? 0 : ($perPage * ($page - 1));
    $length = ($total === 0) ? 0 : \min($perPage, \max($total - $offset, 0));

    return new PageMeta(
        total: $total,
        perPage: $perPage,
        page: $page,
        lastPage: $lastPage,
        offset: $offset,
        length: $length,
    );
}
