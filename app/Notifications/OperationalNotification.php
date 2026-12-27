<?php
namespace App\Notifications;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
class OperationalNotification extends Notification implements ShouldQueue
{
    use Queueable;
    public function __construct(public string $title, public string $body, public ?string $url = null) {}
    public function via(object $notifiable): array { return config('mail.default') === 'log' ? ['database'] : ['database', 'mail']; }
    public function toArray(object $notifiable): array { return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url]; }
    public function toMail(object $notifiable): MailMessage { $mail = (new MailMessage)->subject($this->title)->line($this->body); if ($this->url) $mail->action('Open workspace', $this->url); return $mail; }
}
