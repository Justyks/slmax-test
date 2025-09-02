<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMessageRequest;
use App\Http\Resources\MessageResource;
use App\Models\Attachment;
use App\Services\MessageService;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function __construct(private readonly MessageService $service) {}

    public function index(Request $request)
    {
        $limit = min((int) $request->get('limit', 50), 100);
        $cursor = $request->get('cursor');

        $messages = $this->service->listMessages($cursor, $limit);

        return response()->json([
            'messages' => MessageResource::collection($messages),
            'user_id' => $request->user()->id,
        ]);
    }

    public function store(StoreMessageRequest $request)
    {
        $message = $this->service->createMessage($request);

        return new MessageResource($message);
    }
}
