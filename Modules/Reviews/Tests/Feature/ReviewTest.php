<?php

namespace Modules\Reviews\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\Enums\ProductStatus;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Tests\CreatesProducts;
use Modules\Core\Tests\CreatesUsers;
use Modules\Customers\Models\Customer;
use Modules\Reviews\Enums\ReviewPermission;
use Modules\Reviews\Models\Review;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Models\Order;
use Modules\Storefront\Enums\SectionType;
use Modules\Storefront\Models\HomeSection;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use CreatesProducts, CreatesUsers, RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->product = $this->product();
        $this->product->update(['status' => ProductStatus::Active]);
        $this->product->variants()->update(['price' => 10]);
    }

    private function customer(string $email = 'ada@example.com'): Customer
    {
        return Customer::query()->create(['name' => 'Ada', 'email' => $email, 'password' => 'correct-horse-1']);
    }

    private function order(?Customer $customer = null, OrderStatus $status = OrderStatus::Delivered): Order
    {
        $order = Order::query()->create([
            'token' => fake()->unique()->regexify('[a-z]{40}'), 'customer_id' => $customer?->id, 'status' => $status, 'email' => 'ada@example.com',
            'address' => ['country' => 'US'], 'currency' => 'USD', 'subtotal' => 10, 'shipping_name' => 'Post', 'shipping_price' => 0, 'total' => 10,
        ]);
        $order->items()->create([
            'product_variant_id' => $this->product->variants()->value('id'), 'product_name' => 'Bone Silk', 'variant_title' => '28 inches',
            'sku' => 'X', 'price' => 10, 'quantity' => 1, 'total' => 10, 'stock_taken' => [],
        ]);

        return $order;
    }

    private function orderUrl(Order $order): string
    {
        return "/orders/{$order->token}/review/{$order->items->sole()->id}";
    }

    /** @return array<string, mixed> */
    private function input(array $changes = []): array
    {
        return ['name' => 'Ada', 'rating' => 5, 'body' => 'Lovely', 'consent' => true, ...$changes];
    }

    private function published(int $rating, array $changes = []): Review
    {
        $review = Review::query()->create(['product_id' => $this->product->id, 'name' => 'Ada', 'rating' => $rating, 'aspects' => [], 'body' => 'Text', 'status' => 'pending', ...$changes]);
        $this->moderate($review, ['publish' => true]);

        return $review;
    }

    private function moderate(Review $review, array $input): void
    {
        $this->actingAs($this->userWith(ReviewPermission::ModerateReviews))->put("/admin/reviews/{$review->id}", $input)->assertSessionHasNoErrors();
    }

    public function test_a_guest_reviews_a_purchase_from_the_order_page(): void
    {
        $url = $this->orderUrl($this->order());

        $this->post($url, $this->input(['consent' => false, 'rating' => 6]))->assertSessionHasErrors(['consent', 'rating']);
        $this->post($url, $this->input(['aspects' => ['softness' => 4]]))->assertSessionHasNoErrors();

        $review = Review::query()->sole();
        $this->assertSame(['28 inches', ['softness' => 4], 'pending'], [$review->variant_title, $review->aspects, $review->status->value]);
        $this->post($url, $this->input())->assertSessionHasErrors('body');

        // Not public until someone has checked it.
        $this->getJson('/reviews/search')->assertJsonPath('summary.count', 0);
        $this->moderate($review, ['publish' => true]);
        $this->getJson("/reviews/search?product={$this->product->slug}")->assertJsonPath('summary.count', 1)
            ->assertJsonPath('reviews.0.isVerified', true)->assertJsonPath('reviews.0.aspects.0.label', 'Softness');
    }

    public function test_only_orders_on_their_way_can_be_reviewed(): void
    {
        $this->get($this->orderUrl($this->order(status: OrderStatus::Placed)))->assertNotFound();
        $this->get($this->orderUrl($this->order(status: OrderStatus::Cancelled)))->assertNotFound();
        $this->get($this->orderUrl($this->order(status: OrderStatus::Shipped)))->assertOk();

        $other = $this->order();
        $this->get("/orders/{$this->order()->token}/review/{$other->items->sole()->id}")->assertNotFound();
    }

    public function test_the_verified_badge_needs_the_customers_own_order(): void
    {
        $url = "/products/{$this->product->slug}/review";
        $this->get($url)->assertRedirect('/account/login');
        $this->order($this->customer('buyer@example.com'));

        $this->actingAs($this->customer(), 'customer')->post($url, $this->input())->assertSessionHasNoErrors();
        $this->assertNull(Review::query()->sole()->order_item_id);
        $this->post($url, $this->input())->assertSessionHasErrors('body');

        $this->flushSession()->actingAs(Customer::query()->where('email', 'buyer@example.com')->sole(), 'customer')->post($url, $this->input());
        $this->assertNotNull(Review::query()->latest('id')->first()->order_item_id);
    }

    public function test_ratings_are_worked_out_from_published_reviews_only(): void
    {
        $this->published(5);
        $low = $this->published(2);
        Review::query()->create(['product_id' => $this->product->id, 'name' => 'X', 'rating' => 1, 'aspects' => [], 'body' => 'Waiting', 'status' => 'pending']);

        $this->assertSame(['3.50', 2], [$this->product->fresh()->rating_average, $this->product->fresh()->rating_count]);
        $this->getJson('/reviews/search')->assertJsonPath('summary.average', 3.5)->assertJsonPath('summary.distribution.2', 1);

        $this->put("/admin/reviews/{$low->id}", ['publish' => false])->assertSessionHasErrors('reason');
        $this->put("/admin/reviews/{$low->id}", ['publish' => false, 'reason' => 'too_negative'])->assertSessionHasErrors('reason');
        $this->moderate($low, ['publish' => false, 'reason' => 'spam']);
        $this->assertSame(['5.00', 1], [$this->product->fresh()->rating_average, $this->product->fresh()->rating_count]);
        $this->get('/products')->assertInertia(fn ($page) => $page->where('products.data.0.rating_count', 1));
    }

    public function test_reviews_can_be_filtered_sorted_and_voted_helpful(): void
    {
        $old = $this->published(5, ['variant_title' => '28 inches']);
        $this->published(3);

        foreach (['rating=5' => 1, 'variant=28+inches' => 1, 'media=1' => 0, 'rating[]=5&sort=x&page=-1' => 2, 'product=nothing' => 0] as $query => $count) {
            $this->getJson("/reviews/search?{$query}")->assertOk()->assertJsonCount($count, 'reviews');
        }

        $this->post("/reviews/{$old->id}/vote")->assertRedirect('/account/login');
        $this->actingAs($this->customer(), 'customer')->post("/reviews/{$old->id}/vote")->assertNoContent();
        $this->getJson('/reviews/search?sort=helpful')->assertJsonPath('reviews.0.id', $old->id)
            ->assertJsonPath('reviews.0.helpfulCount', 1)->assertJsonPath('reviews.0.isVoted', true);
        $this->post("/reviews/{$old->id}/vote");
        $this->getJson('/reviews/search?sort=helpful')->assertJsonPath('reviews.1.helpfulCount', 0);
    }

    public function test_photos_lose_their_hidden_details_and_stay_private_until_published(): void
    {
        $photo = UploadedFile::fake()->createWithContent('hair.jpg', $this->jpegWithLocation());
        $this->assertStringContainsString('SECRET-PLACE', $photo->getContent());

        $this->post($this->orderUrl($this->order()), $this->input(['media' => [$photo]]))->assertSessionHasNoErrors();
        $review = Review::query()->sole();
        $media = $review->media->sole();
        $saved = Storage::disk('local')->get($media->path);
        $this->assertStringNotContainsString('SECRET-PLACE', $saved);
        $this->assertSame([2000, 1000], array_slice(getimagesizefromstring($saved), 0, 2));

        $this->get("/reviews/media/{$media->id}")->assertNotFound();
        $this->get("/admin/reviews/media/{$media->id}")->assertRedirect('/admin/login');
        $this->moderate($review, ['publish' => true]);
        $this->get("/reviews/media/{$media->id}")->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        HomeSection::query()->create(['type' => SectionType::Community, 'heading' => 'Community', 'position' => 1]);
        $this->get('/')->assertInertia(fn ($page) => $page->has('sections.0.items', 1));
        $this->moderate($review, ['publish' => false, 'reason' => 'personal_data']);
        $this->get('/')->assertInertia(fn ($page) => $page->has('sections', 0));
    }

    public function test_only_photos_and_videos_are_accepted(): void
    {
        $url = $this->orderUrl($this->order());

        foreach (['page.html' => '<script>alert(1)</script>', 'photo.jpg' => '<?php echo 1;', 'art.svg' => '<svg xmlns="http://www.w3.org/2000/svg"/>'] as $name => $content) {
            $this->post($url, $this->input(['media' => [UploadedFile::fake()->createWithContent($name, $content)]]))->assertSessionHasErrors('media.0');
        }

        $this->assertSame(0, Review::query()->count());
    }

    public function test_moderation_needs_its_permission_and_replies_are_shown(): void
    {
        $review = $this->published(1);
        $this->put("/admin/reviews/{$review->id}/reply", ['reply' => 'Sorry to hear that'])->assertSessionHasNoErrors();
        $this->get("/admin/reviews/{$review->id}")->assertInertia(fn ($page) => $page->where('review.reply', 'Sorry to hear that'));
        $this->getJson('/reviews/search')->assertJsonPath('reviews.0.reply', 'Sorry to hear that');

        $this->actingAs($this->userWith())->get('/admin/reviews')->assertForbidden();
        $this->put("/admin/reviews/{$review->id}", ['publish' => true])->assertForbidden();
    }

    /** A wide photo with a comment block, standing in for the location a phone saves. */
    private function jpegWithLocation(): string
    {
        ob_start();
        imagejpeg(imagecreatetruecolor(3000, 1500));
        $jpeg = ob_get_clean();
        $comment = 'SECRET-PLACE';

        return substr($jpeg, 0, 2)."\xFF\xFE".pack('n', strlen($comment) + 2).$comment.substr($jpeg, 2);
    }
}
