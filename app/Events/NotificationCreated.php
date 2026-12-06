<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NotificationCreated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $userId,
        public string $notificationId,
    ) {}

    /**
     * Private channel penerima notifikasi.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("users.{$this->userId}"),
        ];
    }

    /**
     * Nama event yang diterima Laravel Echo.
     */
    public function broadcastAs(): string
    {
        return 'notification.created';
    }

    /**
     * Data yang dikirim melalui WebSocket.
     */
    public function broadcastWith(): array
    {
        return [
            'notificationId' => $this->notificationId,
        ];
    }
}
