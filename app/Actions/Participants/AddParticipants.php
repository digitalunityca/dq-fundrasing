<?php

namespace App\Actions\Participants;

use App\Models\Campaign;
use App\Models\Participant;
use App\Models\User;
use App\Support\Text;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Adds the names staff paste for a campaign, one per line, written as they
 * like. Blank lines and names already in the campaign (same spelling,
 * ignoring case and accents) are skipped, so pasting an updated list again
 * only adds the new people.
 */
class AddParticipants
{
    use AsAction;

    public const int MAX_NAME_LENGTH = 120;

    /** @return Collection<int, Participant> the participants added */
    public function handle(User $actor, Campaign $campaign, string $names): Collection
    {
        if (! $actor->can('update', $campaign)) {
            throw new AuthorizationException(__('You are not allowed to manage the participants of this campaign.'));
        }

        $lines = collect(preg_split('/\R/u', $names) ?: [])
            ->map(fn (string $line): ?string => Text::name($line))
            ->filter()
            ->values();

        Validator::make(['names' => $lines->all()], [
            'names' => ['required', 'array', 'min:1'],
            'names.*' => ['string', 'max:'.self::MAX_NAME_LENGTH],
        ], [
            'names.required' => __('Type at least one name.'),
            'names.*.max' => __('Each name holds at most :max characters.', ['max' => self::MAX_NAME_LENGTH]),
        ])->validate();

        $existing = $campaign->participants()->pluck('name')->map(fn (string $name): string => self::key($name));

        return $lines
            ->unique(fn (string $name): string => self::key($name))
            ->reject(fn (string $name): bool => $existing->contains(self::key($name)))
            ->map(fn (string $name): Participant => $campaign->participants()->create(['name' => $name]))
            ->values();
    }

    /** "Marie-Ève Tremblay" and "marie-eve tremblay" are the same person. */
    public static function key(string $name): string
    {
        return mb_strtolower(transliterator_transliterate('Any-Latin; Latin-ASCII', $name) ?: $name);
    }
}
