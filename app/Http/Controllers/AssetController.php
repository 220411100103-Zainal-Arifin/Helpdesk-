<?php
namespace App\Http\Controllers;

use App\Models\Asset;
use Illuminate\Http\Request;

class AssetController extends Controller
{
    private const RULES = [
        'name' => 'required|string|max:100',
        'type' => 'required|in:PC,Printer,Access Point,Switch,CCTV,Lainnya',
        'location' => 'required|string|max:100',
        'ip_address' => 'nullable|ipv4',
    ];

    public function index()
    {
        return view('assets.index', ['assets' => Asset::withCount('tickets')->orderBy('name')->paginate(12)]);
    }

    public function store(Request $request)
    {
        $asset = Asset::create($request->validate(self::RULES));

        return redirect()->route('assets.show', $asset)->with('success', 'Aset ditambahkan.');
    }

    public function show(Request $request, Asset $asset)
    {
        // riwayat mengikuti hak lihat tiket
        $tickets = $asset->tickets()->visibleTo($request->user())->latest()->get();

        return view('assets.show', compact('asset', 'tickets'));
    }

    public function update(Request $request, Asset $asset)
    {
        $asset->fill($request->validate(self::RULES));

        // IP berubah: status lama tidak berlaku
        if ($asset->isDirty('ip_address')) {
            $asset->forceFill(['is_online' => null, 'fail_count' => 0, 'last_checked_at' => null]);
        }

        $asset->save();

        return back()->with('success', 'Aset diperbarui.');
    }
}
