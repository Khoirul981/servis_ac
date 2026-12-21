# Plan: UI Update — Service AC Herlink

Berdasarkan `docs/TEMA_UIUX.md`. Target: terapkan design system baru (hijau khidmat, solid cards, tanpa glassmorphism) ke semua view.

## Scope
- Layout global (`layouts/app.blade.php`)
- Auth (`auth/login.blade.php`)
- Public order (`order/create`, `order/status`, `order/success`)
- Technician (`technician/dashboard`, `show`, `payment`)
- Admin (`admin/dashboard`, `receipt`, `masjids/*`, `users/index`)
- CSS tokens (`resources/css/app.css`) — sudah ada

## Elderly-Friendly Guidance
- Onboarding tooltip on first visit (step-by-step).
- Inline helper text under every input.
- Confirm dialogs for destructive actions.
- Large text (min 16px body), high contrast.
- Breadcrumbs/back button always visible.
- Voice-friendly labels (no jargon).
- App title: "Service AC Herlink".
- Bottom navigation bar (mobile): Beranda, Pesanan, Riwayat, Profil (48px+ tap targets).
- Sticky bottom CTA "Pesan Servis AC" on public pages.
- Large card radio selectors for damage type.
- One-tap WhatsApp/Maps on technician screen.
1. Audit view: identifikasi kelas lama (glassmorphism, emoji, warna lama).
2. Update layout: header bersih, nav, footer.
3. Update login: form card solid.
4. Update order create: single column, card radio selector kerusakan.
5. Update order status/success.
6. Update technician screens: active task card, maps/wa buttons, upload photo.
7. Update admin dashboard: tab status, table comfortable padding.
8. Build assets (`npm run build`).
9. Verifikasi visual + contrast.

## Verification
- `npm run build` sukses
- `php artisan test`
- Manual check mobile/desktop
