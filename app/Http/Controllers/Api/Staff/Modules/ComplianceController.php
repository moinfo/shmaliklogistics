<?php

namespace App\Http\Controllers\Api\Staff\Modules;

use App\Http\Controllers\Concerns\ManagesCompliance;
use App\Http\Controllers\Controller;
use App\Models\ComplianceItem;
use App\Models\ComplianceRenewal;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * Staff mobile · Certificates & Renewals module.
 *
 * Scope/auth is enforced by the route `permission:` middleware. Files are served
 * through short-lived signed links, so the phone can open them in its own viewer
 * without exposing the login token.
 */
class ComplianceController extends Controller
{
    use ManagesCompliance;

    private const LINK_MINUTES = 10;

    // GET /api/staff/modules/compliance — most urgent first.
    public function index(): JsonResponse
    {
        $items = ComplianceItem::with('vehicle')->get()
            ->map(fn (ComplianceItem $item) => $item->summary())
            ->sortBy(fn (array $item) => $item['days'] ?? PHP_INT_MAX)
            ->values();

        return response()->json(['items' => $items]);
    }

    // GET /api/staff/modules/compliance/{id} — one item with its payment history.
    public function show($id): JsonResponse
    {
        $item = ComplianceItem::with('vehicle', 'renewals')->findOrFail($id);

        return response()->json([
            'item' => $item->summary() + [
                'vehicle_id'       => $item->vehicle_id,
                'vehicle_document' => $item->vehicle_document,
                'notes'            => $item->notes,
                'amount_due'      => $item->amount_due !== null ? (float) $item->amount_due : null,
                'amount_currency' => $item->amount_currency ?? 'TZS',
                'renewals'        => $item->renewals->map(fn (ComplianceRenewal $r) => [
                    'id'              => $r->id,
                    'amount'          => $r->amount !== null ? (float) $r->amount : null,
                    'currency'        => $r->currency,
                    'paid_date'       => $r->paid_date?->toDateString(),
                    'issue_date'      => $r->issue_date?->toDateString(),
                    'expiry_date'     => $r->expiry_date->toDateString(),
                    'notes'           => $r->notes,
                    'receipt_url'     => $this->fileLink($r, 'receipt'),
                    'certificate_url' => $this->fileLink($r, 'certificate'),
                ])->values(),
            ],
        ]);
    }

    // GET /api/staff/modules/compliance/options — the choices on the form.
    public function options(): JsonResponse
    {
        $list = fn (array $map) => collect($map)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values();

        return response()->json([
            'categories'        => $list(ComplianceItem::$categories),
            'vehicles'          => Vehicle::where('status', '!=', 'retired')->orderBy('plate')->get(['id', 'plate']),
            'vehicle_documents' => $list(Vehicle::documentLabels()),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $item = $this->createItem($request);

        return response()->json(['id' => $item->id, 'message' => "{$item->name} saved."], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $this->updateItem($request, ComplianceItem::findOrFail($id));

        return response()->json(['id' => (int) $id, 'message' => 'Changes saved.']);
    }

    public function storeRenewal(Request $request, $id): JsonResponse
    {
        $this->renewItem($request, ComplianceItem::findOrFail($id));

        return response()->json(['message' => 'Payment recorded.'], 201);
    }

    public function destroy($id): JsonResponse
    {
        // Soft delete: payment records and their files are kept.
        ComplianceItem::findOrFail($id)->delete();

        return response()->json(['message' => 'Item deleted.']);
    }

    public function destroyRenewal(ComplianceRenewal $renewal): JsonResponse
    {
        $this->removeRenewal($renewal);

        return response()->json(['message' => 'Payment record deleted. Check the expiry date is still right.']);
    }

    // POST /api/staff/modules/compliance/invoice — checks the form and returns a
    // short-lived link to the PDF. Nothing is saved.
    public function invoiceLink(Request $request): JsonResponse
    {
        $data = array_filter($this->validateInvoice($request), fn ($value) => $value !== null);

        return response()->json([
            'url' => URL::temporarySignedRoute('api.compliance.invoice', now()->addMinutes(self::LINK_MINUTES), [
                'data' => $data,
                'by'   => $request->user()->name,
            ]),
        ]);
    }

    // GET /api/compliance-invoice — reached only through a signed link.
    public function invoiceFile(Request $request)
    {
        return $this->draftPaymentRequest((array) $request->query('data'), (string) $request->query('by'));
    }

    // GET /api/compliance-files/{renewal}/{kind} — reached only through a signed link.
    public function file(ComplianceRenewal $renewal, string $kind)
    {
        $path = $renewal->{"{$kind}_path"};
        // A deleted item (soft delete) must stop serving its files.
        abort_unless($renewal->item && $path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, $renewal->{"{$kind}_name"});
    }

    private function fileLink(ComplianceRenewal $renewal, string $kind): ?string
    {
        if (! $renewal->{"{$kind}_path"}) {
            return null;
        }

        return URL::temporarySignedRoute('api.compliance.file', now()->addMinutes(self::LINK_MINUTES), [
            'renewal' => $renewal->id,
            'kind'    => $kind,
        ]);
    }
}
