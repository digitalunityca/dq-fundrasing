<?php

namespace App\Actions\Catalogue\Concerns;

use App\Enums\Locale;
use App\Support\Text;

trait CleansCatalogueText
{
    /**
     * Normalizes the FR/EN names (spacing, apostrophes) and trims the FR/EN
     * descriptions, turning blank ones into null.
     *
     * @param  array<string, mixed>  $data
     * @param  list<string>  $names
     * @param  list<string>  $texts
     * @return array<string, mixed>
     */
    protected function cleanLocalized(array $data, array $names = ['name'], array $texts = ['description']): array
    {
        foreach (Locale::cases() as $locale) {
            foreach ($names as $field) {
                $key = "{$field}_{$locale->value}";

                if (array_key_exists($key, $data)) {
                    $data[$key] = Text::name($data[$key]);
                }
            }

            foreach ($texts as $field) {
                $key = "{$field}_{$locale->value}";

                if (array_key_exists($key, $data)) {
                    $data[$key] = filled($data[$key]) ? trim($data[$key]) : null;
                }
            }
        }

        return $data;
    }
}
