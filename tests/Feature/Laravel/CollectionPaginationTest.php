<?php
// tests/Feature/Laravel/CollectionPaginationTest.php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Replace the current request() instance.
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

    it('paginates with defaults and preserves existing query (no duplicate page)', function () {
        fakeRequest('https://example.test/products?foo=bar&page=2');

        $data = collect(range(1, 50));
        /** @var LengthAwarePaginator $p */
        $p = $data->paginate(); // perPage=15, page=2

        expect($p)->toBeInstanceOf(LengthAwarePaginator::class)
            ->and($p->total())->toBe(50)
            ->and($p->perPage())->toBe(15)
            ->and($p->currentPage())->toBe(2)
            ->and($p->lastPage())->toBe((int) ceil(50 / 15))
            ->and($p->items())->toBe(range(16, 30));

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

    it('prefers explicit $page over any request param (default and custom pageName)', function () {
        fakeRequest('https://example.test/list?page=10&p=9');

        $data = collect(range(1, 25));

        // default pageName
        $p1 = $data->paginate(perPage: 5, page: 2);
        expect($p1->currentPage())->toBe(2)
            ->and($p1->items())->toBe(range(6, 10));

        // custom pageName should still be ignored in favor of explicit $page
        $p2 = $data->paginate(perPage: 5, page: 4, options: ['pageName' => 'p']);
        expect($p2->currentPage())->toBe(4)
            ->and($p2->items())->toBe(range(16, 20));
    });

    it('clamps out-of-range page numbers to valid bounds (low/high)', function () {
        $data = collect(range(1, 22)); // perPage=10 -> lastPage=3

        fakeRequest('https://example.test/list?page=999');
        $pHigh = $data->paginate(perPage: 10);
        expect($pHigh->currentPage())->toBe(3)
            ->and($pHigh->items())->toBe(range(21, 22));

        fakeRequest('https://example.test/list?page=0');
        $pLow = $data->paginate(perPage: 10);
        expect($pLow->currentPage())->toBe(1)
            ->and($pLow->items())->toBe(range(1, 10));
    });

    it('treats perPage <= 0 as show-all on a single page (non-empty + empty)', function () {
        // non-empty: perPage becomes total, lastPage=1
        fakeRequest('https://example.test/all?view=full');
        $data = collect(range(1, 7));
        $p = $data->paginate(perPage: 0);

        expect($p->perPage())->toBe(7)
            ->and($p->currentPage())->toBe(1)
            ->and($p->lastPage())->toBe(1)
            ->and($p->items())->toBe(range(1, 7));

        // empty: perPage normalized to 1 internally, but items empty
        fakeRequest('https://example.test/empty?all=1');
        $empty = collect();
        $pEmpty = $empty->paginate(perPage: -10);

        expect($pEmpty->total())->toBe(0)
            ->and($pEmpty->perPage())->toBe(1)     // normalized for math; no items
            ->and($pEmpty->currentPage())->toBe(1)
            ->and($pEmpty->lastPage())->toBe(1)
            ->and($pEmpty->items())->toBe([]);
    });

    it('applies custom path, fragment, and extra query; options override request query', function () {
        // request has brand=old, options will override with brand=acme
        fakeRequest('https://example.test/ignored?page=2&brand=old&foo=bar');

        $data = collect(range(1, 12));
        $p = $data->paginate(
            perPage: 5,
            options: [
                'path' => 'https://custom.test/products',
                'fragment' => 'specs',
                'query' => ['brand' => 'acme', 'extra' => '1'],
            ]
        );

        $link = $p->url(2);
        expect($link)->toStartWith('https://custom.test/products?')
            ->and($link)->toContain('foo=bar')       // preserved from request
            ->and($link)->toContain('brand=acme')    // overridden by options
            ->and($link)->toContain('extra=1')
            ->and($link)->toContain('#specs');
    });

    it('handles perPage greater than total by collapsing to a single page', function () {
        fakeRequest('https://example.test/tiny?page=5');

        $data = collect([10, 20, 30]); // total 3
        $p = $data->paginate(perPage: 100);

        expect($p->total())->toBe(3)
            ->and($p->perPage())->toBe(100)
            ->and($p->lastPage())->toBe(1)
            ->and($p->currentPage())->toBe(1)
            ->and($p->items())->toBe([10, 20, 30]);
    });

    it('does not mutate the original collection (idempotent paginate calls)', function () {
        fakeRequest('https://example.test/idempotent?page=1');

        $src = collect(range(1, 10));
        $snap = $src->all();

        $p1 = $src->paginate(perPage: 4);
        $p2 = $src->paginate(perPage: 4, page: 2);

        expect($src->all())->toBe($snap)            // original intact
            ->and($p1->items())->toBe([1, 2, 3, 4])
            ->and($p2->items())->toBe([5, 6, 7, 8]);
    });

    it('cleans pageName from appended query for both default and custom names', function () {
        // default pageName
        fakeRequest('https://example.test/a?x=1&page=9&y=2');
        $p1 = collect(range(1, 9))->paginate(perPage: 3);
        $u1 = $p1->url(2);
        expect($u1)->toContain('x=1')
            ->and($u1)->toContain('y=2')
            ->and($u1)->toContain('page=2')
            ->and(substr_count($u1, 'page='))->toBe(1);

        // custom pageName
        fakeRequest('https://example.test/b?x=1&p=9&y=2');
        $p2 = collect(range(1, 9))->paginate(perPage: 3, options: ['pageName' => 'p']);
        $u2 = $p2->url(3);
        expect($u2)->toContain('x=1')
            ->and($u2)->toContain('y=2')
            ->and($u2)->toContain('p=3')
            ->and(substr_count($u2, 'p='))->toBe(1);
    });

    it('works with non-sequential array keys (values preserved by reindexing)', function () {
        fakeRequest('https://example.test/nonseq?page=2');

        $arr = [10 => 'a', 20 => 'b', 30 => 'c', 40 => 'd', 50 => 'e'];
        $col = collect($arr);

        $p = $col->paginate(perPage: 2); // page=2 -> ['c','d']
        expect($p->items())->toBe(['c', 'd']);
    });
});
