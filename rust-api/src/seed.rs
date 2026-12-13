use sqlx::Row;

use crate::{auth::hash_password, db::DbPool};

#[cfg(feature = "mysql")]
const INIT_SQL: &str = include_str!("../migrations/001_init.sql");
#[cfg(feature = "postgres")]
const INIT_SQL: &str = include_str!("../migrations/001_init_pg.sql");

pub async fn run_migrations_and_seed(pool: &DbPool) -> Result<(), Box<dyn std::error::Error>> {
    for stmt in INIT_SQL.split(';') {
        let s = stmt.trim();
        if !s.is_empty() {
            sqlx::query(s).execute(pool).await?;
        }
    }

    #[cfg(feature = "mysql")]
    {
        let has_divisi: i64 = sqlx::query_scalar(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pengurus' AND COLUMN_NAME = 'divisi'",
        )
        .fetch_one(pool)
        .await?;
        if has_divisi == 0 {
            sqlx::query("ALTER TABLE pengurus ADD COLUMN divisi VARCHAR(40) NOT NULL DEFAULT 'anggota'")
                .execute(pool)
                .await?;
        }

        let has_kelas: i64 = sqlx::query_scalar(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pengurus' AND COLUMN_NAME = 'kelas'",
        )
        .fetch_one(pool)
        .await?;
        if has_kelas == 0 {
            sqlx::query("ALTER TABLE pengurus ADD COLUMN kelas VARCHAR(60) NULL")
                .execute(pool)
                .await?;
        }
    }

    #[cfg(feature = "postgres")]
    {
        sqlx::query("ALTER TABLE pengurus ADD COLUMN IF NOT EXISTS divisi VARCHAR(40) NOT NULL DEFAULT 'anggota'")
            .execute(pool)
            .await?;
        sqlx::query("ALTER TABLE pengurus ADD COLUMN IF NOT EXISTS kelas VARCHAR(60) NULL")
            .execute(pool)
            .await?;
    }

    // 1. Seed default users if empty
    let user_count: i64 = sqlx::query_scalar("SELECT COUNT(*) FROM users")
        .fetch_one(pool)
        .await?;

    if user_count == 0 {
        let admin_hash = hash_password("admin123").map_err(|e| e.message)?;
        let panitia_hash = hash_password("panitia123").map_err(|e| e.message)?;
        let ketua_hash = hash_password("ketua123").map_err(|e| e.message)?;

        crate::q!(
            "INSERT INTO users (username, password_hash, nama, role, kelas, aktif) VALUES
             ('admin', ?, 'Super Admin', 'admin', NULL, TRUE),
             ('panitia', ?, 'Ahmad Panitia', 'panitia', NULL, TRUE),
             ('ketua1', ?, 'Budi Ketua', 'ketua_kelas', 'XII IPA 1', TRUE)"
        )
        .bind(&admin_hash)
        .bind(&panitia_hash)
        .bind(&ketua_hash)
        .execute(pool)
        .await?;
        tracing::info!("Seeded default users (admin, panitia, ketua1)");
    }

    // 2. Seed dashboard singleton
    let dash_count: i64 = sqlx::query_scalar("SELECT COUNT(*) FROM dashboard_settings WHERE id = 1")
        .fetch_one(pool)
        .await?;

    if dash_count == 0 {
        sqlx::query(
            "INSERT INTO dashboard_settings
             (id, nama_organisasi, motto, deskripsi, kontak_email, kontak_telepon, kontak_whatsapp, kontak_instagram, kontak_alamat, register_terbuka, show_masukan)
             VALUES (1, 'Organisasi Kurma', 'Bersama Meraih Ridho Allah',
                     'Wadah pembinaan keislaman, pengajian malam, dan kegiatan dakwah siswa yang mengedepankan adab, ilmu, dan ukhuwah.',
                     'kurma@sekolah.sch.id', '0812-3456-7890', '081234567890', '@kurma_official', 'Masjid Al-Ikram, Kompleks Sekolah', FALSE, TRUE)"
        )
        .execute(pool)
        .await?;
    }

    // 3. Seed featured Pengajian Malam Kelas X Putri with 1 Pemateri + 4 Pendamping per spatial room
    let rooms_v2 = serde_json::json!([
        {"namaRuang": "221", "lantai": "Lantai 2", "kelas": ["PPLG X-1", "HTL X-1"], "pemateri": "Ust. Ibrahim, Lc.", "pendamping": "Ahmad Fauzan, Rayhan Ramadhan, Bilal Hakim, Fajar Maulana", "pendampingList": ["Ahmad Fauzan", "Rayhan Ramadhan", "Bilal Hakim", "Fajar Maulana"]},
        {"namaRuang": "222", "lantai": "Lantai 2", "kelas": ["DKV X-1", "DKV X-2"], "pemateri": "Ustzh. Siti Rahma, M.Pd.", "pendamping": "Nadia Rahmawati, Salma Azzahra, Amina Zahra, Hanifah Putri", "pendampingList": ["Nadia Rahmawati", "Salma Azzahra", "Amina Zahra", "Hanifah Putri"]},
        {"namaRuang": "223", "lantai": "Lantai 2", "kelas": ["DKV X-3", "PPLG X-2", "TJKT X-2"], "pemateri": "Ust. Salim Al-Hafidz", "pendamping": "Muhammad Al-Fathir, Rizky Pratama, Zaid Al-Harits, Daffa Pratama", "pendampingList": ["Muhammad Al-Fathir", "Rizky Pratama", "Zaid Al-Harits", "Daffa Pratama"]},
        {"namaRuang": "210", "lantai": "Lantai 2", "kelas": ["SUSULAN"], "pemateri": "Ust. Farhan Kamil", "pendamping": "Siti Nurhaliza, Khadijah Nabila, Aisyah Humaira, Zahra Salsabila", "pendampingList": ["Siti Nurhaliza", "Khadijah Nabila", "Aisyah Humaira", "Zahra Salsabila"]},
        {"namaRuang": "402", "lantai": "Lantai 4", "kelas": ["KLN X-2", "PPLG X-3"], "pemateri": "Ustzh. Aisyah Zahra, S.Ag.", "pendamping": "Aisyah Humaira, Nadia Rahmawati, Hanifah Putri, Zahra Salsabila", "pendampingList": ["Aisyah Humaira", "Nadia Rahmawati", "Hanifah Putri", "Zahra Salsabila"]},
        {"namaRuang": "403", "lantai": "Lantai 4", "kelas": ["KLN X-1", "PPLG X-4"], "pemateri": "Ust. Ali Hassan, Lc.", "pendamping": "Yusuf Rahman, Daffa Pratama, Bilal Hakim, Fajar Maulana", "pendampingList": ["Yusuf Rahman", "Daffa Pratama", "Bilal Hakim", "Fajar Maulana"]},
        {"namaRuang": "219", "lantai": "Lantai 2", "kelas": ["PMN X-2"], "pemateri": "Ustzh. Khadijah Nabila", "pendamping": "Siti Nurhaliza, Salma Azzahra, Amina Zahra, Khadijah Nabila", "pendampingList": ["Siti Nurhaliza", "Salma Azzahra", "Amina Zahra", "Khadijah Nabila"]},
        {"namaRuang": "220", "lantai": "Lantai 2", "kelas": ["PMN X-1"], "pemateri": "Ustzh. Fatimah Az-Zahra", "pendamping": "Nadia Rahmawati, Aisyah Humaira, Zahra Salsabila, Hanifah Putri", "pendampingList": ["Nadia Rahmawati", "Aisyah Humaira", "Zahra Salsabila", "Hanifah Putri"]},
        {"namaRuang": "317", "lantai": "Lantai 3", "kelas": ["MPLB X-1"], "pemateri": "Ust. Mahmuddin, S.Pd.I.", "pendamping": "Ahmad Fauzan, Zaid Al-Harits, Rizky Pratama, Yusuf Rahman", "pendampingList": ["Ahmad Fauzan", "Zaid Al-Harits", "Rizky Pratama", "Yusuf Rahman"]},
        {"namaRuang": "318", "lantai": "Lantai 3", "kelas": ["HTL X-2", "TJKT X-1"], "pemateri": "Ustzh. Nadia Munawarah", "pendamping": "Salma Azzahra, Siti Nurhaliza, Amina Zahra, Rayhan Ramadhan", "pendampingList": ["Salma Azzahra", "Siti Nurhaliza", "Amina Zahra", "Rayhan Ramadhan"]}
    ]);

    let spatial_count: i64 = sqlx::query_scalar(
        "SELECT COUNT(*) FROM pengajian WHERE tema = 'Pengajian Malam Kelas X Putri'",
    )
    .fetch_one(pool)
    .await?;

    if spatial_count == 0 {
        let rooms = rooms_v2.clone();

        let kelas_list = serde_json::json!([
            "PPLG X-1", "PPLG X-2", "PPLG X-3", "PPLG X-4",
            "DKV X-1", "DKV X-2", "DKV X-3",
            "TJKT X-1", "TJKT X-2",
            "HTL X-1", "HTL X-2",
            "KLN X-1", "KLN X-2",
            "PMN X-1", "PMN X-2",
            "MPLB X-1", "SUSULAN"
        ]);

        let pid_sp = crate::exec_insert_id!(
            pool,
            "INSERT INTO pengajian (tanggal, tema, lokasi, status, daftar_kelas_json, jadwal_json, panitia_json, petugas_json, pendamping_json, pembimbing_json, pembagian_ruang_json, foto_json, catatan)
             VALUES ('2026-12-18', 'Pengajian Malam Kelas X Putri', 'Gedung Utama (Lt. 2, 3 & 4)', 'upcoming', ?, ?, ?, ?, ?, ?, ?, '[]', 'Siswa menempati ruangan sesuai rombel masing-masing 15 menit sebelum acara dimulai.')",
            kelas_list.to_string(),
            serde_json::json!([
                {"waktu": "19.15", "kegiatan": "Registrasi & Penempatan Ruangan", "keterangan": "Masuk sesuai nomor ruang (210–403)"},
                {"waktu": "19.30", "kegiatan": "Pembukaan & Tilawah Al-Quran", "keterangan": "Dipandu dari ruang sentral"},
                {"waktu": "19.50", "kegiatan": "Kajian Inti: Akhlak & Kemuliaan Penuntut Ilmu", "keterangan": "Materi bersama pendamping kelas"},
                {"waktu": "20.45", "kegiatan": "Refleksi, Tanya Jawab & Doa Penutup", "keterangan": ""}
            ]).to_string(),
            serde_json::json!([
                {"nama": "Muhammad Al-Fathir", "kelas": "XI PPLG 1", "jabatan": "Ketua Kurma"},
                {"nama": "Siti Nurhaliza", "kelas": "XI DKV 1", "jabatan": "Bagian Harian"}
            ]).to_string(),
            serde_json::json!([
                {"nama": "Rayhan Ramadhan", "kelas": "XI PPLG 2", "tugas": "Koordinator Ruangan"},
                {"nama": "Nadia Rahmawati", "kelas": "XI MPLB 1", "tugas": "Dokumentasi & Media"}
            ]).to_string(),
            serde_json::json!([{"nama": "Ustzh. Siti Rahma, S.Pd", "jabatan": "Pembina Putri"}]).to_string(),
            serde_json::json!([{"nama": "Ust. Ali Hassan, Lc.", "jabatan": "Penceramah Utama"}]).to_string(),
            rooms.to_string(),
        )?;

        let gt_sp_count: i64 = crate::q_scalar!(i64, "SELECT COUNT(*) FROM gelar_terpal WHERE pengajian_id = ?")
            .bind(pid_sp)
            .fetch_one(pool)
            .await?;
        if gt_sp_count == 0 {
            crate::q!(
                "INSERT INTO gelar_terpal (pengajian_id, tanggal, tema, tanggal_hari, kelas, lokasi, pendamping_json, pembimbing_json, panitia_json, petugas_json, foto_json, catatan, status)
                 VALUES (?, '2026-12-18', 'Pengajian Malam Kelas X Putri', 'Jumat, 18 Desember 2026', 'PPLG X-1 & HTL X-1', 'Ruang 221 (Lantai 2)', ?, ?, ?, ?, '[]', 'Harap membawa alat tulis dan Al-Quran', 'upcoming')"
            )
            .bind(pid_sp)
            .bind(serde_json::json!([{"nama": "Ust. Ibrahim", "jabatan": "Pendamping Ruang 221"}]).to_string())
            .bind(serde_json::json!([{"nama": "Ust. Ali Hassan", "jabatan": "Pembimbing"}]).to_string())
            .bind(serde_json::json!([{"nama": "Muhammad Al-Fathir", "jabatan": "Ketua Kurma"}]).to_string())
            .bind(serde_json::json!([{"nama": "Rayhan Ramadhan", "tugas": "Peralatan Ruang"}]).to_string())
            .execute(pool)
            .await?;
        }
    } else {
        #[cfg(feature = "mysql")]
        let cur_json: Option<String> = sqlx::query_scalar(
            "SELECT CAST(pembagian_ruang_json AS CHAR) FROM pengajian WHERE tema = 'Pengajian Malam Kelas X Putri' LIMIT 1",
        )
        .fetch_optional(pool)
        .await?
        .flatten();
        #[cfg(feature = "postgres")]
        let cur_json: Option<String> = sqlx::query_scalar(
            "SELECT pembagian_ruang_json::TEXT FROM pengajian WHERE tema = 'Pengajian Malam Kelas X Putri' LIMIT 1",
        )
        .fetch_optional(pool)
        .await?
        .flatten();
        if let Some(txt) = cur_json {
            if !txt.contains("\"pemateri\"") {
                crate::q!(
                    "UPDATE pengajian SET pembagian_ruang_json = ? WHERE tema = 'Pengajian Malam Kelas X Putri'",
                )
                .bind(rooms_v2.to_string())
                .execute(pool)
                .await?;
            }
        }
    }

    // 4. Seed / upgrade hierarchical Pengurus (Ketua, Wakil, Media, Pendakwah, Harian, Anggota)
    let has_divisi_media: i64 = sqlx::query_scalar("SELECT COUNT(*) FROM pengurus WHERE divisi = 'media'")
        .fetch_one(pool)
        .await?;
    if has_divisi_media == 0 {
        sqlx::query("DELETE FROM pengurus").execute(pool).await?;
        sqlx::query(
            "INSERT INTO pengurus (nama, jabatan, divisi, kelas, foto, urutan) VALUES
             ('Muhammad Al-Fathir', 'Ketua Kurma', 'ketua', 'XII PPLG 1', '', 1),
             ('Ahmad Fauzan', 'Wakil Ketua Kurma', 'wakil', 'XII TJKT 1', '', 2),
             ('Nadia Rahmawati', 'Koordinator Bagian Media', 'media', 'XI DKV 1', '', 10),
             ('Rizky Pratama', 'Desain & Publikasi', 'media', 'XI DKV 2', '', 11),
             ('Salma Azzahra', 'Dokumentasi Visual', 'media', 'X DKV 1', '', 12),
             ('Ust. Ali Hassan / Farhan', 'Koordinator Bagian Pendakwah', 'pendakwah', 'XII PPLG 2', '', 20),
             ('Khadijah Nabila', 'Tim Materi & Tilawah', 'pendakwah', 'XI KLN 1', '', 21),
             ('Yusuf Rahman', 'MC & Pengisi Kajian', 'pendakwah', 'XI HTL 1', '', 22),
             ('Siti Nurhaliza', 'Koordinator Bagian Harian', 'harian', 'XII MPLB 1', '', 30),
             ('Zaid Al-Harits', 'Sekretaris & Administrasi', 'harian', 'XI PPLG 1', '', 31),
             ('Aisyah Humaira', 'Bendahara & Perlengkapan', 'harian', 'XI PMN 1', '', 32),
             ('Fajar Maulana', 'Anggota Aktif', 'anggota', 'X PPLG 1', '', 40),
             ('Amina Zahra', 'Anggota Aktif', 'anggota', 'X DKV 2', '', 41),
             ('Daffa Pratama', 'Anggota Aktif', 'anggota', 'X TJKT 1', '', 42),
             ('Hanifah Putri', 'Anggota Aktif', 'anggota', 'X HTL 1', '', 43),
             ('Bilal Hakim', 'Anggota Aktif', 'anggota', 'X KLN 1', '', 44),
             ('Zahra Salsabila', 'Anggota Aktif', 'anggota', 'X PMN 1', '', 45)"
        )
        .execute(pool)
        .await?;
    }

    // 5. Seed Sumbangan if empty
    let sumbangan_count: i64 = sqlx::query_scalar("SELECT COUNT(*) FROM sumbangan")
        .fetch_one(pool)
        .await?;
    if sumbangan_count == 0 {
        sqlx::query(
            "INSERT INTO sumbangan (nama, nominal, tipe, tanggal) VALUES
             ('Hamba Allah — XII IPA 1', 250000, 'Infaq', '2026-12-10'),
             ('Keluarga Besar XI IPS 2', 150000, 'Takziah', '2026-12-09'),
             ('Kas Angkatan 2026', 500000, 'Acara', '2026-12-08')"
        )
        .execute(pool)
        .await?;
    }

    // 6. Seed Piket if empty
    let piket_count: i64 = sqlx::query_scalar("SELECT COUNT(*) FROM piket_jadwal")
        .fetch_one(pool)
        .await?;
    if piket_count == 0 {
        crate::q!(
            "INSERT INTO piket_jadwal (tanggal, petugas_json) VALUES
             ('2026-12-14', ?),
             ('2026-12-15', ?)"
        )
        .bind(serde_json::json!([
            {"nis": "12409812", "nama": "Rayhan Ramadhan", "rombel": "XI PPLG 1", "rayon": "Cicurug 3", "gender": "Ikhwan", "tugas": "Pel & Karpet Utama"},
            {"nis": "12409845", "nama": "Aisyah Humaira", "rombel": "XI PPLG 2", "rayon": "Tajur 1", "gender": "Akhwat", "tugas": "Area Akhwat & Mukena"}
        ]).to_string())
        .bind(serde_json::json!([
            {"nis": "12410021", "nama": "Fauzan Kamil", "rombel": "X TJKT 1", "rayon": "Wikrama 2", "gender": "Ikhwan", "tugas": "Tempat Wudhu & Teras"}
        ]).to_string())
        .execute(pool)
        .await?;
    }

    // 7. Seed Absensi & Dates if empty
    let abs_count: i64 = sqlx::query_scalar("SELECT COUNT(*) FROM absensi_siswa")
        .fetch_one(pool)
        .await?;
    if abs_count == 0 {
        sqlx::query(
            "INSERT INTO absensi_siswa (nama, kelas, rombel, rayon, gender, h1, h2, h3, h4, h5) VALUES
             ('Ahmad Rifai', 'XI', 'PPLG 1', 'Cicurug 1', 'L', TRUE, TRUE, TRUE, FALSE, FALSE),
             ('Siti Salma', 'XI', 'PPLG 1', 'Tajur 2', 'P', TRUE, TRUE, TRUE, TRUE, FALSE),
             ('Daffa Pratama', 'X', 'TJKT 1', 'Wikrama 1', 'L', TRUE, FALSE, TRUE, FALSE, FALSE)"
        )
        .execute(pool)
        .await?;
    }

    let setting_count: i64 = sqlx::query_scalar("SELECT COUNT(*) FROM app_settings WHERE setting_key = 'absensi_tanggal'")
        .fetch_one(pool)
        .await?;
    if setting_count == 0 {
        crate::q!("INSERT INTO app_settings (setting_key, setting_value_json) VALUES ('absensi_tanggal', ?)")
            .bind(serde_json::json!(["2026-12-07", "2026-12-08", "2026-12-09", "2026-12-10", "2026-12-11"]).to_string())
            .execute(pool)
            .await?;
    }

    // 8. Seed Dakwah & Masukan if empty
    let dakwah_count: i64 = sqlx::query_scalar("SELECT COUNT(*) FROM dakwah_posts")
        .fetch_one(pool)
        .await?;
    if dakwah_count == 0 {
        sqlx::query(
            "INSERT INTO dakwah_posts (judul, pemateri, deskripsi, youtube_id, tanggal) VALUES
             ('Menjaga Hati dengan Al-Quran', 'Ust. Ali Hassan', 'Renungan singkat tentang ketenangan batin melalui tadabbur ayat-ayat pilihan setiap malam.', 'oV87CfmOTtY', '2026-12-11'),
             ('Ukhuwah Islamiyah di Lingkungan Pelajar', 'Ust. Ibrahim', 'Bagaimana adab bersahabat dan saling mengingatkan dalam kebaikan di lingkungan sekolah.', 'oV87CfmOTtY', '2026-12-05')"
        )
        .execute(pool)
        .await?;
    }

    let masukan_count: i64 = sqlx::query_scalar("SELECT COUNT(*) FROM masukan")
        .fetch_one(pool)
        .await?;
    if masukan_count == 0 {
        sqlx::query(
            "INSERT INTO masukan (nama, rombel, masukan, tanggal, is_visible) VALUES
             ('Fajar Maulana', 'XI PPLG 1', 'Mohon penambahan kipas angin di area serambi belakang saat pengajian malam berlangsung.', '2026-12-10', TRUE),
             ('Amina Zahra', 'XII DKV 2', 'Sangat terbantu dengan pembagian terpal per kelas yang sekarang lebih tertib.', '2026-12-08', TRUE)"
        )
        .execute(pool)
        .await?;
    }

    let _check = sqlx::query("SELECT 1").fetch_one(pool).await?;
    let _: i32 = _check.get(0);

    Ok(())
}
