<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $images = [
            '33-studio-tee' => ['images/demo/cover-9.svg', 'images/merchandise/33half-studio-tee.png'],
            'listening-room-tote' => ['images/demo/cover-10.svg', 'images/merchandise/33half-record-tote.png'],
            'side-b-poster' => ['images/demo/cover-11.svg', 'images/merchandise/33half-poster.png'],
        ];

        DB::transaction(function () use ($images) {
            foreach ($images as $slug => [$oldImage, $newImage]) {
                DB::table('products')
                    ->where('product_type', 'merchandise')
                    ->where('slug', $slug)
                    ->whereNull('deleted_at')
                    ->where('cover_image', $oldImage)
                    ->update(['cover_image' => $newImage, 'updated_at' => now()]);
            }

            DB::table('products')
                ->where('product_type', 'merchandise')
                ->where('slug', '33-studio-tee')
                ->whereNull('deleted_at')
                ->where('cover_image', 'images/merchandise/33half-studio-tee.png')
                ->where('description', 'A charcoal shop tee with the 33½ Records mark across the chest.')
                ->update([
                    'description' => 'A white cotton shop tee with the burgundy and red 33½ Records mark across the chest.',
                    'updated_at' => now(),
                ]);
        });
    }

    public function down(): void
    {
        // Keep the current artwork on rollback rather than replacing later catalog edits.
    }
};
