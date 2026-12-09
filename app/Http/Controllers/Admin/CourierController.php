<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class CourierController extends Controller
{
    public function index()
    {
        $couriers = User::where('role', 'kurir')
            ->withCount([
                'assignedDeliveries as active_deliveries_count' => fn ($q) => $q->whereIn('order_status', ['baru', 'diproses', 'dikirim']),
                'assignedDeliveries as completed_deliveries_count' => fn ($q) => $q->where('order_status', 'selesai'),
                'assignedDeliveries as rated_deliveries_count' => fn ($q) => $q->whereNotNull('courier_rating'),
            ])
            ->withAvg([
                'assignedDeliveries as avg_courier_rating' => fn ($q) => $q->whereNotNull('courier_rating'),
            ], 'courier_rating')
            ->with([
                'assignedDeliveries' => fn ($q) => $q
                    ->whereNotNull('courier_rating')
                    ->orderByDesc('updated_at')
                    ->limit(25),
            ])
            ->orderBy('id', 'desc')
            ->get();

        return view('admin.kurir.index', compact('couriers'));
    }

    public function create()
    {
        $courier = null;
        return view('admin.kurir.form', compact('courier'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'phone' => ['required', 'string', 'regex:/^[0-9]{10,15}$/'],
            'vehicle_type' => 'required|in:motor,mobil',
            'password' => 'required|string|min:6|max:100',
            'is_active' => 'nullable|boolean',
        ], [
            'phone.regex' => 'Nomor WhatsApp hanya boleh angka (10-15 digit).',
            'email.unique' => 'Email ini sudah terdaftar pada akun lain.',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'vehicle_type' => $validated['vehicle_type'],
            'password' => Hash::make($validated['password']),
            'role' => 'kurir',
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.kurir.index')->with('success', 'Akun kurir baru berhasil ditambahkan!');
    }

    public function edit($id)
    {
        $courier = User::where('role', 'kurir')->findOrFail($id);
        return view('admin.kurir.form', compact('courier'));
    }

    public function update(Request $request, $id)
    {
        $courier = User::where('role', 'kurir')->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($courier->id)],
            'phone' => ['required', 'string', 'regex:/^[0-9]{10,15}$/'],
            'vehicle_type' => 'required|in:motor,mobil',
            'password' => 'nullable|string|min:6|max:100',
            'is_active' => 'nullable|boolean',
        ], [
            'phone.regex' => 'Nomor WhatsApp hanya boleh angka (10-15 digit).',
        ]);

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'vehicle_type' => $validated['vehicle_type'],
            'is_active' => $request->boolean('is_active', false),
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $courier->update($updateData);

        return redirect()->route('admin.kurir.index')->with('success', 'Data kurir berhasil diperbarui!');
    }

    public function toggleActive($id)
    {
        $courier = User::where('role', 'kurir')->findOrFail($id);
        $courier->update(['is_active' => !$courier->is_active]);

        $statusLabel = $courier->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return redirect()->route('admin.kurir.index')->with('success', "Kurir {$courier->name} berhasil {$statusLabel}.");
    }

    public function destroy($id)
    {
        $courier = User::where('role', 'kurir')->findOrFail($id);
        $courier->delete();

        return redirect()->route('admin.kurir.index')->with('success', 'Akun kurir berhasil dihapus.');
    }
}

