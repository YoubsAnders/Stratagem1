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
'searchEnabled' => true,
])

@php
$elementId = $id ?? 'choices-'.Str::random(8);
$isInvalid = $error ? 'is-invalid' : '';
@endphp

<div wire:ignore
    x-data="{
        choices: null,
        initialized: false,
        init() {
            this.initChoices();
            
            // Watch for Livewire updates
            this.$wire.$hook('commit', ({ succeed }) => {
                succeed(() => {
                    this.$nextTick(() => {
                        this.syncChoices();
                    });
                });
            });
        },
        initChoices() {
            // Check if element is already initialized
            if (this.$refs.select && this.$refs.select.classList.contains('choices__input')) {
                console.warn('Choices already initialized, skipping...');
                return;
            }
            
            // Properly destroy existing instance
            if (this.choices) {
                try {
                    this.choices.destroy();
                } catch (e) {
                    console.warn('Error destroying choices:', e);
                }
                this.choices = null;
            }
            
            // Reset the select element to its original state
            if (this.$refs.select) {
                this.$refs.select.classList.remove('choices__input', 'choices__input--cloned');
                this.$refs.select.removeAttribute('hidden');
                this.$refs.select.removeAttribute('aria-hidden');
                this.$refs.select.removeAttribute('tabindex');
                
                // Remove any choices containers
                const choicesContainer = this.$refs.select.parentElement.querySelector('.choices');
                if (choicesContainer && choicesContainer !== this.$refs.select) {
                    choicesContainer.remove();
                }
            }
            
            // Wait for DOM to be ready
            this.$nextTick(() => {
                this.choices = new Choices(this.$refs.select, {
                    removeItemButton: true,
                    placeholderValue: '{{ $placeholder }}',
                    searchEnabled: {{ $searchEnabled ? 'true' : 'false' }},
                    shouldSort: false,
                    duplicateItemsAllowed: false,
                    classNames: {
                        containerInner: 'choices__inner',
                        input: 'choices__input',
                        item: 'choices__item',
                        button: 'choices__button'
                    }
                });
                
                this.syncChoices();
                this.initialized = true;
                
                // Add event listener for changes
                this.$refs.select.addEventListener('change', () => {
                    const values = this.getSelectedValues();
                    this.$wire.set('{{ $wireModel }}', values);
                });
            });
        },
        getSelectedValues() {
            if (!this.$refs.select) return [];
            return Array.from(this.$refs.select.selectedOptions)
                       .map(option => option.value);
        },
        syncChoices() {
            if (!this.choices || !this.initialized) return;
            
            try {
                const serverValues = this.$wire.get('{{ $wireModel }}') || [];
                const currentValues = this.getSelectedValues();
                
                if (JSON.stringify(currentValues.sort()) !== JSON.stringify(serverValues.sort())) {
                    this.choices.removeActiveItems();
                    serverValues.forEach(value => {
                        try {
                            this.choices.setChoiceByValue(String(value));
                        } catch (e) {
                            console.warn('Could not set choice:', value, e);
                        }
                    });
                }
            } catch (error) {
                console.error('Error syncing choices:', error);
            }
        }
     }"
    x-init="init()"
    @reset-choices.window="initChoices()">

    @if($label)
    <label for="{{ $elementId }}" class="form-label">
        {{ $label }}
        @if($required) <span class="text-danger">*</span> @endif
    </label>
    @endif

    <select
        id="{{ $elementId }}"
        x-ref="select"
        multiple
        class="form-control {{ $isInvalid }}"
        {{ $required ? 'required' : '' }}>
        @foreach($options as $value => $label)
        <option value="{{ $value }}" @if(in_array($value, $selected)) selected @endif>
            {{ $label }}
        </option>
        @endforeach
    </select>

    @if($help)
    <small class="form-text text-muted">{{ $help }}</small>
    @endif

    @if($error)
    <div class="invalid-feedback d-block">{{ $error }}</div>
    @endif
</div>