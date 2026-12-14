<?php

namespace App\Livewire\Inventory;

use App\Livewire\Concerns\ShowsItemUsage;
use App\Models\Unit;
use App\Models\Item;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Url;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;

class UnitsList extends Component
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
        $this->authorize('manage units');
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
        $sortableColumns = ['name', 'short_code'];
        $sortColumn = in_array($this->sortBy, $sortableColumns, true) ? $this->sortBy : 'name';

        return Unit::query()->orderBy($sortColumn, $this->sortDirection);
    }

    public function save(string $name, string $shortCode, ?int $editingId = null): void
    {
        $this->authorize('manage units');

        $validated = Validator::make(
            ['name' => $name, 'short_code' => $shortCode],
            [
                'name' => [
                    'required', 'string', 'max:255',
                    'unique:units,name' . ($editingId ? ",{$editingId}" : ''),
                ],
                'short_code' => [
                    'required', 'string', 'max:20',
                    'unique:units,short_code' . ($editingId ? ",{$editingId}" : ''),
                ],
            ],
            [
                'name.unique' => "A unit named '{$name}' already exists.",
                'short_code.unique' => "The short code '{$shortCode}' is already in use.",
            ]
        )->validate();

        if ($editingId) {
            $unit = Unit::findOrFail($editingId);
            $before = $unit->only(['name', 'short_code']);
            $unit->update($validated);

            app(ActivityLogService::class)->log(
                action: 'updated',
                description: "Updated unit '{$unit->name}'",
                subject: $unit,
                changes: ['before' => $before, 'after' => $validated],
            );

            $message = 'Unit updated.';
        } else {
            $unit = Unit::create($validated);

            app(ActivityLogService::class)->log(
                action: 'created',
                description: "Created unit '{$unit->name}'",
                subject: $unit,
            );

            $message = 'Unit added.';
        }

        $this->dispatch('unit-saved');
        $this->dispatch('toast', message: $message);
    }

    public function itemUsage(int $id): array
    {
        $this->authorize('delete units');

        return $this->usageOf('unit_id', $id);
    }

    public function delete(int $id): void
    {
        $this->authorize('delete units');

        $unit = Unit::findOrFail($id);

        $inUseCount = Item::withTrashed()->where('unit_id', $unit->id)->count();

        if ($inUseCount > 0) {
            $this->dispatch('delete-blocked');
            return;
        }

        $name = $unit->name;

        app(ActivityLogService::class)->log(
            action: 'deleted',
            description: "Deleted unit '{$name}'",
            subject: $unit,
        );

        $unit->delete();

        $this->dispatch('unit-saved');
        $this->dispatch('toast', message: 'Unit deleted.');
    }

    public function clearErrors(): void
    {
        $this->resetErrorBag();
    }

    public function exportExcel()
    {
        $this->authorize('manage units');

        $units = $this->baseQuery()->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Units');

        $headers = ['Name', 'Short Code'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:B1')->getFont()->setBold(true);

        $row = 2;
        foreach ($units as $unit) {
            $sheet->setCellValue("A{$row}", $unit->name);
            $sheet->setCellValue("B{$row}", $unit->short_code);
            $row++;
        }

        foreach (range('A', 'B') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'units-export-' . now()->format('Y-m-d-His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function downloadTemplate()
    {
        $this->authorize('import units');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Units Template');

        $headers = ['Name', 'Short Code'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:B1')->getFont()->setBold(true);

        $sheet->setCellValue('A2', 'Example Unit');
        $sheet->setCellValue('B2', 'ex');

        foreach (range('A', 'B') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'units-import-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importExcel(): void
    {
        $this->authorize('import units');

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

            [$name, $shortCode] = array_pad($row, 2, null);

            $name = trim((string) $name);
            $shortCode = trim((string) $shortCode);

            if ($name === '' && $shortCode === '') {
                continue;
            }

            if ($name === '' || $shortCode === '') {
                $skipped[] = ['row' => $rowNumber, 'reason' => 'Missing required field (name or short code).'];
                continue;
            }

            $nameExists = Unit::whereRaw('LOWER(name) = ?', [strtolower($name)])->exists();
            if ($nameExists) {
                $skipped[] = ['row' => $rowNumber, 'reason' => "Unit '{$name}' already exists."];
                continue;
            }

            $codeExists = Unit::whereRaw('LOWER(short_code) = ?', [strtolower($shortCode)])->exists();
            if ($codeExists) {
                $skipped[] = ['row' => $rowNumber, 'reason' => "Short code '{$shortCode}' already in use."];
                continue;
            }

            $unit = Unit::create([
                'name' => $name,
                'short_code' => $shortCode,
            ]);

            app(ActivityLogService::class)->log(
                action: 'created',
                description: "Imported unit '{$unit->name}' via Excel import",
                subject: $unit,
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
            $this->dispatch('unit-saved');
        }
    }

    public function render()
    {
        return view('livewire.inventory.units-list', [
            'units' => $this->baseQuery()->get(),
        ]);
    }
}