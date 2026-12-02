<?php

namespace App\Http\Controllers;

use App\Models\Image;
use App\Services\CbirService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Exception;

class ImageController extends Controller
{
    protected CbirService $cbir;

    public function __construct(CbirService $cbir)
    {
        $this->cbir = $cbir;
    }

    // Menampilkan daftar gambar
    public function index()
    {
        $images = Image::latest()->get();

        return view('images.index', compact('images'));
    }

    // Halaman tambah gambar
    public function create()
    {
        return view('images.create');
    }

    // Menyimpan gambar baru
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'image' => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $path = $request->file('image')->store('images', 'public');

        try {
            $realPath = Storage::disk('public')->path($path);

            $features = $this->cbir->extractFeatures(
                $realPath,
                $request->file('image')->getClientOriginalName()
            );

            Image::create([
                'name' => $request->name,
                'description' => $request->description,
                'image_path' => $path,
                'features' => $features,
            ]);

            return redirect()
                ->route('images.index')
                ->with('success', 'Gambar berhasil ditambahkan dan fitur berhasil diekstrak.');

        } catch (Exception $e) {
            Storage::disk('public')->delete($path);

            return back()
                ->withInput()
                ->with('error', 'Gagal memproses gambar: ' . $e->getMessage());
        }
    }

    // Detail gambar
    public function show(Image $image)
    {
        return view('images.show', compact('image'));
    }

    // Halaman edit gambar
    public function edit(Image $image)
    {
        return view('images.edit', compact('image'));
    }

    // Memperbarui gambar
    public function update(Request $request, Image $image)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $data = [
            'name' => $request->name,
            'description' => $request->description,
        ];

        $newPath = null;

        if ($request->hasFile('image')) {
            $newPath = $request->file('image')->store('images', 'public');

            try {
                $realPath = Storage::disk('public')->path($newPath);

                $data['features'] = $this->cbir->extractFeatures(
                    $realPath,
                    $request->file('image')->getClientOriginalName()
                );

                $oldPath = $image->image_path;
                $data['image_path'] = $newPath;

                $image->update($data);

                Storage::disk('public')->delete($oldPath);

            } catch (Exception $e) {
                Storage::disk('public')->delete($newPath);

                return back()
                    ->withInput()
                    ->with('error', 'Gagal memproses gambar baru: ' . $e->getMessage());
            }
        } else {
            $image->update($data);
        }

        return redirect()
            ->route('images.index')
            ->with('success', 'Data gambar berhasil diperbarui.');
    }

    // Menghapus gambar
    public function destroy(Image $image)
    {
        Storage::disk('public')->delete($image->image_path);

        $image->delete();

        return redirect()
            ->route('images.index')
            ->with('success', 'Gambar berhasil dihapus.');
    }

    // Halaman pencarian
    public function searchForm()
    {
        return view('images.search');
    }

    // Proses pencarian gambar CBIR
    public function search(Request $request)
    {
        $request->validate([
            'query_image' => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $file = $request->file('query_image');

        try {
            $queryFeatures = $this->cbir->extractFeatures(
                $file->getRealPath(),
                $file->getClientOriginalName()
            );

            $images = Image::whereNotNull('features')->get();

            $results = [];

            foreach ($images as $image) {
                $features = $image->features;

                if (!is_array($features) || empty($features)) {
                    continue;
                }

                $score = $this->cbir->cosineSimilarity(
                    $queryFeatures,
                    $features
                );

                $results[] = [
                    'image' => $image,
                    'score' => $score,
                    'label' => $this->labelKemiripan($score),
                ];
            }

            // Urutkan dari gambar paling mirip
            usort($results, function ($a, $b) {
                return $b['score'] <=> $a['score'];
            });

            // Ambil maksimal 10 gambar
            $results = array_slice($results, 0, 10);

            $mime = $file->getMimeType();
            $queryPreview = 'data:' . $mime . ';base64,' .
                base64_encode(file_get_contents($file->getRealPath()));

            return view('images.results', compact(
                'results',
                'queryPreview'
            ));

        } catch (Exception $e) {
            return back()->with(
                'error',
                'Pencarian gagal: ' . $e->getMessage()
            );
        }
    }

    // Ekstraksi ulang fitur semua gambar
    public function reindex()
    {
        $images = Image::all();
        $success = 0;
        $failed = 0;

        foreach ($images as $image) {
            try {
                $realPath = Storage::disk('public')->path(
                    $image->image_path
                );

                $features = $this->cbir->extractFeatures(
                    $realPath,
                    basename($image->image_path)
                );

                $image->update([
                    'features' => $features,
                ]);

                $success++;

            } catch (Exception $e) {
                $failed++;
            }
        }

        return redirect()
            ->route('images.index')
            ->with(
                'success',
                "Reindex selesai. Berhasil: {$success}, Gagal: {$failed}."
            );
    }

    // Memberikan label kemiripan
    private function labelKemiripan(float $score): string
    {
        if ($score >= 0.90) {
            return 'Sangat Mirip';
        } elseif ($score >= 0.75) {
            return 'Mirip';
        } elseif ($score >= 0.50) {
            return 'Cukup Mirip';
        }

        return 'Kurang Mirip';
    }
}