<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CompanySettingController extends Controller
{
    /**
     * Tampilkan halaman pengaturan profil perusahaan.
     */
    public function index()
    {
        $setting = CompanySetting::first();
        return view('backend.setting.company-setting', compact('setting'));
    }

    /**
     * Simpan data baru profil perusahaan.
     */
    public function store(Request $request)
    {

        if (CompanySetting::count() > 0) {
            return redirect()->route('company-setting.index')
                ->with('error', 'Profil perusahaan sudah ada. Silakan update data.');
        }

        $validated = $request->validate([
            'nama_perusahaan' => 'required|string|max:255',
            'email'           => 'nullable|email|max:255',
            'website'         => 'nullable|max:255',
            'deskripsi'       => 'nullable|string',
            'logo'            => 'nullable|image|mimes:jpg,jpeg,png,webp',
            'qris_image'      => 'nullable|image|mimes:jpg,jpeg,png,webp',
            'notification_sound' => 'nullable|mimes:mp3,wav,ogg,m4a|max:5120',
            'alamat'          => 'nullable|string',
            'telepon'         => 'nullable|string|max:16',
            'peta_lokasi'     => 'nullable|string',
            'catatan'         => 'nullable|string',
            'komisi_reseller' => 'required|numeric|min:0|max:100',
            'kehadiran_lat'   => 'nullable|numeric|between:-90,90',
            'kehadiran_lng'   => 'nullable|numeric|between:-180,180',
            'kehadiran_radius' => 'required|integer|min:10',
        ]);

        // Simpan file logo jika diupload
        if ($request->hasFile('logo')) {
            $validated['logo'] = $request->file('logo')->store(tenant_storage_dir('logos'), 'public');
        }

        // Simpan gambar QRIS jika diupload
        if ($request->hasFile('qris_image')) {
            $validated['qris_image'] = $request->file('qris_image')->store(tenant_storage_dir('qris'), 'public');
        }

        // Simpan file suara notifikasi jika diupload
        if ($request->hasFile('notification_sound')) {
            $validated['notification_sound'] = $request->file('notification_sound')->store(tenant_storage_dir('sounds'), 'public');
        }

        CompanySetting::create($validated);

        return redirect()->route('company-setting.index')
            ->with('success', 'Profil perusahaan berhasil disimpan.');
    }

    /**
     * Update data profil perusahaan yang sudah ada.
     */
    public function update(Request $request, $id)
    {
        $companySetting = CompanySetting::findOrFail($id);

        $validated = $request->validate([
            'nama_perusahaan' => 'required|string|max:255',
            'email'           => 'nullable|email|max:255',
            'website'         => 'nullable|max:255',
            'deskripsi'       => 'nullable|string',
            'logo'            => 'nullable|image|mimes:jpg,jpeg,png,webp',
            'qris_image'      => 'nullable|image|mimes:jpg,jpeg,png,webp',
            'notification_sound' => 'nullable|mimes:mp3,wav,ogg,m4a|max:5120',
            'alamat'          => 'nullable|string',
            'telepon'         => 'nullable|string|max:16',
            'peta_lokasi'     => 'nullable|string',
            'catatan'         => 'nullable|string',
            'komisi_reseller' => 'required|numeric|min:0|max:100',
            'kehadiran_lat'   => 'nullable|numeric|between:-90,90',
            'kehadiran_lng'   => 'nullable|numeric|between:-180,180',
            'kehadiran_radius' => 'required|integer|min:10',
        ]);

        // Hapus logo lama dan simpan yang baru jika diupload
        if ($request->hasFile('logo')) {
            if ($companySetting->logo) {
                Storage::disk('public')->delete($companySetting->logo);
            }
            $validated['logo'] = $request->file('logo')->store(tenant_storage_dir('logos'), 'public');
        }

        // Hapus gambar QRIS lama dan simpan yang baru jika diupload
        if ($request->hasFile('qris_image')) {
            if ($companySetting->qris_image) {
                Storage::disk('public')->delete($companySetting->qris_image);
            }
            $validated['qris_image'] = $request->file('qris_image')->store(tenant_storage_dir('qris'), 'public');
        }

        // Hapus suara notifikasi lama dan simpan yang baru jika diupload
        if ($request->hasFile('notification_sound')) {
            if ($companySetting->notification_sound) {
                Storage::disk('public')->delete($companySetting->notification_sound);
            }
            $validated['notification_sound'] = $request->file('notification_sound')->store(tenant_storage_dir('sounds'), 'public');
        }

        $companySetting->update($validated);

        return redirect()->route('company-setting.index')
            ->with('success', 'Profil perusahaan berhasil diperbarui.');
    }
}
