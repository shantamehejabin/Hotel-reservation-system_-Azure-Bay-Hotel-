<?php
namespace App\Controllers;

use App\Core\{Auth, Csrf, Flash, View, Validator};
use App\Models\{Reservation, AuditLog, User};

/**
 * ReportController – CSV exports, audit log viewer.
 */
class ReportController
{
    /**
     * GET /admin/reports/export?from=&to=
     * Stream a CSV download of reservations in the given date range.
     *
     * WHY stream with fopen('php://output'): Building the CSV as a string
     * in memory then echoing it would use O(n) memory for large exports.
     * Writing row-by-row to the output stream uses O(1) memory regardless
     * of how many rows there are.
     */
    public function exportCsv(array $params): void
    {
        Auth::require('receptionist', 'admin');

        $from = trim($_GET['from'] ?? date('Y-m-01'));
        $to   = trim($_GET['to']   ?? date('Y-m-d'));

        $v = new Validator(['from' => $from, 'to' => $to]);
        $v->required('from')->date('from', 'From date')
          ->required('to')->date('to',   'To date');

        if ($v->fails()) {
            Flash::error(implode(' ', $v->allErrors()));
            redirect('/staff');
        }

        $rows = Reservation::exportByDateRange($from, $to);

        // Set headers to trigger a file download in the browser
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="reservations-' . $from . '-to-' . $to . '.csv"');
        header('Cache-Control: no-store');

        $out = fopen('php://output', 'w');

        // UTF-8 BOM so Excel opens the file correctly
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

        // Header row
        fputcsv($out, [
            'Booking Ref', 'Guest', 'Room', 'Check-in', 'Check-out',
            'Nights', 'Guests', 'Status', 'Total', 'Paid'
        ]);

        foreach ($rows as $row) {
            fputcsv($out, [
                $row['booking_ref'],
                $row['guest'],
                $row['room_number'],
                $row['check_in'],
                $row['check_out'],
                Reservation::nights($row['check_in'], $row['check_out']),
                $row['guests'],
                $row['status'],
                number_format((float)$row['total_amount'], 2),
                number_format((float)$row['paid'], 2),
            ]);
        }

        fclose($out);
        exit;
    }

    /**
     * GET /admin/audit – paginated, filtered audit log viewer.
     */
    public function auditLog(array $params): void
    {
        Auth::require('admin');

        $perPage = 30;
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $offset  = ($page - 1) * $perPage;

        $filters = [
            'action'    => trim($_GET['action']    ?? ''),
            'user_id'   => (int)($_GET['user_id']  ?? 0) ?: null,
            'date_from' => trim($_GET['date_from'] ?? ''),
            'date_to'   => trim($_GET['date_to']   ?? ''),
        ];
        // Remove null/empty filters so SQL builder ignores them
        $filters = array_filter($filters, fn($v) => $v !== null && $v !== '' && $v !== 0);

        $logs    = AuditLog::findAll($perPage, $offset, $filters);
        $total   = AuditLog::count($filters);
        $actions = AuditLog::distinctActions();
        $users   = User::findAll();

        View::render('admin.audit', compact(
            'logs', 'total', 'page', 'perPage', 'filters', 'actions', 'users'
        ));
    }
}
