<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PrivacyRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PrivacyRequestController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'status' => ['nullable', Rule::in([
                PrivacyRequest::STATUS_REQUESTED,
                PrivacyRequest::STATUS_HANDLED,
                PrivacyRequest::STATUS_REJECTED,
            ])],
        ]);

        $requests = PrivacyRequest::query()
            ->with(['user', 'handler'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.privacy.index', [
            'requests' => $requests,
            'statuses' => [
                PrivacyRequest::STATUS_REQUESTED => 'Menunggu',
                PrivacyRequest::STATUS_HANDLED => 'Selesai',
                PrivacyRequest::STATUS_REJECTED => 'Ditolak',
            ],
        ]);
    }

    public function handle(Request $request, PrivacyRequest $privacyRequest): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([
                PrivacyRequest::STATUS_HANDLED,
                PrivacyRequest::STATUS_REJECTED,
            ])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $privacyRequest->update([
            'status' => $data['status'],
            'notes' => $data['notes'] ?? null,
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ]);

        return back()->with('status', 'Permintaan data diperbarui.');
    }
}
