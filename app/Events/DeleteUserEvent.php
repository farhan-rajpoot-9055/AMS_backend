<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class DeleteUserEvent implements ShouldBroadcast
{
    use SerializesModels;

    public $userId;
    public $orgId;
    public $isActive;
    public $isDelete;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct($userId, $orgId, $isActive, $isDelete)
    {
        $this->userId = $userId;
        $this->orgId = $orgId;
        $this->isActive = $isActive;
        $this->isDelete = $isDelete;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return Channel|array
     */
    public function broadcastOn()
    {
        return new Channel('deleteuserchannel');
    }
}