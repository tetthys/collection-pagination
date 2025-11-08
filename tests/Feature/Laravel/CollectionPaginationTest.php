<?php
// tests/Feature/Laravel/CollectionPaginationTest.php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Swap the current request instance used by request() helper.
 */
function fakeRequest(string $url): void
{
    $req = Request::create($url, 'GET');
    app()->instance('request', $req);
}

describe('Collection::paginate macro (functional core)', function () {

    it('registers paginate macro', function () {
        expect(Collection::hasMacro('paginate'))->toBeTrue();
    });

    it('paginates with default options and preserves existing query (clean page param)', function () {
        fakeRequest('https://example.test/products?foo=bar&page=2');

        $data = collect(range(1, 50));
        /** @var LengthAwarePaginator $p */
        $p = $data->paginate(); // perPage=15, page resolved=2

        expect($p)->toBeInstanceOf(LengthAwarePaginator::class)
            ->and($p->total())->toBe(50)
            ->and($p->perPage())->toBe(15)
            ->and($p->currentPage())->toBe(2)
            ->and($p->lastPage())->toBe((int) ceil(50 / 15));

        expect($p->items())->toBe(range(16, 30));

        $url3 = $p->url(3);
        expect($url3)->toContain('foo=bar')
            ->and($url3)->toContain('page=3')
            ->and(substr_count($url3, 'page='))->toBe(1);
    });

    it('resolves page from a custom pageName and keeps query clean', function () {
        fakeRequest('https://example.test/search?q=phone&p=3&sort=asc');

        $data = collect(range(1, 40));
        $p = $data->paginate(
            perPage: 10,
            page: null,
            options: ['pageName' => 'p']
        );

        expect($p->currentPage())->toBe(3)
            ->and($p->perPage())->toBe(10)
            ->and($p->items())->toBe(range(21, 30));

        $url = $p->url(4);
        expect($url)->toContain('q=phone')
            ->and($url)->toContain('sort=asc')
            ->and($url)->toContain('p=4')
            ->and(substr_count($url, 'p='))->toBe(1);
    });

    it('prefers explicit $page over request param', function () {
        fakeRequest('https://example.test/list?page=10'); // should be ignored

        $data = collect(range(1, 25));
        $p = $data->paginate(perPage: 5, page: 2);

        expect($p->currentPage())->toBe(2)
            ->and($p->items())->toBe(range(6, 10));
    });

    it('clamps out-of-range page numbers to valid bounds', function () {
        $data = collect(range(1, 22)); // perPage=10 -> lastPage=3

        fakeRequest('https://example.test/list?page=999');
        $p = $data->paginate(perPage: 10);
        expect($p->currentPage())->toBe(3)
            ->and($p->items())->toBe(range(21, 22));

        fakeRequest('https://example.test/list?page=0');
        $p2 = $data->paginate(perPage: 10);
        expect($p2->currentPage())->toBe(1)
            ->and($p2->items())->toBe(range(1, 10));
    });

    it('treats perPage <= 0 as show-all on a single page', function () {
        fakeRequest('https://example.test/all?view=full');

        $data = collect(range(1, 7));
        $p = $data->paginate(perPage: 0);

        expect($p->perPage())->toBe(7)
            ->and($p->currentPage())->toBe(1)
            ->and($p->lastPage())->toBe(1)
            ->and($p->items())->toBe(range(1, 7));

        $url = $p->url(1);
        expect(substr_count($url, 'page='))->toBe(1);
    });

    it('applies custom path, fragment, and extra query options', function () {
        fakeRequest('https://example.test/ignored?page=2');

        $data = collect(range(1, 12));
        $p = $data->paginate(
            perPage: 5,
            options: [
                'path' => 'https://custom.test/products',
                'fragment' => 'specs',
                'query' => ['brand' => 'acme'],
            ]
        );

        $link = $p->url(2);
        expect($link)->toStartWith('https://custom.test/products?')
            ->and($link)->toContain('brand=acme')
            ->and($link)->toContain('#specs');
    });

    it('handles empty collections gracefully', function () {
        fakeRequest('https://example.test/empty');

        $data = collect();
        $p = $data->paginate(perPage: 10);

        expect($p->total())->toBe(0)
            ->and($p->currentPage())->toBe(1)
            ->and($p->lastPage())->toBe(1)
            ->and($p->items())->toBe([]);
    });
});
