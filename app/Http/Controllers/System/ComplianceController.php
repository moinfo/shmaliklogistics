<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Concerns\ManagesCompliance;
use App\Http\Controllers\Controller;
use App\Models\ComplianceItem;
use App\Models\ComplianceRenewal;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class ComplianceController extends Controller
{
    use ManagesCompliance;

    public function index(Request $request)
    {
        // A company holds few of these, and the live expiry may come from the
        // vehicle, so filtering and sorting happen in PHP.
        $items = ComplianceItem::with('vehicle')->get()->map(fn (ComplianceItem $i) => $i->summary());

        $stats = [
            'total'   => $items->count(),
            'expired' => $items->where('state', 'expired')->count(),
            'soon'    => $items->where('state', 'soon')->count(),
            'valid'   => $items->where('state', 'valid')->count(),
        ];

        $filters = $request->only(['search', 'category', 'state']);

        $items = $items
            ->when($filters['category'] ?? null, fn ($c, $v) => $c->where('category', $v))
            ->when($filters['state'] ?? null, fn ($c, $v) => $c->where('state', $v))
            ->when($filters['search'] ?? null, fn ($c, $v) => $c->filter(
                fn (array $i) => str_contains(
                    mb_strtolower("{$i['name']} {$i['subject']} {$i['authority']} {$i['reference_number']}"),
                    mb_strtolower($v),
                )
            ))
            ->sortBy(fn (array $i) => $i['days'] ?? PHP_INT_MAX)
            ->values();

        return Inertia::render('system/Compliance/Index', [
            'items'      => $items,
            'stats'      => $stats,
            'filters'    => $filters,
            'categories' => ComplianceItem::$categories,
        ]);
    }

    public function create()
    {
        return Inertia::render('system/Compliance/Create', $this->formOptions());
    }

    public function store(Request $request)
    {
        $item = $this->createItem($request);

        return redirect()->route('system.compliance.show', $item)->with('success', "{$item->name} saved.");
    }

    public function show(ComplianceItem $item)
    {
        $item->load('vehicle', 'renewals.creator:id,name');

        return Inertia::render('system/Compliance/Show', [
            'item'     => $item->summary() + [
                'notes'           => $item->notes,
                'amount_due'      => $item->amount_due,
                'amount_currency' => $item->amount_currency ?? 'TZS',
            ],
            'renewals' => $item->renewals->map(fn (ComplianceRenewal $r) => [
                'id'               => $r->id,
                'amount'           => $r->amount,
                'currency'         => $r->currency,
                'paid_date'        => $r->paid_date?->toDateString(),
                'issue_date'       => $r->issue_date?->toDateString(),
                'expiry_date'      => $r->expiry_date->toDateString(),
                'receipt_name'     => $r->receipt_name,
                'certificate_name' => $r->certificate_name,
                'notes'            => $r->notes,
                'created_by'       => $r->creator?->name,
            ]),
        ]);
    }

    /** Payment request PDF for a saved item. */
    public function invoice(Request $request, ComplianceItem $item)
    {
        if (! ($item->amount_due > 0)) {
            return back()->with('error', 'Enter the amount to be paid before generating an invoice.');
        }

        return $this->paymentRequest($item, $item->currentExpiry(), $request->user()->name);
    }

    /** Payment request PDF from what is typed on the form. Nothing is saved. */
    public function draftInvoice(Request $request)
    {
        return $this->draftPaymentRequest($this->validateInvoice($request), $request->user()->name);
    }

    public function edit(ComplianceItem $item)
    {
        return Inertia::render('system/Compliance/Edit', $this->formOptions() + [
            'item' => [
                ...$item->only([
                    'id', 'name', 'category', 'authority', 'reference_number',
                    'vehicle_id', 'vehicle_document', 'asset_name', 'notes',
                    'amount_due', 'amount_currency',
                ]),
                'expiry_date' => $item->currentExpiry()?->toDateString(),
            ],
        ]);
    }

    public function update(Request $request, ComplianceItem $item)
    {
        $this->updateItem($request, $item);

        return redirect()->route('system.compliance.show', $item)->with('success', 'Changes saved.');
    }

    public function destroy(ComplianceItem $item)
    {
        // Soft delete: payment records and their files are kept.
        $item->delete();

        return redirect()->route('system.compliance.index')->with('success', 'Item deleted.');
    }

    public function storeRenewal(Request $request, ComplianceItem $item)
    {
        $this->renewItem($request, $item);

        return back()->with('success', 'Payment recorded.');
    }

    public function destroyRenewal(ComplianceRenewal $renewal)
    {
        $this->removeRenewal($renewal);

        return back()->with('success', 'Payment record deleted. Check the expiry date is still right.');
    }

    public function file(ComplianceRenewal $renewal, string $kind)
    {
        $path = $renewal->{"{$kind}_path"};
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $renewal->{"{$kind}_name"});
    }

    private function formOptions(): array
    {
        return [
            'categories'       => ComplianceItem::$categories,
            'vehicles'         => Vehicle::where('status', '!=', 'retired')->orderBy('plate')->get(['id', 'plate']),
            'vehicleDocuments' => Vehicle::documentLabels(),
        ];
    }
}
