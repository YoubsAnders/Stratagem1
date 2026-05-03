// resources/js/app.js

import './bootstrap'; // Keep this for Axios/Laravel Echo setup if used
import * as bootstrap from 'bootstrap'; // Import all of Bootstrap's JS
window.bootstrap = bootstrap; // Optionally make it globally available if needed by other legacy scripts

import Choices from 'choices.js'; // Import Choices.js
import { Chart, registerables } from 'chart.js';

// Make Chart.js globally accessible
window.Chart = Chart;

Chart.register(...registerables);

document.addEventListener('alpine:init', () => {
    Alpine.data('choicesMultiSelect', (prettyname, wireModel, selected) => {
        return {
            selectInstance: null,
            eventHandler: null,
            init() {
                // Initialize Choices instance only once
                this.selectInstance = new Choices(this.$refs[prettyname], {
                    itemSelectText: '',
                    removeItems: true,
                    removeItemButton: true,
                    noResultsText: 'No results found',
                    noChoicesText: 'No options available',
                });

                // Set initial selected values if any
                const initialSelected = Array.isArray(selected) ? selected : (selected ? [selected] : []);
                this.selectInstance.setChoiceByValue(initialSelected);

                // On change, update Livewire property
                this.selectInstance.passedElement.element.addEventListener('change', () => {
                    const rawValues = this.selectInstance.getValue(true);
                    let normalized = [];
                    if (Array.isArray(rawValues)) {
                        normalized = rawValues.map(item => (typeof item === 'object' && item !== null && item.value) ? String(item.value) : String(item));
                    } else if (rawValues != null) {
                        normalized = [String(rawValues)];
                    }
                    this.$wire.set(wireModel, normalized);
                });

                // Remove any existing event listener to avoid duplicates
                if (this.eventHandler) {
                    window.removeEventListener('refreshChoices', this.eventHandler);
                }

                // Listen for refreshChoices event to update options
                this.eventHandler = (event) => {
                    if (event.detail.id === prettyname) {
                        // Clear existing choices and selected items completely
                        this.selectInstance.clearChoices(); // Clears choices but keeps selected items
                        this.selectInstance.clearStore(); // Clears everything (choices + items) — use carefully

                        // Prepare choices array without duplicates
                        const uniqueOptionsMap = {};
                        for (const [value, label] of Object.entries(event.detail.options)) {
                            uniqueOptionsMap[value] = label;
                        }
                        const uniqueChoices = Object.entries(uniqueOptionsMap).map(([value, label]) => ({ value, label }));

                        // Replace all choices with new unique choices
                        this.selectInstance.setChoices(uniqueChoices, 'value', 'label', true);

                        // Clear all selected items in UI and in Livewire model
                        this.selectInstance.removeActiveItems();
                        this.selectInstance.setValue([]);
                        this.$wire.set(wireModel, []);
                    }
                };

                window.addEventListener('refreshChoices', this.eventHandler);

                // Sync Livewire changes with Choices
                this.$wire.$watch(wireModel, (newValues) => {
                    const currentValues = this.selectInstance.getValue(true);
                    const normalizedNew = Array.isArray(newValues) ? newValues : (newValues ? [newValues] : []);

                    if (JSON.stringify(currentValues.sort()) !== JSON.stringify(normalizedNew.sort())) {
                        this.selectInstance.setChoiceByValue(normalizedNew);
                    }
                });
            },
            destroy() {
                // Clean up event listener when component destroyed
                if (this.eventHandler) {
                    window.removeEventListener('refreshChoices', this.eventHandler);
                }
                if (this.selectInstance) {
                    this.selectInstance.destroy();
                }
            }
        }
    });


});
