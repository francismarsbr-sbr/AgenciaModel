<?php

namespace App\Events\Video;

use App\Models\User;
use App\Models\VideoSession;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Señalización WebRTC gratuita (offer/answer/ice) vía Reverb — sin Agora/Daily.
 */
class WebRtcSignal implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public VideoSession $session,
        public User $from,
        public string $signalType,
        public array $payload
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('video-session.'.$this->session->id)];
    }

    public function broadcastAs(): string
    {
        return 'webrtc.signal';
    }

    public function broadcastWith(): array
    {
        return [
            'from_user_id' => $this->from->id,
            'type' => $this->signalType,
            'payload' => $this->payload,
        ];
    }
}
