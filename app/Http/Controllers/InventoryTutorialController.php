<?php

namespace App\Http\Controllers;

/**
 * Tutorial modul inventory (17 tutorial bergambar).
 * Halaman dan gambarnya hanya bisa dibuka admin yang sudah login,
 * karena route-nya ada di dalam grup /inventory (auth:admin).
 * Gambar disimpan di resources/tutorial/img (bukan public/) supaya
 * tidak bisa diakses tanpa login.
 */
class InventoryTutorialController extends Controller
{
    public function index()
    {
        return view('inventory.tutorial.index');
    }

    public function image(string $file)
    {
        abort_unless(preg_match('/^[A-Za-z0-9_-]+\.jpg$/', $file), 404);

        $path = resource_path('tutorial/img/' . $file);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
