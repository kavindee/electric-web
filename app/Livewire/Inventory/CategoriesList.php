<?php

namespace App\Livewire\Inventory;

use App\Livewire\Concerns\ShowsItemUsage;
use App\Models\ItemCategory;
use App\Models\Item;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Url;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;

class CategoriesList extends Component
{
    use ShowsItemUsage;
    use WithFileUploads;

    #[Url]
    public string $sortBy = 'name';

    #[Url]
    public string $sortDirection = 'asc';

    public $importFile;
    public array $importResults = [];

    public function mount(): void
    {
        $this->authorize('manage categories');
    }

    public function applySort(string $column): void
    {
        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }
    }

    private function baseQuery()
    {
        $sortableColumns = ['name'];
        $sortColumn = in_array($this->sortBy, $sortableColumns, true) ? $this->sortBy : 'name';

        return ItemCategory::query()->orderBy($sortColumn, $this->sortDirection);
    }

    public function save(string $name, string $description, ?int $editingId = null): void
    {
        $this->authorize('manage categories');

        $validated = Validator::make(
            ['name' => $name, 'description' => $description],
            [
                'name' => [
                    'required', 'string', 'max:255',
                    'unique:item_categories,name' . ($editingId ? ",{$editingId}" : ''),
                ],
                'description' => ['nullable', 'string', 'max:1000'],
            ],
            [
                'name.unique' => "A category named '{$name}' already exists.",
            ]
        )->validate();

        if ($editingId) {
            $category = ItemCategory::findOrFail($editingId);
            $before = $category->only(['name', 'description']);
            $category->update($validated);

            app(ActivityLogService::class)->log(
                action: 'updated',
                description: "Updated category '{$category->name}'",
                subject: $category,
                changes: ['before' => $before, 'after' => $validated],
            );

            $message = 'Category updated.';
        } else {
            $validated['is_active'] = true;
            $category = ItemCategory::create($validated);

            app(ActivityLogService::class)->log(
                action: 'created',
                description: "Created category '{$category->name}'",
                subject: $category,
            );

            $message = 'Category added.';
        }

        $this->dispatch('category-saved');
        $this->dispatch('toast', message: $message);
    }

    public function toggleActive(int $categoryId): void
    {
        $this->authorize('manage categories');

        $category = ItemCategory::findOrFail($categoryId);
        $category->update(['is_active' => ! $category->is_active]);

        app(ActivityLogService::class)->log(
            action: 'updated',
            description: $category->is_active
                ? "Activated category '{$category->name}'"
                : "Deactivated category '{$category->name}'",
            subject: $category,
        );

        $this->dispatch('toast', message: $category->is_active
            ? "'{$category->name}' is now active."
            : "'{$category->name}' is now inactive.");
    }

    public function itemUsage(int $id): array
    {
        $this->authorize('delete categories');

        return $this->usageOf('item_category_id', $id);
    }

    public function delete(int $id): void
    {
        $this->authorize('delete categories');

        $category = ItemCategory::findOrFail($id);

        $inUseCount = Item::withTrashed()->where('item_category_id', $category->id)->count();

        if ($inUseCount > 0) {
            $this->dispatch('delete-blocked');
            return;
        }

        $name = $category->name;

        app(ActivityLogService::class)->log(
            action: 'deleted',
            description: "Deleted category '{$name}'",
            subject: $category,
        );

        $category->delete();

        $this->dispatch('category-saved');
        $this->dispatch('toast', message: 'Category deleted.');
    }

    public function clearErrors(): void
    {
        $this->resetErrorBag();
    }

    public function exportExcel()
    {
        $this->authorize('manage categories');

        $categories = $this->baseQuery()->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Categories');

        $headers = ['Name', 'Description', 'Status'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:C1')->getFont()->setBold(true);

        $row = 2;
        foreach ($categories as $category) {
            $sheet->setCellValue("A{$row}", $category->name);
            $sheet->setCellValue("B{$row}", $category->description ?? '');
            $sheet->setCellValue("C{$row}", $category->is_active ? 'Active' : 'Inactive');
            $row++;
        }

        foreach (range('A', 'C') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'categories-export-' . now()->format('Y-m-d-His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function downloadTemplate()
    {
        $this->authorize('import categories');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Categories Template');

        $headers = ['Name', 'Description'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:B1')->getFont()->setBold(true);

        $sheet->setCellValue('A2', 'Example Category');
        $sheet->setCellValue('B2', 'Optional description');

        foreach (range('A', 'B') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'categories-import-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importExcel(): void
    {
        $this->authorize('import categories');

        $this->validate([
            'importFile' => 'required|file|mimes:xlsx,xls|max:5120',
        ]);

        $spreadsheet = IOFactory::load($this->importFile->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);

        array_shift($rows);

        $imported = 0;
        $skipped = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;

            [$name, $description] = array_pad($row, 2, null);

            $name = trim((string) $name);
            $description = trim((string) $description);

            if ($name === '') {
                continue;
            }

            $exists = ItemCategory::whereRaw('LOWER(name) = ?', [strtolower($name)])->exists();
            if ($exists) {
                $skipped[] = ['row' => $rowNumber, 'reason' => "Category '{$name}' already exists."];
                continue;
            }

            $category = ItemCategory::create([
                'name' => $name,
                'description' => $description !== '' ? $description : null,
                'is_active' => true,
            ]);

            app(ActivityLogService::class)->log(
                action: 'created',
                description: "Imported category '{$category->name}' via Excel import",
                subject: $category,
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
            $this->dispatch('category-saved');
        }
    }

    public function render()
    {
        return view('livewire.inventory.categories-list', [
            'categories' => $this->baseQuery()->get(),
        ]);
    }
}