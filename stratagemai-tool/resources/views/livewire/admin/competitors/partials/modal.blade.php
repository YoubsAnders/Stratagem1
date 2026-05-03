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
            <h5 class="modal-title">{{ $editMode ? __('admin.edit_competitor') : __('admin.add_new_competitor') }}</h5>
            <p class="modal-subtitle mb-0">{{ $editMode ? __('admin.update_entity_monitoring') : __('admin.create_entity_monitoring') }}</p>
        </div>
        <button type="button" class="btn-close" wire:click="closeModal">
            <svg xmlns="http://www.w3.org/2000/svg" class="text-white" width="34" height="34" fill="currentColor" viewBox="0 0 34 34" aria-hidden="true" focusable="false">
                <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z" />
            </svg>
        </button>
    </div>
    <div class="modal-body">
        <form wire:submit.prevent="save">
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">{{ __('admin.basic_information') }}</h6>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="name" class="form-label">{{ __('admin.entity_name') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" wire:model="name"
                            placeholder="e.g., 'Acme Corp', 'Synergy Solutions'">
                        @error('name') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="relationship_type" class="form-label">{{ __('admin.relationship_type') }} <span class="text-danger">*</span></label>
                        <select id="relationship_type" class="form-select" wire:model="relationship_type">
                            <option value="competitor">{{ __('admin.competitor') }}</option>
                            <option value="partner">{{ __('admin.partner') }}</option>
                        </select>
                        @error('relationship_type') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="row">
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
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="website" class="form-label">{{ __('admin.website') }}</label>
                        <input type="url" class="form-control" id="website" wire:model="website"
                            placeholder="e.g., 'https://www.example.com'">
                        @error('website') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="data_retention_months" class="form-label">{{ __('admin.data_retention_months') }} <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="data_retention_months" wire:model="data_retention_months"
                            placeholder="{{ __('admin.retention_placeholder') }}" min="1" max="120">
                        <div class="form-text">{{ __('admin.entity_data_retention_help') }}</div>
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
                            <option value="monthly">{{ __('admin.monthly') }}</option>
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

            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 mt-4">{{ __('admin.detailed_information') }}</h6>
            <div class="form-group mb-3">
                <label for="industry" class="form-label">{{ __('admin.industry') }}</label>
                <input type="text" class="form-control" id="industry" wire:model="industry"
                    placeholder="e.g., 'Software', 'Manufacturing', 'Finance'">
                @error('industry') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>
            <div class="form-group mb-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <label class="form-label mb-0">{{ __('admin.social_media_handles') }}</label>
                    <button type="button" class="btn btn-sm btn-outline-primary" wire:click="addSocialMedia">
                        <i class="fas fa-plus me-1"></i>{{ __('admin.add_platform') }}
                    </button>
                </div>
                
                @if(empty($social_media_handles))
                    <div class="text-muted text-center py-3 border rounded">
                        <i class="fas fa-share-alt fa-2x mb-2 text-muted"></i>
                        <p class="mb-0">{{ __('admin.no_social_media_platforms') }}</p>
                        <small>{{ __('admin.click_add_platform') }}</small>
                    </div>
                @else
                    @foreach($social_media_handles as $index => $socialMedia)
                    <div class="row mb-2 align-items-end" wire:key="social-media-{{ $index }}">
                        <div class="col-md-4">
                            <label class="form-label small">{{ __('admin.platform') }}</label>
                            <select class="form-select form-select-sm" wire:model="social_media_handles.{{ $index }}.platform">
                                <option value="">{{ __('admin.select_platform') }}</option>
                                @foreach($this->availablePlatforms as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error("social_media_handles.{$index}.platform")
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">{{ __('admin.handle_username') }}</label>
                            <input type="text" class="form-control form-control-sm"
                                wire:model="social_media_handles.{{ $index }}.handle"
                                placeholder="e.g., @username or company-name">
                            @error("social_media_handles.{$index}.handle")
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-sm btn-outline-danger d-flex align-items-center justify-content-center"
                                wire:click="removeSocialMedia({{ $index }})"
                                style="height: 31px; width: 40px;">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    @endforeach
                @endif
                
                <div class="form-text mt-2">
                    {{ __('admin.social_media_help') }}
                </div>
                @error('social_media_handles') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-3">
                <label for="key_products_services" class="form-label">{{ __('admin.key_products_services') }}</label>
                <textarea class="form-control" id="key_products_services" wire:model="key_products_services" rows="4"
                    placeholder="{{ __('admin.key_products_placeholder') }}"></textarea>
                <div class="form-text">
                    <i class="fas fa-info-circle text-primary me-1"></i>{{ __('admin.key_products_help') }}
                    <br><small class="text-muted">{{ __('admin.crawler_format_note') }}</small>
                </div>
                @error('key_products_services') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                
                <!-- Real-time preview of how data will be processed -->
                @if(!empty($key_products_services))
                <div class="mt-2 p-2 bg-light rounded">
                    <small class="text-muted fw-bold">{{ __('admin.crawler_will_search') }}:</small>
                    <div class="mt-1">
                        @php
                            $products = array_filter(array_map('trim', explode("\n", $key_products_services)));
                        @endphp
                        @foreach($products as $product)
                            <span class="badge bg-primary me-1 mb-1">{{ $product }}</span>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            <div class="form-group mb-3">
                <label for="key_personnel" class="form-label">{{ __('admin.key_personnel') }}</label>
                <textarea class="form-control" id="key_personnel" wire:model="key_personnel" rows="4"
                    placeholder="{{ __('admin.key_personnel_placeholder') }}"></textarea>
                <div class="form-text">
                    <i class="fas fa-info-circle text-primary me-1"></i>{{ __('admin.key_personnel_help') }}
                    <br><small class="text-muted">{{ __('admin.crawler_format_note') }}</small>
                </div>
                @error('key_personnel') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                
                <!-- Real-time preview of how data will be processed -->
                @if(!empty($key_personnel))
                <div class="mt-2 p-2 bg-light rounded">
                    <small class="text-muted fw-bold">{{ __('admin.crawler_will_search') }}:</small>
                    <div class="mt-1">
                        @php
                            $personnel = array_filter(array_map('trim', explode("\n", $key_personnel)));
                        @endphp
                        @foreach($personnel as $person)
                            <span class="badge bg-success me-1 mb-1">{{ $person }}</span>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            <div class="form-group mb-3">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="track_financial_info" wire:model="track_financial_info">
                    <label class="form-check-label" for="track_financial_info">
                        {{ __('admin.track_financial_info') }}
                    </label>
                </div>
                <div class="form-text">{{ __('admin.track_financial_help') }}</div>
            </div>

            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 mt-4">{{ __('admin.associated_sources') }}</h6>
            <div class="form-group mb-3">
                <label for="sources" class="form-label">{{ __('admin.select_sources_entity') }}</label>
                <x-choices-multi-select
                    id="sources"
                    wire-model="sources"
                    label="{{ __('admin.select_sources') }}"
                    :options="$this->availableSources"
                    :selected="$sources"
                    help="{{ __('admin.entity_sources_help') }}"
                    :error="$errors->first('sources')" />
            </div>

            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 mt-4">{{ __('admin.alert_conditions') }}</h6>
            <div class="form-group mb-3">
                <label for="alert_conditions" class="form-label">{{ __('admin.select_alert_conditions') }}</label>
                <x-choices-multi-select
                    id="alert_conditions"
                    wire-model="alert_conditions"
                    label="{{ __('admin.select_alert_conditions') }}"
                    :options="$this->availableAlertConditions"
                    :selected="$alert_conditions"
                    help="{{ __('admin.entity_alert_conditions_help') }}"
                    :error="$errors->first('alert_conditions')" />
            </div>

            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 mt-4">{{ __('admin.status') }}</h6>
            <div class="form-group mb-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="is_active" wire:model="is_active">
                    <label class="form-check-label" for="is_active">
                        {{ __('admin.active_entity') }}
                    </label>
                </div>
                <div class="form-text">{{ __('admin.entity_toggle_help') }}</div>
            </div>

        </form>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-light mx-3" wire:click="closeModal">{{ __('common.cancel') }}</button>
        <button type="button" class="btn btn-primary px-4" wire:click="save">
            {{ $editMode ? __('admin.update_entity') : __('admin.create_entity') }}
        </button>
    </div>
</div>
@endif