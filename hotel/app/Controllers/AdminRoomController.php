<?php
namespace App\Controllers;

use App\Core\{Auth, Csrf, Flash, View, Validator, Audit};
use App\Models\{Room, RoomType};

/**
 * AdminRoomController admin management of rooms and their statuses.
 */
class AdminRoomController
{
    /** GET /admin/rooms list all rooms with an add form. */
    public function index(array $params): void
    {
        Auth::require('admin');

        $page    = max(1, (int)($_GET['page'] ?? 1));
        $paged   = Room::paginate($page, 20);
        $types   = RoomType::findAll();

        View::render('admin.rooms', [
            'rooms'   => $paged['rows'],
            'total'   => $paged['total'],
            'page'    => $paged['page'],
            'perPage' => $paged['perPage'],
            'types'   => $types,
        ]);
    }

    /** POST /admin/rooms – add a new room. */
    public function store(array $params): void
    {
        Auth::require('admin');
        Csrf::verify();

        $v = new Validator($_POST);
        $v->required('room_number', 'Room number')->roomNumber('room_number')
          ->required('floor',       'Floor')->intRange('floor', 1, 50, 'Floor')
          ->required('room_type_id','Room type');

        if ($v->fails()) {
            Flash::error(implode(' ', $v->allErrors()));
            redirect('/admin/rooms');
        }

        $num = strtoupper(trim($_POST['room_number']));
        if (Room::numberExists($num)) {
            Flash::error("Room number $num already exists.");
            redirect('/admin/rooms');
        }

        $id = Room::create([
            'room_number'  => $num,
            'floor'        => (int)$_POST['floor'],
            'room_type_id' => (int)$_POST['room_type_id'],
        ]);
        Audit::log('room_add', 'room', $id, "number: $num");
        Flash::success("Room $num added.");
        redirect('/admin/rooms');
    }

    /** POST /admin/rooms/{id}/status – change a room's status. */
    public function updateStatus(array $params): void
    {
        Auth::require('admin');
        Csrf::verify();

        $allowed = ['available', 'maintenance', 'inactive'];
        $status  = $_POST['status'] ?? '';
        $id      = (int)$params['id'];

        if (!in_array($status, $allowed, true)) {
            Flash::error('Invalid status value.');
            redirect('/admin/rooms');
        }

        Room::updateStatus($id, $status);
        Audit::log('room_status', 'room', $id, "status: $status");
        Flash::success('Room status updated.');
        redirect('/admin/rooms');
    }
}
