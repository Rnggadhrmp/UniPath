<span class="event-status" data-report-status="{{ $report->status }}">{{ \App\Services\ReportWorkflow::LABELS[$report->status] ?? 'Status tidak tersedia' }}</span>
