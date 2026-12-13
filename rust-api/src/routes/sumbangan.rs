use axum::{
    extract::{Path, State},
    http::StatusCode,
    routing::{delete, get},
    Json, Router,
};
use chrono::{NaiveDate, Utc};
use serde::Deserialize;
use serde_json::json;
use sqlx::Row;

use crate::{auth::AuthUser, error::AppError, models::SumbanganDto, AppState};

#[derive(Deserialize)]
struct CreateSumbanganReq {
    nama: String,
    nominal: i64,
    #[serde(default = "default_tipe")]
    tipe: String,
    tanggal: Option<NaiveDate>,
}

fn default_tipe() -> String { "Infaq".to_string() }

pub fn router() -> Router<AppState> {
    Router::new()
        .route("/", get(list_sumbangan).post(create_sumbangan))
        .route("/:id", delete(delete_sumbangan))
}

fn row_to_sumbangan(r: &sqlx::mysql::MySqlRow) -> SumbanganDto {
    SumbanganDto {
        id: r.get("id"),
        nama: r.get("nama"),
        nominal: r.get("nominal"),
        tipe: r.get("tipe"),
        tanggal: r.get("tanggal"),
        created_at: r.get("created_at"),
    }
}

async fn list_sumbangan(
    State(state): State<AppState>,
) -> Result<Json<Vec<SumbanganDto>>, AppError> {
    let rows = sqlx::query("SELECT * FROM sumbangan ORDER BY tanggal DESC, id DESC")
        .fetch_all(&state.pool)
        .await?;

    Ok(Json(rows.iter().map(row_to_sumbangan).collect()))
}

async fn create_sumbangan(
    auth: AuthUser,
    State(state): State<AppState>,
    Json(req): Json<CreateSumbanganReq>,
) -> Result<(StatusCode, Json<SumbanganDto>), AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    if req.nama.trim().is_empty() || req.nominal <= 0 {
        return Err(AppError::bad_request("Nama pemberi dan nominal positif wajib diisi"));
    }

    let tipe = match req.tipe.as_str() {
        "Takziah" | "Infaq" | "Acara" => req.tipe.as_str(),
        _ => "Infaq",
    };
    let tanggal = req.tanggal.unwrap_or_else(|| Utc::now().date_naive());

    let res = sqlx::query("INSERT INTO sumbangan (nama, nominal, tipe, tanggal) VALUES (?, ?, ?, ?)")
        .bind(req.nama.trim())
        .bind(req.nominal)
        .bind(tipe)
        .bind(tanggal)
        .execute(&state.pool)
        .await?;

    let id = res.last_insert_id() as i64;
    let row = sqlx::query("SELECT * FROM sumbangan WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;

    Ok((StatusCode::CREATED, Json(row_to_sumbangan(&row))))
}

async fn delete_sumbangan(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
) -> Result<Json<serde_json::Value>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let res = sqlx::query("DELETE FROM sumbangan WHERE id = ?")
        .bind(id)
        .execute(&state.pool)
        .await?;

    if res.rows_affected() == 0 {
        return Err(AppError::not_found("Data tidak ditemukan"));
    }

    Ok(Json(json!({ "message": "Data dihapus" })))
}
