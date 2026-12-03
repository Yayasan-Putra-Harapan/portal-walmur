<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\Informasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BerandaAdminController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $admin = $request->user('admin');
        $yayasan = $admin->peran === 'admin_yayasan';

        // informasi yang terlihat oleh admin ini (sama dengan aturan daftar informasi)
        $terlihat = Informasi::query()
            ->when(! $yayasan, fn ($q) => $q->whereIn('jenjang_sasaran', [$admin->jenjang, Informasi::SEMUA]));

        return Inertia::render('Admin/Beranda', [
            'admin' => $admin->only(['nama', 'email', 'peran', 'jenjang']),
            'ringkasan' => [
                'informasi' => (clone $terlihat)->count(),
                'milik_saya' => Informasi::where('owner_admin_id', $admin->getKey())->count(),
                'agenda' => (clone $terlihat)->whereNotNull('tanggal')->whereDate('tanggal', '>=', today())->count(),
                'admin_aktif' => $yayasan ? AdminUser::where('aktif', true)->whereIn('peran', [AdminUser::YAYASAN, AdminUser::JENJANG])->count() : null,
            ],
            'terbaru' => (clone $terlihat)
                ->latest('created_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
                ->map(fn (Informasi $i) => [
                    'id' => $i->id,
                    'judul' => $i->judul,
                    'jenjang' => $i->jenjang_sasaran,
                    'dibuat' => $i->created_at?->toIso8601String(),
                    'bisa_kelola' => Gate::forUser($admin)->allows('kelola', $i),
                ])
                ->all(),
        ]);
    }
}
