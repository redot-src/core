<?php

namespace Redot\Datatables\Traits;

use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Redot\Datatables\Columns\Column;
use Redot\Datatables\Datatable;
use Redot\Datatables\Exporters\ExportManager;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @mixin Datatable
 */
trait WithExports
{
    /**
     * Allowed export formats.
     */
    #[Locked]
    public array $allowedExports;

    /**
     * Determine if the datatable is exportable.
     */
    #[Locked]
    public bool $exportable = true;

    /**
     * PDF view template.
     */
    #[Locked]
    public string $pdfTemplate;

    /**
     * PDF adapter class.
     */
    #[Locked]
    public string $pdfAdapter;

    /**
     * PDF adapter options.
     */
    #[Locked]
    public array $pdfOptions = [];

    /**
     * Export the datatable to a file in the given format.
     */
    #[Renderless]
    public function export(string $format): BinaryFileResponse|StreamedResponse|Response
    {
        $manager = new ExportManager($this->exportable, $this->allowedExports);
        $manager->ensureAllowed($format);

        $exporter = $manager->exporter($format, $format === 'pdf' ? [
            'template' => $this->pdfTemplate,
            'adapter' => $this->pdfAdapter,
            'options' => $this->pdfOptions,
        ] : []);

        // Fail on missing dependencies before running the export query.
        $exporter->ensureSupported();

        [$headings, $rows] = $this->getExportData(raw: $exporter->raw());

        return $exporter->download($headings, $rows);
    }

    /**
     * Export the datatable to a XLSX file.
     */
    #[Renderless]
    public function toXlsx(): BinaryFileResponse|StreamedResponse|Response
    {
        return $this->export('xlsx');
    }

    /**
     * Export the datatable to a CSV file.
     */
    #[Renderless]
    public function toCsv(): BinaryFileResponse|StreamedResponse|Response
    {
        return $this->export('csv');
    }

    /**
     * Export the datatable to a JSON file.
     */
    #[Renderless]
    public function toJson(): BinaryFileResponse|StreamedResponse|Response
    {
        return $this->export('json');
    }

    /**
     * Export the datatable to a PDF file.
     */
    #[Renderless]
    public function toPdf(): BinaryFileResponse|StreamedResponse|Response
    {
        return $this->export('pdf');
    }

    /**
     * Get export data.
     */
    protected function getExportData(bool $raw = false): array
    {
        $columns = array_filter($this->columns(), fn (Column $column) => $column->exportable && $column->shouldRender());
        $headings = array_column($columns, 'label');

        $rows = $this->buildQuery()->get();
        $rows = $rows->map(fn ($row) => array_map(fn (Column $column) => $column->get($row, raw: $raw), $columns));

        return [$headings, $rows];
    }
}
