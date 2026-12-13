use axum::{
    extract::{Multipart, Path, State},
    http::StatusCode,
    routing::{delete, get, post},
    Json, Router,
};
use chrono::NaiveDate;
use serde::Deserialize;
use serde_json::json;
use sqlx::Row;

use crate::{
    auth::AuthUser,
    error::AppError,
    models::{
        null_as_default, parse_json_col, JadwalItem, KomentarDto, PembagianRuangItem, PengajianDto,
        PersonilItem,
    },
    routes::upload_helper::{delete_upload_by_url, save_image_bytes},
    AppState,
};

#[derive(Deserialize)]
#[serde(rename_all = "camelCase")]
struct UpsertPengajianReq {
    tanggal: NaiveDate,
    tema: String,
    #[serde(default = "default_lokasi", deserialize_with = "null_as_default")]
    lokasi: String,
    #[serde(default = "default_status", deserialize_with = "null_as_default")]
    status: String,
    #[serde(default, deserialize_with = "null_as_default")]
    daftar_kelas: Vec<String>,
    #[serde(default, deserialize_with = "null_as_default")]
    jadwal: Vec<JadwalItem>,
    #[serde(default, deserialize_with = "null_as_default")]
    panitia: Vec<PersonilItem>,
    #[serde(default, deserialize_with = "null_as_default")]
    petugas: Vec<PersonilItem>,
    #[serde(default, deserialize_with = "null_as_default")]
    pendamping: Vec<PersonilItem>,
    #[serde(default, deserialize_with = "null_as_default")]
    pembimbing: Vec<PersonilItem>,
    #[serde(default, deserialize_with = "null_as_default")]
    pembagian_ruang: Vec<PembagianRuangItem>,
    catatan: Option<String>,
}

fn default_lokasi() -> String { "Aula Utama".to_string() }
fn default_status() -> String { "upcoming".to_string() }

#[derive(Deserialize)]
struct KomentarReq {
    isi: String,
}

#[derive(Deserialize)]
struct DeleteFotoReq {
    url: String,
}

pub fn router() -> Router<AppState> {
    Router::new()
        .route("/", get(list_pengajian).post(create_pengajian))
        .route(
            "/:id",
            get(get_pengajian).put(update_pengajian).delete(delete_pengajian),
        )
        .route("/:id/foto", post(upload_foto).delete(delete_foto))
        .route("/:id/komentar", post(add_komentar))
        .route("/:id/komentar/:komentar_id", delete(delete_komentar))
}

async fn fetch_komentar_for(
    pool: &sqlx::MySqlPool,
    pengajian_id: i64,
) -> Result<Vec<KomentarDto>, AppError> {
    let rows = sqlx::query(
        "SELECT id, pengajian_id, user_id, nama, kelas, isi, created_at
         FROM pengajian_komentar WHERE pengajian_id = ? ORDER BY created_at ASC",
    )
    .bind(pengajian_id)
    .fetch_all(pool)
    .await?;

    Ok(rows
        .into_iter()
        .map(|r| KomentarDto {
            id: r.get("id"),
            pengajian_id: r.get("pengajian_id"),
            user_id: r.get("user_id"),
            nama: r.get("nama"),
            kelas: r.get("kelas"),
            isi: r.get("isi"),
            created_at: r.get("created_at"),
        })
        .collect())
}

fn row_to_pengajian(r: &sqlx::mysql::MySqlRow, komentar: Vec<KomentarDto>) -> PengajianDto {
    PengajianDto {
        id: r.get("id"),
        tanggal: r.get("tanggal"),
        tema: r.get("tema"),
        lokasi: r.get("lokasi"),
        status: r.get("status"),
        daftar_kelas: parse_json_col(r, "daftar_kelas_json"),
        jadwal: parse_json_col(r, "jadwal_json"),
        panitia: parse_json_col(r, "panitia_json"),
        petugas: parse_json_col(r, "petugas_json"),
        pendamping: parse_json_col(r, "pendamping_json"),
        pembimbing: parse_json_col(r, "pembimbing_json"),
        pembagian_ruang: parse_json_col(r, "pembagian_ruang_json"),
        foto: parse_json_col(r, "foto_json"),
        catatan: r.get("catatan"),
        komentar,
        created_at: r.get("created_at"),
    }
}

async fn list_pengajian(State(state): State<AppState>) -> Result<Json<Vec<PengajianDto>>, AppError> {
    let rows = sqlx::query("SELECT * FROM pengajian ORDER BY tanggal DESC, id DESC")
        .fetch_all(&state.pool)
        .await?;

    let mut out = Vec::with_capacity(rows.len());
    for r in rows {
        let id: i64 = r.get("id");
        let komentar = fetch_komentar_for(&state.pool, id).await?;
        out.push(row_to_pengajian(&r, komentar));
    }
    Ok(Json(out))
}

async fn get_pengajian(
    Path(id): Path<i64>,
    State(state): State<AppState>,
) -> Result<Json<PengajianDto>, AppError> {
    let row = sqlx::query("SELECT * FROM pengajian WHERE id = ?")
        .bind(id)
        .fetch_optional(&state.pool)
        .await?
        .ok_or_else(|| AppError::not_found("Pengajian tidak ditemukan"))?;

    let komentar = fetch_komentar_for(&state.pool, id).await?;
    Ok(Json(row_to_pengajian(&row, komentar)))
}

async fn create_pengajian(
    auth: AuthUser,
    State(state): State<AppState>,
    Json(req): Json<UpsertPengajianReq>,
) -> Result<(StatusCode, Json<PengajianDto>), AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    if req.tema.trim().is_empty() {
        return Err(AppError::bad_request("Tema pengajian wajib diisi"));
    }

    let res = sqlx::query(
        "INSERT INTO pengajian (tanggal, tema, lokasi, status, daftar_kelas_json, jadwal_json, panitia_json, petugas_json, pendamping_json, pembimbing_json, pembagian_ruang_json, foto_json, catatan)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '[]', ?)",
    )
    .bind(req.tanggal)
    .bind(req.tema.trim())
    .bind(req.lokasi.trim())
    .bind(&req.status)
    .bind(serde_json::to_string(&req.daftar_kelas).unwrap())
    .bind(serde_json::to_string(&req.jadwal).unwrap())
    .bind(serde_json::to_string(&req.panitia).unwrap())
    .bind(serde_json::to_string(&req.petugas).unwrap())
    .bind(serde_json::to_string(&req.pendamping).unwrap())
    .bind(serde_json::to_string(&req.pembimbing).unwrap())
    .bind(serde_json::to_string(&req.pembagian_ruang).unwrap())
    .bind(req.catatan.as_deref())
    .execute(&state.pool)
    .await?;

    let id = res.last_insert_id() as i64;
    let row = sqlx::query("SELECT * FROM pengajian WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;

    Ok((StatusCode::CREATED, Json(row_to_pengajian(&row, vec![]))))
}

async fn update_pengajian(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
    Json(req): Json<UpsertPengajianReq>,
) -> Result<Json<PengajianDto>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let cur = sqlx::query("SELECT pendamping_json, pembimbing_json FROM pengajian WHERE id = ?")
        .bind(id)
        .fetch_optional(&state.pool)
        .await?
        .ok_or_else(|| AppError::not_found("Pengajian tidak ditemukan"))?;

    let (pendamping, pembimbing) = if auth.role == "admin" {
        (req.pendamping, req.pembimbing)
    } else {
        (
            parse_json_col(&cur, "pendamping_json"),
            parse_json_col(&cur, "pembimbing_json"),
        )
    };

    sqlx::query(
        "UPDATE pengajian SET tanggal = ?, tema = ?, lokasi = ?, status = ?, daftar_kelas_json = ?, jadwal_json = ?, panitia_json = ?, petugas_json = ?, pendamping_json = ?, pembimbing_json = ?, pembagian_ruang_json = ?, catatan = ? WHERE id = ?",
    )
    .bind(req.tanggal)
    .bind(req.tema.trim())
    .bind(req.lokasi.trim())
    .bind(&req.status)
    .bind(serde_json::to_string(&req.daftar_kelas).unwrap())
    .bind(serde_json::to_string(&req.jadwal).unwrap())
    .bind(serde_json::to_string(&req.panitia).unwrap())
    .bind(serde_json::to_string(&req.petugas).unwrap())
    .bind(serde_json::to_string(&pendamping).unwrap())
    .bind(serde_json::to_string(&pembimbing).unwrap())
    .bind(serde_json::to_string(&req.pembagian_ruang).unwrap())
    .bind(req.catatan.as_deref())
    .bind(id)
    .execute(&state.pool)
    .await?;

    let row = sqlx::query("SELECT * FROM pengajian WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;
    let komentar = fetch_komentar_for(&state.pool, id).await?;

    Ok(Json(row_to_pengajian(&row, komentar)))
}

async fn delete_pengajian(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
) -> Result<Json<serde_json::Value>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let res = sqlx::query("DELETE FROM pengajian WHERE id = ?")
        .bind(id)
        .execute(&state.pool)
        .await?;

    if res.rows_affected() == 0 {
        return Err(AppError::not_found("Pengajian tidak ditemukan"));
    }

    Ok(Json(json!({ "message": "Pengajian dihapus" })))
}

async fn upload_foto(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
    mut multipart: Multipart,
) -> Result<Json<PengajianDto>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let row = sqlx::query("SELECT * FROM pengajian WHERE id = ?")
        .bind(id)
        .fetch_optional(&state.pool)
        .await?
        .ok_or_else(|| AppError::not_found("Pengajian tidak ditemukan"))?;

    let mut fotos: Vec<String> = parse_json_col(&row, "foto_json");
    let mut added = 0usize;
    while let Some(field) = multipart
        .next_field()
        .await
        .map_err(|e| AppError::bad_request(format!("Multipart error: {}", e)))?
    {
        if matches!(field.name(), Some("foto") | Some("foto[]")) {
            let fname = field.file_name().unwrap_or("foto.jpg").to_string();
            let bytes = field
                .bytes()
                .await
                .map_err(|e| AppError::bad_request(format!("Gagal baca file: {}", e)))?;
            if !bytes.is_empty() {
                let url = save_image_bytes(&state.config.upload_dir, &fname, &bytes).await?;
                fotos.push(url);
                added += 1;
            }
        }
    }

    if added == 0 {
        return Err(AppError::bad_request("Tidak ada file gambar valid yang diterima server"));
    }

    sqlx::query("UPDATE pengajian SET foto_json = ? WHERE id = ?")
        .bind(serde_json::to_string(&fotos).unwrap())
        .bind(id)
        .execute(&state.pool)
        .await?;

    let updated = sqlx::query("SELECT * FROM pengajian WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;
    let komentar = fetch_komentar_for(&state.pool, id).await?;

    Ok(Json(row_to_pengajian(&updated, komentar)))
}

async fn delete_foto(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
    Json(req): Json<DeleteFotoReq>,
) -> Result<Json<PengajianDto>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let row = sqlx::query("SELECT * FROM pengajian WHERE id = ?")
        .bind(id)
        .fetch_optional(&state.pool)
        .await?
        .ok_or_else(|| AppError::not_found("Pengajian tidak ditemukan"))?;

    let mut fotos: Vec<String> = parse_json_col(&row, "foto_json");
    fotos.retain(|u| u != &req.url);

    sqlx::query("UPDATE pengajian SET foto_json = ? WHERE id = ?")
        .bind(serde_json::to_string(&fotos).unwrap())
        .bind(id)
        .execute(&state.pool)
        .await?;

    delete_upload_by_url(&state.config.upload_dir, &req.url).await;

    let updated = sqlx::query("SELECT * FROM pengajian WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;
    let komentar = fetch_komentar_for(&state.pool, id).await?;

    Ok(Json(row_to_pengajian(&updated, komentar)))
}

async fn add_komentar(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
    Json(req): Json<KomentarReq>,
) -> Result<(StatusCode, Json<serde_json::Value>), AppError> {
    auth.require_roles(&["admin", "panitia", "ketua_kelas"])?;

    let isi = req.isi.trim();
    if isi.is_empty() {
        return Err(AppError::bad_request("Komentar tidak boleh kosong"));
    }

    let exists: i64 = sqlx::query_scalar("SELECT COUNT(*) FROM pengajian WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;
    if exists == 0 {
        return Err(AppError::not_found("Pengajian tidak ditemukan"));
    }

    let res = sqlx::query(
        "INSERT INTO pengajian_komentar (pengajian_id, user_id, nama, kelas, isi) VALUES (?, ?, ?, ?, ?)",
    )
    .bind(id)
    .bind(auth.id)
    .bind(&auth.nama)
    .bind(&auth.kelas)
    .bind(isi)
    .execute(&state.pool)
    .await?;

    let kid = res.last_insert_id() as i64;
    let row = sqlx::query("SELECT * FROM pengajian_komentar WHERE id = ?")
        .bind(kid)
        .fetch_one(&state.pool)
        .await?;

    let dto = KomentarDto {
        id: row.get("id"),
        pengajian_id: row.get("pengajian_id"),
        user_id: row.get("user_id"),
        nama: row.get("nama"),
        kelas: row.get("kelas"),
        isi: row.get("isi"),
        created_at: row.get("created_at"),
    };

    Ok((StatusCode::CREATED, Json(json!({ "komentar": dto }))))
}

async fn delete_komentar(
    auth: AuthUser,
    Path((pengajian_id, komentar_id)): Path<(i64, i64)>,
    State(state): State<AppState>,
) -> Result<Json<serde_json::Value>, AppError> {
    auth.require_roles(&["admin"])?;

    let res = sqlx::query("DELETE FROM pengajian_komentar WHERE id = ? AND pengajian_id = ?")
        .bind(komentar_id)
        .bind(pengajian_id)
        .execute(&state.pool)
        .await?;

    if res.rows_affected() == 0 {
        return Err(AppError::not_found("Komentar tidak ditemukan"));
    }

    Ok(Json(json!({ "message": "Komentar berhasil dihapus" })))
}
