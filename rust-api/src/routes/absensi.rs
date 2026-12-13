use axum::{
    extract::{Path, State},
    http::StatusCode,
    routing::{delete, get, patch, post},
    Json, Router,
};
use serde::Deserialize;
use serde_json::json;
use sqlx::Row;

use crate::{
    auth::AuthUser,
    db::DbRow,
    error::AppError,
    models::{parse_json_col, AbsensiDto},
    AppState,
};

#[derive(Deserialize)]
struct CreateSiswaReq {
    nama: String,
    kelas: String,
    rombel: String,
    rayon: String,
    #[serde(default = "default_gender")]
    gender: String,
    #[serde(default)]
    absensi: Option<[bool; 5]>,
}

fn default_gender() -> String { "L".to_string() }

#[derive(Deserialize)]
struct BulkRowReq {
    nama: String,
    kelas: String,
    rombel: String,
    rayon: String,
    #[serde(default = "default_gender")]
    gender: String,
}

#[derive(Deserialize)]
struct BulkInsertReq {
    rows: Vec<BulkRowReq>,
}

#[derive(Deserialize)]
struct BulkIdsReq {
    ids: Vec<i64>,
}

#[derive(Deserialize)]
struct GroupUpdateReq {
    ids: Vec<i64>,
    kelas: String,
    rombel: String,
}

#[derive(Deserialize)]
#[serde(rename_all = "camelCase")]
struct ToggleCheckReq {
    index_hari: usize,
}

#[derive(Deserialize)]
struct UpdateSiswaReq {
    nama: Option<String>,
    kelas: Option<String>,
    rombel: Option<String>,
    rayon: Option<String>,
    gender: Option<String>,
}

#[derive(Deserialize)]
struct UpdateTanggalReq {
    tanggal: [String; 5],
}

pub fn router() -> Router<AppState> {
    Router::new()
        .route("/", get(list_absensi).post(create_siswa))
        .route("/tanggal", get(get_tanggal).put(update_tanggal))
        .route("/bulk", post(bulk_insert).delete(bulk_delete))
        .route("/all", delete(delete_all))
        .route("/group/update", patch(update_group))
        .route("/:id/check", patch(toggle_check))
        .route("/:id", patch(update_siswa).delete(delete_siswa))
}

fn row_to_absensi(r: &DbRow) -> AbsensiDto {
    AbsensiDto {
        id: r.get("id"),
        nama: r.get("nama"),
        kelas: r.get("kelas"),
        rombel: r.get("rombel"),
        rayon: r.get("rayon"),
        gender: r.get("gender"),
        absensi: [
            r.get("h1"),
            r.get("h2"),
            r.get("h3"),
            r.get("h4"),
            r.get("h5"),
        ],
    }
}

async fn list_absensi(State(state): State<AppState>) -> Result<Json<Vec<AbsensiDto>>, AppError> {
    let rows = sqlx::query("SELECT * FROM absensi_siswa ORDER BY kelas ASC, rombel ASC, id ASC")
        .fetch_all(&state.pool)
        .await?;

    Ok(Json(rows.iter().map(row_to_absensi).collect()))
}

async fn get_tanggal(State(state): State<AppState>) -> Result<Json<Vec<String>>, AppError> {
    let row = sqlx::query("SELECT setting_value_json FROM app_settings WHERE setting_key = 'absensi_tanggal'")
        .fetch_optional(&state.pool)
        .await?;

    let dates: Vec<String> = row
        .map(|r| parse_json_col(&r, "setting_value_json"))
        .unwrap_or_else(|| vec!["".into(), "".into(), "".into(), "".into(), "".into()]);

    Ok(Json(dates))
}

async fn update_tanggal(
    auth: AuthUser,
    State(state): State<AppState>,
    Json(req): Json<UpdateTanggalReq>,
) -> Result<Json<Vec<String>>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let json_str = serde_json::to_string(&req.tanggal).unwrap();
    #[cfg(feature = "mysql")]
    sqlx::query(
        "INSERT INTO app_settings (setting_key, setting_value_json) VALUES ('absensi_tanggal', ?)
         ON DUPLICATE KEY UPDATE setting_value_json = VALUES(setting_value_json)",
    )
    .bind(&json_str)
    .execute(&state.pool)
    .await?;

    #[cfg(feature = "postgres")]
    sqlx::query(
        "INSERT INTO app_settings (setting_key, setting_value_json) VALUES ('absensi_tanggal', $1)
         ON CONFLICT (setting_key) DO UPDATE SET setting_value_json = EXCLUDED.setting_value_json",
    )
    .bind(&json_str)
    .execute(&state.pool)
    .await?;

    Ok(Json(req.tanggal.to_vec()))
}

async fn create_siswa(
    auth: AuthUser,
    State(state): State<AppState>,
    Json(req): Json<CreateSiswaReq>,
) -> Result<(StatusCode, Json<AbsensiDto>), AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    if req.nama.trim().is_empty()
        || req.kelas.trim().is_empty()
        || req.rombel.trim().is_empty()
        || req.rayon.trim().is_empty()
    {
        return Err(AppError::bad_request("Data siswa tidak lengkap"));
    }

    let gender = if req.gender == "P" { "P" } else { "L" };
    let abs = req.absensi.unwrap_or([false; 5]);

    let id = crate::exec_insert_id!(
        &state.pool,
        "INSERT INTO absensi_siswa (nama, kelas, rombel, rayon, gender, h1, h2, h3, h4, h5) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        req.nama.trim(),
        req.kelas.trim(),
        req.rombel.trim(),
        req.rayon.trim(),
        gender,
        abs[0],
        abs[1],
        abs[2],
        abs[3],
        abs[4],
    )?;
    let row = crate::q!("SELECT * FROM absensi_siswa WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;

    Ok((StatusCode::CREATED, Json(row_to_absensi(&row))))
}

async fn bulk_insert(
    auth: AuthUser,
    State(state): State<AppState>,
    Json(req): Json<BulkInsertReq>,
) -> Result<(StatusCode, Json<serde_json::Value>), AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let valid: Vec<_> = req
        .rows
        .into_iter()
        .filter(|r| {
            !r.nama.trim().is_empty()
                && !r.kelas.trim().is_empty()
                && !r.rombel.trim().is_empty()
                && !r.rayon.trim().is_empty()
        })
        .collect();

    if valid.is_empty() {
        return Err(AppError::bad_request("Tidak ada data siswa yang valid"));
    }

    let count = valid.len();
    for r in valid {
        let g = if r.gender == "P" { "P" } else { "L" };
        crate::q!(
            "INSERT INTO absensi_siswa (nama, kelas, rombel, rayon, gender) VALUES (?, ?, ?, ?, ?)"
        )
        .bind(r.nama.trim())
        .bind(r.kelas.trim())
        .bind(r.rombel.trim())
        .bind(r.rayon.trim())
        .bind(g)
        .execute(&state.pool)
        .await?;
    }

    Ok((
        StatusCode::CREATED,
        Json(json!({
            "count": count,
            "message": format!("{} siswa berhasil ditambahkan", count)
        })),
    ))
}

async fn bulk_delete(
    auth: AuthUser,
    State(state): State<AppState>,
    Json(req): Json<BulkIdsReq>,
) -> Result<Json<serde_json::Value>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    if req.ids.is_empty() {
        return Err(AppError::bad_request("IDs tidak valid"));
    }

    let mut deleted: u64 = 0;
    for id in req.ids {
        let res = crate::q!("DELETE FROM absensi_siswa WHERE id = ?")
            .bind(id)
            .execute(&state.pool)
            .await?;
        deleted += res.rows_affected();
    }

    Ok(Json(json!({
        "deleted": deleted,
        "message": format!("{} data dihapus", deleted)
    })))
}

async fn update_group(
    auth: AuthUser,
    State(state): State<AppState>,
    Json(req): Json<GroupUpdateReq>,
) -> Result<Json<serde_json::Value>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    if req.ids.is_empty() || req.kelas.trim().is_empty() || req.rombel.trim().is_empty() {
        return Err(AppError::bad_request("IDs, kelas, dan rombel wajib diisi"));
    }

    let mut updated: u64 = 0;
    for id in req.ids {
        let res = crate::q!("UPDATE absensi_siswa SET kelas = ?, rombel = ? WHERE id = ?")
            .bind(req.kelas.trim())
            .bind(req.rombel.trim())
            .bind(id)
            .execute(&state.pool)
            .await?;
        updated += res.rows_affected();
    }

    Ok(Json(json!({ "updated": updated, "message": "Grup berhasil diupdate" })))
}

async fn toggle_check(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
    Json(req): Json<ToggleCheckReq>,
) -> Result<Json<AbsensiDto>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let col = match req.index_hari {
        0 => "h1",
        1 => "h2",
        2 => "h3",
        3 => "h4",
        4 => "h5",
        _ => return Err(AppError::bad_request("Index hari tidak valid (0-4)")),
    };

    let sql = format!("UPDATE absensi_siswa SET {} = NOT {} WHERE id = ?", col, col);
    let res = crate::q!(&sql).bind(id).execute(&state.pool).await?;
    if res.rows_affected() == 0 {
        return Err(AppError::not_found("Data tidak ditemukan"));
    }

    let row = crate::q!("SELECT * FROM absensi_siswa WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;

    Ok(Json(row_to_absensi(&row)))
}

async fn update_siswa(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
    Json(req): Json<UpdateSiswaReq>,
) -> Result<Json<AbsensiDto>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let row = crate::q!("SELECT * FROM absensi_siswa WHERE id = ?")
        .bind(id)
        .fetch_optional(&state.pool)
        .await?
        .ok_or_else(|| AppError::not_found("Data tidak ditemukan"))?;

    let nama = req
        .nama
        .map(|s| s.trim().to_string())
        .filter(|s| !s.is_empty())
        .unwrap_or_else(|| row.get("nama"));
    let kelas = req
        .kelas
        .map(|s| s.trim().to_string())
        .filter(|s| !s.is_empty())
        .unwrap_or_else(|| row.get("kelas"));
    let rombel = req
        .rombel
        .map(|s| s.trim().to_string())
        .filter(|s| !s.is_empty())
        .unwrap_or_else(|| row.get("rombel"));
    let rayon = req
        .rayon
        .map(|s| s.trim().to_string())
        .filter(|s| !s.is_empty())
        .unwrap_or_else(|| row.get("rayon"));
    let gender = req
        .gender
        .filter(|g| g == "L" || g == "P")
        .unwrap_or_else(|| row.get("gender"));

    crate::q!("UPDATE absensi_siswa SET nama = ?, kelas = ?, rombel = ?, rayon = ?, gender = ? WHERE id = ?")
        .bind(nama)
        .bind(kelas)
        .bind(rombel)
        .bind(rayon)
        .bind(gender)
        .bind(id)
        .execute(&state.pool)
        .await?;

    let updated = crate::q!("SELECT * FROM absensi_siswa WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;

    Ok(Json(row_to_absensi(&updated)))
}

async fn delete_all(
    auth: AuthUser,
    State(state): State<AppState>,
) -> Result<Json<serde_json::Value>, AppError> {
    auth.require_roles(&["admin"])?;

    let res = sqlx::query("DELETE FROM absensi_siswa")
        .execute(&state.pool)
        .await?;

    Ok(Json(json!({
        "count": res.rows_affected(),
        "message": "Semua data berhasil dihapus"
    })))
}

async fn delete_siswa(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
) -> Result<Json<serde_json::Value>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let res = crate::q!("DELETE FROM absensi_siswa WHERE id = ?")
        .bind(id)
        .execute(&state.pool)
        .await?;

    if res.rows_affected() == 0 {
        return Err(AppError::not_found("Data tidak ditemukan"));
    }

    Ok(Json(json!({ "message": "Berhasil dihapus" })))
}
