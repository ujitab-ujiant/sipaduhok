<?php

namespace App\Events;

use App\Models\Notification;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

// Sengaja tidak mengimplementasikan ShouldBroadcast selama driver broadcasting masih 'log',
// agar tabel jobs tidak dipenuhi dead broadcast job setiap kali notifikasi dibuat.
class NotificationCreated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $notification;

    /**
     * Create a new event instance.
     */
    public function __construct(Notification $notification)
    {
        $this->notification = $notification;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('notifications.'.$this->notification->user_id),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'notification.created';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->notification->id,
            'tipe' => $this->notification->tipe,
            'judul' => $this->notification->judul,
            'pesan' => $this->notification->pesan,
            'link' => $this->notification->link,
            'icon' => $this->notification->icon,
            'color' => $this->notification->color,
            'created_at' => $this->notification->created_at->copy()->locale('id')->diffForHumans(),
        ];
    }
}
