<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class RoleSwitchEvent implements ShouldBroadcast
{
    use SerializesModels;

    public $userId;
    public $role;
    public $previousRoleId;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct($userId, $role, $previousRoleId)
    {   
        $this->userId = $userId;
        $this->role = $role;
        $this->previousRoleId = $previousRoleId;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return Channel|array
     */
    public function broadcastOn()
    {
        return new Channel('roleupdatechannel');
    }
}