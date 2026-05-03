@if($showModal)
<div class="modal-backdrop-right" wire:click="closeModal"></div>
<div class="modal-right-slide show">
    <div class="modal-header">
        <div>
            <h5 class="modal-title">{{ $editMode ? __('admin.edit_alert_condition') : __('admin.add_new_alert_condition') }}</h5>
            <p class="modal-subtitle mb-0">{{ $editMode ? __('admin.update_alert_condition_details') : __('admin.create_new_alert_condition_entry') }}</p>
        </div>
        <button type="button" class="btn-close" wire:click="closeModal">
            <svg xmlns="http://www.w3.org/2000/svg" class="text-white" width="34" height="34" fill="currentColor" viewBox="0 0 34 34" aria-hidden="true" focusable="false">
                <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z" />
            </svg>
        </button>
    </div>
    <div class="modal-body">
        <form wire:submit.prevent="save">
            <div class="form-group mb-4">
                <label for="name" class="form-label">{{ __('app.name') }} *</label>
                <input type="text" class="form-control" id="name" wire:model="name" placeholder="{{ __('admin.enter_condition_name') }}">
                @error('name') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label for="description" class="form-label">{{ __('app.description') }}</label>
                <textarea class="form-control" id="description" wire:model="description" placeholder="{{ __('admin.enter_description') }}" rows="3"></textarea>
                @error('description') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label for="condition_type" class="form-label">{{ __('admin.condition_type') }} *</label>
                <select id="condition_type" class="form-select" wire:model="condition_type" wire:change="updateConditionParameters">
                    <option value="">{{ __('admin.select_condition_type') }}</option>
                    <option value="sentiment">{{ __('admin.sentiment') }}</option>
                    <option value="entity">{{ __('admin.entity') }}</option>
                    <option value="topic">{{ __('admin.topic') }}</option>
                    <option value="keyword">{{ __('admin.keyword') }}</option>
                    <option value="combination">{{ __('admin.combination') }}</option>
                    <option value="metadata">{{ __('admin.metadata') }}</option>
                </select>
                @error('condition_type') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <!-- Dynamic Parameters Section -->
            @if($condition_type)
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">{{ __('admin.condition_parameters') }}</h6>
                </div>
                <div class="card-body">
                    @if($condition_type === 'sentiment')
                    <div class="form-group mb-3">
                        <label class="form-label">Sentiment Type</label>
                        <select class="form-select" wire:model="condition_parameters.sentiment">
                            <option value="positive">Positive</option>
                            <option value="negative">Negative</option>
                            <option value="neutral">Neutral</option>
                            <option value="strong_positive">Strong Positive</option>
                            <option value="strong_negative">Strong Negative</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Minimum Score Threshold</label>
                        <input type="number" step="0.1" min="-1" max="1" class="form-control"
                            wire:model="condition_parameters.min_score" placeholder="e.g., -0.7 for negative">
                    </div>
                    @elseif($condition_type === 'entity')
                    <div class="form-group mb-3">
                        <label class="form-label">Entity Type</label>
                        <select class="form-select" wire:model="condition_parameters.entity_type">
                            <option value="PERSON">Person</option>
                            <option value="ORGANIZATION">Organization</option>
                            <option value="LOCATION">Location</option>
                            <option value="PRODUCT">Product</option>
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Entity Name (optional)</label>
                        <input type="text" class="form-control"
                            wire:model="condition_parameters.entity_name" placeholder="Specific entity name">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Match Type</label>
                        <select class="form-select" wire:model="condition_parameters.match_type">
                            <option value="exact">Exact Match</option>
                            <option value="partial">Partial Match</option>
                        </select>
                    </div>
                    @elseif($condition_type === 'topic')
                    <div class="form-group mb-3">
                        <label class="form-label">Topics (comma separated)</label>
                        <input type="text" class="form-control"
                            wire:model="condition_parameters.topics" placeholder="e.g., merger,acquisition">
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox"
                            id="match_all_topics" wire:model="condition_parameters.match_all">
                        <label class="form-check-label" for="match_all_topics">
                            Require all topics to match
                        </label>
                    </div>
                    @elseif($condition_type === 'keyword')
                    <div class="form-group mb-3">
                        <label class="form-label">Keywords (comma separated)</label>
                        <input type="text" class="form-control"
                            wire:model="condition_parameters.keywords" placeholder="e.g., data breach,security incident">
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Match Type</label>
                        <select class="form-select" wire:model="condition_parameters.match_type">
                            <option value="exact">Exact Match</option>
                            <option value="partial">Partial Match</option>
                        </select>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox"
                            id="case_sensitive" wire:model="condition_parameters.case_sensitive">
                        <label class="form-check-label" for="case_sensitive">
                            Case Sensitive
                        </label>
                    </div>
                    @elseif($condition_type === 'metadata')
                    <div class="form-group mb-3">
                        <label class="form-label">Field</label>
                        <select class="form-select" wire:model="condition_parameters.field">
                            <option value="content_type">Content Type</option>
                            <option value="language">Language</option>
                            <option value="source">Source</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Value(s)</label>
                        @if(in_array($condition_parameters.field, ['content_type', 'source']))
                        <select class="form-select" wire:model="condition_parameters.value" multiple>
                            @foreach($contentTypes as $type)
                            <option value="{{ $type }}">{{ ucfirst(str_replace('_', ' ', $type)) }}</option>
                            @endforeach
                        </select>
                        @else
                        <input type="text" class="form-control"
                            wire:model="condition_parameters.value" placeholder="Enter value">
                        @endif
                    </div>
                    @elseif($condition_type === 'combination')
                    <div class="alert alert-info">
                        <small>Create combination conditions after saving the basic condition.</small>
                    </div>
                    @endif
                </div>
            </div>
            @endif

            <div class="form-group mb-4">
                <label for="threshold_type" class="form-label">Threshold Type</label>
                <select id="threshold_type" class="form-select" wire:model="threshold_type">
                    <option value="none">None (alert immediately)</option>
                    <option value="occurrence">Occurrence (alert after X matches)</option>
                    <option value="percentage">Percentage (alert when X% match)</option>
                    <option value="time_window">Time Window (alert if persists for X minutes)</option>
                    <option value="count">Count (minimum number of matches)</option>
                </select>
                @error('threshold_type') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4" wire:ignore.self>
                <label for="threshold_value" class="form-label">Threshold Value</label>
                <input type="number" class="form-control" id="threshold_value"
                    wire:model="threshold_value" placeholder="Enter threshold value">
                @error('threshold_value') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4" wire:ignore.self>
                <label for="time_window_minutes" class="form-label">Time Window (minutes)</label>
                <input type="number" class="form-control" id="time_window_minutes"
                    wire:model="time_window_minutes" placeholder="Enter time window">
                @error('time_window_minutes') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label class="form-label">Severity</label>
                <select wire:model="severity" class="form-control">
                    <option value="low">Low</option>
                    <option value="medium">Medium</option>
                    <option value="high">High</option>
                    <option value="critical">Critical</option>
                </select>
                @error('severity') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>


            <div class="form-group mb-4">
                <label for="cooldown_minutes" class="form-label">Cooldown Period (minutes)</label>
                <input type="number" class="form-control" id="cooldown_minutes"
                    wire:model="cooldown_minutes" placeholder="Prevent duplicate alerts">
                @error('cooldown_minutes') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label class="form-label">Status</label>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="is_active" wire:model="is_active">
                    <label class="form-check-label" for="is_active">
                        Active
                    </label>
                </div>
            </div>
        </form>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-light mx-3" wire:click="closeModal">Cancel</button>
        <button type="button" class="btn btn-primary px-4" wire:click="save">
            {{ $editMode ? 'Update' : 'Create' }}
        </button>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('livewire:load', function() {
        // Initialize notification channels select2
        $('#notification_channels').select2({
            placeholder: "Select channels",
            allowClear: true
        }).on('change', function() {
            @this.set('notification_channels', $(this).val());
        });

        // Update select2 when Livewire updates
        Livewire.hook('message.processed', () => {
            $('#notification_channels').select2({
                placeholder: "Select channels",
                allowClear: true
            });
        });
    });
</script>
@endpush
@endif