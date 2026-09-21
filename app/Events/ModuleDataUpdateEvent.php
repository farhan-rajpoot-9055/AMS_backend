<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class ModuleDataUpdateEvent implements ShouldBroadcast
{
    use SerializesModels;

    public $moduleName;
    public $orgId;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct($moduleName, $orgId)
    {
        $this->moduleName = $moduleName;
        $this->orgId = $orgId;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return Channel|array
     */
    public function broadcastOn()
    {
        return new Channel('moduledataupdatechannel');
    }
}