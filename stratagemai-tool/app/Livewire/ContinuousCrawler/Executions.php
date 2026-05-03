<?php

namespace App\Livewire\ContinuousCrawler;

use Livewire\Component;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\ContinuousCrawlerExecution;

class Executions extends Component
{

    public $executions = [];
    public $isLoading = false;
    public $errorMessage = '';
    public $selectedExecution = null;
    public $showDetails = false;
    public $statusFilter = 'all';
    public $dateFilter = 'all';
    public $searchTerm = '';
    public $page = 1;

    protected $queryString = [
        'statusFilter' => ['except' => 'all'],
        'dateFilter' => ['except' => 'all'],
        'searchTerm' => ['except' => ''],
    ];

    public function mount()
    {
        $this->loadExecutions();
    }

    public function loadExecutions()
    {
        try {
            $this->isLoading = true;
            $this->errorMessage = '';

            $query = ContinuousCrawlerExecution::query();

            // Apply filters
            if ($this->statusFilter !== 'all') {
                $query->where('status', $this->statusFilter);
            }

            if ($this->dateFilter !== 'all') {
                $now = Carbon::now();
                switch ($this->dateFilter) {
                    case 'today':
                        $query->whereDate('started_at', $now->toDateString());
                        break;
                    case 'week':
                        $query->where('started_at', '>=', $now->subWeek());
                        break;
                    case 'month':
                        $query->where('started_at', '>=', $now->subMonth());
                        break;
                    case 'quarter':
                        $query->where('started_at', '>=', $now->subQuarter());
                        break;
                }
            }

            if ($this->searchTerm) {
                $query->where('execution_id', 'like', "%{$this->searchTerm}%");
            }

            // Apply pagination
            $this->executions = $query->orderBy('started_at', 'desc')
                ->offset(($this->page - 1) * 20)
                ->limit(20)
                ->get();

        } catch (\Exception $e) {
            $this->errorMessage = 'Error loading executions: ' . $e->getMessage();
            Log::error('Error loading continuous crawler executions: ' . $e->getMessage());
        } finally {
            $this->isLoading = false;
        }
    }

    public function updatedStatusFilter()
    {
        $this->page = 1;
        $this->loadExecutions();
    }

    public function updatedDateFilter()
    {
        $this->page = 1;
        $this->loadExecutions();
    }

    public function updatedSearchTerm()
    {
        $this->page = 1;
        $this->loadExecutions();
    }

    public function clearFilters()
    {
        $this->statusFilter = 'all';
        $this->dateFilter = 'all';
        $this->searchTerm = '';
        $this->page = 1;
        $this->loadExecutions();
    }

    public function viewExecution($executionId)
    {
        try {
            $this->selectedExecution = ContinuousCrawlerExecution::findOrFail($executionId);
            $this->showDetails = true;
        } catch (\Exception $e) {
            $this->errorMessage = 'Error loading execution details: ' . $e->getMessage();
            Log::error('Error loading execution details: ' . $e->getMessage());
        }
    }

    public function closeDetails()
    {
        $this->showDetails = false;
        $this->selectedExecution = null;
    }

    public function refreshExecutions()
    {
        $this->loadExecutions();
    }

    public function getStatusBadgeClass($status)
    {
        return match($status) {
            'completed' => 'success',
            'failed' => 'danger',
            'running' => 'warning',
            'pending' => 'info',
            default => 'secondary'
        };
    }

    public function getDuration($startedAt, $completedAt)
    {
        if (!$startedAt || !$completedAt) {
            return '-';
        }

        try {
            $start = Carbon::parse($startedAt);
            $end = Carbon::parse($completedAt);
            return $start->diffForHumans($end, true);
        } catch (\Exception $e) {
            return '-';
        }
    }

    public function getFormattedDate($date)
    {
        if (!$date) {
            return '-';
        }

        try {
            return Carbon::parse($date)->format('M j, Y H:i:s');
        } catch (\Exception $e) {
            return '-';
        }
    }

    public function getRelativeDate($date)
    {
        if (!$date) {
            return '-';
        }

        try {
            return Carbon::parse($date)->diffForHumans();
        } catch (\Exception $e) {
            return '-';
        }
    }

    public function render()
    {
        return view('livewire.continuous-crawler.executions');
    }
}