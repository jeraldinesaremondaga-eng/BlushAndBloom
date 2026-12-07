<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Message;
use App\Services\WebhookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function __construct(private WebhookService $webhook)
    {
    }

    public function show(Request $request): View
    {
        $sentName = session()->pull('message_sent');
        $sent = $sentName !== null;

        return view('contact', [
            'title' => 'Contact | Blush and Bloom',
            'sent' => $sent,
            'sentName' => (string) ($sentName ?? ''),
            'topics' => (array) config('shop.topics', []),
            'prefill' => [
                'order_ref' => trim((string) $request->query('order', '')),
                'email' => trim((string) $request->query('email', '')),
                'name' => trim((string) $request->query('name', '')),
                'topic' => trim((string) $request->query('topic', '')),
            ],
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $topics = (array) config('shop.topics', []);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120'],
            'topic' => ['required', 'string', Rule::in(array_keys($topics))],
            'order_ref' => ['nullable', 'string', 'max:30'],
            'message' => ['required', 'string', 'max:1000'],
        ], [
            'name.required' => 'Your name is required.',
            'email.required' => 'Email must be a valid address, like name@gmail.com.',
            'email.email' => 'Email must be a valid address, like name@gmail.com.',
            'topic.in' => 'Choose a topic.',
            'message.required' => 'Message is required.',
        ]);

        if ($validator->fails()) {
            return redirect()->to(route('contact.show') . '#write')
                ->withErrors($validator)
                ->withInput();
        }

        $data = $validator->validated();
        $name = trim((string) $data['name']);
        $email = trim((string) $data['email']);
        $topic = (string) $data['topic'];
        $orderRef = strtoupper(trim((string) ($data['order_ref'] ?? '')));
        $body = trim((string) $data['message']);

        Message::query()->create([
            'name' => $name,
            'email' => $email,
            'topic' => $topic,
            'order_ref' => $orderRef,
            'body' => $body,
            'status' => 'open',
        ]);

        $this->webhook->notify('message.created', 'New customer message', [
            'From' => "{$name} ({$email})",
            'Topic' => (string) ($topics[$topic] ?? $topic),
            'Order' => $orderRef !== '' ? $orderRef : 'None',
            'Message' => mb_strimwidth($body, 0, 200, '…'),
        ]);

        session()->put('message_sent', $name);

        return redirect()->to(route('contact.show') . '#write');
    }
}
