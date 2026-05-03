import axios from 'axios';
import 'bootstrap';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Import Alpine.js only if not already loaded (Livewire loads it automatically)
if (!window.Alpine) {
    import('alpinejs').then(module => {
        window.Alpine = module.default;
        window.Alpine.start();
    });
}

// Import Alpine.js only if not already loaded (Livewire loads it automatically)
if (!window.Alpine) {
    import('alpinejs').then(module => {
        window.Alpine = module.default;
        window.Alpine.start();
    });
}
