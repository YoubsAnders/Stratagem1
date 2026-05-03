<div class="card border-0 shadow-sm h-100">
    <div class="card-header bg-white border-bottom">
        <h6 class="card-title mb-0">{{ __('dashboard.geographic_focus_map') }}</h6>
    </div>
    <div class="card-body p-0 position-relative">
        <div id="map-container" style="height: 400px; width: 100%;">
            <div id="geoMap" class="w-100 h-100"></div>
            <div id="map-debug" class="small text-muted p-2"></div>
        </div>
        @if(empty($mapData))
        <div class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center"
            style="background: rgba(255, 255, 255, 0.8);">
            <span class="text-muted">{{ __('dashboard.no_geographic_data_found') }}</span>
        </div>
        @endif
    </div>
</div>

@push('styles')
<link href="https://unpkg.com/maplibre-gl@3.6.2/dist/maplibre-gl.css" rel="stylesheet" />
<style>
    .marker {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        width: 14px;
        height: 14px;
        border-radius: 50%;
        cursor: pointer;
    }
</style>
@endpush

@push('scripts')
<script src="https://unpkg.com/maplibre-gl@3.6.2/dist/maplibre-gl.js"></script>
<script>
    console.log("Initial mapData:", @json($mapData));
    document.addEventListener('DOMContentLoaded', function() {
        const mapElement = document.getElementById('geoMap');
        const debugElement = document.getElementById('map-debug');
        let map, markers = [];

        function logDebug(msg) {

            if (debugElement) debugElement.innerHTML = msg;
        }

        // Initialize MapLibre map
        function initMap() {
            if (!mapElement) {

                return;
            }
            map = new maplibregl.Map({
                container: 'geoMap',
                style: 'https://demotiles.maplibre.org/style.json', // Open-source style
                center: [0, 20], // Default center
                zoom: 2
            });

            // Add navigation controls
            map.addControl(new maplibregl.NavigationControl());

        }

        // Render markers
        function renderMarkers(data) {
            if (!map) return;

            // Remove existing markers
            markers.forEach(m => m.remove());
            markers = [];

            if (!data || data.length === 0) {
                return;
            }

            const bounds = new maplibregl.LngLatBounds();
            data.forEach(location => {
                if (location.lng && location.lat) {
                    const el = document.createElement('div');
                    el.className = 'marker bg-primary rounded-circle';
                    el.style.width = '12px';
                    el.style.height = '12px';
                    el.style.border = '2px solid white';
                    el.style.boxShadow = '0 0 3px rgba(0,0,0,0.4)';

                    const marker = new maplibregl.Marker(el)
                        .setLngLat([location.lng, location.lat])
                        .setPopup(
                            new maplibregl.Popup({
                                offset: 25
                            })
                            .setHTML(`<strong>${location.name}</strong><br>{{ __('admin.mentions') }}: ${location.count}`)
                        )
                        .addTo(map);

                    markers.push(marker);
                    bounds.extend([location.lng, location.lat]);
                }
            });

            if (!bounds.isEmpty()) {
                map.fitBounds(bounds, {
                    padding: 50
                });
          
            }
        }

        // Initialize map and render initial data
        initMap();
        map.on('load', () => {
            renderMarkers(@json($mapData));
        });

        // Listen for Livewire updates
        Livewire.on('geographicMapDataUpdated', (data) => {
            renderMarkers(data); // Livewire sends data as [payload]
        });
    });
</script>
@endpush