<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ContentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config(['services.woocommerce.base_url' => 'http://wordpress']);
    }

    public function test_home_returns_banner_and_testimonials(): void
    {
        Http::fake([
            'wordpress/wp-json/wp/v2/banners*' => Http::response([[
                'title' => ['rendered' => 'Termos &#038; mates'],
                'excerpt' => ['rendered' => '<p>Combos para compartir</p>'],
                'meta' => ['mc_cta_texto' => 'Ver combos', 'mc_cta_url' => '/#productos'],
            ]]),
            'wordpress/wp-json/wp/v2/testimonios*' => Http::response([[
                'title' => ['rendered' => 'María'],
                'content' => ['rendered' => '<p>Excelente</p>'],
                'meta' => ['mc_localidad' => 'Rosario', 'mc_puntaje' => '9'],
            ]]),
        ]);

        $this->getJson('/api/content/home')
            ->assertOk()
            ->assertJsonPath('data.banner.title', 'Termos & mates')
            ->assertJsonPath('data.banner.subtitle', 'Combos para compartir')
            ->assertJsonPath('data.testimonials.0.rating', 5)
            ->assertJsonPath('data.testimonials.0.location', 'Rosario');
    }

    public function test_post_returns_content_and_404_when_missing(): void
    {
        Http::fake([
            'wordpress/wp-json/wp/v2/posts?slug=existe*' => Http::response([[
                'slug' => 'existe',
                'title' => ['rendered' => 'Hola'],
                'excerpt' => ['rendered' => '<p>Resumen</p>'],
                'content' => ['rendered' => '<p>Cuerpo</p>'],
                'date' => '2026-12-01T10:00:00',
            ]]),
            'wordpress/wp-json/wp/v2/posts*' => Http::response([]),
        ]);

        $this->getJson('/api/content/posts/existe')
            ->assertOk()
            ->assertJsonPath('data.content', '<p>Cuerpo</p>');

        $this->getJson('/api/content/posts/no-existe')->assertNotFound();
    }

    public function test_wordpress_failure_returns_502(): void
    {
        Http::fake(['wordpress/*' => Http::response([], 500)]);

        $this->getJson('/api/content/posts')->assertStatus(502);
    }
}
