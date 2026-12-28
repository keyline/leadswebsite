<?php

use App\Controllers\Sitemap;
use CodeIgniter\Test\CIUnitTestCase;

class SitemapTest extends CIUnitTestCase
{
    public function testXmlUsesCanonicalUrlAndEscapesPublishedSlugs()
    {
        $controller = new class extends Sitemap {
            protected function publishedPages(): iterable
            {
                return [
                    ['prefix' => 'product-details/', 'slug' => 'sample & product', 'updated_at' => '2025-01-02 12:00:00'],
                    ['prefix' => 'product-details/', 'slug' => 'sample & product', 'updated_at' => '2025-01-02 12:00:00'],
                    ['prefix' => 'page/', 'slug' => ''],
                    ['prefix' => 'blog-details/', 'slug' => 'news', 'updated_at' => '0000-00-00 00:00:00'],
                ];
            }
        };
        $controller->initController(service('request'), service('response'), service('logger'));
        $response = $controller->index();
        $xml = simplexml_load_string($response->getBody());
        $this->assertNotFalse($xml);
        $this->assertStringContainsString('application/xml', $response->getHeaderLine('Content-Type'));
        $base = rtrim(config('App')->baseURL, '/') . '/';
        $locations = [];
        foreach ($xml->url as $url) {
            $locations[] = (string) $url->loc;
            if ((string) $url->loc === $base . 'product-details/sample%20%26%20product') {
                $this->assertSame('2025-01-02', (string) $url->lastmod);
            }
            if ((string) $url->loc === $base . 'blog-details/news') {
                $this->assertFalse(isset($url->lastmod));
            }
        }
        $this->assertContains($base, $locations);
        foreach (require APPPATH . 'Config/SitemapUrls.php' as [$path, $lastmod, $priority]) {
            $this->assertContains($base . $path, $locations);
            foreach ($xml->url as $entry) {
                if ((string) $entry->loc === $base . $path) {
                    $this->assertSame($lastmod, (string) $entry->lastmod);
                    $this->assertSame($priority, (string) $entry->priority);
                }
            }
        }
        $this->assertContains($base . 'product-details/sample%20%26%20product', $locations);
        $this->assertCount(count(array_unique($locations)), $locations);
        $this->assertNotContains($base . 'page/', $locations);
        $this->assertNotContains($base . 'Admin', $locations);
        $this->assertNotContains($base . 'thank-you', $locations);
    }
}
