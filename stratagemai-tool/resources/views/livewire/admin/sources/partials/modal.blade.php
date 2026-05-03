@if($showModal)
<div class="modal-backdrop-right" wire:click="closeModal"></div>
<div class="modal-right-slide show" style="max-width: 1000px; width: 100%;">
    <div class="modal-header">
        <div>
            <h5 class="modal-title">{{ $editMode ? __('app.edit') : __('admin.add_new') }} {{ __('admin.data_source') }}</h5>
            <p class="modal-subtitle mb-0">{{ $editMode ? __('app.update') : __('app.create') }} {{ __('admin.data_source_configuration') }}</p>
        </div>
        <button type="button" class="btn-close" wire:click="closeModal">
            <svg xmlns="http://www.w3.org/2000/svg" class="text-white" width="34" height="34" fill="currentColor" viewBox="0 0 34 34" aria-hidden="true" focusable="false">
                <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z" />
            </svg>
        </button>
    </div>
    <div class="modal-body">
        <form wire:submit.prevent="save">
            <div class="row ">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="name" class="form-label">{{ __('app.name') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" wire:model="name"
                            placeholder="{{ __('admin.enter_source_name_placeholder') }}">
                        @error('name') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="type" class="form-label">{{ __('admin.source_type') }} <span class="text-danger">*</span></label>
                        <select id="type" class="form-select" wire:model.live="type">
                            <option value="">{{ __('admin.select_source_type') }}</option>
                            <option value="web_scrape">{{ __('admin.web_scraping') }}</option>
                            <option value="news_api">{{ __('admin.news_api') }}</option>
                            <option value="rss_feed">{{ __('admin.rss_feed') }}</option>
                            <option value="social_media_api">{{ __('admin.social_media_api') }}</option>
                            <option value="api_integration">{{ __('admin.api_integration') }}</option>
                        </select>
                        @error('type') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
            <div class="row ">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="base_url" class="form-label">{{ __('admin.base_url') }} @if($type != 'social_media')<span class="text-danger">*</span>@endif</label>
                        <input type="url" class="form-control" id="base_url" wire:model="base_url"
                            placeholder="https://example.com/api/v1">
                        @error('base_url') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="endpoint_path" class="form-label">{{ __('admin.endpoint_path') }} @if($type == 'api')<span class="text-danger">*</span>@endif</label>
                        <input type="text" class="form-control" id="endpoint_path" wire:model="endpoint_path"
                            placeholder="/news/articles">
                        <div class="form-text">{{ __('admin.endpoint_path_help') }}</div>
                        @error('endpoint_path') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="row ">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="api_key" class="form-label">{{ __('admin.api_key') }}</label>
                        <input type="text" class="form-control" id="api_key" wire:model="api_key"
                            placeholder="{{ __('admin.api_key_placeholder') }}">
                        <div class="form-text">{{ __('admin.api_key_help') }}</div>
                        @error('api_key') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">{{ __('admin.auth_header_key_value') }}</label>
                        <div class="input-group">
                            <input type="text" class="form-control" wire:model="auth_header.key" placeholder="{{ __('admin.auth_header_key_placeholder') }}" aria-label="Auth Header Key">
                            <span class="input-group-text">:</span>
                            <input type="text" class="form-control" wire:model="auth_header.value" placeholder="{{ __('admin.auth_header_value_placeholder') }}" aria-label="Auth Header Value">
                        </div>
                        <div class="form-text">{{ __('admin.auth_header_help') }}</div>
                        @error('auth_header.key') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        @error('auth_header.value') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        @error('auth_header') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="row mb-2">
                <div class="col-md-6">
                    <div class="form-group mb-2">
                        <label for="max_results_per_source" class="form-label">{{ __('admin.max_results_per_source') }} <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="max_results_per_source" wire:model="max_results_per_source"
                            placeholder="{{ __('admin.max_results_placeholder') }}" min="1" max="1000">
                        <div class="form-text">{{ __('admin.max_results_help') }}</div>
                        @error('max_results_per_source') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-2">
                        <label for="timeout_seconds" class="form-label">{{ __('admin.timeout_seconds') }} <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="timeout_seconds" wire:model="timeout_seconds"
                            placeholder="{{ __('admin.timeout_placeholder') }}" min="1" max="300">
                        <div class="form-text">{{ __('admin.timeout_help') }}</div>
                        @error('timeout_seconds') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
            <div class="form-group mb-4">
                <label for="selectedCategories" class="form-label">{{ __('app.categories') }}</label>
                <x-choices-multi-select
                    id="selectedCategories"
                    wire-model="selectedCategories"
                    label="{{ __('admin.select_categories') }}"
                    :options="$this->categories"
                    :selected="$selectedCategories"
                    help="{{ __('admin.select_categories_help') }}"
                    multiple="multiple"
                    :error="$errors->first('selectedCategories')" />
            </div>

            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 mt-4">{{ __('admin.advanced_configuration') }}</h6>

            <div class="form-group mb-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="enable_javascript_rendering" wire:model="enable_javascript_rendering">
                    <label class="form-check-label" for="enable_javascript_rendering">
                        {{ __('admin.enable_javascript_rendering') }}
                    </label>
                </div>
                <div class="form-text">{{ __('admin.javascript_rendering_help') }}</div>
                @error('enable_javascript_rendering') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label for="target_elements_css_selectors" class="form-label">{{ __('admin.target_elements_css_selectors') }}</label>
                <textarea class="form-control" id="target_elements_css_selectors" wire:model="target_elements_css_selectors" rows="3"
                    placeholder="{{ __('admin.css_selectors_placeholder') }}"></textarea>
                <div class="form-text">{{ __('admin.css_selectors_help') }}</div>
                @error('target_elements_css_selectors') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label for="user_agent_pool" class="form-label">{{ __('admin.user_agent_pool') }}</label>
                <textarea class="form-control" id="user_agent_pool" wire:model="user_agent_pool" rows="3"
                    placeholder="{{ __('admin.user_agent_placeholder') }}"></textarea>
                <div class="form-text">{{ __('admin.user_agent_help') }}</div>
                @error('user_agent_pool') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label class="form-label">{{ __('admin.proxy_configuration') }}</label>
                <div class="row g-2">
                    <div class="col-md-6">
                        <input type="text" class="form-control" wire:model="proxy_config.host" placeholder="{{ __('admin.proxy_host_placeholder') }}">
                    </div>
                    <div class="col-md-6">
                        <input type="number" class="form-control" wire:model="proxy_config.port" placeholder="{{ __('admin.proxy_port_placeholder') }}">
                    </div>
                    <div class="col-md-6">
                        <input type="text" class="form-control" wire:model="proxy_config.username" placeholder="{{ __('admin.proxy_username_placeholder') }}">
                    </div>
                    <div class="col-md-6">
                        <input type="password" class="form-control" wire:model="proxy_config.password" placeholder="{{ __('admin.proxy_password_placeholder') }}">
                    </div>
                </div>
                <div class="form-text">{{ __('admin.proxy_help') }}</div>
                @error('proxy_config.host') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                @error('proxy_config.port') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                @error('proxy_config') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label for="crawl_depth_links" class="form-label">{{ __('admin.crawl_depth_links') }} <span class="text-danger">*</span></label>
                <input type="number" class="form-control" id="crawl_depth_links" wire:model="crawl_depth_links"
                    placeholder="{{ __('admin.crawl_depth_placeholder') }}" min="0" max="10">
                <div class="form-text">{{ __('admin.crawl_depth_help') }}</div>
                @error('crawl_depth_links') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label for="include_url_patterns" class="form-label">{{ __('admin.include_url_patterns') }}</label>
                <textarea class="form-control" id="include_url_patterns" wire:model="include_url_patterns" rows="3"
                    placeholder="{{ __('admin.include_url_patterns_placeholder') }}"></textarea>
                <div class="form-text">{{ __('admin.include_url_patterns_help') }}</div>
                @error('include_url_patterns') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label for="exclude_url_patterns" class="form-label">{{ __('admin.exclude_url_patterns') }}</label>
                <textarea class="form-control" id="exclude_url_patterns" wire:model="exclude_url_patterns" rows="3"
                    placeholder="{{ __('admin.exclude_url_patterns_placeholder') }}"></textarea>
                <div class="form-text">{{ __('admin.exclude_url_patterns_help') }}</div>
                @error('exclude_url_patterns') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label for="rate_limit_ms" class="form-label">{{ __('admin.rate_limit_ms') }}</label>
                <input type="number" class="form-control" id="rate_limit_ms" wire:model="rate_limit_ms"
                    placeholder="{{ __('admin.rate_limit_placeholder') }}" min="0">
                <div class="form-text">{{ __('admin.rate_limit_help') }}</div>
                @error('rate_limit_ms') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            {{-- Active Status Toggle --}}
            <div class="form-group mb-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="is_active" wire:model="is_active">
                    <label class="form-check-label" for="is_active">
                        {{ __('admin.is_active') }}
                    </label>
                </div>
                <div class="form-text">{{ __('admin.is_active_help') }}</div>
                @error('is_active') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            @if ($errors->any())
            <div class="alert alert-danger">
                <ul>
                    @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif
        </form>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-light mx-3" wire:click="closeModal">{{ __('app.cancel') }}</button>
        <button type="button" class="btn btn-primary px-4" wire:click="save">
            {{ $editMode ? __('app.update') : __('app.create') }} {{ __('admin.source') }}
        </button>
    </div>
</div>
@endif