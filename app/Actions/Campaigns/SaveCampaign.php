<?php

namespace App\Actions\Campaigns;

use App\Enums\CampaignStatus;
use App\Enums\Permission;
use App\Models\Campaign;
use App\Models\CampaignDesign;
use App\Models\Design;
use App\Models\Organization;
use App\Models\User;
use App\Rules\CampaignSlug;
use App\Support\Text;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidatorInstance;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Creates or updates a campaign of one of the actor's organizations, with the
 * designs it sells (in display order) and, for each, the sizes and
 * flavours offered. The campaign belongs to the organization's store. Once it has
 * been published, its organization and address are locked: its link is
 * being shared.
 */
class SaveCampaign
{
    use AsAction;

    /**
     * @param  array{
     *     store_id: int|string, organization_id: int|string, name: string, slug: string, message_fr?: ?string, message_en?: ?string,
     *     sale_starts_on: string, sale_ends_on: string, pickup_starts_on: string, pickup_ends_on: string,
     *     earned_percentage: float|int|string,
     *     designs: list<array{design_id: int|string, size_ids?: list<int|string>, flavour_ids?: list<int|string>}>,
     * }  $data
     */
    public function handle(User $actor, array $data, ?Campaign $campaign = null): Campaign
    {
        $campaign ??= new Campaign(['status' => CampaignStatus::Draft]);

        if (! $actor->can(Permission::ManageCampaigns->value)) {
            throw new AuthorizationException(__('You are not allowed to manage campaigns.'));
        }

        if ($campaign->exists && ! $actor->canAccessStore($campaign->store_id)) {
            throw new AuthorizationException(__('This campaign belongs to a store you do not manage.'));
        }

        if (filled($data['store_id'] ?? null) && ! $actor->canAccessStore((int) $data['store_id'])) {
            throw new AuthorizationException(__('You can only run campaigns in your own stores.'));
        }

        $data = $this->clean($data);

        $this->validate($data, $campaign);

        return DB::transaction(function () use ($campaign, $data): Campaign {
            $campaign->fill(Arr::only($data, [
                'store_id', 'organization_id', 'name', 'slug', 'message_fr', 'message_en',
                'sale_starts_on', 'sale_ends_on', 'pickup_starts_on', 'pickup_ends_on', 'earned_percentage',
            ]))->save();

            $this->syncDesigns($campaign, $data['designs']);

            return $campaign->unsetRelation('designs');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function clean(array $data): array
    {
        $data['name'] = Text::name($data['name'] ?? null);
        $data['slug'] = Str::lower(trim((string) ($data['slug'] ?? '')));

        foreach (['message_fr', 'message_en'] as $key) {
            $data[$key] = filled($data[$key] ?? null) ? trim($data[$key]) : null;
        }

        $data['designs'] = array_values(array_map(fn (array $item): array => [
            'design_id' => filled($item['design_id'] ?? null) ? (int) $item['design_id'] : null,
            'size_ids' => array_values(array_unique(array_map('intval', $item['size_ids'] ?? []))),
            'flavour_ids' => array_values(array_unique(array_map('intval', $item['flavour_ids'] ?? []))),
        ], $data['designs'] ?? []));

        return $data;
    }

    /** @param  array<string, mixed>  $data */
    private function validate(array $data, Campaign $campaign): void
    {
        $validator = Validator::make($data, [
            'store_id' => ['required', 'integer', Rule::exists('stores', 'id')->withoutTrashed()],
            'organization_id' => ['required', 'integer', Rule::exists('organizations', 'id')->withoutTrashed()],
            'name' => ['required', 'string', 'max:255', 'regex:/\pL/u'],
            'slug' => ['required', 'string', new CampaignSlug($campaign)],
            'message_fr' => ['nullable', 'string', 'max:2000'],
            'message_en' => ['nullable', 'string', 'max:2000'],
            'sale_starts_on' => ['required', 'date'],
            'sale_ends_on' => ['required', 'date', 'after_or_equal:sale_starts_on'],
            'pickup_starts_on' => ['required', 'date', 'after_or_equal:sale_ends_on'],
            'pickup_ends_on' => ['required', 'date', 'after_or_equal:pickup_starts_on'],
            'earned_percentage' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
            'designs' => ['required', 'array', 'min:1'],
            'designs.*.design_id' => ['required', 'integer', 'distinct', Rule::exists('designs', 'id')->withoutTrashed()],
            'designs.*.size_ids' => ['required', 'array', 'min:1'],
            'designs.*.flavour_ids' => ['array'],
        ], [
            'name.regex' => __('The name must contain letters.'),
            'sale_ends_on.after_or_equal' => __('Sales must end on or after the day they start.'),
            'pickup_starts_on.after_or_equal' => __('Pickup must start on or after the last day of sales.'),
            'pickup_ends_on.after_or_equal' => __('Pickup must end on or after the day it starts.'),
            'designs.required' => __('Add at least one design.'),
            'designs.min' => __('Add at least one design.'),
            'designs.*.design_id.distinct' => __('This design is already in the campaign.'),
            'designs.*.size_ids.required' => __('Pick at least one size.'),
            'designs.*.size_ids.min' => __('Pick at least one size.'),
        ]);

        $validator->after(function (ValidatorInstance $validator) use ($data, $campaign): void {
            if ($campaign->isSlugLocked()) {
                if ($data['slug'] !== $campaign->slug) {
                    $validator->errors()->add('slug', __('The address can\'t change once the campaign has been published.'));
                }

                if ((int) $data['organization_id'] !== $campaign->organization_id) {
                    $validator->errors()->add('organization_id', __('The organization can\'t change once the campaign has been published.'));
                }

                if ((int) $data['store_id'] !== $campaign->store_id) {
                    $validator->errors()->add('store_id', __('The store can\'t change once the campaign has been published.'));
                }
            }

            $this->validateDesignOptions($validator, $data['designs'], $campaign);
        });

        $validator->validate();
    }

    /**
     * Each design offers only sizes and flavours of its own category, and
     * at least one flavour when its category has flavours. An inactive
     * design can't be added, but a campaign keeps the ones it already sells.
     *
     * @param  list<array{design_id: ?int, size_ids: list<int>, flavour_ids: list<int>}>  $items
     */
    private function validateDesignOptions(ValidatorInstance $validator, array $items, Campaign $campaign): void
    {
        $soldIds = $campaign->exists ? $campaign->designs()->pluck('design_id')->all() : [];

        $designs = Design::query()
            ->with(['category.sizes', 'category.flavours'])
            ->findMany(array_filter(array_column($items, 'design_id')))
            ->keyBy('id');

        foreach ($items as $index => $item) {
            $category = $designs->get($item['design_id'])?->category;

            if ($category === null) {
                continue;
            }

            if (! $designs->get($item['design_id'])->isOffered() && ! in_array($item['design_id'], $soldIds, true)) {
                $validator->errors()->add("designs.{$index}.design_id", __('This design is inactive and can\'t be added to a campaign.'));
            }

            if (array_diff($item['size_ids'], $category->sizes->modelKeys()) !== []) {
                $validator->errors()->add("designs.{$index}.size_ids", __('Pick sizes of this design\'s category.'));
            }

            $categoryFlavourIds = $category->flavours->modelKeys();

            if (array_diff($item['flavour_ids'], $categoryFlavourIds) !== []) {
                $validator->errors()->add("designs.{$index}.flavour_ids", __('Pick flavours of this design\'s category.'));
            } elseif ($categoryFlavourIds !== [] && $item['flavour_ids'] === []) {
                $validator->errors()->add("designs.{$index}.flavour_ids", __('Pick at least one flavour.'));
            }
        }
    }

    /**
     * Keeps the given designs in order with their sizes and flavours, and
     * archives the ones left out. A design added back is restored.
     *
     * @param  list<array{design_id: int, size_ids: list<int>, flavour_ids: list<int>}>  $items
     */
    private function syncDesigns(Campaign $campaign, array $items): void
    {
        $existing = $campaign->designs()->withTrashed()->get()->keyBy('design_id');
        $keptIds = [];

        foreach ($items as $position => $item) {
            /** @var CampaignDesign $campaignDesign */
            $campaignDesign = $existing->get($item['design_id']) ?? $campaign->designs()->make(['design_id' => $item['design_id']]);

            if ($campaignDesign->trashed()) {
                $campaignDesign->restore();
            }

            $campaignDesign->fill(['position' => $position])->save();
            $campaignDesign->sizes()->sync($item['size_ids']);
            $campaignDesign->flavours()->sync($item['flavour_ids']);
            $keptIds[] = $campaignDesign->getKey();
        }

        $campaign->designs()->whereKeyNot($keptIds)->get()->each->delete();
    }
}
