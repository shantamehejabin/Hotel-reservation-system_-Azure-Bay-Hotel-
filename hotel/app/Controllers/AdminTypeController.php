<?php
namespace App\Controllers;

use App\Core\{Auth, Csrf, Flash, View, Validator, Audit};
use App\Models\{RoomType, Amenity};

/**
 * AdminTypeController – manages room types and amenities (Admin only).
 * Includes safe image uploads (MIME check, size limit, random filename).
 */
class AdminTypeController
{
    /** GET /admin/room-types – list all room types and amenities */
    public function index(array $params): void
    {
        Auth::require('admin');

        $types = RoomType::findAll();
        // Load amenities for each room type
        foreach ($types as &$t) {
            $t['amenities'] = Amenity::findByRoomType($t['id']);
        }
        unset($t);

        $amenities = Amenity::findAll();
        View::render('admin.room_types', compact('types', 'amenities'));
    }

    /** POST /admin/room-types – create a new room type */
    public function store(array $params): void
    {
        Auth::require('admin');
        Csrf::verify();

        $v = new Validator($_POST);
        $v->required('name', 'Room type name')->name('name')
          ->required('base_price', 'Base price')->positiveAmount('base_price', 'Base price')
          ->required('capacity', 'Capacity')->intRange('capacity', 1, 10, 'Capacity');

        if ($v->fails()) {
            Flash::error(implode(' ', $v->allErrors()));
            redirect('/admin/room-types');
        }

        $imagePath = $this->handleImageUpload();

        $id = RoomType::create([
            'name'        => trim($_POST['name']),
            'description' => trim($_POST['description'] ?? ''),
            'base_price'  => (float)$_POST['base_price'],
            'capacity'    => (int)$_POST['capacity'],
            'image_path'  => $imagePath,
        ]);

        if (!empty($_POST['amenities']) && is_array($_POST['amenities'])) {
            Amenity::syncRoomType($id, array_map('intval', $_POST['amenities']));
        }

        Audit::log('room_type_add', 'room_type', $id, trim($_POST['name']));
        Flash::success('Room type added successfully.');
        redirect('/admin/room-types');
    }

    /** POST /admin/room-types/{id} – update existing room type */
    public function update(array $params): void
    {
        Auth::require('admin');
        Csrf::verify();

        $id = (int)$params['id'];
        $type = RoomType::findById($id);
        if (!$type) {
            Flash::error('Room type not found.');
            redirect('/admin/room-types');
        }

        $v = new Validator($_POST);
        $v->required('name', 'Room type name')->name('name')
          ->required('base_price', 'Base price')->positiveAmount('base_price', 'Base price')
          ->required('capacity', 'Capacity')->intRange('capacity', 1, 10, 'Capacity');

        if ($v->fails()) {
            Flash::error(implode(' ', $v->allErrors()));
            redirect('/admin/room-types');
        }

        $data = [
            'name'        => trim($_POST['name']),
            'description' => trim($_POST['description'] ?? ''),
            'base_price'  => (float)$_POST['base_price'],
            'capacity'    => (int)$_POST['capacity'],
            'is_active'   => isset($_POST['is_active']) ? 1 : 0,
        ];

        $newImage = $this->handleImageUpload();
        if ($newImage) {
            $data['image_path'] = $newImage;
        }

        RoomType::update($id, $data);

        $selectedAmenities = !empty($_POST['amenities']) && is_array($_POST['amenities'])
            ? array_map('intval', $_POST['amenities'])
            : [];
        Amenity::syncRoomType($id, $selectedAmenities);

        Audit::log('room_type_update', 'room_type', $id, $data['name']);
        Flash::success('Room type updated successfully.');
        redirect('/admin/room-types');
    }

    /** POST /admin/amenities – create a new amenity */
    public function storeAmenity(array $params): void
    {
        Auth::require('admin');
        Csrf::verify();

        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            Flash::error('Amenity name is required.');
            redirect('/admin/room-types');
        }

        $id = Amenity::create($name);
        Audit::log('amenity_add', 'amenity', $id, $name);
        Flash::success("Amenity '$name' created.");
        redirect('/admin/room-types');
    }

    /** POST /admin/amenities/{id}/delete – delete an amenity */
    public function deleteAmenity(array $params): void
    {
        Auth::require('admin');
        Csrf::verify();

        $id = (int)$params['id'];
        Amenity::delete($id);
        Audit::log('amenity_delete', 'amenity', $id);
        Flash::success('Amenity deleted.');
        redirect('/admin/room-types');
    }

    /**
     * Safe file upload helper:
     * - Checks for upload errors
     * - Checks file size limit (UPLOAD_MAX)
     * - Verifies MIME type (finfo) against allowed images (JPEG, PNG, WEBP)
     * - Generates cryptographically secure random filename
     */
    private function handleImageUpload(): ?string
    {
        if (empty($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $file = $_FILES['image'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            Flash::error('File upload error code: ' . $file['error']);
            return null;
        }

        if ($file['size'] > UPLOAD_MAX) {
            Flash::error('Image file exceeds maximum allowed size (2MB).');
            return null;
        }

        // Verify MIME type using Fileinfo
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        if (!array_key_exists($mime, $allowed)) {
            Flash::error('Invalid image type. Only JPG, PNG, and WebP are allowed.');
            return null;
        }

        $ext = $allowed[$mime];
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;

        if (!is_dir(UPLOAD_DIR)) {
            mkdir(UPLOAD_DIR, 0755, true);
        }

        if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $filename)) {
            return $filename;
        }

        Flash::error('Failed to save uploaded image.');
        return null;
    }
}
