<?php

namespace Tests\Feature;

use App\Models\UserSearchHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Tests\TestCase;

class SearchHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Store::create([
            'name' => 'Test Store',
            'domain' => 'localhost',
            'code' => 'TEST',
            'is_active' => true,
            'is_default' => true,
            'locale' => 'en',
            'timezone' => 'UTC',
            'currency' => 'RSD',
        ]);
    }

    public function test_suggest_empty_returns_200_and_recent_container(): void
    {
        $response = $this->get(route('storefront.search.suggest', ['q' => '']));
        $response->assertOk();
        $response->assertSee('data-recent-container', false);
    }

    public function test_suggest_as_guest_does_not_create_search_history(): void
    {
        $this->get(route('storefront.search.suggest', ['q' => 'laptop']));
        $this->assertDatabaseCount('user_search_history', 0);
    }

    public function test_suggest_as_user_does_not_save_search(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user)->get(route('storefront.search.suggest', ['q' => 'televizor']));
        $this->assertDatabaseCount('user_search_history', 0);
    }

    public function test_index_as_user_saves_search_and_suggest_returns_recent(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->get(route('storefront.search.index', ['q' => 'televizor']));
        $this->assertDatabaseCount('user_search_history', 1);
        $this->assertDatabaseHas('user_search_history', [
            'user_id' => $user->id,
            'query' => 'televizor',
        ]);

        $response = $this->actingAs($user)->get(route('storefront.search.suggest', ['q' => '']));
        $response->assertOk();
        $response->assertSee('televizor', false);
    }

    public function test_clear_search_history_requires_auth(): void
    {
        $response = $this->delete(route('account.search-history.destroy'));
        $response->assertRedirect();
    }

    public function test_clear_search_history_soft_deletes_user_entries(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        UserSearchHistory::create([
            'user_id' => $user->id,
            'query' => 'test',
            'store_id' => null,
        ]);
        $this->assertDatabaseCount('user_search_history', 1);
        $this->assertNull(UserSearchHistory::first()->deleted_at);

        $response = $this->actingAs($user)->delete(route('account.search-history.destroy'));
        $response->assertRedirect();
        $this->assertDatabaseCount('user_search_history', 1);
        $this->assertNotNull(UserSearchHistory::first()->deleted_at);
    }
}
