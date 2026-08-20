<?php

namespace App\Events\Video;

use App\Models\VideoSession;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class VideoSessionUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public VideoSession $session) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('video-session.'.$this->session->id)];
    }

    public function broadcastAs(): string
    {
        return 'session.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'session' => [
                'id' => $this->session->id,
                'status' => $this->session->status,
                'held_amount' => $this->session->held_amount,
                'billed_amount' => $this->session->billed_amount,
                'tips_amount' => $this->session->tips_amount,
                'billed_minutes' => $this->session->billed_minutes,
                'rate_per_minute' => $this->session->rate_per_minute,
                'end_reason' => $this->session->end_reason,
            ],
        ];
    }
}
