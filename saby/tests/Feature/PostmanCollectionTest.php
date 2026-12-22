<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Tests\TestCase;

/** NFR-10 / TC-10: the Postman collection documents every API endpoint. */
final class PostmanCollectionTest extends TestCase
{
    public function test_every_api_route_is_in_the_postman_collection(): void
    {
        $file = base_path('../docs/postman/SABY.postman_collection.json');
        $this->assertFileExists($file);

        $documented = [];
        $walk = function (array $items) use (&$walk, &$documented): void {
            foreach ($items as $item) {
                if (isset($item['item'])) {
                    $walk($item['item']);

                    continue;
                }
                $path = preg_replace('#^\{\{\w+\}\}#', '', $item['request']['url']['raw']);
                $path = preg_replace('#\{\{\w+\}\}#', '{}', (string) strtok($path, '?'));
                $documented[] = $item['request']['method'].' '.$path;
            }
        };
        $walk(json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR)['item']);

        $apiRoutes = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'api/')
                || str_starts_with($route->uri(), 'live/')
                || array_intersect($route->methods(), ['PATCH', 'DELETE']) !== [])
            ->flatMap(fn (Route $route) => collect($route->methods())
                ->reject(fn (string $m): bool => $m === 'HEAD')
                ->map(fn (string $m): string => $m.' /'.preg_replace('#\{\w+\}#', '{}', $route->uri())));

        $this->assertNotEmpty($apiRoutes);
        foreach ($apiRoutes as $endpoint) {
            $this->assertContains($endpoint, $documented, "{$endpoint} is missing from the Postman collection");
        }
    }
}
