<?php

namespace App\Filament\Pages;

use App\Enums\Locale;
use App\Support\PasswordPolicy;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Filament's profile page with the language choice, the password rule
 * spelled out, and the current password always shown (required as soon as
 * the password or email changes).
 */
class EditProfile extends BaseEditProfile
{
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getNameFormComponent(),
                $this->getEmailFormComponent(),
                Select::make('locale')
                    ->label(__('Language'))
                    ->options(Locale::class)
                    ->required(),
                $this->getCurrentPasswordFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ]);
    }

    protected function getPasswordFormComponent(): Component
    {
        /** @var TextInput $field */
        $field = parent::getPasswordFormComponent();

        return $field->helperText(PasswordPolicy::description());
    }

    protected function getCurrentPasswordFormComponent(): Component
    {
        /** @var TextInput $field */
        $field = parent::getCurrentPasswordFormComponent();

        return $field
            ->visible()
            ->belowContent(__('Needed to change your password or email.'))
            ->required(fn (Get $get): bool => filled($get('password')) || ($get('email') !== $this->getUser()->getAttributeValue('email')));
    }
}
