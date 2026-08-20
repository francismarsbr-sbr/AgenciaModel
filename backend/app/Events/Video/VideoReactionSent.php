<?php

namespace App\Events\Video;

use App\Models\User;
use App\Models\VideoSession;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class VideoReactionSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public VideoSession $session,
        public User $from,
        public string $emoji
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('video-session.'.$this->session->id)];
    }

    public function broadcastAs(): string
    {
        return 'reaction.sent';
    }

    public function broadcastWith(): array
    {
        return [
            'emoji' => $this->emoji,
            'from' => [
                'id' => $this->from->id,
                'nombre' => $this->from->nombre,
            ],
            'at' => now()->toIso8601String(),
        ];
    }
}
