<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\CurrencyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CurrencyController extends Controller
{
    public function __construct(private CurrencyService $currency)
    {
    }

    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $code = (string) $request->input('currency', '');
        if ($code !== '') {
            $this->currency->set($code);
        } elseif ($request->filled('country')) {
            $this->currency->setForCountry(
                (string) $request->input('country'),
                (string) $request->input('country_name', ''),
            );
        }

        if ($request->expectsJson()) {
            return response()->json(['currency' => $this->currency->current()]);
        }

        return redirect()->back(fallback: route('shop.index'));
    }
}
