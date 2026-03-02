<?php

namespace Modules\Inventory\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Inventory\App\Models\InventoryMovement;
use Modules\Inventory\App\Models\Warehouse;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MovementController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', \Modules\Inventory\App\Models\InventoryStock::class);

        $query = InventoryMovement::query()
            ->with(['warehouse.store', 'product', 'productVariant']);

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }
        if ($request->filled('product_name')) {
            $term = '%' . $request->product_name . '%';
            $query->whereHas('product', function ($q) use ($term) {
                $q->whereRaw('(name LIKE ? OR JSON_UNQUOTE(JSON_EXTRACT(name, "$.en")) LIKE ? OR JSON_UNQUOTE(JSON_EXTRACT(name, "$.sr")) LIKE ?)', [$term, $term, $term]);
            });
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $movements = $query->orderByDesc('created_at')->paginate(30)->withQueryString();
        $warehouses = Warehouse::query()->with('store')->orderBy('name')->get();

        return view('inventory::admin.movements.index', [
            'movements' => $movements,
            'warehouses' => $warehouses,
            'filters' => $request->only(['warehouse_id', 'type', 'product_id', 'product_name', 'date_from', 'date_to']),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $this->authorize('viewAny', \Modules\Inventory\App\Models\InventoryStock::class);

        $query = InventoryMovement::query()
            ->with(['warehouse.store', 'product', 'productVariant'])
            ->orderByDesc('created_at');

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }
        if ($request->filled('product_name')) {
            $term = '%' . $request->product_name . '%';
            $query->whereHas('product', function ($q) use ($term) {
                $q->whereRaw('(name LIKE ? OR JSON_UNQUOTE(JSON_EXTRACT(name, "$.en")) LIKE ? OR JSON_UNQUOTE(JSON_EXTRACT(name, "$.sr")) LIKE ?)', [$term, $term, $term]);
            });
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $movements = $query->get();
        $filename = 'inventory-movements-' . now()->format('Y-m-d_His');

        return $this->exportExcel($movements, $filename);
    }

    protected function exportExcel($movements, string $filename): BinaryFileResponse
    {
        $typeLabels = [
            'receipt' => 'Receipt',
            'sale' => 'Sale',
            'transfer_in' => 'Transfer In',
            'transfer_out' => 'Transfer Out',
            'adjustment' => 'Adjustment',
            'return' => 'Return',
        ];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(__('inventory::inventory.movements'));

        $headers = [
            __('inventory::inventory.sku'),
            __('inventory::inventory.product'),
            __('inventory::inventory.warehouse'),
            __('inventory::inventory.type'),
            __('inventory::inventory.qty'),
            __('inventory::inventory.date'),
            __('inventory::inventory.actions'),
        ];
        $sheet->fromArray($headers, null, 'A1');

        $row = 2;
        foreach ($movements as $m) {
            $productName = $m->product?->name ?? $m->product?->getName() ?? '';
            $productName = is_array($productName) ? ($productName['en'] ?? reset($productName) ?? '') : $productName;
            $typeLabel = $typeLabels[$m->type] ?? ucfirst(str_replace('_', ' ', $m->type));
            $qty = $m->qty > 0 ? '+' . $m->qty : (string) $m->qty;
            $dateFormatted = $m->created_at ? $m->created_at->format('d.m.Y H:i') : '';
            $document = $m->getReferenceLabel();

            $sheet->setCellValueExplicit('A' . $row, $m->sku ?? '', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('B' . $row, $productName, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('C' . $row, $m->warehouse?->name ?? '', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('D' . $row, $typeLabel, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('E' . $row, $m->qty);
            $sheet->setCellValueExplicit('F' . $row, $dateFormatted, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('G' . $row, $document, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $row++;
        }

        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'movements_export_');
        $writer->save($tempFile);

        return response()->download($tempFile, $filename . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
