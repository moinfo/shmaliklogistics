<?php

namespace App\Http\Controllers\Concerns;

use App\Models\CompanySetting;
use App\Models\ComplianceItem;
use App\Models\ComplianceRenewal;
use App\Models\Vehicle;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The rules for saving certificates, shared by the web pages and the mobile API
 * so that both always behave the same.
 */
trait ManagesCompliance
{
    protected function createItem(Request $request): ComplianceItem
    {
        $data    = $this->validateItem($request);
        $payment = $request->validate($this->paymentRules(required: false));
        $expiry  = $data['expiry_date'] ?? null;
        unset($data['expiry_date']);

        return DB::transaction(function () use ($request, $data, $payment, $expiry) {
            $item = ComplianceItem::create($data + ['created_by' => $request->user()->id]);

            // A linked vehicle may already carry the date.
            $expiry = $expiry ? Carbon::parse($expiry) : $item->currentExpiry();
            if (! $expiry) {
                throw ValidationException::withMessages(['expiry_date' => 'Enter the expiry date.']);
            }
            $item->applyExpiry($expiry);
            $this->saveRenewal($request, $item, $payment, $expiry);

            return $item;
        });
    }

    protected function updateItem(Request $request, ComplianceItem $item): void
    {
        $data   = $this->validateItem($request, $item);
        $expiry = $data['expiry_date'] ?? null;
        unset($data['expiry_date']);

        DB::transaction(function () use ($item, $data, $expiry) {
            $item->update($data);
            $item->unsetRelation('vehicle');

            $expiry = $expiry ? Carbon::parse($expiry) : $item->currentExpiry();
            if (! $expiry) {
                throw ValidationException::withMessages(['expiry_date' => 'Enter the expiry date.']);
            }
            $item->applyExpiry($expiry);
        });
    }

    protected function renewItem(Request $request, ComplianceItem $item): void
    {
        $payment = $request->validate($this->paymentRules(required: true));

        DB::transaction(function () use ($request, $item, $payment) {
            $expiry  = Carbon::parse($payment['new_expiry_date']);
            $current = $item->currentExpiry();

            $this->saveRenewal($request, $item, $payment, $expiry);

            // Recording an old receipt must not pull the expiry date backwards.
            if (! $current || $expiry->gt($current)) {
                $item->applyExpiry($expiry);
            }
        });
    }

    protected function removeRenewal(ComplianceRenewal $renewal): void
    {
        Storage::disk('local')->delete(array_values(array_filter([$renewal->receipt_path, $renewal->certificate_path])));
        $renewal->delete();
    }

    /** What a payment request needs. Used to check the form before making the PDF. */
    protected function validateInvoice(Request $request): array
    {
        return $request->validate([
            'item_id'          => 'nullable|exists:compliance_items,id',
            'name'             => 'required|string|max:150',
            'category'         => ['required', Rule::in(array_keys(ComplianceItem::$categories))],
            'authority'        => 'nullable|string|max:100',
            'reference_number' => 'nullable|string|max:100',
            'vehicle_id'       => 'nullable|exists:vehicles,id',
            'vehicle_document' => ['nullable', Rule::in(array_keys(Vehicle::documentLabels()))],
            'expiry_date'      => 'nullable|date',
            'amount_due'       => 'required|numeric|gt:0',
            'amount_currency'  => 'nullable|string|max:10',
        ], [
            'amount_due.required' => 'Enter the amount to be paid before generating an invoice.',
            'amount_due.gt'       => 'The amount to be paid must be more than zero.',
        ]);
    }

    /** PDF from checked form values. Nothing is saved. */
    protected function draftPaymentRequest(array $data, string $requestedBy)
    {
        $item     = new ComplianceItem($data);
        $item->id = $data['item_id'] ?? null;
        $expiry   = isset($data['expiry_date']) ? Carbon::parse($data['expiry_date']) : $item->currentExpiry();

        return $this->paymentRequest($item, $expiry, $requestedBy);
    }

    protected function paymentRequest(ComplianceItem $item, ?Carbon $expiry, string $requestedBy)
    {
        // An item that is not saved yet has no id, so it is numbered by date and time.
        $number = $item->id
            ? sprintf('CR-%04d-%s', $item->id, $expiry?->format('Y') ?? now()->year)
            : 'CR-' . now('Africa/Dar_es_Salaam')->format('Ymd-His');

        return Pdf::loadView('pdf.payment-request', [
            'item'        => $item,
            'expiry'      => $expiry,
            'number'      => $number,
            'company'     => CompanySetting::get(),
            'requestedBy' => $requestedBy,
        ])->setPaper('a4', 'portrait')->download("{$number}.pdf");
    }

    private function validateItem(Request $request, ?ComplianceItem $item = null): array
    {
        $data = $request->validate([
            'name'             => 'required|string|max:150',
            'category'         => ['required', Rule::in(array_keys(ComplianceItem::$categories))],
            'authority'        => 'nullable|string|max:100',
            'reference_number' => 'nullable|string|max:100',
            'vehicle_id'       => 'nullable|required_with:vehicle_document|exists:vehicles,id',
            'vehicle_document' => ['nullable', Rule::in(array_keys(Vehicle::documentLabels()))],
            'asset_name'       => 'nullable|string|max:150',
            'expiry_date'      => 'nullable|date',
            'amount_due'       => 'nullable|numeric|min:0',
            'amount_currency'  => 'nullable|string|max:10',
            'notes'            => 'nullable|string',
        ]);

        if (! empty($data['vehicle_document'])) {
            $duplicate = ComplianceItem::where('vehicle_id', $data['vehicle_id'])
                ->where('vehicle_document', $data['vehicle_document'])
                ->when($item, fn ($q) => $q->whereKeyNot($item->id))
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'vehicle_document' => 'This vehicle document already has a record. Open it and add the payment there.',
                ]);
            }
        }

        return $data;
    }

    private function paymentRules(bool $required): array
    {
        $file = 'file|max:10240|mimes:pdf,jpg,jpeg,png';

        return [
            'amount'          => 'nullable|numeric|min:0',
            'currency'        => 'nullable|string|max:10',
            'paid_date'       => ($required ? 'required' : 'nullable') . '|date',
            'issue_date'      => 'nullable|date',
            'new_expiry_date' => $required ? 'required|date' : 'nullable|date',
            'receipt'         => "nullable|{$file}",
            'certificate'     => "required|{$file}",
            'payment_notes'   => 'nullable|string',
        ];
    }

    private function saveRenewal(Request $request, ComplianceItem $item, array $payment, Carbon $expiry): void
    {
        $data = [
            'amount'      => $payment['amount'] ?? null,
            'currency'    => $payment['currency'] ?? 'TZS',
            'paid_date'   => $payment['paid_date'] ?? null,
            'issue_date'  => $payment['issue_date'] ?? null,
            'expiry_date' => $expiry,
            'notes'       => $payment['payment_notes'] ?? null,
            'created_by'  => $request->user()->id,
        ];

        foreach (['receipt', 'certificate'] as $kind) {
            if ($file = $request->file($kind)) {
                // Private disk: only reachable through the permission-checked download routes.
                $data["{$kind}_path"] = $file->store("compliance/{$item->id}", 'local');
                $data["{$kind}_name"] = $file->getClientOriginalName();
            }
        }

        $item->renewals()->create($data);
    }
}
