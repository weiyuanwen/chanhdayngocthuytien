<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\AuthorizesExtension;
use App\Http\Controllers\Api\Concerns\SearchesPeople;
use App\Http\Controllers\Controller;
use App\Models\MessengerContact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessengerContactController extends Controller
{
    use AuthorizesExtension, SearchesPeople;

    public function index(Request $request): JsonResponse
    {
        $this->authorizeExtension($request);
        $data = $request->validate([
            'facebook_account_name' => ['required', 'string', 'max:255'],
            'per_page' => ['integer', 'between:1,100'],
            'unsent_only' => ['sometimes', 'boolean'],
            'message_key' => ['sometimes', 'string', 'max:64'],
            'search' => ['nullable', 'string', 'max:500'],
            // Full weeks since the last message: "19", or a range "1-19".
            'last_message_weeks' => ['sometimes', 'string', 'regex:/^\d{1,3}(-\d{1,3})?$/D'],
            'last_message_from' => ['sometimes', 'date'],
            'last_message_to' => ['sometimes', 'date'],
        ]);

        $query = MessengerContact::with('customer:id,name')
            ->where('facebook_account_name', $data['facebook_account_name']);
        if (! empty($data['unsent_only'])) {
            // first_seen_at ties (a whole sync batch shares one timestamp) need a tiebreaker, or paging can repeat
            // or skip a row — id is stable and already the table's natural insertion order.
            // With message_key, contacts whose last message differs are sendable again, after the never-messaged ones.
            // A contact sent to before keys were stored stays out: its last message is unknown and may be the same.
            $query->whereNull('blocked_at')->where(fn ($q) => $q->whereNull('last_sent_at')
                ->when($data['message_key'] ?? null, fn ($q, $key) => $q->orWhere('last_sent_message_key', '!=', $key)))
                ->orderByRaw('last_sent_at is not null')->orderBy('first_seen_at')->orderBy('id');
        } else {
            $query->orderByDesc('last_seen_at')->orderBy('id');
        }
        $query->when(! empty($data['last_message_from']), fn ($q) => $q->where('last_message_at', '>=', $this->filterDate($data['last_message_from'])))
            ->when(! empty($data['last_message_to']), fn ($q) => $q->where('last_message_at', '<=', $this->filterDate($data['last_message_to'], endOfDay: true)));

        if (isset($data['search'])) {
            // A conversation link (or a bare Messenger ID) names one contact; anything else is a name or a phone number.
            $term = $data['search'];
            if (preg_match('~/t/(\d+)~', $term, $match)) {
                $query->where('conversation_id', $match[1]);
            } else {
                $query->where(function ($q) use ($term) {
                    $q->where('conversation_id', $term);
                    $this->searchPeople($q, $term, ['contact_name'], 'phone');
                });
            }
        }

        if (isset($data['last_message_weeks'])) {
            $weeks = array_map('intval', explode('-', $data['last_message_weeks']));
            $query->where('last_message_at', '<=', now()->subWeeks(min($weeks)))
                ->where('last_message_at', '>', now()->subWeeks(max($weeks) + 1));
        }

        $page = $query->paginate($data['per_page'] ?? 20)
            ->through(fn (MessengerContact $contact) => [
                'conversation_id' => $contact->conversation_id,
                'contact_name' => $contact->contact_name,
                'conversation_url' => $contact->conversation_url,
                'phone' => $contact->phone,
                'customer_name' => $contact->customer?->name,
                'last_seen_at' => $contact->last_seen_at?->toIso8601String(),
                'last_message_at' => $contact->last_message_at?->toIso8601String(),
                'last_message_label' => $contact->last_message_label,
                'last_sent_message_key' => $contact->last_sent_message_key,
                'blocked_at' => $contact->blocked_at?->toIso8601String(),
                'blocked_reason' => $contact->blocked_reason,
            ]);

        return response()->json($page);
    }

    // Dates sync() stores are converted to app timezone; filters must match in the same timezone, and a
    // bare "YYYY-MM-DD" (no time) must cover the whole local day, not just its first instant.
    private function filterDate(string $value, bool $endOfDay = false): \Illuminate\Support\Carbon
    {
        $date = \Illuminate\Support\Carbon::parse($value)->setTimezone(config('app.timezone'));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $endOfDay ? $date->endOfDay() : $date->startOfDay();
        }

        return $date;
    }

    public function markSent(Request $request, string $conversationId): JsonResponse
    {
        $this->authorizeExtension($request);
        $data = $request->validate([
            'facebook_account_name' => ['required', 'string', 'max:255'],
            'attempt_id' => ['required', 'string', 'max:64'],
            'message' => ['nullable', 'string'],
            'message_key' => ['nullable', 'string', 'max:64'],
        ]);
        $contact = MessengerContact::where('facebook_account_name', $data['facebook_account_name'])
            ->where('conversation_id', $conversationId)->firstOrFail();
        // Truncated, not rejected: the message is already out, and an error here would leave the contact marked unsent.
        $contact->markSent($data['attempt_id'], isset($data['message']) ? mb_substr($data['message'], 0, 20000) : null, $data['message_key'] ?? null);

        return response()->json(['sent_count' => $contact->sent_count, 'last_sent_at' => $contact->last_sent_at?->toIso8601String()]);
    }

    public function markBlocked(Request $request, string $conversationId): JsonResponse
    {
        $this->authorizeExtension($request);
        $data = $request->validate([
            'facebook_account_name' => ['required', 'string', 'max:255'],
            'reason' => ['required', 'string', 'max:255'],
        ]);
        $contact = MessengerContact::where('facebook_account_name', $data['facebook_account_name'])
            ->where('conversation_id', $conversationId)->firstOrFail();
        $contact->markBlocked($data['reason']);

        return response()->json(['blocked_at' => $contact->blocked_at->toIso8601String(), 'blocked_reason' => $contact->blocked_reason]);
    }

    public function sync(Request $request): JsonResponse
    {
        $this->authorizeExtension($request);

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
            'contacts.*.last_message_at' => ['nullable', 'date'],
            'contacts.*.last_message_label' => ['nullable', 'string', 'max:50'],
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
                $contact = $existing->get((string) $id);
                // The last-message time is captured once, on the first scan that sees it (new contacts, and contacts
                // saved before this field existed); later scans never overwrite it.
                if (! empty($row['last_message_at']) && ! $contact?->last_message_at) {
                    $fields['last_message_at'] = \Illuminate\Support\Carbon::parse($row['last_message_at'])->setTimezone(config('app.timezone'));
                    $fields['last_message_label'] = $row['last_message_label'] ?? null;
                }
                if ($contact) {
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
