<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AttendanceController extends Controller
{
    private string $fastApiUrl;

    public function __construct()
    {
        $this->fastApiUrl = rtrim(config('services.fastapi.url'), '/');
    }

    public function index()
    {
        return view('attendance.index');
    }

    public function processRecognition(Request $request)
    {
        $request->validate([
            'photo'           => 'required|image|mimes:jpeg,png,jpg|max:4096',
            'attendance_type' => 'required|in:clock_in,clock_out',
            'latitude'        => 'required|numeric',
            'longitude'       => 'required|numeric',
        ]);

        try {
            $file = $request->file('photo');

            $response = Http::timeout(45)
                ->attach(
                    'file',
                    file_get_contents($file->getRealPath()),
                    $file->getClientOriginalName() ?: 'capture.jpg'
                )
                ->post("{$this->fastApiUrl}/recognize", [
                    'attendance_type' => $request->input('attendance_type'),
                    'latitude'        => $request->input('latitude'),
                    'longitude'       => $request->input('longitude'),
                ]);

            if ($response->failed()) {
                $detail = $response->json('detail') ?? 'Gagal memproses pengenalan wajah';
                return response()->json([
                    'success' => false,
                    'message' => $detail,
                ], $response->status());
            }

            return response()->json($response->json());
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Koneksi ke API Face App terputus/tidak terhubung: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function history(string $nim)
    {
        try {
            $response = Http::timeout(15)->get("{$this->fastApiUrl}/attendances/history/{$nim}");

            if ($response->failed()) {
                return response()->json([
                    'success' => false,
                    'message' => $response->json('detail') ?? 'Data tidak ditemukan.',
                ], $response->status());
            }

            return response()->json([
                'success' => true,
                'data'    => $response->json(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil riwayat presensi.',
            ], 500);
        }
    }

    public function showRegister()
    {
        return view('attendance.register');
    }

    public function storeRegister(Request $request)
    {
        $validated = $request->validate([
            'nim'      => ['required', 'string', 'max:20', 'regex:/^[0-9]{1,20}$/'],
            'nama'     => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z\s.\'-]+$/u'],
            'prodi'    => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9\s.\-\/()&]+$/u'],
            'kelas'    => ['required', 'string', 'max:50', 'regex:/^[a-zA-Z0-9\s.\-\/]+$/u'],
            'photos'   => ['required', 'array', 'min:3'],
            'photos.*' => ['required', 'image', 'mimes:jpeg,png,jpg', 'max:4096'],
        ], [
            'nim.required'   => 'NIM wajib diisi.',
            'nim.regex'      => 'NIM hanya boleh berisi angka saja (0-9).',
            'nim.max'        => 'NIM tidak boleh lebih dari 20 karakter.',
            'nama.required'  => 'Nama Lengkap wajib diisi.',
            'nama.regex'     => 'Nama Lengkap tidak boleh mengandung angka atau karakter spesial.',
            'prodi.required' => 'Program Studi wajib diisi.',
            'prodi.regex'    => 'Format Program Studi tidak valid.',
            'kelas.required' => 'Kelas wajib diisi.',
            'kelas.regex'    => 'Format Kelas hanya boleh kombinasi huruf, angka, dan tanda hubung/garis miring.',
            'photos.min'     => 'Minimal 3 sampel foto wajah wajib diambil.',
        ]);

        try {
            $httpRequest = Http::timeout(60);

            foreach ($request->file('photos') as $idx => $photo) {
                $httpRequest = $httpRequest->attach(
                    'photos',
                    file_get_contents($photo->getRealPath()),
                    $photo->getClientOriginalName() ?: "sample_{$idx}.jpg"
                );
            }

            $response = $httpRequest->post("{$this->fastApiUrl}/register", [
                'nim'   => trim($validated['nim']),
                'nama'  => preg_replace('/\s+/', ' ', trim($validated['nama'])),
                'prodi' => preg_replace('/\s+/', ' ', trim($validated['prodi'])),
                'kelas' => preg_replace('/\s+/', ' ', trim($validated['kelas'])),
            ]);

            if ($response->failed()) {
                $detail = $response->json('detail') ?? 'Gagal mendaftarkan wajah di server AI.';
                return response()->json([
                    'success' => false,
                    'message' => $detail,
                ], $response->status());
            }

            return response()->json($response->json());
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Koneksi ke API Face Recognition terputus: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function verifyPose(Request $request)
    {
        $request->validate([
            'photo'           => 'required|image|mimes:jpeg,png,jpg|max:4096',
            'target_pose'     => 'required|in:front,left,right,up,mouth_open',
            'neutral_metrics' => 'nullable|string',
        ]);

        try {
            $file = $request->file('photo');
            $response = Http::timeout(15)
                ->attach(
                    'file',
                    file_get_contents($file->getRealPath()),
                    'pose_check.jpg'
                )
                ->post("{$this->fastApiUrl}/verify-pose", [
                    'target_pose'     => $request->input('target_pose'),
                    'neutral_metrics' => $request->input('neutral_metrics'),
                ]);

            return response()->json($response->json(), $response->status());
        } catch (\Exception $e) {
            return response()->json([
                'valid'   => false,
                'message' => 'Gagal memverifikasi pose ke server AI.',
            ], 500);
        }
    }
}