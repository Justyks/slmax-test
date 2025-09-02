<?php

namespace App\Services;

use App\Events\MessageCreated;
use App\Models\Attachment;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MessageService
{
    public function listMessages(?int $cursor, int $limit)
    {
        $query = Message::with(['user', 'attachments']);

        if ($cursor) {
            $query->where('id', '<', $cursor);
        }

        return $query->orderBy('created_at')->limit($limit)->get();
    }

    public function createMessage(Request $request): Message
    {
        return DB::transaction(function () use ($request) {

            $message = Message::create([
                'user_id' => $request->user()->id,
                'body' => $request->string('body')->toString() ?: null,
            ]);

            foreach ($request->file('files', []) as $file) {
                $disk = config('filesystems.default');
                $path = $file->store('chat', $disk);

                $message->attachments()->create([
                    'disk' => $disk,
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                ]);
            }

            $message->load(['user', 'attachments']);

            broadcast(new MessageCreated($message))->toOthers();

            return $message;
        });
    }
}
