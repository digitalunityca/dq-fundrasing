<?php

namespace App\Filament\Pages\Auth;

use App\Rules\Turnstile;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Filament's login page with Cloudflare's robot check under the password.
 * A token is good for one try, so the widget is reset after every failed
 * attempt (wrong password included).
 */
class Login extends BaseLogin
{
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getRememberFormComponent(),
                $this->getTurnstileFormComponent(),
            ]);
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            return parent::authenticate();
        } catch (ValidationException $exception) {
            $this->resetTurnstile();

            throw $exception;
        }
    }

    protected function getTurnstileFormComponent(): Component
    {
        return ViewField::make('turnstile')
            ->view('filament.forms.turnstile')
            ->hiddenLabel()
            ->rules(fn (): array => ['required', new Turnstile(request()->ip())])
            ->validationMessages(['required' => __('Please confirm you are not a robot.')])
            ->dehydrated(false);
    }

    private function resetTurnstile(): void
    {
        $this->data['turnstile'] = null;
        $this->dispatch('turnstile-reset');
    }
}
