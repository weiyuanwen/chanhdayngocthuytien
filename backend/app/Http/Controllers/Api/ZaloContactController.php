<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\AuthorizesExtension;
use App\Http\Controllers\Api\Concerns\SearchesPeople;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\ZaloContact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ZaloContactController extends Controller
{
    use AuthorizesExtension, SearchesPeople;

    /** Past customers (at least one delivered order) with a mobile number who may get the message. */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeExtension($request);
        $data = $request->validate([
            'per_page' => ['integer', 'between:1,100'],
            'message_key' => ['sometimes', 'string', 'max:64'],
            'search' => ['nullable', 'string', 'max:500'],
            // Full weeks since the last delivery: "19", or a range "4-12".
            'last_order_weeks' => ['sometimes', 'string', 'regex:/^\d{1,3}(-\d{1,3})?$/D'],
        ]);

        $query = Customer::query()
            ->leftJoin('zalo_contacts', 'zalo_contacts.customer_id', '=', 'customers.id')
            ->select('customers.id', 'customers.name', 'customers.phone', 'zalo_contacts.zalo_name', 'zalo_contacts.last_sent_message_key')
            ->withMax(['orders as last_delivery_date' => fn ($q) => $q->delivered()], 'delivery_date')
            ->whereHas('orders', fn ($q) => $q->delivered())
            ->whereRaw('length(customers.phone) = 10')
            ->where(function ($q) {
                foreach (['03', '05', '07', '08', '09'] as $prefix) {
                    $q->orWhere('customers.phone', 'like', $prefix.'%');
                }
            })
            ->whereNull('zalo_contacts.blocked_at')
            // Never the same message twice in a row; without a key, only customers never messaged.
            ->where(fn ($q) => $q->whereNull('zalo_contacts.last_sent_at')
                ->when($data['message_key'] ?? null, fn ($q, $key) => $q->orWhere('zalo_contacts.last_sent_message_key', '!=', $key)))
            ->orderByRaw('zalo_contacts.last_sent_at is not null')->orderBy('zalo_contacts.last_sent_at')->orderBy('customers.id');

        if (isset($data['search'])) {
            $query->where(fn ($q) => $this->searchPeople($q, $data['search'], ['customers.name', 'zalo_contacts.zalo_name'], 'customers.phone'));
        }

        if (isset($data['last_order_weeks'])) {
            $weeks = array_map('intval', explode('-', $data['last_order_weeks']));
            $newest = today()->subWeeks(min($weeks))->toDateString();
            $oldest = today()->subWeeks(max($weeks) + 1)->toDateString();
            $query->whereHas('orders', fn ($q) => $q->delivered()->whereDate('delivery_date', '<=', $newest)->whereDate('delivery_date', '>', $oldest))
                ->whereDoesntHave('orders', fn ($q) => $q->delivered()->whereDate('delivery_date', '>', $newest));
        }

        return response()->json($query->paginate($data['per_page'] ?? 20)->through(fn (Customer $customer) => [
            'customer_id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'zalo_name' => $customer->zalo_name,
            'last_delivery_date' => $customer->last_delivery_date ? Carbon::parse($customer->last_delivery_date)->toDateString() : null,
            'last_sent_message_key' => $customer->last_sent_message_key,
        ]));
    }

    /** Saved as soon as the number is found on Zalo, before anything is sent. */
    public function profile(Request $request, Customer $customer): JsonResponse
    {
        $this->authorizeExtension($request);
        $data = $request->validate([
            'zalo_name' => ['required', 'string', 'max:255'],
            'avatar_url' => ['nullable', 'url:https', 'max:2048'],
            'zalo_account_name' => ['required', 'string', 'max:255'],
        ]);
        ZaloContact::updateOrCreate(['customer_id' => $customer->id], $data);

        return response()->json(['ok' => true]);
    }

    public function markSent(Request $request, Customer $customer): JsonResponse
    {
        $this->authorizeExtension($request);
        $data = $request->validate([
            'attempt_id' => ['required', 'string', 'max:64'],
            'message' => ['nullable', 'string'],
            'message_key' => ['nullable', 'string', 'max:64'],
        ]);
        $contact = ZaloContact::firstOrCreate(['customer_id' => $customer->id]);
        // Truncated, not rejected: the message is already out, and an error here would leave the customer unsent.
        $contact->markSent($data['attempt_id'], isset($data['message']) ? mb_substr($data['message'], 0, 20000) : null, $data['message_key'] ?? null);

        return response()->json(['sent_count' => $contact->sent_count]);
    }

    public function markBlocked(Request $request, Customer $customer): JsonResponse
    {
        $this->authorizeExtension($request);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        ZaloContact::firstOrCreate(['customer_id' => $customer->id])->block($data['reason']);

        return response()->json(['ok' => true]);
    }
}
