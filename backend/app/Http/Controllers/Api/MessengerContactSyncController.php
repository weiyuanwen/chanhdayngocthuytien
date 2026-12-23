<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MessengerContact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessengerContactSyncController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $token = config('services.messenger.sync_token');
        abort_unless(is_string($token) && $token !== '', 503);
        abort_unless(hash_equals($token, $request->bearerToken() ?? ''), 401);

        $data = $request->validate([
            'facebook_account_name' => ['required', 'string', 'max:255'],
            'contacts' => ['required', 'array', 'max:500'],
            'contacts.*.conversation_id' => ['required', 'string', 'regex:/^\d{1,32}$/D'],
            'contacts.*.contact_name' => ['required', 'string', 'max:255'],
            'contacts.*.conversation_url' => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail) use ($request) {
                $id = $request->input(str_replace('conversation_url', 'conversation_id', $attribute));
                if ($value !== 'https://www.facebook.com/messages/t/'.$id) {
                    $fail('Link hội thoại không khớp Messenger ID.');
                }
            }],
        ]);

        // Last occurrence of a conversation in the batch wins.
        $rows = collect($data['contacts'])->keyBy('conversation_id');
        $account = $data['facebook_account_name'];
        $now = now();

        return DB::transaction(function () use ($rows, $account, $now) {
            $existing = MessengerContact::withTrashed()->where('facebook_account_name', $account)
                ->whereIn('conversation_id', $rows->keys()->map(fn ($id) => (string) $id))->get()->keyBy('conversation_id');
            $created = 0;

            foreach ($rows as $id => $row) {
                $fields = ['contact_name' => $row['contact_name'], 'conversation_url' => $row['conversation_url'], 'last_seen_at' => $now];
                if ($contact = $existing->get((string) $id)) {
                    $contact->fill($fields)->save();
                    continue;
                }
                MessengerContact::create($fields + ['facebook_account_name' => $account, 'conversation_id' => (string) $id, 'first_seen_at' => $now]);
                $created++;
            }

            return response()->json(['created' => $created, 'updated' => $rows->count() - $created]);
        });
    }
}
