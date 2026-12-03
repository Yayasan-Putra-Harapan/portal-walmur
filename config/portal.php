<?php

return [
    // Nilai kolom role user di MDM untuk superadmin (pengatur plotting admin portal).
    // Boleh lebih dari satu, dipisah koma.
    'role_superadmin' => env('MDM_ROLE_SUPERADMIN', 'superadmin,super_admin'),
        // berapa lama catatan disimpan sebelum dihapus oleh portal:bersihkan
    'simpan_audit_hari' => (int) env('PORTAL_SIMPAN_AUDIT_HARI', 365),
    'simpan_percobaan_hari' => (int) env('PORTAL_SIMPAN_PERCOBAAN_HARI', 30),

    // Content-Security-Policy: bawaan hanya aktif di produksi (Vite dev memakai skrip inline)
    'csp' => (bool) env('PORTAL_CSP', env('APP_ENV') === 'production'),
];