<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Alert;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class Alerts extends Component
{
    use WithPagination, AuthorizesRequests;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $priorityFilter = '';
    public $statusFilter = '';
    public $sortBy = 'created_at';
    public $sortDirection = 'desc';

    // Detail modal
    public $showDetailModal = false;
    public $selectedAlert = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'priorityFilter' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'sortBy' => ['except' => 'created_at'],
        'sortDirection' => ['except' => 'desc'],
    ];

    public function mount()
    {
        $this->authorize('alert.view');
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingPriorityFilter()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function sortBy($field)
    {
        if ($this->sortBy === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function showDetails($alertId)
    {
        // Find the alert from our mock data
        $alert = $this->alerts->firstWhere('id', $alertId);
        if ($alert) {
            $this->selectedAlert = $alert;
            $this->showDetailModal = true;
        }
    }

    public function closeDetailModal()
    {
        $this->showDetailModal = false;
        $this->selectedAlert = null;
    }

    public function markAsRead($alertId)
    {
        $this->authorize('alert.edit');
        $this->dispatch('showToast', message: __('admin.alert_marked_read'), type: 'success');
    }

    public function markAllAsRead()
    {
        $this->authorize('alert.edit');
        $this->dispatch('showToast', message: __('admin.all_alerts_marked_read'), type: 'success');
    }

    public function delete($alertId)
    {
        $this->authorize('alert.delete');
        $this->dispatch('showToast', message: __('admin.alert_deleted_success'), type: 'success');
    }

    public function deleteAll()
    {
        $this->authorize('alert.delete');
        $this->dispatch('showToast', message: __('admin.all_alerts_deleted_success'), type: 'success');
    }

    public function addAlert()
    {
        $this->authorize('alert.create');
        $this->dispatch('showToast', message: __('admin.add_alert_coming_soon'), type: 'info');
    }

    public function getAlertsProperty()
    {
        // Mock data for demonstration
        $alerts = collect([
            (object) [
                'id' => 1,
                'title' => 'High Priority Keyword Alert',
                'message' => 'Significant increase in mentions for keyword "competitor analysis"',
                'priority' => 'high',
                'status' => 'unread',
                'read_at' => null,
                'created_at' => now()->subMinutes(30),
            ],
            (object) [
                'id' => 2,
                'title' => 'New Competitor Detected',
                'message' => 'A new competitor has been detected in your market segment',
                'priority' => 'medium',
                'status' => 'read',
                'read_at' => now()->subHours(1),
                'created_at' => now()->subHours(2),
            ],
            (object) [
                'id' => 3,
                'title' => 'Content Sentiment Change',
                'message' => 'Negative sentiment detected in recent content mentions',
                'priority' => 'low',
                'status' => 'unread',
                'read_at' => null,
                'created_at' => now()->subHours(5),
            ],
        ]);

        // Apply filters
        if ($this->search) {
            $alerts = $alerts->filter(function ($alert) {
                return stripos($alert->title, $this->search) !== false ||
                       stripos($alert->message, $this->search) !== false;
            });
        }

        if ($this->priorityFilter) {
            $alerts = $alerts->filter(function ($alert) {
                return $alert->priority === $this->priorityFilter;
            });
        }

        if ($this->statusFilter) {
            $alerts = $alerts->filter(function ($alert) {
                return $alert->status === $this->statusFilter;
            });
        }

        // Mock pagination
        return new \Illuminate\Pagination\LengthAwarePaginator(
            $alerts->forPage(1, 15),
            $alerts->count(),
            15,
            1,
            ['path' => request()->url()]
        );
    }

    public function getStatsProperty()
    {
        return [
            'total_alerts' => 45,
            'unread_alerts' => 12,
            'high_priority' => 5,
            'medium_priority' => 18,
        ];
    }

    #[Layout('components.layouts.app')]
    #[Title('Alerts Management')]
    public function render()
    {
        $breadcrumbs = [
            ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard')],
            ['label' => __('app.breadcrumb.administration'), 'url' => route('alerts')],
            ['label' => __('app.breadcrumb.alerts')],
        ];

        return view('livewire.alerts', [
            'alerts' => $this->alerts,
            'stats' => $this->stats,
        ])->layout('components.layouts.app', [
            'breadcrumbs' => $breadcrumbs,
        ]);
    }
}
