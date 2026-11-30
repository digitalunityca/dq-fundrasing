<?php

namespace App\Filament\Schemas\Components;

use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Tabs\Tab;
use Livewire\Component as Livewire;

/**
 * Gives every form tab a red badge with the number of its fields that
 * failed validation, so errors on a hidden tab are visible. (Filament
 * itself already opens the first tab with an error and scrolls to it.)
 */
class TabErrorCount
{
    public static function apply(Tab $tab): Tab
    {
        return $tab
            ->badge(fn (Tab $component, Livewire $livewire): ?int => self::count($component, $livewire))
            ->badgeColor('danger');
    }

    private static function count(Tab $tab, Livewire $livewire): ?int
    {
        $errors = $livewire->getErrorBag();

        if ($errors->isEmpty()) {
            return null;
        }

        $count = 0;

        foreach ($tab->getChildSchemas() as $schema) {
            foreach ($schema->getFlatFields() as $field) {
                /** @var Field $field */
                $statePath = $field->getStatePath();

                if ($errors->has($statePath) || $errors->has("{$statePath}.*")) {
                    $count++;
                }
            }
        }

        return $count ?: null;
    }
}
