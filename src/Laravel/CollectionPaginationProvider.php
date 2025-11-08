<?php

declare(strict_types=1);

namespace Tetthys\CollectionPagination\Laravel;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\ServiceProvider;
use Tetthys\CollectionPagination\Core\Data\PageInput;
use function Tetthys\CollectionPagination\Core\Calc\compute_meta;
use function Tetthys\CollectionPagination\Core\Action\slice_iterable;

/** Registers Collection::paginate() */
final class CollectionPaginationProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        if (Collection::hasMacro('paginate')) {
            return;
        }

        Collection::macro('paginate', function (
            ?int $perPage = 15,
            ?int $page = null,
            array $options = []
        ): LengthAwarePaginator {
            /** @var \Illuminate\Support\Collection $this */

            $pageName = $options['pageName'] ?? 'page';
            $resolved = $page ?? Paginator::resolveCurrentPage($pageName);
            $total = $this->count();

            $meta = compute_meta(
                new PageInput(
                    total: $total,
                    perPage: (int) ($perPage ?? 15),
                    page: (int) ($resolved ?: 1),
                )
            );

            $items = $meta->length > 0 && $total > 0
                ? slice_iterable($this->all(), $meta->offset, $meta->length)
                : [];

            $p = new LengthAwarePaginator(
                items: $items,
                total: $meta->total,
                perPage: $meta->perPage,
                currentPage: $meta->page,
                options: [
                    'path' => $options['path'] ?? request()->url(),
                    'pageName' => $pageName,
                    'fragment' => $options['fragment'] ?? null,
                ]
            );

            $q = array_merge(request()->query(), $options['query'] ?? []);
            unset($q[$pageName]);

            if ($q !== []) {
                $p->appends($q);
            }

            return $p;
        });
    }
}
