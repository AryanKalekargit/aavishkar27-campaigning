<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Audit;
use App\Core\Request;
use App\Models\Database;
use App\Models\Registration;

class ExportController {
    public function exportParticipants(): void {
        Auth::requireRole(['admin', 'handler']);

        $filters = [
            'event_id' => Request::get('event_id'),
            'route' => Request::get('route'),
            'institution' => Request::get('institution'),
            'status' => Request::get('status', 'approved')
        ];

        // Fetch all matching registrations
        $registrations = Registration::getApproved($filters, 10000, 0);

        Audit::log('EXPORT_PARTICIPANTS_CSV', 'event_registrations', null, "Exported " . count($registrations) . " records to CSV");

        $filename = 'aavishkar27_participants_' . date('Ymd_His') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');

        // UTF-8 BOM for Excel compatibility
        fputs($out, "\xEF\xBB\xBF");

        // Headers
        fputcsv($out, [
            'Registration Code',
            'Participant Name',
            'Institution',
            'Department',
            'Year of Study',
            'Mobile',
            'Email',
            'Event Code',
            'Event Name',
            'Category',
            'Fee Snapshot (INR)',
            'Receipt Number',
            'Payment Method',
            'Payment Reference',
            'Registration Route',
            'Approval Status',
            'Approved/Issued By',
            'Registration Date'
        ]);

        foreach ($registrations as $r) {
            fputcsv($out, [
                $r['registration_code'],
                $r['participant_name'],
                $r['institution'],
                $r['department'],
                $r['year_of_study'],
                $r['mobile'],
                $r['email'],
                $r['event_code'],
                $r['event_name'],
                $r['event_category'],
                $r['fee_snapshot'],
                $r['receipt_number'] ?? 'N/A',
                $r['payment_method'] ?? 'N/A',
                $r['payment_reference'] ?? 'N/A',
                ucfirst($r['route']),
                ucfirst($r['status']),
                $r['handler_or_campaigner_name'] ?? 'System',
                $r['created_at']
            ]);
        }

        fclose($out);
        exit;
    }
}
