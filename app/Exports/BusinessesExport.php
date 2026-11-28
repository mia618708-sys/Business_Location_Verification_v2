    <?php

namespace App\Exports;

use App\Models\Business;
use App\Services\SearchSourceRegistry;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class BusinessesExport implements FromCollection, WithHeadings, WithMapping
{
    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function collection(): Enumerable
    {
        $query = Business::with(['sls', 'primaryCandidate'])
            ->orderBy('id');

        if (! empty($this->filters['location_status'])) {
            $query->where('location_status', $this->filters['location_status']);
        }
        if (! empty($this->filters['duplicate_status'])) {
            $query->where('duplicate_status', $this->filters['duplicate_status']);
        }
        if (! empty($this->filters['validation_status'])) {
            $query->where('validation_status', $this->filters['validation_status']);
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Nama Original',
            'Nama Normalisasi',
            'Kode SLS / Identity',
            'Status Asli',
            'Alamat',
            'Latitude',
            'Longitude',
            'Maps URL',
            'Lokasi Hasil Temuan (Compatibility)',
            'Location Source',
            'Location Source Label',
            'Location Confidence',
            'Duplicate Status',
            'Validation Status',
            'Created At',
        ];
    }

    /**
     * Map each business to export columns with CSV/Excel formula injection escaping.
     */
    public function map($business): array
    {
        $coord = ($business->latitude !== null && $business->longitude !== null)
            ? "{$business->latitude},{$business->longitude}"
            : '';
        $source = app(SearchSourceRegistry::class)->describe($business->location_source);

        return [
            $business->id,
            $this->escapeFormula($business->original_name),
            $this->escapeFormula($business->normalized_name),
            $this->escapeFormula($business->sls_code),
            $business->original_status,
            $this->escapeFormula($business->address),
            $business->latitude,
            $business->longitude,
            $business->maps_url,
            $coord, // Compatibility column for legacy workflow
            $business->location_source,
            $source['label'],
            $business->location_confidence,
            $business->duplicate_status,
            $business->validation_status?->value,
            $business->created_at?->toDateTimeString(),
        ];
    }

    protected function escapeFormula(?string $value): ?string
    {
        if (empty($value)) {
            return $value;
        }

        $firstChar = substr($value, 0, 1);
        if (in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
