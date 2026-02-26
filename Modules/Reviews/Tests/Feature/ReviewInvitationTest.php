<?php

namespace Modules\Reviews\Tests\Feature;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
use Modules\Reviews\App\Models\ProductReview;
use Modules\Reviews\App\Models\ReviewInvitation;
use Modules\Store\App\Models\Store;
use Tests\TestCase;

class ReviewInvitationTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    private Product $product;

    private ReviewInvitation $invitation;

    private string $plainToken = 'test-token-12345-abcde';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);

        $this->store = Store::create([
            'name' => 'Invitation Test Store',
            'domain' => 'invitation.local',
            'code' => 'INV',
            'is_active' => true,
            'root_category_id' => Category::where('is_default', true)->first()->id,
        ]);

        $this->product = Product::create([
            'sku' => 'INV-PROD-1',
            'name' => 'Invitation Test Product',
            'type' => 'simple',
            'price' => 2000,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $this->product->stores()->attach($this->store->id);
        $this->product->categories()->sync(Category::limit(1)->pluck('id')->toArray());

        $this->invitation = ReviewInvitation::create([
            'store_id' => $this->store->id,
            'order_id' => 1,
            'product_id' => $this->product->id,
            'email' => 'customer@example.com',
            'token_hash' => hash('sha256', $this->plainToken),
            'deliverable_at' => now()->subDays(1),
            'expires_at' => now()->addYear(),
            'sent_at' => now(),
        ]);
    }

    public function test_leave_review_page_with_valid_token_returns_200(): void
    {
        $response = $this->get(route('reviews.leave-from-invitation', ['token' => $this->plainToken]));

        $response->assertStatus(200);
        $response->assertSee('Invitation Test Product', false);
        $response->assertSee('rating', false);
    }

    public function test_leave_review_page_with_invalid_token_returns_404(): void
    {
        $response = $this->get(route('reviews.leave-from-invitation', ['token' => 'wrong-token']));

        $response->assertStatus(404);
    }

    public function test_leave_review_page_with_expired_token_returns_404(): void
    {
        $this->invitation->update(['expires_at' => now()->subDay()]);

        $response = $this->get(route('reviews.leave-from-invitation', ['token' => $this->plainToken]));

        $response->assertStatus(404);
    }

    public function test_leave_review_page_with_used_invitation_returns_404(): void
    {
        $this->invitation->update(['used_at' => now()]);

        $response = $this->get(route('reviews.leave-from-invitation', ['token' => $this->plainToken]));

        $response->assertStatus(404);
    }

    public function test_submit_review_from_invitation_creates_verified_review_and_marks_used(): void
    {
        $this->withoutMiddleware(VerifyCsrfToken::class);

        $response = $this->post(route('reviews.leave-from-invitation'), [
            '_token' => csrf_token(),
            'invitation_token' => $this->plainToken,
            'rating' => 5,
            'title' => 'Great from invitation',
            'body' => 'This is the review body with enough characters for validation.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('review_submit_success');

        $this->assertDatabaseHas('product_reviews', [
            'store_id' => $this->store->id,
            'product_id' => $this->product->id,
            'guest_email' => 'customer@example.com',
            'rating' => 5,
            'is_verified_purchase' => true,
            'status' => ProductReview::STATUS_PENDING,
        ]);

        $this->invitation->refresh();
        $this->assertNotNull($this->invitation->used_at);
    }

    public function test_submit_review_from_invitation_duplicate_guest_email_returns_validation_error(): void
    {
        $this->withoutMiddleware(VerifyCsrfToken::class);

        ProductReview::create([
            'store_id' => $this->store->id,
            'product_id' => $this->product->id,
            'guest_name' => 'Customer',
            'guest_email' => 'customer@example.com',
            'rating' => 3,
            'body' => 'Existing review body.',
            'status' => ProductReview::STATUS_APPROVED,
        ]);

        $response = $this->post(route('reviews.leave-from-invitation'), [
            '_token' => csrf_token(),
            'invitation_token' => $this->plainToken,
            'rating' => 5,
            'title' => 'Second',
            'body' => 'This is the second review body with enough characters.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors();
        $this->assertNull($this->invitation->fresh()->used_at);
    }

    public function test_admin_invitations_index_requires_auth(): void
    {
        $response = $this->get(route('reviews.invitations.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_admin_invitations_index_returns_200_when_authenticated(): void
    {
        $user = \Modules\UserManager\App\Models\User::factory()->create();
        $this->actingAs($user);
        // Empty list so we don't eager-load order (orders table may not exist in test DB)
        ReviewInvitation::query()->delete();

        $response = $this->get(route('reviews.invitations.index'));

        $response->assertStatus(200);
    }
}
