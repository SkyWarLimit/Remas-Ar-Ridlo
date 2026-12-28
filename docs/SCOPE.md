\# Ruang Lingkup MVP — Web Remas Ar-Ridlo



\## Target

\- Uji coba perdana: Ramadan 2027 (Februari 2027).

\- Arsitektur: Laravel + Inertia.js + Vue 3 + Tailwind CSS (Desktop-first \& responsif mobile), Supabase (khusus PostgreSQL).



\## Masuk MVP (Fase 1 — 11 Tabel Inti)

1\. `users`: Autentikasi staf \& RBAC (`system\_admin`, `operator`, `pengawas`) + nonaktif akun via `is\_active`.

2\. `periods`: Periode tahunan (`ramadan` / `idul\_adha`). Nominal `beras\_per\_jiwa`, `uang\_per\_jiwa`, dan `fidyah\_per\_hari` diinput manual oleh admin di `settings` saat edaran resmi turun.

3\. `zakat\_transactions` \& `zakat\_transaction\_items` (Opsi A): 5 kategori (`zakat\_fitrah`, `zakat\_mal`, `fidyah`, `infaq`, `sedekah`), kolom referensi buku besar fisik (`ledger\_ref`), `receipt\_code` terbit saat status `verified`, kuitansi `wa.me` \& cetak PDF, serta Papan Rekap Live (memisahkan `kg` \& `Rp`, tanpa nomor HP \& RT/RW).

4\. `takjil\_donations`: Slot 30 hari Ramadan, mendukung multi-donatur di hari yang sama (tanpa `UQ` di `ramadan\_day`).

5\. `letters` \& `app\_settings`: Generator surat otomatis \& arsip PDF; format \& aturan reset penomoran surat diatur fleksibel lewat panel admin di `app\_settings`.

6\. `routine\_schedules`: Jadwal rutin mingguan (`pengajian\_ahad\_subuh`, `pengajian\_ahad\_maghrib`, `khotib\_jumat`).

7\. `events` \& `event\_sessions`: Pengumuman Hari Besar Islam beserta slot sub-acara/rundown tambahan (opsional 0+ sesi).

8\. `activity\_logs`: Jejak audit append-only (tanpa `updated\_at`) \& mekanisme soft delete untuk transaksi.



\## Ditunda ke Fase 2

\- Master penerima zakat (`mustahik`) \& riwayat distribusi.

\- Modul Qurban (`qurban\_animals`, `qurban\_participants`, kupon daging).

\- WhatsApp API berbayar, offline-sync penuh, aplikasi mobile native.



\## Catatan Menunggu Data Lapangan \[L1]

\- Pengecekan kesesuaian kolom form kertas asli zakat masjid.

\- Nominal `uang\_per\_jiwa` \& `fidyah\_per\_hari` menunggu edaran resmi (diinput admin lewat panel pengaturan).

\- Pola final penomoran surat dari arsip lama (diatur lewat panel admin di `app\_settings`).

