<?php

namespace App\Livewire\Components;

use Livewire\Component;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class LanguageSwitcher extends Component
{
    public string $currentLocale;
    public array $availableLocales = [
        'en' => [
            'name' => 'English',
            'flag' => '🇺🇸',
            'code' => 'en'
        ],
        'fr' => [
            'name' => 'Français',
            'flag' => '🇫🇷',
            'code' => 'fr'
        ]
    ];

    public function mount()
    {
        $this->currentLocale = App::getLocale();
    }

    public function render()
    {
        return view('livewire.components.language-switcher');
    }
}
