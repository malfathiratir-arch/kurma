use axum::{
    extract::{Path, State},
    http::StatusCode,
    routing::{delete, get, put},
    Json, Router,
};
use chrono::Utc;
use serde::Deserialize;
use serde_json::json;
use sqlx::Row;

use crate::{auth::AuthUser, error::AppError, models::UangMakanDto, AppState};

#[derive(Deserialize)]
struct UpsertUangMakanReq {
    nama: String,
    nominal: i64,
    kelas: String,
}

pub fn router() -> Router<AppState> {
    Router::new()
        .route("/", get(list_uang_makan).post(create_uang_makan))
        .route("/all/bulk", delete(delete_all_uang_makan))
        .route("/:id", put(update_uang_makan).delete(delete_uang_makan))
}

fn row_to_um(r: &sqlx::mysql::MySqlRow) -> UangMakanDto {
    UangMakanDto {
        id: r.get("id"),
        user_id: r.get("user_id"),
        nama: r.get("nama"),
        nominal: r.get("nominal"),
        kelas: r.get("kelas"),
        admin_input: r.get("admin_input"),
        tanggal: r.get("tanggal"),
        created_at: r.get("created_at"),
    }
}

async fn list_uang_makan(
    auth: AuthUser,
    State(state): State<AppState>,
) -> Result<Json<Vec<UangMakanDto>>, AppError> {
    let rows = if auth.role == "ketua_kelas" {
        sqlx::query("SELECT * FROM uang_makan WHERE user_id = ? ORDER BY tanggal DESC, id DESC")
            .bind(auth.id)
            .fetch_all(&state.pool)
            .await?
    } else {
        sqlx::query("SELECT * FROM uang_makan ORDER BY tanggal DESC, id DESC")
            .fetch_all(&state.pool)
            .await?
    };

    Ok(Json(rows.iter().map(row_to_um).collect()))
}

async fn create_uang_makan(
    auth: AuthUser,
    State(state): State<AppState>,
    Json(req): Json<UpsertUangMakanReq>,
) -> Result<(StatusCode, Json<UangMakanDto>), AppError> {
    auth.require_roles(&["admin", "panitia", "ketua_kelas"])?;

    if req.nama.trim().is_empty() || req.kelas.trim().is_empty() || req.nominal < 0 {
        return Err(AppError::bad_request("Nama, kelas, dan nominal valid wajib diisi"));
    }

    let today = Utc::now().date_naive();
    let res = sqlx::query(
        "INSERT INTO uang_makan (user_id, nama, nominal, kelas, admin_input, tanggal) VALUES (?, ?, ?, ?, ?, ?)",
    )
    .bind(auth.id)
    .bind(req.nama.trim())
    .bind(req.nominal)
    .bind(req.kelas.trim())
    .bind(&auth.nama)
    .bind(today)
    .execute(&state.pool)
    .await?;

    let id = res.last_insert_id() as i64;
    let row = sqlx::query("SELECT * FROM uang_makan WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;

    Ok((StatusCode::CREATED, Json(row_to_um(&row))))
}

async fn update_uang_makan(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
    Json(req): Json<UpsertUangMakanReq>,
) -> Result<Json<UangMakanDto>, AppError> {
    auth.require_roles(&["admin", "panitia", "ketua_kelas"])?;

    let existing = sqlx::query("SELECT user_id FROM uang_makan WHERE id = ?")
        .bind(id)
        .fetch_optional(&state.pool)
        .await?
        .ok_or_else(|| AppError::not_found("Data tidak ditemukan"))?;

    let owner: Option<i64> = existing.get("user_id");
    if auth.role == "ketua_kelas" && owner != Some(auth.id) {
        return Err(AppError::forbidden("Anda hanya bisa mengubah data milik sendiri"));
    }

    sqlx::query("UPDATE uang_makan SET nama = ?, nominal = ?, kelas = ? WHERE id = ?")
        .bind(req.nama.trim())
        .bind(req.nominal)
        .bind(req.kelas.trim())
        .bind(id)
        .execute(&state.pool)
        .await?;

    let row = sqlx::query("SELECT * FROM uang_makan WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;

    Ok(Json(row_to_um(&row)))
}

async fn delete_uang_makan(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
) -> Result<Json<serde_json::Value>, AppError> {
    auth.require_roles(&["admin", "panitia", "ketua_kelas"])?;

    let existing = sqlx::query("SELECT user_id FROM uang_makan WHERE id = ?")
        .bind(id)
        .fetch_optional(&state.pool)
        .await?
        .ok_or_else(|| AppError::not_found("Data tidak ditemukan"))?;

    let owner: Option<i64> = existing.get("user_id");
    if auth.role == "ketua_kelas" && owner != Some(auth.id) {
        return Err(AppError::forbidden("Anda hanya bisa menghapus data milik sendiri"));
    }

    sqlx::query("DELETE FROM uang_makan WHERE id = ?")
        .bind(id)
        .execute(&state.pool)
        .await?;

    Ok(Json(json!({ "message": "Data berhasil dihapus" })))
}

async fn delete_all_uang_makan(
    auth: AuthUser,
    State(state): State<AppState>,
) -> Result<Json<serde_json::Value>, AppError> {
    auth.require_roles(&["admin"])?;

    let res = sqlx::query("DELETE FROM uang_makan")
        .execute(&state.pool)
        .await?;

    Ok(Json(json!({
        "deleted": res.rows_affected(),
        "message": "Semua data uang makan berhasil dihapus"
    })))
}
