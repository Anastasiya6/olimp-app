<?php

namespace App\Http\Controllers;

use App\Models\MaterialIssuance;
use App\Models\MaterialIssuanceItem;
use App\Models\OrderName;
use App\Models\User;
use App\Services\Reports\OrderMaterialIssueService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RecipientMaterialIssuePdfController extends Controller
{
    public function generate(Request $request, OrderMaterialIssueService $service)
    {
        $validated = $request->validate([
            'recipient' => ['required', 'integer', 'min:1'],
            'order_name_id' => [
                'required',
                'integer',
                Rule::exists('order_names', 'id')->where(fn ($query) => $query->where('is_order', 1)),
            ],
            'posted_only' => ['sometimes', 'boolean'],
        ]);

        return $this(
            User::findOrFail($validated['recipient']),
            $service,
            OrderName::findOrFail($validated['order_name_id']),
        );
    }

    public function __invoke(
        User $recipient,
        OrderMaterialIssueService $service,
        ?OrderName $order = null,
    )
    {
        $items = MaterialIssuanceItem::with('importMaterial.unit')
            ->whereIn('material_issuance_id', MaterialIssuance::query()
                ->select('id')
                ->where('received_by_user_id', $recipient->id)
                ->when($order, fn ($query) => $query->where('order_name_id', $order->id))
                ->when(request()->boolean('posted_only'), fn ($query) => $query->where('status', 'posted')))
            ->orderBy('material_issuance_id')
            ->get();

        return Pdf::loadView('pdf.recipient-material-issue', [
            'recipient' => $recipient,
            'order' => $order,
            'rows' => $service->summarize($items, includeDeliveryNotes: true),
            'generatedAt' => now(),
            'postedOnly' => request()->boolean('posted_only'),
        ])->setPaper('a4', 'landscape')->stream(
            'recipient-material-issue-'.$recipient->id.($order ? '-order-'.$order->id : '').'.pdf',
        );
    }
}
