<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-globe me-2"></i>
                        Configuration du Pays Actif
                    </h5>
                </div>
                <div class="card-body">
                    @if($activeCountry)
                        <div class="alert alert-info">
                            <h6 class="alert-heading">
                                <span class="flag">{{ $activeCountry->settings['flag'] ?? '🏳️' }}</span>
                                Pays Actuellement Actif: {{ $activeCountry->country_name }}
                            </h6>
                            <p class="mb-0">
                                <strong>Devise:</strong> {{ $activeCountry->settings['currency'] ?? 'N/A' }} |
                                <strong>Langue:</strong> {{ strtoupper($activeCountry->settings['language'] ?? 'fr') }}
                            </p>
                        </div>
                    @endif

                    <div class="row">
                        @foreach($allowedCountries as $code => $country)
                            <div class="col-md-4 mb-3">
                                <div class="card h-100 {{ $activeCountry && $activeCountry->country_code === $code ? 'border-primary bg-light' : '' }}">
                                    <div class="card-body text-center">
                                        <div class="mb-3">
                                            <span style="font-size: 3rem;">{{ $country['flag'] }}</span>
                                        </div>
                                        <h5 class="card-title">{{ $country['name'] }}</h5>
                                        <p class="text-muted small mb-3">
                                            Devise: {{ $country['currency'] }}<br>
                                            Langue: {{ strtoupper($country['language']) }}
                                        </p>

                                        @if($activeCountry && $activeCountry->country_code === $code)
                                            <button class="btn btn-success btn-sm" disabled>
                                                <i class="fas fa-check me-1"></i>
                                                Actif
                                            </button>
                                        @else
                                            <button
                                                class="btn btn-outline-primary btn-sm"
                                                wire:click="switchCountry('{{ $code }}')"
                                                wire:confirm="Êtes-vous sûr de vouloir changer le pays actif vers {{ $country['name'] }} ? Toutes les données vont s'adapter automatiquement."
                                            >
                                                <i class="fas fa-exchange-alt me-1"></i>
                                                Sélectionner
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4">
                        <div class="alert alert-warning">
                            <h6><i class="fas fa-info-circle me-2"></i>Information importante</h6>
                            <p class="mb-0">
                                Le changement de pays adaptera automatiquement :
                            </p>
                            <ul class="mb-0 mt-2">
                                <li>Les mots-clés disponibles dans les formulaires</li>
                                <li>Les sources de données pertinentes</li>
                                <li>Les concurrents et acteurs locaux</li>
                                <li>Les catégories de surveillance stratégique</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>