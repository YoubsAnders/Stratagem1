<div>
    <div class="d-flex justify-content-between align-items-center mb-3 p-2">
        <div>
            <h5 class="mb-0">Configuration Settings</h5>
            <p class="text-muted mb-0">Configure the continuous crawler service parameters</p>
        </div>
        <div class="d-flex gap-2">
            <button wire:click="loadConfiguration" class="btn btn-outline-secondary" @if($isLoading) disabled @endif>
                <i class="fas fa-sync-alt @if($isLoading) fa-spin @endif"></i>
                Reload
            </button>
            <button wire:click="resetToDefaults" class="btn btn-outline-warning">
                <i class="fas fa-undo"></i>
                Reset to Defaults
            </button>
            <button wire:click="saveConfiguration" class="btn btn-primary" @if($isSaving) disabled @endif>
                <i class="fas fa-save @if($isSaving) fa-spin @endif"></i>
                Save Configuration
            </button>
        </div>
    </div>

    @if($successMessage)
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            {{ $successMessage }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errorMessage)
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            {{ $errorMessage }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($isLoading)
        <div class="text-center py-4">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2 text-muted">Loading configuration...</p>
        </div>
    @else
        <div class="row">
            <div class="col-12 mb-4">
                <div class="card border-0 shadow-sm p-3">
                    <div class="card-header bg-white border-0">
                        <h6 class="mb-0">
                            <i class="fas fa-cog me-2"></i>
                            Basic Settings
                        </h6>
                        <p class="text-muted mb-0 small">Configure core crawler scheduling and execution parameters</p>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="interval_hours" class="form-label">Crawl Interval (Hours)</label>
                            <input type="number" 
                                   class="form-control @error('config.interval_hours') is-invalid @enderror" 
                                   id="interval_hours"
                                   wire:model="config.interval_hours"
                                   min="1" max="168">
                            <div class="form-text">Default interval between crawls (1-168 hours)</div>
                            @error('config.interval_hours') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="max_concurrent_executions" class="form-label">Max Concurrent Executions</label>
                            <input type="number" 
                                   class="form-control @error('config.max_concurrent_executions') is-invalid @enderror" 
                                   id="max_concurrent_executions"
                                   wire:model="config.max_concurrent_executions"
                                   min="1" max="10">
                            <div class="form-text">Maximum number of simultaneous crawl executions</div>
                            @error('config.max_concurrent_executions') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="execution_timeout_minutes" class="form-label">Execution Timeout (Minutes)</label>
                            <input type="number" 
                                   class="form-control @error('config.execution_timeout_minutes') is-invalid @enderror" 
                                   id="execution_timeout_minutes"
                                   wire:model="config.execution_timeout_minutes"
                                   min="5" max="480">
                            <div class="form-text">Maximum execution time before timeout (5-480 minutes)</div>
                            @error('config.execution_timeout_minutes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 mb-4">
                <div class="card border-0 shadow-sm p-3">
                    <div class="card-header bg-white border-0">
                        <h6 class="mb-0">
                            <i class="fas fa-server me-2"></i>
                            Resource Limits
                        </h6>
                        <p class="text-muted mb-0 small">Set memory and CPU usage limits for crawler executions</p>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="memory_limit_mb" class="form-label">Memory Limit (MB)</label>
                            <input type="number" 
                                   class="form-control @error('config.memory_limit_mb') is-invalid @enderror" 
                                   id="memory_limit_mb"
                                   wire:model="config.memory_limit_mb"
                                   min="1024" max="8192">
                            <div class="form-text">Memory limit per execution (1024-8192 MB)</div>
                            @error('config.memory_limit_mb') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="cpu_limit_percent" class="form-label">CPU Limit (%)</label>
                            <input type="number" 
                                   class="form-control @error('config.cpu_limit_percent') is-invalid @enderror" 
                                   id="cpu_limit_percent"
                                   wire:model="config.cpu_limit_percent"
                                   min="10" max="100">
                            <div class="form-text">CPU usage limit per execution (10-100%)</div>
                            @error('config.cpu_limit_percent') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 mb-4">
                <div class="card border-0 shadow-sm p-3">
                    <div class="card-header bg-white border-0">
                        <h6 class="mb-0">
                            <i class="fas fa-redo me-2"></i>
                            Retry Settings
                        </h6>
                        <p class="text-muted mb-0 small">Configure retry behavior for failed crawler executions</p>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="max_retries" class="form-label">Max Retries</label>
                            <input type="number" 
                                   class="form-control @error('config.max_retries') is-invalid @enderror" 
                                   id="max_retries"
                                   wire:model="config.max_retries"
                                   min="0" max="10">
                            <div class="form-text">Maximum retry attempts for failed executions (0-10)</div>
                            @error('config.max_retries') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="retry_delay_minutes" class="form-label">Retry Delay (Minutes)</label>
                            <input type="number" 
                                   class="form-control @error('config.retry_delay_minutes') is-invalid @enderror" 
                                   id="retry_delay_minutes"
                                   wire:model="config.retry_delay_minutes"
                                   min="1" max="1440">
                            <div class="form-text">Delay between retry attempts (1-1440 minutes)</div>
                            @error('config.retry_delay_minutes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="failure_threshold" class="form-label">Failure Threshold</label>
                            <input type="number" 
                                   class="form-control @error('config.failure_threshold') is-invalid @enderror" 
                                   id="failure_threshold"
                                   wire:model="config.failure_threshold"
                                   min="1" max="20">
                            <div class="form-text">Number of consecutive failures before alerting (1-20)</div>
                            @error('config.failure_threshold') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 mb-4">
                <div class="card border-0 shadow-sm p-3">
                    <div class="card-header bg-white border-0">
                        <h6 class="mb-0">
                            <i class="fas fa-clock me-2"></i>
                            Peak Hours
                        </h6>
                        <p class="text-muted mb-0 small">Configure optimal crawling times and reduced intervals during peak hours</p>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       id="peak_hours_enabled"
                                       wire:model="config.peak_hours.enabled">
                                <label class="form-check-label" for="peak_hours_enabled">
                                    Enable Peak Hours
                                </label>
                            </div>
                            <div class="form-text">Reduce crawl frequency during peak hours</div>
                            @error('config.peak_hours.enabled') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="peak_start_hour" class="form-label">Peak Start Hour</label>
                            <input type="number" 
                                   class="form-control @error('config.peak_hours.start_hour') is-invalid @enderror" 
                                   id="peak_start_hour"
                                   wire:model="config.peak_hours.start_hour"
                                   min="0" max="23">
                            <div class="form-text">Hour when peak period starts (0-23)</div>
                            @error('config.peak_hours.start_hour') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="peak_end_hour" class="form-label">Peak End Hour</label>
                            <input type="number" 
                                   class="form-control @error('config.peak_hours.end_hour') is-invalid @enderror" 
                                   id="peak_end_hour"
                                   wire:model="config.peak_hours.end_hour"
                                   min="0" max="23">
                            <div class="form-text">Hour when peak period ends (0-23)</div>
                            @error('config.peak_hours.end_hour') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="peak_reduced_interval_hours" class="form-label">Reduced Interval (Hours)</label>
                            <input type="number" 
                                   class="form-control @error('config.peak_hours.reduced_interval_hours') is-invalid @enderror" 
                                   id="peak_reduced_interval_hours"
                                   wire:model="config.peak_hours.reduced_interval_hours"
                                   min="1" max="168">
                            <div class="form-text">Crawl interval during peak hours (1-168 hours)</div>
                            @error('config.peak_hours.reduced_interval_hours') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 mb-4">
                <div class="card border-0 shadow-sm p-3">
                    <div class="card-header bg-white border-0">
                        <h6 class="mb-0">
                            <i class="fas fa-weight-hanging me-2"></i>
                            Priority Weights
                        </h6>
                        <p class="text-muted mb-0 small">Set priority weights for different crawler execution priorities</p>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="priority_high" class="form-label">High Priority Weight</label>
                            <input type="number" 
                                   class="form-control @error('config.priority_weights.high') is-invalid @enderror" 
                                   id="priority_high"
                                   wire:model="config.priority_weights.high"
                                   step="0.1" min="0.1" max="5">
                            <div class="form-text">Weight multiplier for high priority targets (0.1-5.0)</div>
                            @error('config.priority_weights.high') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="priority_medium" class="form-label">Medium Priority Weight</label>
                            <input type="number" 
                                   class="form-control @error('config.priority_weights.medium') is-invalid @enderror" 
                                   id="priority_medium"
                                   wire:model="config.priority_weights.medium"
                                   step="0.1" min="0.1" max="5">
                            <div class="form-text">Weight multiplier for medium priority targets (0.1-5.0)</div>
                            @error('config.priority_weights.medium') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="priority_low" class="form-label">Low Priority Weight</label>
                            <input type="number" 
                                   class="form-control @error('config.priority_weights.low') is-invalid @enderror" 
                                   id="priority_low"
                                   wire:model="config.priority_weights.low"
                                   step="0.1" min="0.1" max="5">
                            <div class="form-text">Weight multiplier for low priority targets (0.1-5.0)</div>
                            @error('config.priority_weights.low') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 mb-4">
                <div class="card border-0 shadow-sm p-3">
                    <div class="card-header bg-white border-0">
                        <h6 class="mb-0">
                            <i class="fas fa-bell me-2"></i>
                            Notifications
                        </h6>
                        <p class="text-muted mb-0 small">Configure notification preferences for crawler events</p>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       id="notif_service_failure"
                                       wire:model="config.notifications.service_failure">
                                <label class="form-check-label" for="notif_service_failure">
                                    Service Failure Notifications
                                </label>
                            </div>
                            <div class="form-text">Notify when the service fails to start or stops unexpectedly</div>
                            @error('config.notifications.service_failure') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       id="notif_execution_failure"
                                       wire:model="config.notifications.execution_failure">
                                <label class="form-check-label" for="notif_execution_failure">
                                    Execution Failure Notifications
                                </label>
                            </div>
                            <div class="form-text">Notify when crawl executions fail</div>
                            @error('config.notifications.execution_failure') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       id="notif_resource_warning"
                                       wire:model="config.notifications.resource_warning">
                                <label class="form-check-label" for="notif_resource_warning">
                                    Resource Warning Notifications
                                </label>
                            </div>
                            <div class="form-text">Notify when resource usage exceeds limits</div>
                            @error('config.notifications.resource_warning') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       id="notif_configuration_change"
                                       wire:model="config.notifications.configuration_change">
                                <label class="form-check-label" for="notif_configuration_change">
                                    Configuration Change Notifications
                                </label>
                            </div>
                            <div class="form-text">Notify when configuration is modified</div>
                            @error('config.notifications.configuration_change') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 mb-4">
                <div class="card border-0 shadow-sm p-3">
                    <div class="card-header bg-white border-0">
                        <h6 class="mb-0">
                            <i class="fas fa-plug me-2"></i>
                            Laravel API Configuration
                        </h6>
                        <p class="text-muted mb-0 small">Configure connection settings for the Laravel API integration</p>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="api_base_url" class="form-label">Laravel API Base URL</label>
                            <input type="url" 
                                   class="form-control @error('config.laravel_api.base_url') is-invalid @enderror" 
                                   id="api_base_url"
                                   wire:model="config.laravel_api.base_url"
                                   placeholder="http://localhost:8000/api/v1">
                            <div class="form-text">Base URL for Laravel API endpoints</div>
                            @error('config.laravel_api.base_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="api_bearer_token" class="form-label">Bearer Token</label>
                            <input type="password" 
                                   class="form-control @error('config.laravel_api.bearer_token') is-invalid @enderror" 
                                   id="api_bearer_token"
                                   wire:model="config.laravel_api.bearer_token"
                                   placeholder="Enter API token">
                            <div class="form-text">Authentication token for API access</div>
                            @error('config.laravel_api.bearer_token') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="api_timeout" class="form-label">API Timeout (seconds)</label>
                            <input type="number" 
                                   class="form-control @error('config.laravel_api.timeout') is-invalid @enderror" 
                                   id="api_timeout"
                                   wire:model="config.laravel_api.timeout"
                                   min="5" max="300">
                            <div class="form-text">Request timeout for API calls (5-300 seconds)</div>
                            @error('config.laravel_api.timeout') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="api_max_retries" class="form-label">API Max Retries</label>
                            <input type="number" 
                                   class="form-control @error('config.laravel_api.max_retries') is-invalid @enderror" 
                                   id="api_max_retries"
                                   wire:model="config.laravel_api.max_retries"
                                   min="0" max="10">
                            <div class="form-text">Maximum retry attempts for failed API calls (0-10)</div>
                            @error('config.laravel_api.max_retries') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="api_retry_delay" class="form-label">Retry Delay (seconds)</label>
                            <input type="number" 
                                   class="form-control @error('config.laravel_api.retry_delay') is-invalid @enderror" 
                                   id="api_retry_delay"
                                   wire:model="config.laravel_api.retry_delay"
                                   min="1" max="60">
                            <div class="form-text">Delay between retry attempts (1-60 seconds)</div>
                            @error('config.laravel_api.retry_delay') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 mb-4">
                <div class="card border-0 shadow-sm p-3">
                    <div class="card-header bg-white border-0">
                        <h6 class="mb-0">
                            <i class="fas fa-file-alt me-2"></i>
                            Logging Configuration
                        </h6>
                        <p class="text-muted mb-0 small">Configure logging levels, formats, and file settings</p>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="log_level" class="form-label">Log Level</label>
                            <select class="form-select @error('config.logging.level') is-invalid @enderror" 
                                    id="log_level"
                                    wire:model="config.logging.level">
                                <option value="DEBUG">DEBUG</option>
                                <option value="INFO">INFO</option>
                                <option value="WARNING">WARNING</option>
                                <option value="ERROR">ERROR</option>
                                <option value="CRITICAL">CRITICAL</option>
                            </select>
                            <div class="form-text">Minimum log level to record</div>
                            @error('config.logging.level') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="log_file" class="form-label">Log File Path</label>
                            <input type="text" 
                                   class="form-control @error('config.logging.file') is-invalid @enderror" 
                                   id="log_file"
                                   wire:model="config.logging.file"
                                   placeholder="logs/continuous_crawler.log">
                            <div class="form-text">Path to the log file</div>
                            @error('config.logging.file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="log_max_size" class="form-label">Max Log Size</label>
                            <input type="text" 
                                   class="form-control @error('config.logging.max_size') is-invalid @enderror" 
                                   id="log_max_size"
                                   wire:model="config.logging.max_size"
                                   placeholder="10MB">
                            <div class="form-text">Maximum size before log rotation (e.g., 10MB, 1GB)</div>
                            @error('config.logging.max_size') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="log_backup_count" class="form-label">Backup Count</label>
                            <input type="number" 
                                   class="form-control @error('config.logging.backup_count') is-invalid @enderror" 
                                   id="log_backup_count"
                                   wire:model="config.logging.backup_count"
                                   min="1" max="50">
                            <div class="form-text">Number of backup log files to keep (1-50)</div>
                            @error('config.logging.backup_count') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 mb-4">
                <div class="card border-0 shadow-sm p-3">
                    <div class="card-header bg-white border-0">
                        <h6 class="mb-0">
                            <i class="fas fa-cogs me-2"></i>
                            Service Behavior & Crawler Performance
                        </h6>
                        <p class="text-muted mb-0 small">Configure service behavior and crawler performance settings</p>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       id="daemon_mode"
                                       wire:model="config.service.daemon_mode">
                                <label class="form-check-label" for="daemon_mode">
                                    Daemon Mode
                                </label>
                            </div>
                            <div class="form-text">Run service in background daemon mode</div>
                            @error('config.service.daemon_mode') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       id="auto_restart"
                                       wire:model="config.service.auto_restart">
                                <label class="form-check-label" for="auto_restart">
                                    Auto Restart on Failure
                                </label>
                            </div>
                            <div class="form-text">Automatically restart service if it crashes</div>
                            @error('config.service.auto_restart') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="restart_delay_seconds" class="form-label">Restart Delay (seconds)</label>
                            <input type="number" 
                                   class="form-control @error('config.service.restart_delay_seconds') is-invalid @enderror" 
                                   id="restart_delay_seconds"
                                   wire:model="config.service.restart_delay_seconds"
                                   min="5" max="300">
                            <div class="form-text">Delay before restarting failed service (5-300 seconds)</div>
                            @error('config.service.restart_delay_seconds') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="health_check_interval" class="form-label">Health Check Interval (minutes)</label>
                            <input type="number" 
                                   class="form-control @error('config.service.health_check_interval') is-invalid @enderror" 
                                   id="health_check_interval"
                                   wire:model="config.service.health_check_interval"
                                   min="1" max="60">
                            <div class="form-text">How often to check service health (1-60 minutes)</div>
                            @error('config.service.health_check_interval') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <hr class="my-3">
                        <h6 class="text-muted mb-3">Crawler Performance Settings</h6>

                        <div class="mb-3">
                            <label for="crawler_max_concurrent_requests" class="form-label">Max Concurrent Requests</label>
                            <input type="number" 
                                   class="form-control @error('config.crawler.max_concurrent_requests') is-invalid @enderror" 
                                   id="crawler_max_concurrent_requests"
                                   wire:model="config.crawler.max_concurrent_requests"
                                   min="1" max="20">
                            <div class="form-text">Maximum concurrent HTTP requests (1-20)</div>
                            @error('config.crawler.max_concurrent_requests') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="crawler_request_timeout" class="form-label">Request Timeout (seconds)</label>
                            <input type="number" 
                                   class="form-control @error('config.crawler.request_timeout') is-invalid @enderror" 
                                   id="crawler_request_timeout"
                                   wire:model="config.crawler.request_timeout"
                                   min="5" max="300">
                            <div class="form-text">Timeout for individual HTTP requests (5-300 seconds)</div>
                            @error('config.crawler.request_timeout') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="crawler_max_retries_per_request" class="form-label">Max Retries per Request</label>
                            <input type="number" 
                                   class="form-control @error('config.crawler.max_retries_per_request') is-invalid @enderror" 
                                   id="crawler_max_retries_per_request"
                                   wire:model="config.crawler.max_retries_per_request"
                                   min="0" max="10">
                            <div class="form-text">Maximum retry attempts per HTTP request (0-10)</div>
                            @error('config.crawler.max_retries_per_request') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="crawler_delay_between_requests" class="form-label">Delay Between Requests (seconds)</label>
                            <input type="number" 
                                   class="form-control @error('config.crawler.delay_between_requests') is-invalid @enderror" 
                                   id="crawler_delay_between_requests"
                                   wire:model="config.crawler.delay_between_requests"
                                   min="0" max="60">
                            <div class="form-text">Delay between HTTP requests to avoid rate limiting (0-60 seconds)</div>
                            @error('config.crawler.delay_between_requests') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 mb-4">
                <div class="card border-0 shadow-sm p-3">
                    <div class="card-header bg-white border-0">
                        <h6 class="mb-0">
                            <i class="fas fa-filter me-2"></i>
                            Crawl Filters
                        </h6>
                        <p class="text-muted mb-0 small">Configure content filtering and duplicate detection settings</p>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="min_article_length" class="form-label">Minimum Article Length</label>
                            <input type="number" 
                                   class="form-control @error('config.filters.min_article_length') is-invalid @enderror" 
                                   id="min_article_length"
                                   wire:model="config.filters.min_article_length"
                                   min="50" max="10000">
                            <div class="form-text">Minimum character length for articles (50-10000)</div>
                            @error('config.filters.min_article_length') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="max_article_age_days" class="form-label">Max Article Age (days)</label>
                            <input type="number" 
                                   class="form-control @error('config.filters.max_article_age_days') is-invalid @enderror" 
                                   id="max_article_age_days"
                                   wire:model="config.filters.max_article_age_days"
                                   min="1" max="365">
                            <div class="form-text">Maximum age of articles to crawl (1-365 days)</div>
                            @error('config.filters.max_article_age_days') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       id="enable_duplicate_detection"
                                       wire:model="config.filters.enable_duplicate_detection">
                                <label class="form-check-label" for="enable_duplicate_detection">
                                    Enable Duplicate Detection
                                </label>
                            </div>
                            <div class="form-text">Filter out duplicate articles based on content similarity</div>
                            @error('config.filters.enable_duplicate_detection') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="duplicate_threshold" class="form-label">Duplicate Threshold (%)</label>
                            <input type="number" 
                                   class="form-control @error('config.filters.duplicate_threshold') is-invalid @enderror" 
                                   id="duplicate_threshold"
                                   wire:model="config.filters.duplicate_threshold"
                                   min="50" max="95" step="5">
                            <div class="form-text">Similarity threshold for duplicate detection (50-95%)</div>
                            @error('config.filters.duplicate_threshold') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>


        <!-- Anti-Ban Configuration -->
        <div class="row">
            <div class="col-12 mb-4">
                <div class="card border-0 shadow-sm p-3">
                    <div class="card-header bg-white border-0">
                        <h6 class="mb-0">
                            <i class="fas fa-shield-alt me-2"></i>
                            Anti-Ban Configuration
                        </h6>
                        <p class="text-muted mb-0 small">Configure anti-detection and stealth features to avoid being blocked</p>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="anti_ban_enabled"
                                           wire:model="config.anti_ban.enabled">
                                    <label class="form-check-label" for="anti_ban_enabled">
                                        Enable Anti-Ban Features
                                    </label>
                                </div>
                                <div class="form-text">Enable anti-detection and stealth features</div>
                                @error('config.anti_ban.enabled') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="anti_ban_rate_limit_per_domain" class="form-label">Rate Limit per Domain</label>
                                <input type="number" 
                                       class="form-control @error('config.anti_ban.rate_limit_per_domain') is-invalid @enderror" 
                                       id="anti_ban_rate_limit_per_domain"
                                       wire:model="config.anti_ban.rate_limit_per_domain"
                                       min="1" max="1000">
                                @error('config.anti_ban.rate_limit_per_domain') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="anti_ban_global_rate_limit" class="form-label">Global Rate Limit</label>
                                <input type="number" 
                                       class="form-control @error('config.anti_ban.global_rate_limit') is-invalid @enderror" 
                                       id="anti_ban_global_rate_limit"
                                       wire:model="config.anti_ban.global_rate_limit"
                                       min="10" max="10000">
                                @error('config.anti_ban.global_rate_limit') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="anti_ban_max_retries" class="form-label">Max Retries</label>
                                <input type="number" 
                                       class="form-control @error('config.anti_ban.max_retries') is-invalid @enderror" 
                                       id="anti_ban_max_retries"
                                       wire:model="config.anti_ban.max_retries"
                                       min="0" max="10">
                                @error('config.anti_ban.max_retries') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        
                        <!-- Anti-Ban Feature Toggles -->
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="anti_ban_vary_sec_ch_ua"
                                           wire:model="config.anti_ban.vary_sec_ch_ua">
                                    <label class="form-check-label" for="anti_ban_vary_sec_ch_ua">
                                        Vary Sec-CH-UA
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="anti_ban_rotate_accept_language"
                                           wire:model="config.anti_ban.rotate_accept_language">
                                    <label class="form-check-label" for="anti_ban_rotate_accept_language">
                                        Rotate Accept Language
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="anti_ban_randomize_viewport"
                                           wire:model="config.anti_ban.randomize_viewport">
                                    <label class="form-check-label" for="anti_ban_randomize_viewport">
                                        Randomize Viewport
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="anti_ban_add_referrer"
                                           wire:model="config.anti_ban.add_referrer">
                                    <label class="form-check-label" for="anti_ban_add_referrer">
                                        Add Referrer
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="anti_ban_add_sec_fetch_headers"
                                           wire:model="config.anti_ban.add_sec_fetch_headers">
                                    <label class="form-check-label" for="anti_ban_add_sec_fetch_headers">
                                        Add Sec-Fetch Headers
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="anti_ban_session_persistence"
                                           wire:model="config.anti_ban.session_persistence">
                                    <label class="form-check-label" for="anti_ban_session_persistence">
                                        Session Persistence
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Random Delays -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="anti_ban_random_delays_min" class="form-label">Min Random Delay (seconds)</label>
                                <input type="number" 
                                       class="form-control @error('config.anti_ban.random_delays.min') is-invalid @enderror" 
                                       id="anti_ban_random_delays_min"
                                       wire:model="config.anti_ban.random_delays.min"
                                       min="0.1" max="5" step="0.1">
                                @error('config.anti_ban.random_delays.min') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="anti_ban_random_delays_max" class="form-label">Max Random Delay (seconds)</label>
                                <input type="number" 
                                       class="form-control @error('config.anti_ban.random_delays.max') is-invalid @enderror" 
                                       id="anti_ban_random_delays_max"
                                       wire:model="config.anti_ban.random_delays.max"
                                       min="0.1" max="10" step="0.1">
                                @error('config.anti_ban.random_delays.max') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- NLP Configuration -->
        <div class="row">
            <div class="col-12 mb-4">
                <div class="card border-0 shadow-sm p-3">
                    <div class="card-header bg-white border-0">
                        <h6 class="mb-0">
                            <i class="fas fa-brain me-2"></i>
                            NLP Configuration
                        </h6>
                        <p class="text-muted mb-0 small">Configure natural language processing features for content analysis</p>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="nlp_language_detection"
                                           wire:model="config.nlp.language_detection">
                                    <label class="form-check-label" for="nlp_language_detection">
                                        Language Detection
                                    </label>
                                </div>
                                <div class="form-text">Automatically detect article language</div>
                                @error('config.nlp.language_detection') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="nlp_entity_extraction"
                                           wire:model="config.nlp.entity_extraction">
                                    <label class="form-check-label" for="nlp_entity_extraction">
                                        Entity Extraction
                                    </label>
                                </div>
                                <div class="form-text">Extract named entities from content</div>
                                @error('config.nlp.entity_extraction') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="nlp_sentiment_analysis"
                                           wire:model="config.nlp.sentiment_analysis">
                                    <label class="form-check-label" for="nlp_sentiment_analysis">
                                        Sentiment Analysis
                                    </label>
                                </div>
                                <div class="form-text">Analyze sentiment of articles</div>
                                @error('config.nlp.sentiment_analysis') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="nlp_topic_tagging"
                                           wire:model="config.nlp.topic_tagging">
                                    <label class="form-check-label" for="nlp_topic_tagging">
                                        Topic Tagging
                                    </label>
                                </div>
                                <div class="form-text">Automatically tag topics in articles</div>
                                @error('config.nlp.topic_tagging') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="nlp_content_summarization"
                                           wire:model="config.nlp.content_summarization">
                                    <label class="form-check-label" for="nlp_content_summarization">
                                        Content Summarization
                                    </label>
                                </div>
                                <div class="form-text">Generate article summaries</div>
                                @error('config.nlp.content_summarization') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Social Media API Credentials -->
        <div class="row">
            <div class="col-12 mb-4">
                <div class="card border-0 shadow-sm p-3">
                    <div class="card-header bg-white border-0">
                        <h6 class="mb-0">
                            <i class="fas fa-share-alt me-2"></i>
                            Social Media API Credentials
                        </h6>
                        <p class="text-muted mb-0 small">Configure API credentials for social media platform integrations</p>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="twitter_bearer_token" class="form-label">Twitter Bearer Token</label>
                                <input type="password" 
                                       class="form-control @error('config.social_media_apis.twitter_bearer_token') is-invalid @enderror" 
                                       id="twitter_bearer_token"
                                       wire:model="config.social_media_apis.twitter_bearer_token"
                                       placeholder="your_twitter_bearer_token_here">
                                @error('config.social_media_apis.twitter_bearer_token') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="linkedin_access_token" class="form-label">LinkedIn Access Token</label>
                                <input type="password" 
                                       class="form-control @error('config.social_media_apis.linkedin_access_token') is-invalid @enderror" 
                                       id="linkedin_access_token"
                                       wire:model="config.social_media_apis.linkedin_access_token"
                                       placeholder="your_linkedin_access_token_here">
                                @error('config.social_media_apis.linkedin_access_token') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="facebook_access_token" class="form-label">Facebook Access Token</label>
                                <input type="password" 
                                       class="form-control @error('config.social_media_apis.facebook_access_token') is-invalid @enderror" 
                                       id="facebook_access_token"
                                       wire:model="config.social_media_apis.facebook_access_token"
                                       placeholder="your_facebook_access_token_here">
                                @error('config.social_media_apis.facebook_access_token') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="instagram_access_token" class="form-label">Instagram Access Token</label>
                                <input type="password" 
                                       class="form-control @error('config.social_media_apis.instagram_access_token') is-invalid @enderror" 
                                       id="instagram_access_token"
                                       wire:model="config.social_media_apis.instagram_access_token"
                                       placeholder="your_instagram_access_token_here">
                                @error('config.social_media_apis.instagram_access_token') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="reddit_client_id" class="form-label">Reddit Client ID</label>
                                <input type="text" 
                                       class="form-control @error('config.social_media_apis.reddit_client_id') is-invalid @enderror" 
                                       id="reddit_client_id"
                                       wire:model="config.social_media_apis.reddit_client_id"
                                       placeholder="your_reddit_client_id_here">
                                @error('config.social_media_apis.reddit_client_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="reddit_client_secret" class="form-label">Reddit Client Secret</label>
                                <input type="password" 
                                       class="form-control @error('config.social_media_apis.reddit_client_secret') is-invalid @enderror" 
                                       id="reddit_client_secret"
                                       wire:model="config.social_media_apis.reddit_client_secret"
                                       placeholder="your_reddit_client_secret_here">
                                @error('config.social_media_apis.reddit_client_secret') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="reddit_user_agent" class="form-label">Reddit User Agent</label>
                                <input type="text" 
                                       class="form-control @error('config.social_media_apis.reddit_user_agent') is-invalid @enderror" 
                                       id="reddit_user_agent"
                                       wire:model="config.social_media_apis.reddit_user_agent"
                                       placeholder="StratagemAI-Crawler/1.0">
                                @error('config.social_media_apis.reddit_user_agent') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- News API Credentials -->
        <div class="row">
            <div class="col-12 mb-4">
                <div class="card border-0 shadow-sm p-3">
                    <div class="card-header bg-white border-0">
                        <h6 class="mb-0">
                            <i class="fas fa-newspaper me-2"></i>
                            News API Credentials
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="news_api_key" class="form-label">News API Key</label>
                                <input type="password" 
                                       class="form-control @error('config.news_api.api_key') is-invalid @enderror" 
                                       id="news_api_key"
                                       wire:model="config.news_api.api_key"
                                       placeholder="your_news_api_key_here">
                                @error('config.news_api.api_key') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="news_api_max_articles_per_query" class="form-label">Max Articles per Query</label>
                                <input type="number" 
                                       class="form-control @error('config.news_api.max_articles_per_query') is-invalid @enderror" 
                                       id="news_api_max_articles_per_query"
                                       wire:model="config.news_api.max_articles_per_query"
                                       min="1" max="1000">
                                @error('config.news_api.max_articles_per_query') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="news_api_lookback_days" class="form-label">Lookback Days</label>
                                <input type="number" 
                                       class="form-control @error('config.news_api.lookback_days') is-invalid @enderror" 
                                       id="news_api_lookback_days"
                                       wire:model="config.news_api.lookback_days"
                                       min="1" max="365">
                                @error('config.news_api.lookback_days') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
