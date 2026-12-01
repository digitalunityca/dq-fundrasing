<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use App\Support\Storefront;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

/**
 * A content page (policy, FAQ…) shared by every storefront, at
 * /{slug_fr} or /{slug_en}. Active pages are linked in the footer, in order.
 */
#[Fillable(['title_fr', 'title_en', 'slug_fr', 'slug_en', 'body_fr', 'body_en', 'is_active', 'position'])]
class Page extends Model
{
    use HasFactory, HasLocalizedAttributes, SoftDeletes;

    /** Storefront paths a page slug can't take. */
    public const array RESERVED_SLUGS = ['en', 'campagne', 'campaign', 'commande', 'checkout', 'livewire', 'up', 'storage', 'build', 'webhooks', 'admin'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('position')->orderBy('id');
    }

    /** @return Collection<int, self> */
    public static function footerLinks(): Collection
    {
        return static::query()->active()->get(['id', 'title_fr', 'title_en', 'slug_fr', 'slug_en']);
    }

    /** The page the "sales policy" links point to: the first active page. */
    public static function policy(): ?self
    {
        return static::query()->active()->first();
    }

    /** The page's storefront URL in the current language. */
    public function url(): string
    {
        return Storefront::route('page', ['pageSlug' => $this->localized('slug')]);
    }

    public static function findActiveBySlug(string $slug): ?self
    {
        return static::query()->active()->where(fn (Builder $query) => $query->where('slug_fr', $slug)->orWhere('slug_en', $slug))->first();
    }

    /** The body in the current language, as safe HTML. */
    public function renderedBody(?string $locale = null): string
    {
        return RichContentRenderer::make($this->localized('body', $locale))->toHtml();
    }
}
