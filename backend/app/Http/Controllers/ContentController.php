<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Contenido editable desde WordPress (blog, banner, testimonios).
 * Laravel lo pide a la API REST de WordPress, lo simplifica y lo guarda en caché un minuto.
 */
class ContentController extends Controller
{
    private const TTL = 60;

    public function home(): JsonResponse
    {
        $data = Cache::remember('content.home', self::TTL, function () {
            $banner = $this->wp('/wp-json/wp/v2/banners', ['per_page' => 1])[0] ?? null;
            $testimonials = $this->wp('/wp-json/wp/v2/testimonios', ['per_page' => 6]);

            return [
                'banner' => $banner ? [
                    'title' => $this->text($banner['title']['rendered'] ?? ''),
                    'subtitle' => $this->text($banner['excerpt']['rendered'] ?? ''),
                    'cta_text' => $banner['meta']['mc_cta_texto'] ?? '',
                    'cta_url' => $banner['meta']['mc_cta_url'] ?? '',
                ] : null,
                'testimonials' => collect($testimonials)->map(fn (array $t) => [
                    'name' => $this->text($t['title']['rendered'] ?? ''),
                    'quote' => $this->text($t['content']['rendered'] ?? ''),
                    'location' => $t['meta']['mc_localidad'] ?? '',
                    'rating' => max(1, min(5, (int) ($t['meta']['mc_puntaje'] ?? 5))),
                ])->all(),
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function posts(): JsonResponse
    {
        $data = Cache::remember('content.posts', self::TTL, function () {
            return collect($this->wp('/wp-json/wp/v2/posts', ['per_page' => 12, '_embed' => 'wp:featuredmedia']))
                ->map(fn (array $p) => $this->summary($p))
                ->all();
        });

        return response()->json(['data' => $data]);
    }

    public function post(string $slug): JsonResponse
    {
        $data = Cache::remember("content.post.{$slug}", self::TTL, function () use ($slug) {
            $post = $this->wp('/wp-json/wp/v2/posts', ['slug' => $slug, '_embed' => 'wp:featuredmedia'])[0] ?? null;

            return $post ? $this->summary($post) + ['content' => $post['content']['rendered'] ?? ''] : null;
        });

        abort_if($data === null, 404, 'Artículo no encontrado');

        return response()->json(['data' => $data]);
    }

    private function summary(array $post): array
    {
        return [
            'slug' => $post['slug'],
            'title' => $this->text($post['title']['rendered'] ?? ''),
            'excerpt' => $this->text($post['excerpt']['rendered'] ?? ''),
            'date' => $post['date'] ?? null,
            'image' => $post['_embedded']['wp:featuredmedia'][0]['source_url'] ?? null,
        ];
    }

    /** Texto plano: sin etiquetas HTML y con las entidades (&#8217;) ya convertidas. */
    private function text(string $html): string
    {
        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function wp(string $path, array $query = []): array
    {
        $response = Http::baseUrl(config('services.woocommerce.base_url'))
            ->acceptJson()
            ->timeout(10)
            ->get($path, $query);

        abort_if($response->failed(), 502, 'No se pudo leer el contenido de WordPress');

        return $response->json() ?? [];
    }
}
