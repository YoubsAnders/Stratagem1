<?php

namespace App\Livewire\ContinuousCrawler;

use Carbon\Carbon;
use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\CrawlerNotification;
use Illuminate\Support\Facades\Log;

class Notifications extends Component
{

    public $notifications = [];
    public $isLoading = false;
    public $errorMessage = '';
    public $selectedNotification = null;
    public $showDetails = false;
    public $typeFilter = 'all';
    public $statusFilter = 'all';
    public $dateFilter = 'all';
    public $searchTerm = '';
    public $unreadCount = 0;
    public $page = 1;

    protected $queryString = [
        'typeFilter' => ['except' => 'all'],
        'statusFilter' => ['except' => 'all'],
        'dateFilter' => ['except' => 'all'],
        'searchTerm' => ['except' => ''],
    ];

    public function mount()
    {
        $this->loadNotifications();
    }

    public function loadNotifications()
    {
        try {
            $this->isLoading = true;
            $this->errorMessage = '';

            $query = CrawlerNotification::query();

            // Apply filters
            if ($this->typeFilter !== 'all') {
                $query->where('type', $this->typeFilter);
            }

            if ($this->statusFilter !== 'all') {
                if ($this->statusFilter === 'read') {
                    $query->where('is_read', true);
                } elseif ($this->statusFilter === 'unread') {
                    $query->where('is_read', false);
                }
            }

            if ($this->dateFilter !== 'all') {
                $now = Carbon::now();
                switch ($this->dateFilter) {
                    case 'today':
                        $query->whereDate('created_at', $now->toDateString());
                        break;
                    case 'week':
                        $query->where('created_at', '>=', $now->subWeek());
                        break;
                    case 'month':
                        $query->where('created_at', '>=', $now->subMonth());
                        break;
                }
            }

            if ($this->searchTerm) {
                $query->where(function($q) {
                    $q->where('title', 'like', "%{$this->searchTerm}%")
                      ->orWhere('message', 'like', "%{$this->searchTerm}%");
                });
            }

            // Apply pagination
            $this->notifications = $query->orderBy('created_at', 'desc')
                ->offset(($this->page - 1) * 20)
                ->limit(20)
                ->get();

            // Get unread count
            $this->unreadCount = CrawlerNotification::where('is_read', false)->count();

        } catch (\Exception $e) {
            $this->errorMessage = 'Error loading notifications: ' . $e->getMessage();
            Log::error('Error loading continuous crawler notifications: ' . $e->getMessage());
        } finally {
            $this->isLoading = false;
        }
    }

    public function updatedTypeFilter()
    {
        $this->page = 1;
        $this->loadNotifications();
    }

    public function updatedStatusFilter()
    {
        $this->page = 1;
        $this->loadNotifications();
    }

    public function updatedDateFilter()
    {
        $this->page = 1;
        $this->loadNotifications();
    }

    public function updatedSearchTerm()
    {
        $this->page = 1;
        $this->loadNotifications();
    }

    public function clearFilters()
    {
        $this->typeFilter = 'all';
        $this->statusFilter = 'all';
        $this->dateFilter = 'all';
        $this->searchTerm = '';
        $this->page = 1;
        $this->loadNotifications();
    }

    public function markAsRead($notificationId)
    {
        try {
            $notification = CrawlerNotification::findOrFail($notificationId);
            $notification->update([
                'is_read' => true,
                'read_at' => now()
            ]);

            $this->loadNotifications();
        } catch (\Exception $e) {
            $this->errorMessage = 'Error marking notification as read: ' . $e->getMessage();
            Log::error('Error marking notification as read: ' . $e->getMessage());
        }
    }

    public function markAllAsRead()
    {
        try {
            CrawlerNotification::where('is_read', false)->update([
                'is_read' => true,
                'read_at' => now()
            ]);

            $this->loadNotifications();
        } catch (\Exception $e) {
            $this->errorMessage = 'Error marking all notifications as read: ' . $e->getMessage();
            Log::error('Error marking all notifications as read: ' . $e->getMessage());
        }
    }


    public function viewNotification($notificationId)
    {
        try {
            $this->selectedNotification = CrawlerNotification::findOrFail($notificationId);
            $this->showDetails = true;
            
            // Mark as read when viewing
            if (!$this->selectedNotification->is_read) {
                $this->markAsRead($notificationId);
            }
        } catch (\Exception $e) {
            $this->errorMessage = 'Error loading notification details: ' . $e->getMessage();
            Log::error('Error loading notification details: ' . $e->getMessage());
        }
    }

    public function closeDetails()
    {
        $this->showDetails = false;
        $this->selectedNotification = null;
    }

    public function refreshNotifications()
    {
        $this->loadNotifications();
    }
    #[On('deleteNotification')]
    public function delete($notificationId)
    {
        try {
            $notification = CrawlerNotification::findOrFail($notificationId);
            $notification->delete();

            // Close the notification details modal if it's open for this notification
            if ($this->showDetails && $this->selectedNotification && $this->selectedNotification->id == $notificationId) {
                $this->closeDetails();
            }

            $this->loadNotifications();
            
            // Clear any error messages
            $this->errorMessage = '';
        } catch (\Exception $e) {
            $this->errorMessage = 'Error deleting notification: ' . $e->getMessage();
            Log::error('Error deleting notification: ' . $e->getMessage());
        }
    }

    public function getTypeBadgeClass($type)
    {
        return match($type) {
            'service_failure' => 'danger',
            'execution_failure' => 'warning',
            'resource_warning' => 'info',
            'configuration_change' => 'primary',
            'success' => 'success',
            default => 'secondary'
        };
    }

    public function getTypeIcon($type)
    {
        return match($type) {
            'service_failure' => 'fas fa-exclamation-triangle',
            'execution_failure' => 'fas fa-times-circle',
            'resource_warning' => 'fas fa-exclamation-circle',
            'configuration_change' => 'fas fa-cog',
            'success' => 'fas fa-check-circle',
            default => 'fas fa-bell'
        };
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
        return view('livewire.continuous-crawler.notifications');
    }
}