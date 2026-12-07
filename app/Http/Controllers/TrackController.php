<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class TrackController extends Controller
{
    public function show(Request $request): View
    {
        $prefillOrder = trim((string) $request->query('order', ''));
        $prefillEmail = trim((string) $request->query('email', ''));
        $order = null;
        $notFound = false;

        if ($prefillOrder !== '' && $prefillEmail !== '') {
            $order = Order::findByReferenceAndEmail($prefillOrder, $prefillEmail);
            $notFound = $order === null;
        }

        return view('track', [
            'title' => 'Track order | Blush and Bloom',
            'order' => $order,
            'notFound' => $notFound,
            'prefillOrder' => $prefillOrder,
            'prefillEmail' => $prefillEmail,
            'formErrors' => [],
            'storeNotice' => Setting::getValue('store_notice'),
        ]);
    }

    public function lookup(Request $request): View
    {
        $orderRef = trim((string) $request->input('order_ref', ''));
        $email = trim((string) $request->input('email', ''));

        $validator = Validator::make($request->all(), [
            'order_ref' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:120'],
        ], [
            'order_ref.required' => 'Order number is required.',
            'email.required' => 'Email must be a valid address, like name@gmail.com.',
            'email.email' => 'Email must be a valid address, like name@gmail.com.',
        ]);

        if ($validator->fails()) {
            return view('track', [
                'title' => 'Track order | Blush and Bloom',
                'order' => null,
                'notFound' => false,
                'prefillOrder' => $orderRef,
                'prefillEmail' => $email,
                'formErrors' => [
                    'order_ref' => $validator->errors()->first('order_ref') ?: null,
                    'email' => $validator->errors()->first('email') ?: null,
                ],
                'storeNotice' => Setting::getValue('store_notice'),
            ]);
        }

        $order = Order::findByReferenceAndEmail($orderRef, $email);

        return view('track', [
            'title' => 'Track order | Blush and Bloom',
            'order' => $order,
            'notFound' => $order === null,
            'prefillOrder' => $orderRef,
            'prefillEmail' => $email,
            'formErrors' => [],
            'storeNotice' => Setting::getValue('store_notice'),
        ]);
    }
}
