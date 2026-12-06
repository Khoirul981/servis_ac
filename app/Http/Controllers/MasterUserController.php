<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class MasterUserController extends Controller
{
    /**
     * Daftar Pengguna (Teknisi & Admin).
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("CASE WHEN role = 'admin' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->get();

        return view('admin.users.index', compact('users', 'search'));
    }

    /**
     * Tambah Akun Teknisi / Admin Baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^(08|628|\+628)[0-9]{8,12}$/', 'unique:users,phone'],
            'role' => ['required', 'in:admin,technician'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'name.required' => 'Nama lengkap petugas wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Alamat email sudah terdaftar pada pengguna lain.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.unique' => 'Nomor WhatsApp sudah terdaftar pada pengguna lain.',
            'phone.regex' => 'Format nomor WhatsApp harus berupa angka saja, diawali 08 (10–14 digit) atau 628 (11–15 digit). Contoh: 081234567890.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        $cleanPhone = preg_replace('/[^0-9]/', '', (string) $request->input('phone'));
        if (str_starts_with($cleanPhone, '628')) {
            $cleanPhone = '08' . substr($cleanPhone, 3);
        }

        $createdUser = User::create([
            'name' => trim($request->input('name')),
            'email' => trim($request->input('email')),
            'phone' => $cleanPhone,
            'role' => $request->input('role'),
            'password' => Hash::make($request->input('password')),
        ]);

        $roleText = $createdUser->role === User::ROLE_ADMIN ? 'Admin Pengelola' : 'Teknisi Lapangan';
        ActivityLog::record(
            category: ActivityLog::CATEGORY_MASTER,
            action: 'user.created',
            title: 'Menambahkan akun petugas baru',
            description: "Peran: {$roleText} • Email: {$createdUser->email} • No. WA: {$createdUser->phone}.",
            subjectLabel: "Akun Petugas • {$createdUser->name}",
        );

        return back()->with('success', "Petugas baru ({$request->input('name')}) berhasil ditambahkan.");
    }

    /**
     * Perbarui Data Akun Petugas.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email,' . $user->id],
            'phone' => ['required', 'string', 'regex:/^(08|628|\+628)[0-9]{8,12}$/', 'unique:users,phone,' . $user->id],
            'role' => ['required', 'in:admin,technician'],
            'password' => ['nullable', 'string', 'min:6'],
        ], [
            'name.required' => 'Nama lengkap petugas wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Alamat email sudah terdaftar pada pengguna lain.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.unique' => 'Nomor WhatsApp sudah terdaftar pada pengguna lain.',
            'phone.regex' => 'Format nomor WhatsApp harus berupa angka saja, diawali 08 (10–14 digit) atau 628 (11–15 digit). Contoh: 081234567890.',
            'password.min' => 'Kata sandi minimal 6 karakter jika ingin diubah.',
        ]);

        $cleanPhone = preg_replace('/[^0-9]/', '', (string) $validated['phone']);
        if (str_starts_with($cleanPhone, '628')) {
            $cleanPhone = '08' . substr($cleanPhone, 3);
        }

        $payload = [
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'phone' => $cleanPhone,
            'role' => $validated['role'],
        ];

        $passwordChanged = ! empty($validated['password']);
        if ($passwordChanged) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        $roleText = $user->role === User::ROLE_ADMIN ? 'Admin Pengelola' : 'Teknisi Lapangan';
        $passwordNote = $passwordChanged ? ' • Kata sandi ikut diperbarui' : '';
        ActivityLog::record(
            category: ActivityLog::CATEGORY_MASTER,
            action: 'user.updated',
            title: 'Memperbarui data akun petugas',
            description: "Peran: {$roleText} • Email: {$user->email} • No. WA: {$user->phone}{$passwordNote}.",
            subjectLabel: "Akun Petugas • {$user->name}",
        );

        return back()->with('success', "Data akun petugas {$user->name} berhasil diperbarui.");
    }

    /**
     * Hapus Akun Petugas.
     */
    public function destroy(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        if (auth()->id() === $user->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif digunakan.');
        }

        $name = $user->name;
        $email = $user->email;
        $roleText = $user->role === User::ROLE_ADMIN ? 'Admin Pengelola' : 'Teknisi Lapangan';
        $user->delete();

        ActivityLog::record(
            category: ActivityLog::CATEGORY_MASTER,
            action: 'user.deleted',
            title: 'Menghapus akun petugas',
            description: "Akun {$name} ({$roleText} • {$email}) dihapus oleh Admin.",
            subjectLabel: "Akun Petugas • {$name}",
        );

        return back()->with('success', "Akun petugas {$name} berhasil dihapus.");
    }
}
