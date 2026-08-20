<?php

namespace App\Events\Video;

use App\Models\User;
use App\Models\VideoSession;
use App\Models\VideoSessionTransaction;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class VideoTipSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public VideoSession $session,
        public VideoSessionTransaction $transaction,
        public User $from
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('video-session.'.$this->session->id)];
    }

    public function broadcastAs(): string
    {
        return 'tip.sent';
    }

    public function broadcastWith(): array
    {
        return [
            'amount' => $this->transaction->amount,
            'currency' => $this->transaction->currency,
            'message' => $this->transaction->meta['message'] ?? null,
            'from' => [
                'id' => $this->from->id,
                'nombre' => $this->from->nombre,
            ],
            'tips_total' => $this->session->tips_amount,
        ];
    }
}
