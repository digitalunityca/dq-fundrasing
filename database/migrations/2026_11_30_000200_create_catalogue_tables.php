<?php

use App\Models\Category;
use App\Models\Flavour;
use App\Models\Size;
use App\Models\Store;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name_fr');
            $table->string('name_en');
            $table->text('description_fr')->nullable();
            $table->text('description_en')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sizes', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Category::class)->constrained();
            $table->string('name_fr'); // e.g. 8" rond
            $table->string('name_en'); // e.g. 8" round
            $table->string('servings_fr')->nullable(); // e.g. 8 à 10 personnes
            $table->string('servings_en')->nullable(); // e.g. serves 8 to 10
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('flavours', function (Blueprint $table) {
            $table->id();
            $table->string('name_fr');
            $table->string('name_en');
            $table->timestamps();
            $table->softDeletes();
        });

        // Optional flavour list of a category (used by Blizzard Cakes).
        Schema::create('category_flavour', function (Blueprint $table) {
            $table->foreignIdFor(Category::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(Flavour::class)->constrained()->cascadeOnDelete();
            $table->primary(['category_id', 'flavour_id']);
        });

        Schema::create('designs', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Category::class)->constrained();
            $table->string('name_fr');
            $table->string('name_en');
            $table->text('description_fr')->nullable();
            $table->text('description_en')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Price per store per category + size (a size belongs to one category).
        // A size is available in a store when it has a price there.
        Schema::create('store_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Store::class)->constrained();
            $table->foreignIdFor(Size::class)->constrained();
            $table->unsignedInteger('price_cents');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['store_id', 'size_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_prices');
        Schema::dropIfExists('designs');
        Schema::dropIfExists('category_flavour');
        Schema::dropIfExists('flavours');
        Schema::dropIfExists('sizes');
        Schema::dropIfExists('categories');
    }
};
