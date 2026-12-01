<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminQueryBenchmarkTest extends TestCase
{
    use RefreshDatabase;

    public function test_indexes_and_paginated_admin_queries_with_large_synthetic_data(): void
    {
        // SQLite testing database only. Never touches the MySQL catalog or real orders.
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $stamp = '2026-11-25 12:00:00';
        for ($block = 0; $block < 20; $block++) {
            $articles = [];
            $orders = [];
            $products = [];
            for ($i = 0; $i < 500; $i++) {
                $id = $block * 500 + $i;
                $articles[] = ['title' => 'Synthetic Article '.$id, 'slug' => 'bench-article-'.$id,
                    'is_published' => ($id % 5 !== 0), 'published_at' => $stamp, 'body' => '<p>Test</p>',
                    'created_at' => $stamp, 'updated_at' => $stamp];
                $orders[] = ['customer_name' => 'Synthetic Order '.$id, 'phone' => '0999999999',
                    'address' => 'Synthetic benchmark', 'status' => ['pending_confirmation', 'confirmed', 'preparing', 'shipping', 'completed'][$id % 5],
                    'subtotal' => 100000, 'created_at' => $stamp, 'updated_at' => $stamp];
                if ($block < 10) {
                    $products[] = ['name' => 'Synthetic Seedling '.$id, 'slug' => 'bench-product-'.$id,
                        'price' => 100000, 'is_active' => ($id % 4 !== 0), 'sort_order' => $id % 30,
                        'created_at' => $stamp, 'updated_at' => $stamp];
                }
            }
            DB::table('articles')->insert($articles);
            DB::table('orders')->insert($orders);
            if ($products) {
                DB::table('products')->insert($products);
            }
        }
        $queries = [
            'articles' => 'SELECT id FROM articles WHERE is_published = 1 AND published_at <= ? ORDER BY published_at DESC LIMIT 25',
            'products' => 'SELECT id FROM products WHERE is_active = 1 ORDER BY sort_order ASC LIMIT 25',
            'orders' => 'SELECT id FROM orders WHERE status = ? ORDER BY created_at DESC LIMIT 25',
        ];
        $params = ['articles' => [$stamp], 'products' => [], 'orders' => ['pending_confirmation']];
        $results = [];
        foreach ($queries as $kind => $query) {
            $plan = DB::select('EXPLAIN QUERY PLAN '.$query, $params[$kind]);
            $description = implode(' ', array_map(fn ($row) => $row->detail, $plan));
            $this->assertStringContainsString('INDEX', $description, $kind.' query must use an index');
            $times = [];
            for ($i = 0; $i < 30; $i++) {
                $start = hrtime(true);
                $items = DB::select($query, $params[$kind]);
                $times[] = (hrtime(true) - $start) / 1e6;
                $this->assertCount(25, $items);
            }
            sort($times);
            $results[$kind] = ['p50ms' => round($times[14], 2), 'p95ms' => round($times[28], 2),
                'indexPlan' => $description];
        }
        fwrite(STDOUT, "\nQA SQLite synthetic benchmark: ".json_encode([
            'articles' => 10000, 'orders' => 10000, 'products' => 5000, 'measurements' => 30, 'results' => $results,
        ], JSON_THROW_ON_ERROR)."\n");
    }
}
