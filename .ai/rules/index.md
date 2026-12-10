# Rules Index — GENTA feature/sso (Room-Scoped Multi-Tenant)

Peta glob ke file aturan. Setiap file di bawah `.ai/rules/boost/` berlaku untuk path yang cocok dengan glob-nya.

| Globs | File aturan | Deskripsi |
|-------|-------------|-----------|
| `database/migrations/*rooms*` | `.ai/rules/boost/room-scoped.md` | Pembuatan tabel `rooms` |
| `database/migrations/*user_room_roles*` | `.ai/rules/boost/room-scoped.md` | Tabel jembatan akses 4D |
| `database/migrations/*active_room*` | `.ai/rules/boost/room-scoped.md` | Kolom `active_room_id` pada `users` |
| `app/Models/Room.php` | `.ai/rules/boost/room-scoped.md` | Model `Room` |
| `app/Models/User.php` | `.ai/rules/boost/room-scoped.md` | Method room context pada `User` |
| `app/Models/*.php` | `.ai/rules/boost/room-scoped.md` | Global Scope `RoomScope` pada semua model data |
| `app/Http/Middleware/*.php` | `.ai/rules/boost/room-scoped.md` | Middleware `EnsureRoomContext` |
| `app/Policies/*.php` | `.ai/rules/boost/room-scoped.md` | Policy room-scoped authorization |
| `routes/*.php` | `.ai/rules/boost/room-scoped.md` | Struktur route (session-based vs URL prefix) |
| `resources/views/**/*.php` | `.ai/rules/boost/room-scoped.md` | Room switcher + badge room aktif |
| `database/seeders/*.php` | `.ai/rules/boost/room-scoped.md` | Seeder room default + migrasi data existing |
| `tests/**/*Room*` | `.ai/rules/boost/room-scoped.md` | Tes multi-room isolation, context switch, fail-closed |
| `PRD.md`, `ARCHITECTURE.md`, `APP_FLOW.md`, `API.md`, `DATABASE.md`, `SECURITY.md` | `.ai/rules/boost/room-scoped.md` | Dokumentasi sinkron dengan arsitektur room-scoped |
| `.ai/rules/boost/room-scoped.md` | `.ai/rules/boost/room-scoped.md` | Aturan inti arsitektur room-scoped (file ini sendiri) |

**Cabang kerja:** Selalu gunakan branch `feature/sso`. Jangan pernah sentuh `master`/`main` sampai fitur SSO selesai.
