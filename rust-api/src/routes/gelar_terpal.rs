use axum::{
    extract::{Multipart, Path, Query, State},
    http::StatusCode,
    routing::{get, post},
    Json, Router,
};
use chrono::NaiveDate;
use serde::Deserialize;
use serde_json::json;
use sqlx::Row;

use crate::{
    auth::AuthUser,
    error::AppError,
    models::{null_as_default, parse_json_col, GelarTerpalDto, PersonilItem},
    routes::upload_helper::{delete_upload_by_url, save_image_bytes},
    AppState,
};

#[derive(Deserialize)]
#[serde(rename_all = "camelCase")]
struct GelarQuery {
    pengajian_id: Option<i64>,
}

#[derive(Deserialize)]
#[serde(rename_all = "camelCase")]
struct UpsertGelarReq {
    pengajian_id: i64,
    tanggal: Option<NaiveDate>,
    tema: Option<String>,
    tanggal_hari: Option<String>,
    kelas: String,
    lokasi: String,
    #[serde(default, deserialize_with = "null_as_default")]
    pendamping: Vec<PersonilItem>,
    #[serde(default, deserialize_with = "null_as_default")]
    pembimbing: Vec<PersonilItem>,
    #[serde(default, deserialize_with = "null_as_default")]
    panitia: Vec<PersonilItem>,
    #[serde(default, deserialize_with = "null_as_default")]
    petugas: Vec<PersonilItem>,
    catatan: Option<String>,
    #[serde(default = "default_status", deserialize_with = "null_as_default")]
    status: String,
}

fn default_status() -> String { "upcoming".to_string() }

#[derive(Deserialize)]
struct DeleteFotoReq {
    url: String,
}

pub fn router() -> Router<AppState> {
    Router::new()
        .route("/", get(list_gelar).post(create_gelar))
        .route("/:id", get(get_gelar).put(update_gelar).delete(delete_gelar))
        .route("/:id/foto", post(upload_foto).delete(delete_foto))
}

fn row_to_gelar(r: &sqlx::mysql::MySqlRow) -> GelarTerpalDto {
    GelarTerpalDto {
        id: r.get("id"),
        pengajian_id: r.get("pengajian_id"),
        tanggal: r.get("tanggal"),
        tema: r.get("tema"),
        tanggal_hari: r.get("tanggal_hari"),
        kelas: r.get("kelas"),
        lokasi: r.get("lokasi"),
        pendamping: parse_json_col(r, "pendamping_json"),
        pembimbing: parse_json_col(r, "pembimbing_json"),
        panitia: parse_json_col(r, "panitia_json"),
        petugas: parse_json_col(r, "petugas_json"),
        foto: parse_json_col(r, "foto_json"),
        catatan: r.get("catatan"),
        status: r.get("status"),
        created_at: r.get("created_at"),
    }
}

async fn list_gelar(
    Query(q): Query<GelarQuery>,
    State(state): State<AppState>,
) -> Result<Json<Vec<GelarTerpalDto>>, AppError> {
    let rows = if let Some(pid) = q.pengajian_id {
        sqlx::query("SELECT * FROM gelar_terpal WHERE pengajian_id = ? ORDER BY tanggal DESC, id DESC")
            .bind(pid)
            .fetch_all(&state.pool)
            .await?
    } else {
        sqlx::query("SELECT * FROM gelar_terpal ORDER BY tanggal DESC, id DESC")
            .fetch_all(&state.pool)
            .await?
    };

    Ok(Json(rows.iter().map(row_to_gelar).collect()))
}

async fn get_gelar(
    Path(id): Path<i64>,
    State(state): State<AppState>,
) -> Result<Json<GelarTerpalDto>, AppError> {
    let row = sqlx::query("SELECT * FROM gelar_terpal WHERE id = ?")
        .bind(id)
        .fetch_optional(&state.pool)
        .await?
        .ok_or_else(|| AppError::not_found("Gelar Terpal tidak ditemukan"))?;

    Ok(Json(row_to_gelar(&row)))
}

async fn resolve_pengajian_meta(
    pool: &sqlx::MySqlPool,
    pengajian_id: i64,
    tanggal: Option<NaiveDate>,
    tema: Option<String>,
) -> Result<(NaiveDate, String), AppError> {
    let p = sqlx::query("SELECT tanggal, tema FROM pengajian WHERE id = ?")
        .bind(pengajian_id)
        .fetch_optional(pool)
        .await?
        .ok_or_else(|| AppError::bad_request("Pengajian rujukan tidak ditemukan"))?;

    let p_tanggal: NaiveDate = p.get("tanggal");
    let p_tema: String = p.get("tema");
    Ok((tanggal.unwrap_or(p_tanggal), tema.unwrap_or(p_tema)))
}

async fn create_gelar(
    auth: AuthUser,
    State(state): State<AppState>,
    Json(req): Json<UpsertGelarReq>,
) -> Result<(StatusCode, Json<GelarTerpalDto>), AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    if req.kelas.trim().is_empty() || req.lokasi.trim().is_empty() {
        return Err(AppError::bad_request("Kelas dan lokasi wajib diisi"));
    }

    let (tanggal, tema) =
        resolve_pengajian_meta(&state.pool, req.pengajian_id, req.tanggal, req.tema).await?;

    let res = sqlx::query(
        "INSERT INTO gelar_terpal (pengajian_id, tanggal, tema, tanggal_hari, kelas, lokasi, pendamping_json, pembimbing_json, panitia_json, petugas_json, foto_json, catatan, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '[]', ?, ?)",
    )
    .bind(req.pengajian_id)
    .bind(tanggal)
    .bind(tema.trim())
    .bind(req.tanggal_hari.as_deref())
    .bind(req.kelas.trim())
    .bind(req.lokasi.trim())
    .bind(serde_json::to_string(&req.pendamping).unwrap())
    .bind(serde_json::to_string(&req.pembimbing).unwrap())
    .bind(serde_json::to_string(&req.panitia).unwrap())
    .bind(serde_json::to_string(&req.petugas).unwrap())
    .bind(req.catatan.as_deref())
    .bind(&req.status)
    .execute(&state.pool)
    .await?;

    let id = res.last_insert_id() as i64;
    let row = sqlx::query("SELECT * FROM gelar_terpal WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;

    Ok((StatusCode::CREATED, Json(row_to_gelar(&row))))
}

async fn update_gelar(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
    Json(req): Json<UpsertGelarReq>,
) -> Result<Json<GelarTerpalDto>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let (tanggal, tema) =
        resolve_pengajian_meta(&state.pool, req.pengajian_id, req.tanggal, req.tema).await?;

    let res = sqlx::query(
        "UPDATE gelar_terpal SET pengajian_id = ?, tanggal = ?, tema = ?, tanggal_hari = ?, kelas = ?, lokasi = ?, pendamping_json = ?, pembimbing_json = ?, panitia_json = ?, petugas_json = ?, catatan = ?, status = ? WHERE id = ?",
    )
    .bind(req.pengajian_id)
    .bind(tanggal)
    .bind(tema.trim())
    .bind(req.tanggal_hari.as_deref())
    .bind(req.kelas.trim())
    .bind(req.lokasi.trim())
    .bind(serde_json::to_string(&req.pendamping).unwrap())
    .bind(serde_json::to_string(&req.pembimbing).unwrap())
    .bind(serde_json::to_string(&req.panitia).unwrap())
    .bind(serde_json::to_string(&req.petugas).unwrap())
    .bind(req.catatan.as_deref())
    .bind(&req.status)
    .bind(id)
    .execute(&state.pool)
    .await?;

    if res.rows_affected() == 0 {
        return Err(AppError::not_found("Gelar Terpal tidak ditemukan"));
    }

    let row = sqlx::query("SELECT * FROM gelar_terpal WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;

    Ok(Json(row_to_gelar(&row)))
}

async fn delete_gelar(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
) -> Result<Json<serde_json::Value>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let res = sqlx::query("DELETE FROM gelar_terpal WHERE id = ?")
        .bind(id)
        .execute(&state.pool)
        .await?;

    if res.rows_affected() == 0 {
        return Err(AppError::not_found("Gelar Terpal tidak ditemukan"));
    }

    Ok(Json(json!({ "message": "Gelar Terpal dihapus" })))
}

async fn upload_foto(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
    mut multipart: Multipart,
) -> Result<Json<GelarTerpalDto>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let row = sqlx::query("SELECT * FROM gelar_terpal WHERE id = ?")
        .bind(id)
        .fetch_optional(&state.pool)
        .await?
        .ok_or_else(|| AppError::not_found("Gelar Terpal tidak ditemukan"))?;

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

    sqlx::query("UPDATE gelar_terpal SET foto_json = ? WHERE id = ?")
        .bind(serde_json::to_string(&fotos).unwrap())
        .bind(id)
        .execute(&state.pool)
        .await?;

    let updated = sqlx::query("SELECT * FROM gelar_terpal WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;

    Ok(Json(row_to_gelar(&updated)))
}

async fn delete_foto(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
    Json(req): Json<DeleteFotoReq>,
) -> Result<Json<GelarTerpalDto>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let row = sqlx::query("SELECT * FROM gelar_terpal WHERE id = ?")
        .bind(id)
        .fetch_optional(&state.pool)
        .await?
        .ok_or_else(|| AppError::not_found("Gelar Terpal tidak ditemukan"))?;

    let mut fotos: Vec<String> = parse_json_col(&row, "foto_json");
    fotos.retain(|u| u != &req.url);

    sqlx::query("UPDATE gelar_terpal SET foto_json = ? WHERE id = ?")
        .bind(serde_json::to_string(&fotos).unwrap())
        .bind(id)
        .execute(&state.pool)
        .await?;

    delete_upload_by_url(&state.config.upload_dir, &req.url).await;

    let updated = sqlx::query("SELECT * FROM gelar_terpal WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;

    Ok(Json(row_to_gelar(&updated)))
}
