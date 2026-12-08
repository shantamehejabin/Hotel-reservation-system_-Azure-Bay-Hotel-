<?php
namespace App\Controllers;

use App\Core\{Auth, Validator, Audit};
use App\Models\{Room, Reservation};

/**
 * ApiController – JSON endpoints for the booking form and dashboard charts.
 *
 * WHY JSON endpoints: The booking form uses fetch() to show live
 * availability and price quotes without a page reload, giving a smoother
 * user experience.  The dashboard uses them to draw Chart.js charts.
 *
 * All endpoints return Content-Type: application/json and appropriate
 * HTTP status codes (200 success, 422 validation error, 401/403 for
 * protected endpoints).
 */
class ApiController
{
    private function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        // Prevent browsers caching dynamic availability data
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }

    /**
     * GET /api/availability?check_in=&check_out=&guests=
     * Returns the list of available rooms for the given dates.
     */
    public function availability(array $params): void
    {
        $in     = trim($_GET['check_in']  ?? '');
        $out    = trim($_GET['check_out'] ?? '');
        $guests = max(1, (int)($_GET['guests'] ?? 1));

        $v = new Validator(['check_in' => $in, 'check_out' => $out, 'guests' => (string)$guests]);
        $v->required('check_in')->date('check_in')
          ->required('check_out')->date('check_out')
          ->dateRange('check_in', 'check_out')
          ->intRange('guests', 1, 20, 'Guests');

        if ($v->fails()) {
            $this->json(['error' => $v->allErrors()], 422);
        }

        $rooms = Room::findAvailable($in, $out, $guests);

        // Strip columns that are not needed by the client
        $result = array_map(fn($r) => [
            'id'          => $r['id'],
            'room_number' => $r['room_number'],
            'type_name'   => $r['type_name'],
            'base_price'  => (float)$r['base_price'],
            'capacity'    => (int)$r['capacity'],
            'description' => $r['type_description'] ?? '',
        ], $rooms);

        $this->json($result);
    }

    /**
     * GET /api/price-quote?room_id=&check_in=&check_out=
     * Returns the total price for a given room and date range.
     */
    public function priceQuote(array $params): void
    {
        $roomId = (int)($_GET['room_id']   ?? 0);
        $in     = trim($_GET['check_in']   ?? '');
        $out    = trim($_GET['check_out']  ?? '');

        $v = new Validator(['check_in' => $in, 'check_out' => $out]);
        $v->required('check_in')->date('check_in')
          ->required('check_out')->date('check_out')
          ->dateRange('check_in', 'check_out');

        if ($v->fails()) {
            $this->json(['error' => $v->allErrors()], 422);
        }

        $room = Room::findById($roomId);
        if (!$room) {
            $this->json(['error' => 'Room not found.'], 404);
        }

        $n     = Reservation::nights($in, $out);
        $base  = round($n * (float)$room['base_price'], 2);
        $tax   = round($base * TAX_RATE, 2);
        $total = $base + $tax;

        $this->json([
            'nights'     => $n,
            'base_price' => (float)$room['base_price'],
            'base_total' => $base,
            'tax'        => $tax,
            'total'      => $total,
            'currency'   => CURRENCY,
        ]);
    }

    /**
     * GET /api/stats/revenue  (staff/admin only)
     * Monthly revenue for the last 12 months – used by the revenue chart.
     */
    public function statsRevenue(array $params): void
    {
        Auth::require('receptionist', 'admin');
        $rows = Reservation::monthlyRevenue(12);
        $this->json($rows);
    }

    /**
     * GET /api/stats/occupancy  (staff/admin only)
     * Booking counts grouped by status – used by the status pie chart.
     */
    public function statsOccupancy(array $params): void
    {
        Auth::require('receptionist', 'admin');
        $rows = Reservation::countByStatus();
        $this->json($rows);
    }

    /**
     * GET /api/stats  (staff/admin only) – dashboard KPIs in one call.
     */
    public function stats(array $params): void
    {
        Auth::require('receptionist', 'admin');
        $this->json(Reservation::dashboardStats());
    }
}
