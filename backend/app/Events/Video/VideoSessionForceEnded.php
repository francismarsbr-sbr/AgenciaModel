<?php

namespace App\Events\Video;

use App\Models\VideoSession;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class VideoSessionForceEnded implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public VideoSession $session,
        public string $reason
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('video-session.'.$this->session->id)];
    }

    public function broadcastAs(): string
    {
        return 'session.force_ended';
    }

    public function broadcastWith(): array
    {
        return [
            'reason' => $this->reason,
            'message' => $this->reason === 'insufficient_funds'
                ? 'La llamada terminó: saldo insuficiente.'
                : 'La llamada fue finalizada.',
            'session' => [
                'id' => $this->session->id,
                'status' => $this->session->status,
                'billed_amount' => $this->session->billed_amount,
                'billed_minutes' => $this->session->billed_minutes,
            ],
        ];
    }
}
