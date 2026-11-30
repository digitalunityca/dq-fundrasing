<?php

namespace App\Actions\Campaigns;

use App\Models\Campaign;
use App\Models\Student;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Adds the given number of student codes to a campaign: one random
 * 6-character code per student, unique across all campaigns (archived
 * codes included), so codes can't be guessed and last year's stop working.
 * The Manager can add more later.
 */
class GenerateStudentCodes
{
    use AsAction;

    public const int MAX_PER_BATCH = 1000;

    public const int MAX_PER_CAMPAIGN = 3000;

    /** @return Collection<int, Student> the new codes */
    public function handle(User $actor, Campaign $campaign, int $quantity): Collection
    {
        if (! $actor->can('manageStudents', $campaign)) {
            throw new AuthorizationException(__('You are not allowed to manage the student codes of this campaign.'));
        }

        $remaining = self::MAX_PER_CAMPAIGN - $campaign->students()->count();

        Validator::make(['quantity' => $quantity], [
            'quantity' => ['required', 'integer', 'min:1', 'max:'.min(self::MAX_PER_BATCH, max($remaining, 0))],
        ], [
            'quantity.max' => $remaining < self::MAX_PER_BATCH
                ? __('A campaign holds at most :max codes; you can add :remaining more.', ['max' => self::MAX_PER_CAMPAIGN, 'remaining' => max($remaining, 0)])
                : __('Generate at most :max codes at a time.', ['max' => self::MAX_PER_BATCH]),
        ])->validate();

        return DB::transaction(function () use ($campaign, $quantity): Collection {
            $codes = $this->uniqueCodes($quantity);
            $now = now();

            Student::insert(array_map(fn (string $code): array => [
                'campaign_id' => $campaign->getKey(),
                'code' => $code,
                'created_at' => $now,
                'updated_at' => $now,
            ], $codes));

            return $campaign->students()->whereIn('code', $codes)->orderBy('id')->get();
        });
    }

    /** @return list<string> */
    private function uniqueCodes(int $quantity): array
    {
        $codes = [];

        while (count($codes) < $quantity) {
            $candidates = [];

            while (count($candidates) < $quantity - count($codes)) {
                $code = Student::randomCode();

                if (! isset($codes[$code])) {
                    $candidates[$code] = $code;
                }
            }

            $taken = Student::withTrashed()->whereIn('code', $candidates)->pluck('code')->all();

            foreach (array_diff($candidates, $taken) as $code) {
                $codes[$code] = $code;
            }
        }

        return array_values($codes);
    }
}
