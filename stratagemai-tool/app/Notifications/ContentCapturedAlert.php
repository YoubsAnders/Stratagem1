<?php

namespace App\Notifications;

use App\Models\CapturedInformation;
use App\Models\Keyword;
use App\Models\Competitor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\DatabaseMessage;
use Illuminate\Notifications\Notification;

class ContentCapturedAlert extends Notification implements ShouldQueue
{
    use Queueable;
    
    protected $capturedInformation;
    protected $monitorable;
    
    public function __construct(CapturedInformation $capturedInformation, $monitorable)
    {
        $this->capturedInformation = $capturedInformation;
        $this->monitorable = $monitorable;
    }
    
    public function via($notifiable)
    {
        return ['mail', 'database'];
    }
    
    public function toMail($notifiable)
    {
        $subject = $this->getSubject();
        $greeting = $this->getGreeting();
        $message = $this->getMessage();
        
        return (new MailMessage)
            ->subject($subject)
            ->greeting($greeting)
            ->line($message)
            ->line('**Summary:** ' . $this->capturedInformation->summary)
            ->line('**Source:** ' . $this->capturedInformation->source)
            ->line('**Sentiment:** ' . ucfirst($this->capturedInformation->sentiment ?? 'neutral'))
            ->line('**Date Captured:** ' . $this->capturedInformation->date_captured)
            ->action('View Details', $this->getViewUrl())
            ->line('Thank you for using StratagemAI!');
    }
    
    public function toDatabase($notifiable)
    {
        return [
            'type' => 'content_captured',
            'subject' => $this->getSubject(),
            'message' => $this->getMessage(),
            'captured_information_id' => $this->capturedInformation->id,
            'monitorable_type' => get_class($this->monitorable),
            'monitorable_id' => $this->monitorable->id,
            'monitorable_name' => $this->getMonitorableName(),
            'summary' => $this->capturedInformation->summary,
            'source' => $this->capturedInformation->source,
            'sentiment' => $this->capturedInformation->sentiment,
            'date_captured' => $this->capturedInformation->date_captured,
            'url' => $this->getViewUrl()
        ];
    }
    
    protected function getSubject()
    {
        if ($this->monitorable instanceof Keyword) {
            return 'New Content Captured for Keyword: ' . $this->monitorable->phrase;
        }
        
        if ($this->monitorable instanceof Competitor) {
            return 'New Content Captured for Competitor: ' . $this->monitorable->name;
        }
        
        return 'New Content Captured';
    }
    
    protected function getGreeting()
    {
        return 'Hello!';
    }
    
    protected function getMessage()
    {
        if ($this->monitorable instanceof Keyword) {
            return 'New content has been captured for the keyword "' . $this->monitorable->phrase . '" that you are monitoring.';
        }
        
        if ($this->monitorable instanceof Competitor) {
            return 'New content has been captured for the competitor "' . $this->monitorable->name . '" that you are monitoring.';
        }
        
        return 'New content has been captured that matches your monitoring criteria.';
    }
    
    protected function getMonitorableName()
    {
        if ($this->monitorable instanceof Keyword) {
            return $this->monitorable->phrase;
        }
        
        if ($this->monitorable instanceof Competitor) {
            return $this->monitorable->name;
        }
        
        return 'Unknown';
    }
    
    protected function getViewUrl()
    {
        // Return URL to view the captured information details
        return url('/dashboard/captured-information/' . $this->capturedInformation->id);
    }
}
