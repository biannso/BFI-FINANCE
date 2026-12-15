<?php

namespace App\Http\Controllers;

use App\Models\NeedRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NeedRequestController extends Controller
{
    public function index(): View
    {
        $this->authorizeNeedCreator();

        return view('needs.index', [
            'requests' => NeedRequest::with('items')->where('user_id', auth()->id())->latest()->paginate(10),
        ]);
    }

    public function show(NeedRequest $needRequest): View
    {
        $this->authorizeNeedCreator();
        abort_unless($needRequest->user_id === auth()->id(), 404);
        $needRequest->load('items');

        return view('needs.show', compact('needRequest'));
    }

    public function store(Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeNeedCreator();

        $data = $request->validate([
            'department' => ['required', 'string', 'max:120'],
            'required_on' => ['required', 'date', 'after_or_equal:today'],
            'reason' => ['required', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.unit' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ], [
            'required_on.after_or_equal' => 'Tanggal kebutuhan harus hari ini atau setelahnya.',
        ]);

        $needRequest = DB::transaction(function () use ($data, $activityLogger): NeedRequest {
            $needRequest = NeedRequest::create([
                'user_id' => auth()->id(),
                'department' => $data['department'],
                'required_on' => $data['required_on'],
                'reason' => $data['reason'],
                'status' => 'submitted',
                'inspection_status' => 'pending',
            ]);

            foreach ($data['items'] as $item) {
                $needRequest->items()->create([
                    'atk_item_id' => null,
                    'item_name' => $item['item_name'],
                    'unit' => $item['unit'],
                    'quantity' => $item['quantity'],
                    'note' => $item['note'] ?? null,
                ]);
            }

            $activityLogger->record(auth()->user(), 'need_request_submitted', $needRequest);

            return $needRequest;
        });

        return redirect()->route('needs.show', $needRequest)->with('status', 'Kebutuhan ATK berhasil dicatat dan dikirim untuk pemeriksaan.');
    }

    private function authorizeNeedCreator(): void
    {
        abort_unless(auth()->user()?->role === 'support_staff', 403);
    }
}
