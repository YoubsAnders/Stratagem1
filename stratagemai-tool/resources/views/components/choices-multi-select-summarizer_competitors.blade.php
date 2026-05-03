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
])

@php
$elementId = $id ?? 'choices-'.Str::random(8);
@endphp

@if($label)
<label for="{{ $elementId }}" class="form-label">
    {{ $label }}
    @if($required) <span class="text-danger">*</span> @endif
</label>
@endif

<div wire:ignore>
    <select
        id="{{ $elementId }}"
        x-data="{
            initChoices() {
                const choices = new Choices(this.$refs.select, {
                    removeItemButton: true,
                    placeholderValue: '{{ $placeholder }}',
                    searchEnabled: true,
                    shouldSort: false
                });

                // Set initial values
                @this.get('{{ $wireModel }}').forEach(value => {
                    choices.setChoiceByValue(String(value));
                });

                // Update Livewire when choices change
                this.$refs.select.addEventListener('change', () => {
                    @this.set('{{ $wireModel }}', Array.from(this.$refs.select.selectedOptions).map(option => option.value));
                });

                // Update choices when Livewire changes
                Livewire.hook('message.processed', () => {
                    const currentValues = Array.from(this.$refs.select.selectedOptions).map(option => option.value);
                    const serverValues = @this.get('{{ $wireModel }}') || [];
                    
                    if (JSON.stringify(currentValues) !== JSON.stringify(serverValues)) {
                        choices.removeActiveItems();
                        serverValues.forEach(value => {
                            choices.setChoiceByValue(String(value));
                        });
                    }
                });
            }
        }"
        x-init="initChoices()"
        x-ref="select"
        multiple
        class="form-control"
        {{ $required ? 'required' : '' }}>
        @foreach($options as $value => $label)
        <option value="{{ $value }}">{{ $label }}</option>
        @endforeach
    </select>
</div>

@if($help)
<small class="form-text text-muted">{{ $help }}</small>
@endif

@if($error)
<div class="invalid-feedback d-block">{{ $error }}</div>
@endif