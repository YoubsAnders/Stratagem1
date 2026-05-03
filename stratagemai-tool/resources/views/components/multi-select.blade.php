@props([
'id' => null,
'wireModel' => '',
'options' => [],
'selected' => [],
'label' => '',
'help' => '',
'error' => null,
'required' => false,
'placeholder' => 'Select options',
'searchPlaceholder' => 'Search...',
'maxHeight' => '200px',
'entityType' => '',
])

@php
$elementId = $id ?? 'multi-select-'.Str::random(8);
$isInvalid = $error ? 'is-invalid' : '';
$componentId = 'component-'.Str::random(8);
@endphp

<div
    id="{{ $componentId }}"
    x-data="{
        open: false,
        search: '',
        selectedValues: @entangle($wireModel),
        currentOptions: @js($options),
        entityType: @entangle('entityType'),
        
        init() {
            // Watch for entity type changes
            this.$watch('entityType', () => {
                this.selectedValues = [];
                this.search = '';
                this.open = false;
                this.updateOptions();
            });
            
            // Listen for Livewire updates
            Livewire.on('optionsUpdated', (options) => {
                this.currentOptions = options;
            });
        },
        
        updateOptions() {
            // Force component to get fresh options from Livewire
            this.$nextTick(() => {
                this.currentOptions = @js($options);
            });
        },
        
        get availableOptions() {
            if (!this.search) return this.currentOptions;
            
            const searchTerm = this.search.toLowerCase();
            return Object.fromEntries(
                Object.entries(this.currentOptions).filter(([value, label]) => 
                    label.toLowerCase().includes(searchTerm) ||
                    value.toLowerCase().includes(searchTerm)
                )
            );
        },
        
        get selectedOptions() {
            return this.selectedValues.map(value => ({
                value: value,
                label: this.currentOptions[value] || value
            }));
        },
        
        toggleOption(value) {
            if (this.selectedValues.includes(value)) {
                this.selectedValues = this.selectedValues.filter(v => v !== value);
            } else {
                this.selectedValues = [...this.selectedValues, value];
            }
        },
        
        removeOption(value) {
            this.selectedValues = this.selectedValues.filter(v => v !== value);
        },
        
        clearAll() {
            this.selectedValues = [];
        },
        
        isSelected(value) {
            return this.selectedValues.includes(value);
        },
        
        closeDropdown() {
            this.open = false;
            this.search = '';
        }
    }"
    @click.away="closeDropdown()"
    @options-changed.window="currentOptions = $event.detail"
    class="position-relative">

    @if($label)
    <label for="{{ $elementId }}" class="form-label">
        {{ $label }}
        @if($required) <span class="text-danger">*</span> @endif
    </label>
    @endif

    <!-- Main Input Container -->
    <div
        @click="open = !open"
        class="form-control {{ $isInvalid }} d-flex flex-wrap align-items-center gap-2 cursor-pointer position-relative"
        style="min-height: 44px; cursor: pointer; padding: 8px 12px;">

        <!-- Selected Items -->
        <template x-for="option in selectedOptions" :key="option.value">
            <span class="badge d-flex align-items-center gap-2"
                style="background-color: #0d6efd; color: white; padding: 6px 10px; border-radius: 6px; font-size: 13px; font-weight: 500;">
                <span x-text="option.label"></span>
                <button
                    type="button"
                    @click.stop="removeOption(option.value)"
                    class="btn btn-sm p-0 border-0 bg-transparent d-flex align-items-center justify-content-center"
                    style="width: 16px; height: 16px; margin-left: 4px;"
                    aria-label="Remove">
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="text-white">
                        <path d="M18 6L6 18"></path>
                        <path d="M6 6l12 12"></path>
                    </svg>
                </button>
            </span>
        </template>

        <!-- Placeholder -->
        <span
            x-show="selectedValues.length === 0"
            class="text-muted flex-grow-1"
            style="font-size: 14px;">
            {{ $placeholder }}
        </span>

        <!-- Clear All Button -->
        <button
            x-show="selectedValues.length > 0"
            @click.stop="clearAll()"
            type="button"
            class="btn btn-outline-secondary btn-sm ms-auto"
            style="padding: 4px 8px; font-size: 12px; border-radius: 4px;">
            Clear All
        </button>

        <!-- Dropdown Arrow -->
        <div class="ms-2">
            <svg x-show="!open" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-muted">
                <polyline points="6,9 12,15 18,9"></polyline>
            </svg>
            <svg x-show="open" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-muted">
                <polyline points="18,15 12,9 6,15"></polyline>
            </svg>
        </div>
    </div>

    <!-- Dropdown -->
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 transform scale-95"
        x-transition:enter-end="opacity-100 transform scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100 transform scale-100"
        x-transition:leave-end="opacity-0 transform scale-95"
        class="position-absolute w-100 mt-2 bg-white border rounded-lg shadow-lg dropdown-container"
        style="z-index: 1050; max-height: {{ $maxHeight }}; border: 1px solid #dee2e6;">

        <!-- Fixed Search Header -->
        <div class="search-header position-sticky top-0 bg-white border-bottom" style="z-index: 1;">
            <div class="p-3" style="background-color: #f8f9fa;">
                <div class="position-relative">
                    <input
                        type="text"
                        x-model="search"
                        class="form-control"
                        style="padding-left: 40px; border-radius: 6px; border: 1px solid #dee2e6;"
                        placeholder="{{ $searchPlaceholder }}"
                        @click.stop>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="position-absolute text-muted search-icon" style="left: 12px; top: 50%; transform: translateY(-50%);">
                        <circle cx="11" cy="11" r="8"></circle>
                        <path d="m21 21-4.35-4.35"></path>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Scrollable Options List -->
        <div class="options-list" style="max-height: calc({{ $maxHeight }} - 65px); overflow-y: auto;">
            <div class="py-2">
                <template x-for="[value, label] in Object.entries(availableOptions)" :key="value">
                    <div
                        @click="toggleOption(value)"
                        class="px-3 py-2 cursor-pointer d-flex align-items-center justify-content-between transition-colors option-item"
                        :class="isSelected(value) ? 'bg-primary text-white' : 'hover-bg-light'"
                        style="cursor: pointer; margin: 1px 8px; border-radius: 4px; padding: 10px 12px;">
                        <span x-text="label" style="font-size: 14px; font-weight: 500; margin-right: 12px;"></span>
                        <svg
                            x-show="isSelected(value)"
                            xmlns="http://www.w3.org/2000/svg"
                            width="16"
                            height="16"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="checkmark-icon">
                            <polyline points="20,6 9,17 4,12"></polyline>
                        </svg>
                    </div>
                </template>

                <!-- No Results -->
                <div
                    x-show="Object.keys(availableOptions).length === 0"
                    class="px-3 py-4 text-muted text-center">
                    <div class="d-flex flex-column align-items-center">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-muted mb-2">
                            <circle cx="11" cy="11" r="8"></circle>
                            <path d="m21 21-4.35-4.35"></path>
                        </svg>
                        <span style="font-size: 14px; margin-top: 8px;">{{ __('app.no_options_found') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden Input for Form Submission -->
    <template x-for="value in selectedValues" :key="value">
        <input type="hidden" :name="'{{ $wireModel }}[]'" :value="value">
    </template>

    @if($help)
    <small class="form-text text-muted">{{ $help }}</small>
    @endif

    @if($error)
    <div class="invalid-feedback d-block">{{ $error }}</div>
    @endif
</div>

<style>
    .hover-bg-light:hover {
        background-color: #f8f9fa !important;
        transform: translateY(-1px);
        transition: all 0.2s ease;
    }

    .cursor-pointer {
        cursor: pointer !important;
    }

    .transition-colors {
        transition: all 0.2s ease-in-out;
    }

    .badge:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .form-control:focus {
        border-color: #0d6efd;
        box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
    }

    /* Dropdown container styling */
    .dropdown-container {
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    /* Fixed search header */
    .search-header {
        flex-shrink: 0;
        border-bottom: 1px solid #dee2e6;
        border-top-left-radius: 6px;
        border-top-right-radius: 6px;
    }

    /* Scrollable options list */
    .options-list {
        flex: 1;
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: #c1c1c1 #f1f1f1;
    }

    /* Custom scrollbar for options list */
    .options-list::-webkit-scrollbar {
        width: 6px;
    }

    .options-list::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 3px;
    }

    .options-list::-webkit-scrollbar-thumb {
        background: #c1c1c1;
        border-radius: 3px;
    }

    .options-list::-webkit-scrollbar-thumb:hover {
        background: #a8a8a8;
    }

    /* Search icon spacing */
    .search-icon {
        margin-right: 8px;
    }

    /* Option item spacing */
    .option-item {
        align-items: center;
        gap: 12px;
    }

    /* Checkmark icon spacing */
    .checkmark-icon {
        margin-left: 8px;
        flex-shrink: 0;
    }

    /* Ensure proper spacing in option items */
    .option-item span {
        flex: 1;
    }

    /* No results icon spacing */
    .text-center .mb-2 {
        margin-bottom: 8px !important;
    }
</style>