<?php

namespace App\Livewire;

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
    public $sortBy = 'created_at';
    public $sortDirection = 'desc';

    // Detail modal
    public $showDetailModal = false;
    public $selectedAlert = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'priorityFilter' => ['except' => ''],
        'sortBy' => ['except' => 'created_at'],
        'sortDirection' => ['except' => 'desc'],
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingPriorityFilter()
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
        $this->selectedAlert = Alert::with(['keyword', 'competitor', 'capturedInformation'])
            ->findOrFail($alertId);
        $this->showDetailModal = true;
    }

    public function closeDetailModal()
    {
        $this->showDetailModal = false;
        $this->selectedAlert = null;
    }

    public function markAsRead($alertId)
    {
        $alert = Alert::findOrFail($alertId);
        $alert->markAsRead();

        $this->dispatch('showToast', message: __('admin.alert_marked_as_read'), type: 'success');
        $this->emitSelf('refreshComponent');
    }

    public function delete($alertId)
    {
        $alert = Alert::findOrFail($alertId);
        $alert->delete();

        $this->dispatch('showToast', message: __('admin.alert_deleted_success'), type: 'success');
    }

    public function getAlertsProperty()
    {
        return Alert::with(['keyword', 'competitor', 'capturedInformation'])
            ->when($this->search, function ($query) {
                $query->where('title', 'like', '%' . $this->search . '%');
            })
            ->when($this->priorityFilter, function ($query) {
                $query->where('priority', $this->priorityFilter);
            })
            ->orderBy($this->sortBy, $this->sortDirection)
            ->paginate(10);
    }

    #[Layout('components.layouts.app')]
    #[Title('Alerts Management')]
    public function render()
    {
        $breadcrumbs = [
            ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard')],
            ['label' => __('app.breadcrumb.alerts')],
        ];

        return view('livewire.alerts', [
            'alerts' => $this->alerts,
            'stats' => $this->stats,
            'breadcrumbs' => $breadcrumbs,
        ]);
    }
}
