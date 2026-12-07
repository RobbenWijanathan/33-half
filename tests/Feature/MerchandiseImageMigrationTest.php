<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MerchandiseImageMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_existing_catalog_gets_the_new_images_without_resetting_prices_or_stock(): void
    {
        $tee = Product::create([
            'name' => '33½ Studio Tee', 'slug' => '33-studio-tee', 'product_type' => 'merchandise',
            'cover_image' => 'images/demo/cover-9.svg', 'price' => 425000, 'stock' => 4,
            'description' => 'A charcoal shop tee with the 33½ Records mark across the chest.',
        ]);
        $tote = Product::create([
            'name' => 'Listening Room Tote', 'slug' => 'listening-room-tote', 'product_type' => 'merchandise',
            'cover_image' => 'images/demo/cover-10.svg', 'price' => 310000, 'stock' => 2,
        ]);
        $poster = Product::create([
            'name' => 'Side B Poster', 'slug' => 'side-b-poster', 'product_type' => 'merchandise',
            'cover_image' => 'images/demo/cover-11.svg', 'price' => 275000, 'stock' => 0,
        ]);

        $migration = require database_path('migrations/2026_12_08_000001_update_merchandise_images.php');
        $migration->up();
        $migration->up();

        $this->assertSame('images/merchandise/33half-studio-tee.png', $tee->fresh()->cover_image);
        $this->assertSame('images/merchandise/33half-record-tote.png', $tote->fresh()->cover_image);
        $this->assertSame('images/merchandise/33half-poster.png', $poster->fresh()->cover_image);
        $this->assertStringContainsString('white cotton', $tee->fresh()->description);
        $this->assertSame('425000.00', $tee->fresh()->price);
        $this->assertSame(4, $tee->fresh()->stock);
        $this->assertSame('310000.00', $tote->fresh()->price);
        $this->assertSame(2, $tote->fresh()->stock);
        $this->assertSame('275000.00', $poster->fresh()->price);
        $this->assertSame(0, $poster->fresh()->stock);
        $this->assertDatabaseCount('products', 3);
    }

    public function test_custom_artwork_and_archived_products_are_preserved(): void
    {
        $tee = Product::create([
            'name' => '33½ Studio Tee', 'slug' => '33-studio-tee', 'product_type' => 'merchandise',
            'cover_image' => 'storage/catalog/custom-shirt.webp', 'price' => 425000, 'stock' => 4,
            'description' => 'A custom description from the store owner.',
        ]);
        $poster = Product::create([
            'name' => 'Side B Poster', 'slug' => 'side-b-poster', 'product_type' => 'merchandise',
            'cover_image' => 'images/demo/cover-11.svg', 'price' => 275000, 'stock' => 0,
        ]);
        $poster->delete();

        $migration = require database_path('migrations/2026_12_08_000001_update_merchandise_images.php');
        $migration->up();

        $this->assertSame('storage/catalog/custom-shirt.webp', $tee->fresh()->cover_image);
        $this->assertSame('A custom description from the store owner.', $tee->fresh()->description);
        $this->assertSame('images/demo/cover-11.svg', Product::withTrashed()->findOrFail($poster->id)->cover_image);
        $this->assertSoftDeleted($poster);
        $this->assertDatabaseCount('products', 2);
    }
}
