<?php

namespace App\Livewire\Suppliers;

use App\Models\Supplier;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Services\ActivityLogService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SuppliersList extends Component
{
    use WithPagination, WithFileUploads;

    #[Url]
    public string $search = '';

    public $importFile;
    public array $importResults = [];

    public function mount(): void
    {
        $this->authorize('view suppliers');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    private function baseQuery()
    {
        return Supplier::query()
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('phone', 'like', "%{$this->search}%");
            }))
            ->orderBy('name');
    }

    public function save(array $data, ?int $editingId = null): void
    {
        $this->authorize($editingId ? 'edit suppliers' : 'create suppliers');

        $validated = Validator::make($data, [
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:1000',
        ])->validate();

        if ($editingId) {
            $supplier = Supplier::findOrFail($editingId);
            $before = $supplier->only(['name', 'phone', 'email', 'address']);
            $supplier->update($validated);

            app(ActivityLogService::class)->log(
                action: 'updated',
                description: "Updated supplier '{$supplier->name}'",
                subject: $supplier,
                changes: ['before' => $before, 'after' => $validated],
            );

            $message = 'Supplier updated.';
        } else {
            $validated['is_active'] = true;
            $validated['dues_balance'] = 0;
            $supplier = Supplier::create($validated);

            app(ActivityLogService::class)->log(
                action: 'created',
                description: "Created supplier '{$supplier->name}'",
                subject: $supplier,
            );

            $message = 'Supplier added.';
        }

        $this->dispatch('supplier-saved');
        $this->dispatch('toast', message: $message);
    }

    public function toggleActive(int $supplierId): void
    {
        $this->authorize('edit suppliers');

        $supplier = Supplier::findOrFail($supplierId);
        $supplier->update(['is_active' => ! $supplier->is_active]);

        app(ActivityLogService::class)->log(
            action: 'updated',
            description: $supplier->is_active
                ? "Activated supplier '{$supplier->name}'"
                : "Deactivated supplier '{$supplier->name}'",
            subject: $supplier,
        );

        $this->dispatch('toast', message: $supplier->is_active
            ? "'{$supplier->name}' is now active."
            : "'{$supplier->name}' is now inactive.");
    }

    public function delete(int $supplierId): void
    {
        $this->authorize('delete suppliers');

        $supplier = Supplier::findOrFail($supplierId);

        $hasHistory = $supplier->ledgerEntries()->exists()
            || \App\Models\GoodsReceivedNote::where('supplier_id', $supplier->id)->exists();

        if ($hasHistory) {
            $this->dispatch('toast', message: "Can't delete '{$supplier->name}' — it has transaction history. Deactivate it instead.");
            return;
        }

        $name = $supplier->name;

        app(ActivityLogService::class)->log(
            action: 'deleted',
            description: "Deleted supplier '{$name}'",
            subject: $supplier,
        );

        $supplier->delete();

        $this->dispatch('toast', message: "'{$name}' deleted.");
    }

    public function clearErrors(): void
    {
        $this->resetErrorBag();
    }

    public function exportExcel()
    {
        $this->authorize('view suppliers');

        $suppliers = $this->baseQuery()->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Suppliers');

        $headers = ['Name', 'Phone', 'Email', 'Address', 'Dues Balance', 'Status'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);

        $row = 2;
        foreach ($suppliers as $supplier) {
            $sheet->setCellValue("A{$row}", $supplier->name);
            $sheet->setCellValue("B{$row}", $supplier->phone ?? '');
            $sheet->setCellValue("C{$row}", $supplier->email ?? '');
            $sheet->setCellValue("D{$row}", $supplier->address ?? '');
            $sheet->setCellValue("E{$row}", (float) $supplier->dues_balance);
            $sheet->setCellValue("F{$row}", $supplier->is_active ? 'Active' : 'Inactive');
            $row++;
        }

        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'suppliers-export-' . now()->format('Y-m-d-His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function downloadTemplate()
    {
        $this->authorize('import suppliers');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Suppliers Template');

        $headers = ['Name', 'Phone', 'Email', 'Address'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:D1')->getFont()->setBold(true);

        $sheet->setCellValue('A2', 'Example Supplier Pvt Ltd');
        $sheet->setCellValue('B2', '077 1234567');
        $sheet->setCellValue('C2', 'contact@example.com');
        $sheet->setCellValue('D2', '123 Main Street, Colombo');

        foreach (range('A', 'D') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'suppliers-import-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importExcel(): void
    {
        $this->authorize('import suppliers');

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

            [$name, $phone, $email, $address] = array_pad($row, 4, null);

            $name = trim((string) $name);
            $phone = trim((string) $phone);
            $email = trim((string) $email);
            $address = trim((string) $address);

            if ($name === '') {
                continue;
            }

            if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped[] = ['row' => $rowNumber, 'reason' => "Invalid email '{$email}'."];
                continue;
            }

            $exists = Supplier::whereRaw('LOWER(name) = ?', [strtolower($name)])->exists();
            if ($exists) {
                $skipped[] = ['row' => $rowNumber, 'reason' => "Supplier '{$name}' already exists."];
                continue;
            }

            $supplier = Supplier::create([
                'name' => $name,
                'phone' => $phone !== '' ? $phone : null,
                'email' => $email !== '' ? $email : null,
                'address' => $address !== '' ? $address : null,
                'is_active' => true,
                'dues_balance' => 0,
            ]);

            app(ActivityLogService::class)->log(
                action: 'created',
                description: "Imported supplier '{$supplier->name}' via Excel import",
                subject: $supplier,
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
            $this->dispatch('supplier-saved');
        }
    }

    public function render()
    {
        $suppliers = $this->baseQuery()->paginate(15);

        return view('livewire.suppliers.suppliers-list', [
            'suppliers' => $suppliers,
        ]);
    }
}