<?php
namespace App\Controllers;

use App\Core\{View, Validator};
use App\Models\{Room, RoomType, Amenity};

/**
 * HomeController – public home page, search results, and hotel services.
 */
class HomeController
{
    /** GET / – Home page with optional availability search results. */
    public function index(array $params): void
    {
        $in     = trim($_GET['check_in']  ?? '');
        $out    = trim($_GET['check_out'] ?? '');
        $guests = max(1, (int)($_GET['guests'] ?? 2));
        $rooms  = null;
        $errors = [];

        // Gracefully handle DB being offline on first visit
        try {
            $roomTypes = RoomType::findAll(true);
            foreach ($roomTypes as &$rt) {
                $rt['amenities'] = Amenity::findByRoomType((int)$rt['id']);
            }
            unset($rt);
        } catch (\Throwable $e) {
            $roomTypes = [];
        }

        if ($in || $out) {
            $v = new Validator($_GET);
            $v->required('check_in',  'Check-in date')->date('check_in',  'Check-in')
              ->required('check_out', 'Check-out date')->date('check_out', 'Check-out')
              ->dateRange('check_in', 'check_out')
              ->intRange('guests', 1, 10, 'Guests');

            if ($v->fails()) {
                $errors = $v->errors();
            } else {
                try {
                    $rooms = Room::findAvailable($in, $out, $guests);
                    foreach ($rooms as &$room) {
                        $room['amenities'] = Amenity::findByRoomType((int)$room['room_type_id']);
                    }
                    unset($room);
                } catch (\Throwable $e) {
                    $errors = ['db' => 'Database is not available. Please try again.'];
                }
            }
        }

        View::render('home.index', [
            'rooms'       => $rooms,
            'errors'      => $errors,
            'check_in'    => $in,
            'check_out'   => $out,
            'guests'      => $guests,
            'room_types'  => $roomTypes,
        ]);
    }

    /** GET /services – Hotel amenities, dining, and guest services page. */
    public function services(array $params): void
    {
        try {
            $amenities = Amenity::findAll();
        } catch (\Throwable $e) {
            $amenities = [];
        }

        View::render('home.services', compact('amenities'));
    }
}
