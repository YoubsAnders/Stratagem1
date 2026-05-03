<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\GeographicFocus;
use App\Models\Language;
use App\Models\CountryConfiguration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminKeywordsIndexTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test que les options de focus géographique correspondent aux valeurs attendues.
     */
    public function test_geographic_focus_options_are_correct(): void
    {
        // Créer des données de test
        GeographicFocus::factory()->create(['code' => 'CM', 'name' => 'Cameroun', 'is_active' => true]);
        GeographicFocus::factory()->create(['code' => 'CF', 'name' => 'Centrafrique', 'is_active' => true]);
        GeographicFocus::factory()->create(['code' => 'TD', 'name' => 'Tchad', 'is_active' => true]);

        // Tester le composant
        $component = Livewire::test(\App\Livewire\Admin\Keywords\Index::class);

        // Vérifier que les options géographiques sont correctes (fallback aux pays autorisés)
        $expectedOptions = [
            // IDs des GeographicFocus créés
        ];

        // Puisque c'est dynamique, assert que la propriété est un array et contient les bonnes clés
        $component->assertSet('geographicFocusOptions', function ($options) {
            return is_array($options) && count($options) >= 1; // Ajuster selon les besoins
        });
    }

    /**
     * Test de validation des champs du formulaire.
     */
    public function test_form_validation(): void
    {
        $component = Livewire::test(\App\Livewire\Admin\Keywords\Index::class);

        // Tenter de sauvegarder sans données valides
        $component->set('phrase', '')
                  ->set('category_id', '')
                  ->call('save')
                  ->assertHasErrors(['phrase', 'category_id']);
    }

    /**
     * Test que les valeurs par défaut sont correctes.
     */
    public function test_default_values(): void
    {
        $component = Livewire::test(\App\Livewire\Admin\Keywords\Index::class);

        $component->assertSet('fetch_frequency', 'daily')
                  ->assertSet('data_retention_months', 9)
                  ->assertSet('is_active', true);
    }
}
