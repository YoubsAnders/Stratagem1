@if($showModal)
<div class="modal-backdrop-right" wire:click="closeModal"></div>
<div class="modal-right-slide show" style="max-width: 900px; width: 100%;" x-data @refresh-choices.window="
    if ($event.detail.id && $event.detail.options) {
        const selectEl = document.getElementById($event.detail.id);
        if (selectEl && selectEl.choicesInstance) {
            // Replace all options
            selectEl.choicesInstance.clearChoices();
            selectEl.choicesInstance.setChoices(
                Object.entries($event.detail.options).map(([value, label]) => ({ value, label })),
                'value',
                'label',
                true
            );
        }
    }
">
    <div class="modal-header">
        <div>
            <h5 class="modal-title">{{ $editMode ? __('admin.edit') : __('admin.add_new') }} {{ __('admin.keyword') }}</h5>
            <p class="modal-subtitle mb-0">{{ $editMode ? __('admin.update') : __('admin.create') }} {{ __('admin.keyword_monitoring_settings') }}</p>
        </div>
        <button type="button" class="btn-close" wire:click="closeModal">
            <svg xmlns="http://www.w3.org/2000/svg" class="text-white" width="34" height="34" fill="currentColor" viewBox="0 0 34 34">
                <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z" />
            </svg>
        </button>
    </div>
    <div class="modal-body">
        <form wire:submit.prevent="save">
            <!-- Basic Information -->
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">{{ __('admin.basic_information') }}</h6>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="phrase" class="form-label">{{ __('admin.keyword_phrase') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="phrase" wire:model="phrase"
                            placeholder="{{ __('admin.keyword_phrase_placeholder') }}">
                        @error('phrase') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="category_id" class="form-label">{{ __('admin.category') }} <span class="text-danger">*</span></label>
                        <select id="category_id" class="form-select" wire:model.live="category_id">
                            <option value="">{{ __('admin.select_category') }}</option>
                            @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="data_retention_months" class="form-label">{{ __('admin.data_retention_months') }} <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="data_retention_months" wire:model="data_retention_months"
                            placeholder="{{ __('admin.retention_placeholder') }}" min="1" max="120">
                        <div class="form-text">{{ __('admin.data_retention_help') }}</div>
                        @error('data_retention_months') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="fetch_frequency" class="form-label">{{ __('admin.fetch_frequency') }} <span class="text-danger">*</span></label>
                        <select id="fetch_frequency" class="form-select" wire:model.live="fetch_frequency">
                            <option value="hourly">{{ __('admin.hourly') }}</option>
                            <option value="daily">{{ __('admin.daily') }}</option>
                            <option value="weekly">{{ __('admin.weekly') }}</option>
                            <option value="custom">{{ __('admin.custom_hours') }}</option>
                        </select>
                        @error('fetch_frequency') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            @if ($fetch_frequency === 'custom')
            <div class="form-group mb-3">
                <label for="custom_frequency_hours" class="form-label">{{ __('admin.custom_frequency_hours') }} <span class="text-danger">*</span></label>
                <input type="number" class="form-control" id="custom_frequency_hours" wire:model="custom_frequency_hours"
                    placeholder="{{ __('admin.custom_frequency_placeholder') }}" min="1" max="8760">
                <div class="form-text">{{ __('admin.custom_frequency_help') }}</div>
                @error('custom_frequency_hours') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>
            @endif

            <!-- Targeting & Scope -->
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 mt-4">{{ __('admin.targeting_scope') }}</h6>
            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="geographic_focus" class="form-label">{{ __('admin.geographic_focus') }}</label>
                        <x-choices-multi-select
                            id="geographic_focus"
                            wire-model="geographic_focus"
                            label="{{ __('admin.select_geographic_focus') }}"
                            :options="$this->geographicFocusOptions"
                            :selected="$geographic_focus"
                            help="{{ __('admin.geographic_focus_help') }}"
                            :error="$errors->first('geographic_focus')" />
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="languages" class="form-label">{{ __('admin.languages') }}</label>
                        <x-choices-multi-select
                            id="languages"
                            wire-model="languages"
                            label="{{ __('admin.select_languages') }}"
                            :options="$this->languageOptions"
                            :selected="$languages"
                            help="{{ __('admin.languages_help') }}"
                            :error="$errors->first('languages')" />
                    </div>
                </div>
            </div>

            <!-- Associated Sources -->
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 mt-4">{{ __('admin.associated_sources') }}</h6>
            <div class="form-group mb-4">
                <label for="sources" class="form-label">{{ __('admin.select_sources_keyword') }}</label>
                <x-choices-multi-select
                    id="sources"
                    wire-model="sources"
                    label="{{ __('admin.select_sources') }}"
                    :options="$this->availableSources"
                    :selected="$sources"
                    help="{{ __('admin.sources_help') }}"
                    :error="$errors->first('sources')" />
            </div>

            <!-- Alert Conditions -->
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 mt-4">{{ __('admin.alert_conditions') }}</h6>
            <div class="form-group mb-4">
                <label for="alert_conditions" class="form-label">{{ __('admin.select_alert_conditions') }}</label>
                <x-choices-multi-select
                    id="alert_conditions"
                    wire-model="alert_conditions"
                    label="{{ __('admin.select_alert_conditions') }}"
                    :options="$this->availableAlertConditions"
                    :selected="$alert_conditions"
                    help="{{ __('admin.alert_conditions_help') }}"
                    :error="$errors->first('alert_conditions')" />
            </div>

            <!-- Status -->
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 mt-4">{{ __('admin.status') }}</h6>
            <div class="form-group mb-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="is_active" wire:model="is_active">
                    <label class="form-check-label" for="is_active">{{ __('admin.active_keyword') }}</label>
                </div>
                <div class="form-text">{{ __('admin.keyword_toggle_help') }}</div>
            </div>
        </form>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-light mx-3" wire:click="closeModal">{{ __('admin.cancel') }}</button>
        <button type="button" class="btn btn-primary px-4" wire:click="save">
            {{ $editMode ? __('admin.update') : __('admin.create') }} {{ __('admin.keyword') }}
        </button>
    </div>
</div>
@endif