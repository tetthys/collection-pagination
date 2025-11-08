<?php

declare(strict_types=1);

namespace Tetthys\CollectionPagination\Core\Calc;

use Tetthys\CollectionPagination\Core\Data\PageInput;
use Tetthys\CollectionPagination\Core\Data\PageMeta;

/** Pure pagination math */
function compute_meta(PageInput $in): PageMeta
{
    $total = $in->total;

    $per = $in->perPage <= 0
        ? ($total > 0 ? $total : 1)
        : $in->perPage;

    $last = $total === 0
        ? 1
        : intdiv($total + ($per - 1), $per);

    $page = $in->page;
    if ($page < 1) {
        $page = 1;
    } elseif ($page > $last) {
        $page = $last;
    }

    if ($total === 0) {
        return new PageMeta($total, $per, 1, 1, 0, 0);
    }

    $offset = $per * ($page - 1);
    $remain = $total - $offset;
    $length = $remain > $per ? $per : ($remain > 0 ? $remain : 0);

    return new PageMeta($total, $per, $page, $last, $offset, $length);
}
