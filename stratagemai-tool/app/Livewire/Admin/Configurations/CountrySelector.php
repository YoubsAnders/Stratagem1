<?php

namespace App\Livewire\Admin\Configurations;

use App\Models\CountryConfiguration;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;
use Livewire\Attributes\Title;
use Livewire\Attributes\Layout;

#[Title('Configuration Pays')]
#[Layout('components.layouts.app')]
class CountrySelector extends Component
{
    use AuthorizesRequests;

    public $selectedCountry = '';
    public $showModal = false;

    public function mount()
    {
        $this->authorize('configuration.view');

        $activeCountry = CountryConfiguration::getActiveCountry();
        $this->selectedCountry = $activeCountry ? $activeCountry->country_code : 'CM';
    }

    public function switchCountry($countryCode)
    {
        $this->authorize('configuration.manage');

        try {
            CountryConfiguration::switchToCountry($countryCode);
            $this->selectedCountry = $countryCode;

            session()->flash('success', 'Pays changé avec succès ! Les données vont s\'adapter automatiquement.');

            // Rediriger vers le dashboard pour voir les changements
            return redirect()->route('dashboard');

        } catch (\Exception $e) {
            session()->flash('error', 'Erreur lors du changement de pays: ' . $e->getMessage());
        }
    }

    public function getAllowedCountriesProperty()
    {
        return CountryConfiguration::getAllowedCountries();
    }

    public function getActiveCountryProperty()
    {
        return CountryConfiguration::getActiveCountry();
    }

    public function render()
    {
        return view('livewire.admin.configurations.country-selector', [
            'allowedCountries' => $this->allowedCountries,
            'activeCountry' => $this->activeCountry,
        ]);
    }
}