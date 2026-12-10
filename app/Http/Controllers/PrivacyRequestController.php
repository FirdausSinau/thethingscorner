<?php

namespace App\Http\Controllers;

use App\Models\PrivacyRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PrivacyRequestController extends Controller
{
    public function create(): View
    {
        return view('storefront.legal.privacy-request', [
            'types' => [
                PrivacyRequest::TYPE_ACCESS => 'Akses data',
                PrivacyRequest::TYPE_CORRECTION => 'Koreksi data',
                PrivacyRequest::TYPE_DELETION => 'Penghapusan data',
                PrivacyRequest::TYPE_PORTABILITY => 'Portabilitas data',
                PrivacyRequest::TYPE_OBJECTION => 'Keberatan pemrosesan',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'type' => ['required', Rule::in([
                PrivacyRequest::TYPE_ACCESS,
                PrivacyRequest::TYPE_CORRECTION,
                PrivacyRequest::TYPE_DELETION,
                PrivacyRequest::TYPE_PORTABILITY,
                PrivacyRequest::TYPE_OBJECTION,
            ])],
            'details' => ['required', 'string', 'max:3000'],
            'accepted' => ['accepted'],
        ]);

        PrivacyRequest::create([
            'user_id' => $request->user()?->id,
            'email' => $data['email'],
            'type' => $data['type'],
            'details' => $data['details'],
            'status' => PrivacyRequest::STATUS_REQUESTED,
        ]);

        return back()->with('status', 'Permintaan data diterima. Tim privasi akan menghubungi email tersebut.');
    }
}
