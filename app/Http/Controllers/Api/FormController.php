<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ContactRequest;
use App\Http\Requests\Api\DonationRequest;
use App\Http\Requests\Api\JoinRequestRequest;
use App\Models\ContactMessage;
use App\Models\Donation;
use App\Models\Fund;
use App\Models\JoinRequest;
use App\Models\JoinType;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * The website forms (they replace Formspree / mailto). Each is saved for the admin panel's inbox.
 * Bots: the hidden "_gotcha" (or "website") field must stay empty; when filled we answer "sent" and save nothing.
 */
class FormController extends Controller
{
    /** POST /v1/contact  {name, contact, subject, message} */
    public function contact(ContactRequest $request): JsonResponse
    {
        if ($this->isBot($request)) {
            return $this->sent();
        }

        $m = ContactMessage::create($request->validated() + $this->meta($request) + ['status' => 'new']);
        $this->notify('নতুন বার্তা: ' . $m->subject, ['নাম' => $m->name, 'যোগাযোগ' => $m->contact, 'বিষয়' => $m->subject, 'বার্তা' => $m->message], 'contacts', $m->id);

        return $this->sent('আপনার বার্তা পৌঁছেছে। আমরা শীঘ্রই যোগাযোগ করব।');
    }

    /** POST /v1/join  {type: volunteer|regular-donor|promoter, name, contact, area, note?} */
    public function join(JoinRequestRequest $request): JsonResponse
    {
        if ($this->isBot($request)) {
            return $this->sent();
        }

        $type = JoinType::where('key', $request->validated('type'))->first();
        $m    = JoinRequest::create([
            'join_type_id' => $type?->id,
            'type_title'   => $type?->title,
        ] + $request->safe()->only(['name', 'contact', 'area', 'note']) + $this->meta($request) + ['status' => 'new']);

        $this->notify('যুক্ত হতে চাই: ' . $m->type_title, ['ধরন' => $m->type_title, 'নাম' => $m->name, 'যোগাযোগ' => $m->contact, 'এলাকা' => $m->area, 'বার্তা' => (string) $m->note], 'join-requests', $m->id);

        return $this->sent('ধন্যবাদ! আপনার আগ্রহ আমরা পেয়েছি, শীঘ্রই যোগাযোগ করব।');
    }

    /** POST /v1/donations  {fund?, amount, method, trx_id, name?, contact} : the donor tells us what they sent */
    public function donation(DonationRequest $request): JsonResponse
    {
        if ($this->isBot($request)) {
            return $this->sent();
        }

        $data = $request->validated();
        $fund = Fund::where('slug', $data['fund'] ?? 'general')->first();

        $m = Donation::create([
            'fund_id'    => $fund?->id,
            'fund_title' => $fund?->title,
            'amount'     => (int) $data['amount'],
            'method'     => $data['method'],
            'trx_id'     => $data['trx_id'],
            'name'       => $data['name'] ?? null,
            'contact'    => $data['contact'],
            'status'     => 'pending',
        ] + $this->meta($request));

        $this->notify('দান নিশ্চিতকরণ: ৳' . number_format($m->amount), [
            'তহবিল' => (string) $m->fund_title, 'পরিমাণ (টাকা)' => (string) $m->amount, 'মাধ্যম' => $m->method,
            'ট্রানজেকশন আইডি' => $m->trx_id, 'নাম' => $m->name ?: 'নাম প্রকাশে অনিচ্ছুক', 'যোগাযোগ' => $m->contact,
        ], 'donations', $m->id);

        return $this->sent('ধন্যবাদ! আপনার দানের তথ্য পেয়েছি। মিলিয়ে দেখে আমরা প্রাপ্তি নিশ্চিত করব।');
    }

    /** POST /v1/newsletter  {email} */
    public function newsletter(Request $request): JsonResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $request->validate(['email' => ['required', 'email:rfc', 'max:150']], ['email.*' => 'সঠিক ইমেইল লিখুন।']);

        if ($this->isBot($request)) {
            return $this->sent();
        }

        // Already on the list: answer the same way (does not reveal who subscribed)
        NewsletterSubscriber::updateOrCreate(['email' => $request->input('email')], ['status' => 'subscribed', 'ip_address' => $request->ip()]);

        return $this->sent('ধন্যবাদ! ঐক্যের কাজের খবর আপনার ইমেইলে পাঠানো হবে।');
    }

    // ------------------------------------------------------------------

    private function isBot(Request $request): bool
    {
        return $request->filled('_gotcha') || $request->filled('website');
    }

    private function meta(Request $request): array
    {
        return ['ip_address' => $request->ip(), 'user_agent' => Str::limit((string) $request->userAgent(), 250, '')];
    }

    /** Emails the team after the response, so a slow mail server never delays or breaks the form. */
    private function notify(string $subject, array $fields, string $route, int $id): void
    {
        $to = config('services.forms.notify');
        if (! $to) {
            return;
        }

        $body = collect($fields)->map(fn ($v, $k) => "{$k}: {$v}")->implode("\n")
            . "\n\nAdmin: " . route("admin.{$route}.show", $id);

        dispatch(function () use ($to, $subject, $body) {
            try {
                Mail::raw($body, fn ($m) => $m->to($to)->subject($subject));
            } catch (\Throwable $e) {
                report($e);
            }
        })->afterResponse();
    }

    private function sent(string $message = 'পাঠানো হয়েছে।'): JsonResponse
    {
        return response()->json(['success' => true, 'message' => $message], 201);
    }
}
