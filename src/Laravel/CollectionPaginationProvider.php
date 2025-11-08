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

/**
 * Service provider that registers Collection::paginate() macro.
 * The macro delegates pagination math/slicing to a functional core:
 *   - Data:    PageInput (immutable value object)
 *   - Compute: compute_meta()
 *   - Action:  slice_iterable() on raw array payload
 *
 * No default view is set to keep test environment minimal.
 */
final class CollectionPaginationProvider extends ServiceProvider
{
    public function register(): void
    {
        // No container bindings required.
    }

    public function boot(): void
    {
        if (Collection::hasMacro('paginate')) {
            return;
        }

        Collection::macro(
            'paginate',
            /**
             * Paginate an in-memory Collection like Eloquent's paginate().
             *
             * @param int|null $perPage Items per page; <=0 renders all items in a single page.
             * @param int|null $page    Current page; resolves from request() if null.
             * @param array    $options [
             *   'path' => string,     // Base path for links (defaults to current URL)
             *   'pageName' => string, // Query param name for page (default: 'page')
             *   'fragment' => string, // URL fragment
             *   'query' => array,     // Extra query params to append to links
             * ]
             */
            function (
                ?int $perPage = 15,
                ?int $page = null,
                array $options = []
            ): LengthAwarePaginator {
                /** @var \Illuminate\Support\Collection $this */
                // ---- Read/Resolve (Action boundary) -----------------------------------------
                $pageName = $options['pageName'] ?? 'page';
                $resolvedPage = $page ?? Paginator::resolveCurrentPage($pageName);
                $total = $this->count();

                // ---- Data -------------------------------------------------------------------
                $input = new PageInput(
                    total: $total,
                    perPage: (int) ($perPage ?? 15),
                    page: (int) ($resolvedPage ?: 1),
                );

                // ---- Compute ----------------------------------------------------------------
                $meta = compute_meta($input);

                // ---- Action: slice the concrete payload -------------------------------------
                // Use ->all() to avoid re-wrapping; keep memory flat and fast.
                $items = $meta->length > 0 && $total > 0
                    ? slice_iterable($this->all(), $meta->offset, $meta->length)
                    : [];

                // ---- Build paginator (Action) ----------------------------------------------
                $paginator = new LengthAwarePaginator(
                    items: $items,
                    total: $meta->total,
                    perPage: $meta->perPage,
                    currentPage: $meta->page,
                    options: [
                        'path'     => $options['path'] ?? request()->url(),
                        'pageName' => $pageName,
                        'fragment' => $options['fragment'] ?? null,
                    ]
                );

                // Merge existing + extra query params (exclude page param) for clean URLs.
                $params = array_merge(request()->query(), $options['query'] ?? []);
                unset($params[$pageName]);
                if ($params !== []) {
                    $paginator->appends($params);
                }

                return $paginator;
            }
        );

        // Intentionally NOT setting Paginator::defaultView() to avoid view dependency in tests.
    }
}
