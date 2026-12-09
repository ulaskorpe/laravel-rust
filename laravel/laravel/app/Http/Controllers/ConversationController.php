<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListFilterRequest;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ConversationController extends Controller
{
    public function index(ListFilterRequest $request): AnonymousResourceCollection
    {
        $actor = $this->actor($request);

        $conversations = Conversation::query()
            ->with(['contact', 'integration', 'latestMessage'])
            ->when(! $actor->isSuperAdmin(), fn (Builder $query) => $query->where('company_id', $actor->company_id))
            ->when($request->filled('channel'), fn (Builder $query) => $query->where('channel', $request->string('channel')->toString()))
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->string('status')->toString()))
            ->orderByDesc('last_message_at')
            ->paginate($request->perPage());

        return ConversationResource::collection($conversations);
    }

    public function messages(Request $request, Conversation $conversation): AnonymousResourceCollection
    {
        $actor = $this->actor($request);

        abort_unless($actor->isSuperAdmin() || $conversation->company_id === $actor->company_id, 404);

        $messages = $conversation->messages()
            ->orderBy('sent_at')
            ->orderBy('id')
            ->paginate(50);

        return MessageResource::collection($messages);
    }

    private function actor(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
