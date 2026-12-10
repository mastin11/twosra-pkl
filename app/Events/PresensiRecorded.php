<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PresensiRecorded implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $dudiId,
        public int $guruId,
        public string $siswaNama,
        public string $status,
        public string $tanggal,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("dudi.{$this->dudiId}"),
            new PrivateChannel("guru.{$this->guruId}"),
        ];
    }
}
