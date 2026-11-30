<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A design offered in a campaign, with the sizes and flavours offered there. Sold at the store price. */
#[Fillable(['campaign_id', 'design_id', 'position'])]
class CampaignDesign extends Model
{
    use HasFactory, SoftDeletes;

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function design(): BelongsTo
    {
        return $this->belongsTo(Design::class);
    }

    public function sizes(): BelongsToMany
    {
        return $this->belongsToMany(Size::class);
    }

    public function flavours(): BelongsToMany
    {
        return $this->belongsToMany(Flavour::class);
    }
}
