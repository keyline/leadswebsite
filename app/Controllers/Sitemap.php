<?php

namespace App\Controllers;

use CodeIgniter\Controller;

class Sitemap extends Controller
{
    public function index()
    {
        // Use the configured canonical base URL, including any installation subfolder.
        $baseUrl = rtrim(config('App')->baseURL, '/') . '/';
        $paths = [
            '', 'about', 'distributor', 'distributorship-opportunity', 'demo',
            'return-policy', 'terms-conditions', 'amc-policy', 'blog', 'contact',
            'career', 'service', 'registration', 'offer', 'amc', 'privacypolicy',
            'media/electronic', 'media/outdoor', 'media/print', 'media/press', 'media/agm',
        ];
        $urls = [];
        foreach ($paths as $path) {
            $urls[$baseUrl . $path] = null;
        }

        $priorities = [];
        foreach (require APPPATH . 'Config/SitemapUrls.php' as [$path, $lastmod, $priority]) {
            $url = $baseUrl . $path;
            $urls[$url] = $lastmod;
            $priorities[$url] = $priority;
        }

        foreach ($this->publishedPages() as $page) {
            $slug = trim((string) ($page['slug'] ?? ''));
            if ($slug === '') {
                continue;
            }

            $lastmod = null;
            // Only report a real modification date; never use the request time.
            if (!empty($page['updated_at']) && substr($page['updated_at'], 0, 4) !== '0000') {
                $timestamp = strtotime($page['updated_at']);
                if ($timestamp !== false && $timestamp <= time()) {
                    $lastmod = date('Y-m-d', $timestamp);
                }
            }
            $url = $baseUrl . $page['prefix'] . rawurlencode($slug);
            $urls[$url] = $lastmod ?? ($urls[$url] ?? null);
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $url => $lastmod) {
            $xml .= '  <url><loc>' . htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>';
            if ($lastmod !== null) {
                $xml .= '<lastmod>' . $lastmod . '</lastmod>';
            }
            if (isset($priorities[$url])) {
                $xml .= '<priority>' . $priorities[$url] . '</priority>';
            }
            $xml .= "</url>\n";
        }
        $xml .= "</urlset>\n";

        return $this->response
            ->setContentType('application/xml', 'UTF-8')
            ->setHeader('Cache-Control', 'no-cache')
            ->setBody($xml);
    }

    protected function publishedPages(): iterable
    {
        $db = \Config\Database::connect();
        $sources = [
            ['product_category', 'published', 'product/'],
            ['product', 'published', 'product-details/'],
            ['blogs', 'status', 'blog-details/'],
            ['content_page', 'published', 'page/'],
        ];

        foreach ($sources as [$table, $status, $prefix]) {
            $builder = $db->table($table)->select($table . '.*')->where($table . '.' . $status, 1);
            // Detail views require their parent category to exist.
            if ($table === 'product') {
                $builder->join('product_category', 'product_category.id = product.product_category')
                    ->where('product_category.published', 1);
            } elseif ($table === 'blogs') {
                $builder->join('blog_category', 'blog_category.id = blogs.blog_category');
            }
            foreach ($builder->orderBy($table . '.id', 'ASC')->get()->getResultArray() as $row) {
                $row['prefix'] = $prefix;
                yield $row;
            }
        }
    }
}
