<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use App\Http\Resources\UserResource;
use App\Http\Resources\TicketReplyResource;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'user'          => new UserResource($this->user),
            'code'          => $this->code,
            'title'         => $this->title,
            'description'   => $this->description,
            'status'        => $this->status,
            'priority'      => $this->priority,
            'created_at'    => $this->created_at,
            'updated_at'    => $this->updated_at,
            'completed_at'  => $this->completed_at,
            'ticket_replies'  => TicketReplyResource::collection($this->ticketReplies)
        ];
    }
}
