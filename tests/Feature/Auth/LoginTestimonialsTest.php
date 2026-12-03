<?php

namespace Tests\Feature\Auth;

use App\Enums\TestimonialFeatureTag;
use App\Enums\UserRole;
use App\Livewire\Admin\Testimonials\Index;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\TestimonialService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LoginTestimonialsTest extends TestCase
{
    use RefreshDatabase;

    private function makeTestimonial(string $name, bool $anonymous = false, string $story = 'Cerita yang cukup panjang tentang belajar bersama simulasi.'): Testimonial
    {
        $user = User::factory()->create(['role' => UserRole::Peserta, 'name' => $name]);

        return Testimonial::create([
            'user_id' => $user->id,
            'target_instansi' => 'Calon Auditor Pemprov Jatim',
            'story' => $story,
            'rating' => 5,
            'feature_tags' => [TestimonialFeatureTag::cases()[0]->value],
            'is_anonymous' => $anonymous,
        ]);
    }

    public function test_login_hides_wall_when_nothing_is_featured(): void
    {
        $this->makeTestimonial('Peserta Biasa');

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Pejuang CASN')
            ->assertDontSee('Peserta Biasa');
    }

    public function test_login_shows_only_featured_testimonials(): void
    {
        $shown = $this->makeTestimonial('Budi Tampil');
        $hidden = $this->makeTestimonial('Sari Tersembunyi');

        app(TestimonialService::class)->setFeatured($shown, true);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Pejuang CASN')
            ->assertSee('Budi Tampil')
            ->assertDontSee($hidden->user->name);
    }

    public function test_anonymous_featured_testimonial_does_not_leak_real_name(): void
    {
        $item = $this->makeTestimonial('Rahasia Nama', anonymous: true);
        app(TestimonialService::class)->setFeatured($item, true);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Pejuang')
            ->assertDontSee('Rahasia Nama');
    }

    public function test_admin_can_toggle_featured_and_it_is_capped(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $items = collect(range(1, TestimonialService::MAX_FEATURED + 1))
            ->map(fn ($i) => $this->makeTestimonial("Peserta {$i}"));

        $component = Livewire::actingAs($admin)->test(Index::class);

        foreach ($items->take(TestimonialService::MAX_FEATURED) as $item) {
            $component->call('toggleFeatured', $item->id);
        }

        $this->assertSame(TestimonialService::MAX_FEATURED, Testimonial::where('is_featured', true)->count());

        $component->call('toggleFeatured', $items->last()->id);
        $this->assertFalse($items->last()->fresh()->is_featured);

        $component->call('toggleFeatured', $items->first()->id);
        $this->assertFalse($items->first()->fresh()->is_featured);

        $component->call('toggleFeatured', $items->last()->id);
        $this->assertTrue($items->last()->fresh()->is_featured);
    }

    public function test_peserta_cannot_toggle_featured(): void
    {
        $peserta = User::factory()->create(['role' => UserRole::Peserta]);
        $item = $this->makeTestimonial('Peserta X');

        $this->actingAs($peserta)->get(route('admin.testimonials.index'))->assertForbidden();
        $this->assertFalse($item->fresh()->is_featured);
    }
}
