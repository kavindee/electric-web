<?php

namespace App\Livewire\Inventory;

use App\Models\CompanySettings;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Unit;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;
use App\Exceptions\InsufficientStockException;
use App\Services\StockMovementService;
use Livewire\Attributes\Url;
use App\Services\ActivityLogService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use Livewire\WithFileUploads;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ItemsList extends Component
{
    use WithPagination, WithFileUploads;

    #[Url]
    public string $search = '';
    #[Url]
    public bool $showInactive = false;

    #[Url]
    public int $perPage = 50;
    #[Url]
    public string $sortBy = 'name';

    #[Url]
    public string $sortDirection = 'asc';

    #[Url]
    public string $categoryFilter = '';

    #[Url]
    public string $unitFilter = '';
    public $importFile;
    public array $importResults = [];

    public function mount(): void
    {
        $this->authorize('view items');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, [15, 30, 50, 100], true)) {
            $this->perPage = 50;
        }
        $this->resetPage();
    }

    public function updatingShowInactive(): void
    {
        $this->resetPage();
    }

    public function applySort(string $column): void
    {
        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingUnitFilter(): void
    {
        $this->resetPage();
    }

    /**
     * Shared query builder — used by both the on-screen table and Excel
     * export, so export always reflects exactly what's currently visible.
     */
    private function baseQuery()
    {
        $sortableColumns = ['name', 'cost_price', 'selling_price', 'current_stock'];
        $sortColumn = in_array($this->sortBy, $sortableColumns, true) ? $this->sortBy : 'name';

        return Item::query()
            ->with(['category', 'unit'])
            ->when(! $this->showInactive, fn ($q) => $q->where('is_active', true))
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('barcode', 'like', "%{$this->search}%");
            }))
            ->when($this->categoryFilter, fn ($q) => $q->where('item_category_id', $this->categoryFilter))
            ->when($this->unitFilter, fn ($q) => $q->where('unit_id', $this->unitFilter))
            ->orderBy($sortColumn, $this->sortDirection);
    }

    public function save(array $data, ?int $editingId = null): void
    {
        $this->authorize($editingId ? 'edit items' : 'create items');

        $barcodes = CompanySettings::barcodesEnabled();

        // An empty box means the item has no discount price.
        if (($data['discount_price'] ?? '') === '') {
            $data['discount_price'] = null;
        }

        $rules = [
            'name' => 'required|string|max:255',
            'item_category_id' => 'required|exists:item_categories,id',
            'unit_id' => 'required|exists:units,id',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'discount_price' => 'nullable|numeric|min:0.01|lt:selling_price',
            'reorder_level' => 'required|integer|min:0',
        ];

        // With barcodes off the field is not validated or saved, so an existing barcode is kept.
        if ($barcodes) {
            $rules['barcode'] = [
                'required', 'string', 'max:255',
                Rule::unique('items', 'barcode')
                    ->whereNull('deleted_at')
                    ->ignore($editingId),
            ];
        }

        $validated = Validator::make($data, $rules, [
            'barcode.unique' => "The barcode '" . ($data['barcode'] ?? '') . "' is already assigned to another item.",
            'discount_price.lt' => 'The discount price must be lower than the selling price.',
        ])->validate();

        if ($editingId) {
            $item = Item::findOrFail($editingId);
            $before = $item->only(['name', 'barcode', 'cost_price', 'selling_price', 'discount_price', 'reorder_level']);
            $item->update($validated);

            app(ActivityLogService::class)->log(
                action: 'updated',
                description: "Updated item '{$item->name}'",
                subject: $item,
                changes: ['before' => $before, 'after' => $validated],
            );

            $message = 'Item updated.';
        } else {
            $validated['is_active'] = true;
            $validated['created_by'] = auth()->id();
            $item = Item::create($validated);

            app(ActivityLogService::class)->log(
                action: 'created',
                description: "Created item '{$item->name}'",
                subject: $item,
            );

            $message = 'Item added.';
        }

        $this->dispatch('item-saved');
        $this->dispatch('toast', message: $message);
    }

    /** Name of the item that already has this barcode, or null if it is free. */
    public function barcodeOwner(string $barcode, ?int $editingId = null): ?string
    {
        $this->authorize('view items');

        return Item::where('barcode', trim($barcode))
            ->when($editingId, fn ($q) => $q->whereKeyNot($editingId))
            ->value('name');
    }

    /** Add a category from inside the item form. Returns it so the form can select it. */
    public function quickAddCategory(string $name): array
    {
        $this->authorize('manage categories');

        $name = trim($name);
        $validated = Validator::make(
            ['newCategoryName' => $name],
            ['newCategoryName' => 'required|string|max:255|unique:item_categories,name'],
            ['newCategoryName.unique' => "A category named '{$name}' already exists."],
            ['newCategoryName' => 'category name'],
        )->validate();

        $category = ItemCategory::create(['name' => $validated['newCategoryName'], 'is_active' => true]);

        app(ActivityLogService::class)->log(
            action: 'created',
            description: "Created category '{$category->name}'",
            subject: $category,
        );
        $this->resetErrorBag('newCategoryName');
        $this->dispatch('toast', message: 'Category added.');

        return ['id' => $category->id, 'name' => $category->name];
    }

    /** Add a unit from inside the item form. Returns it so the form can select it. */
    public function quickAddUnit(string $name, string $shortCode): array
    {
        $this->authorize('manage units');

        $name = trim($name);
        $shortCode = trim($shortCode);
        $validated = Validator::make(
            ['newUnitName' => $name, 'newUnitCode' => $shortCode],
            [
                'newUnitName' => 'required|string|max:255|unique:units,name',
                'newUnitCode' => 'required|string|max:20|unique:units,short_code',
            ],
            [
                'newUnitName.unique' => "A unit named '{$name}' already exists.",
                'newUnitCode.unique' => "The short code '{$shortCode}' is already in use.",
            ],
            ['newUnitName' => 'unit name', 'newUnitCode' => 'short code'],
        )->validate();

        $unit = Unit::create(['name' => $validated['newUnitName'], 'short_code' => $validated['newUnitCode']]);

        app(ActivityLogService::class)->log(
            action: 'created',
            description: "Created unit '{$unit->name}'",
            subject: $unit,
        );
        $this->resetErrorBag(['newUnitName', 'newUnitCode']);
        $this->dispatch('toast', message: 'Unit added.');

        return ['id' => $unit->id, 'name' => $unit->name, 'short_code' => $unit->short_code];
    }

    public function toggleActive(int $itemId): void
    {
        $this->authorize('edit items');

        $item = Item::findOrFail($itemId);
        $item->update(['is_active' => ! $item->is_active]);

        $this->dispatch('toast', message: $item->is_active
            ? "'{$item->name}' is now active."
            : "'{$item->name}' is now inactive.");
    }

        /**
     * Shared check used by both the pre-confirmation step and the real save,
     * so the two can never disagree. Adds errors to the error bag and
     * returns false instead of throwing.
     */
    private function adjustmentPasses(Item $item, string $direction, ?int $quantity, string $reason): bool
    {
        $this->resetErrorBag();

        $validator = Validator::make(
            ['quantity' => $quantity, 'reason' => $reason],
            [
                'quantity' => 'required|integer|min:1',
                'reason' => 'required|string|max:1000',
            ],
            [
                'quantity.required' => 'Enter a quantity.',
                'quantity.min' => 'Quantity must be at least 1.',
                'reason.required' => 'A reason is required for every stock adjustment.',
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->messages() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
            return false;
        }

        if ($direction === 'remove' && $quantity > $item->current_stock) {
            $this->addError('quantity', "Cannot remove {$quantity}. Only {$item->current_stock} in stock.");
            return false;
        }

        return true;
    }

    /**
     * Called before the "Confirm Remove" screen is shown.
     * Returns true only if the adjustment would be accepted.
     */
    public function validateAdjustment(int $itemId, string $direction, ?int $quantity, string $reason): bool
    {
        $this->authorize('adjust stock');

        $item = Item::findOrFail($itemId);

        return $this->adjustmentPasses($item, $direction, $quantity, $reason);
    }

    public function adjustStock(int $itemId, string $direction, ?int $quantity, string $reason): bool
    {
        $this->authorize('adjust stock');

        $item = Item::findOrFail($itemId);

        if (! $this->adjustmentPasses($item, $direction, $quantity, $reason)) {
            return false;
        }

        $signedQuantity = $direction === 'add' ? $quantity : -$quantity;

        try {
            app(StockMovementService::class)->record(
                item: $item,
                type: 'stock_adjustment',
                quantityChange: $signedQuantity,
                sourceable: null,
                note: $reason,
                createdBy: auth()->id(),
            );
        } catch (InsufficientStockException $e) {
            $this->addError('quantity', $e->getMessage());
            return false;
        }

        $item->refresh();
        $this->dispatch('adjustment-saved');
        $this->dispatch('toast', message: "Stock updated. '{$item->name}' is now at {$item->current_stock}.");

        return true;
    }

    public function delete(int $itemId): void
    {
        $this->authorize('delete items');

        $item = Item::findOrFail($itemId);

        if ($item->current_stock > 0) {
            $this->dispatch('toast', message: "Can't delete '{$item->name}' — it still has {$item->current_stock} in stock. Adjust stock to 0 first, or deactivate instead.");
            return;
        }

        $name = $item->name;
        $originalBarcode = $item->barcode;

        $item->update([
            'barcode' => $originalBarcode ? "deleted-{$item->id}-{$originalBarcode}" : null,
        ]);

        $item->delete();

        app(ActivityLogService::class)->log(
            action: 'deleted',
            description: "Deleted item '{$name}'" . ($originalBarcode ? " (barcode {$originalBarcode})" : ''),
            subject: $item,
        );

        $this->dispatch('toast', message: "'{$name}' deleted.");
    }

    public function clearErrors(): void
    {
        $this->resetErrorBag();
    }

    public function exportExcel()
    {
        $this->authorize('view items');

        $items = $this->baseQuery()->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Items');

        $headers = ['Barcode', 'Name', 'Category', 'Unit', 'Cost Price', 'Selling Price', 'Reorder Level', 'Discount Price', 'Current Stock', 'Status'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:J1')->getFont()->setBold(true);

        $row = 2;
        foreach ($items as $item) {
            $sheet->setCellValueExplicit("A{$row}", $item->barcode, DataType::TYPE_STRING);
            $sheet->setCellValue("B{$row}", $item->name);
            $sheet->setCellValue("C{$row}", $item->category->name ?? '');
            $sheet->setCellValue("D{$row}", $item->unit->name ?? '');
            $sheet->setCellValue("E{$row}", (float) $item->cost_price);
            $sheet->setCellValue("F{$row}", (float) $item->selling_price);
            $sheet->setCellValue("G{$row}", $item->reorder_level);
            $sheet->setCellValue("H{$row}", $item->discount_price === null ? '' : (float) $item->discount_price);
            $sheet->setCellValue("I{$row}", $item->current_stock);
            $sheet->setCellValue("J{$row}", $item->is_active ? 'Active' : 'Inactive');
            $row++;
        }

        // Lock the barcode column's number format to text, so Excel never
        // reformats it as scientific notation even on future opens/edits.
        $sheet->getStyle('A2:A' . ($row - 1))->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT);


        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'items-export-' . now()->format('Y-m-d-His') . '.xlsx';

        if (! CompanySettings::barcodesEnabled()) {
            $sheet->removeColumn('A');
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function downloadTemplate()
    {
        $this->authorize('import items');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Items Template');

        $headers = ['Barcode', 'Name', 'Category', 'Unit', 'Cost Price', 'Selling Price', 'Reorder Level', 'Discount Price'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:H1')->getFont()->setBold(true);

        // One example row so the expected format is obvious
        $sheet->setCellValueExplicit('A2', '8901234500999', DataType::TYPE_STRING);
        $sheet->setCellValue('B2', 'Example Item Name');
        $sheet->setCellValue('C2', 'Engine Oil & Lubricants');
        $sheet->setCellValue('D2', 'Piece');
        $sheet->setCellValue('E2', 500);
        $sheet->setCellValue('F2', 750);
        $sheet->setCellValue('G2', 10);
        $sheet->setCellValue('H2', 650);

        $sheet->getStyle('A2')->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT);

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        if (! CompanySettings::barcodesEnabled()) {
            $sheet->removeColumn('A');
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'items-import-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importExcel(): void
    {
        $this->authorize('import items');

        $this->validate([
            'importFile' => 'required|file|mimes:xlsx,xls|max:5120',
        ]);

        $spreadsheet = IOFactory::load($this->importFile->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);

        // Row 0 is the header — start from row 1. Files made while barcodes are off
        // have no Barcode column, so the header decides the layout.
        $header = array_shift($rows);
        $hasBarcodeColumn = strtolower(trim((string) ($header[0] ?? ''))) === 'barcode';
        $barcodes = CompanySettings::barcodesEnabled();

        // Older files have no Discount Price column (or Current Stock in that place).
        $discountHeader = strtolower(trim((string) ($header[$hasBarcodeColumn ? 7 : 6] ?? '')));
        $hasDiscountColumn = $discountHeader === 'discount price';

        $categories = ItemCategory::pluck('id', 'name')
            ->mapWithKeys(fn ($id, $name) => [strtolower(trim($name)) => $id]);
        $units = Unit::pluck('id', 'name')
            ->mapWithKeys(fn ($id, $name) => [strtolower(trim($name)) => $id]);

        $imported = 0;
        $skipped = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // +2 because header is row 1, and $index is 0-based after shift

            if (! $hasBarcodeColumn) {
                array_unshift($row, null);
            }

            [$barcode, $name, $categoryName, $unitName, $costPrice, $sellingPrice, $reorderLevel, $discountPrice] = array_pad($row, 8, null);
            $discountPrice = $hasDiscountColumn ? trim((string) $discountPrice) : '';

            $barcode = trim((string) $barcode);
            $name = trim((string) $name);
            $categoryName = trim((string) $categoryName);
            $unitName = trim((string) $unitName);

            // Skip fully blank rows silently (trailing empty rows in the sheet)
            if ($barcode === '' && $name === '') {
                continue;
            }

            if (($barcodes && $barcode === '') || $name === '' || $costPrice === null || $sellingPrice === null) {
                $required = $barcodes ? 'barcode, name' : 'name';
                $skipped[] = ['row' => $rowNumber, 'reason' => "Missing required field ({$required}, cost price, or selling price)."];
                continue;
            }

            $categoryId = $categories[strtolower($categoryName)] ?? null;
            if (! $categoryId) {
                $skipped[] = ['row' => $rowNumber, 'reason' => "Category '{$categoryName}' not found."];
                continue;
            }

            $unitId = $units[strtolower($unitName)] ?? null;
            if (! $unitId) {
                $skipped[] = ['row' => $rowNumber, 'reason' => "Unit '{$unitName}' not found."];
                continue;
            }

            // Without barcodes, the name is what tells items apart.
            if ($barcode === '' && Item::whereRaw('LOWER(name) = ?', [strtolower($name)])->exists()) {
                $skipped[] = ['row' => $rowNumber, 'reason' => "Item '{$name}' already exists."];
                continue;
            }

            $barcodeExists = $barcode !== '' && Item::where('barcode', $barcode)->whereNull('deleted_at')->exists();
            if ($barcodeExists) {
                $skipped[] = ['row' => $rowNumber, 'reason' => "Barcode '{$barcode}' already exists."];
                continue;
            }

            if (! is_numeric($costPrice) || $costPrice < 0 || ! is_numeric($sellingPrice) || $sellingPrice < 0) {
                $skipped[] = ['row' => $rowNumber, 'reason' => 'Cost price and selling price must be valid non-negative numbers.'];
                continue;
            }

            if ($discountPrice !== '' && (! is_numeric($discountPrice) || $discountPrice <= 0 || $discountPrice >= $sellingPrice)) {
                $skipped[] = ['row' => $rowNumber, 'reason' => 'Discount price must be a number below the selling price.'];
                continue;
            }

            $item = Item::create([
                'barcode' => $barcode !== '' ? $barcode : null,
                'name' => $name,
                'item_category_id' => $categoryId,
                'unit_id' => $unitId,
                'cost_price' => (float) $costPrice,
                'selling_price' => (float) $sellingPrice,
                'discount_price' => $discountPrice === '' ? null : (float) $discountPrice,
                'reorder_level' => is_numeric($reorderLevel) ? (int) $reorderLevel : 0,
                'is_active' => true,
                'created_by' => auth()->id(),
            ]);

            app(ActivityLogService::class)->log(
                action: 'created',
                description: "Imported item '{$item->name}' via Excel import",
                subject: $item,
            );

            $imported++;
        }

        $this->importResults = [
            'imported' => $imported,
            'skipped' => $skipped,
        ];

        $this->reset('importFile');
        $this->dispatch('import-finished');

        if ($imported > 0) {
            $this->dispatch('item-saved');
        }
    }

    public function render()
    {
        $items = $this->baseQuery()->paginate(in_array($this->perPage, [15, 30, 50, 100], true) ? $this->perPage : 50);

        return view('livewire.inventory.items-list', [
            'items' => $items,
            'categories' => ItemCategory::where('is_active', true)->orderBy('name')->get(),
            'units' => Unit::orderBy('name')->get(),
        ]);
    }
}