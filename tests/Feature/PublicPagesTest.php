<?php

namespace Tests\Feature;

class PublicPagesTest extends InklusiaTestCase
{
    public function test_landing_page_shows_actual_statistics(): void
    {
        \App\Models\LearningMaterial::factory()->count(2)->create(['visibility' => 'public', 'is_published' => true, 'published_at' => now()]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Education Without Barriers.')
            ->assertDontSee('Peta Sekolah')
            ->assertViewHas('stats', fn ($stats) => $stats['materials'] === 2);
    }

    public function test_static_pages_are_available(): void
    {
        $this->get(route('accessibility'))->assertOk();
        $this->get(route('privacy'))->assertOk();
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();
    }
}
