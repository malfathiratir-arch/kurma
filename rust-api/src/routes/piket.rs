use axum::{
    extract::{Path, State},
    http::StatusCode,
    routing::get,
    Json, Router,
};
use chrono::NaiveDate;
use serde::Deserialize;
use serde_json::json;
use sqlx::Row;

use crate::{
    auth::AuthUser,
    error::AppError,
    models::{null_as_default, parse_json_col, PetugasPiketItem, PiketDto},
    AppState,
};

#[derive(Deserialize)]
struct UpsertPiketReq {
    tanggal: NaiveDate,
    #[serde(default, deserialize_with = "null_as_default")]
    petugas: Vec<PetugasPiketItem>,
}

pub fn router() -> Router<AppState> {
    Router::new()
        .route("/", get(list_piket).post(create_piket))
        .route("/:id", get(get_piket).put(update_piket).delete(delete_piket))
}

fn row_to_piket(r: &sqlx::mysql::MySqlRow) -> PiketDto {
    PiketDto {
        id: r.get("id"),
        tanggal: r.get("tanggal"),
        petugas: parse_json_col(r, "petugas_json"),
        created_at: r.get("created_at"),
    }
}

async fn list_piket(State(state): State<AppState>) -> Result<Json<Vec<PiketDto>>, AppError> {
    let rows = sqlx::query("SELECT * FROM piket_jadwal ORDER BY tanggal DESC, id DESC")
        .fetch_all(&state.pool)
        .await?;

    Ok(Json(rows.iter().map(row_to_piket).collect()))
}

async fn get_piket(
    Path(id): Path<i64>,
    State(state): State<AppState>,
) -> Result<Json<PiketDto>, AppError> {
    let row = sqlx::query("SELECT * FROM piket_jadwal WHERE id = ?")
        .bind(id)
        .fetch_optional(&state.pool)
        .await?
        .ok_or_else(|| AppError::not_found("Paket tidak ditemukan"))?;

    Ok(Json(row_to_piket(&row)))
}

async fn create_piket(
    auth: AuthUser,
    State(state): State<AppState>,
    Json(req): Json<UpsertPiketReq>,
) -> Result<(StatusCode, Json<PiketDto>), AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let res = sqlx::query("INSERT INTO piket_jadwal (tanggal, petugas_json) VALUES (?, ?)")
        .bind(req.tanggal)
        .bind(serde_json::to_string(&req.petugas).unwrap())
        .execute(&state.pool)
        .await?;

    let id = res.last_insert_id() as i64;
    let row = sqlx::query("SELECT * FROM piket_jadwal WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;

    Ok((StatusCode::CREATED, Json(row_to_piket(&row))))
}

async fn update_piket(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
    Json(req): Json<UpsertPiketReq>,
) -> Result<Json<PiketDto>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let res = sqlx::query("UPDATE piket_jadwal SET tanggal = ?, petugas_json = ? WHERE id = ?")
        .bind(req.tanggal)
        .bind(serde_json::to_string(&req.petugas).unwrap())
        .bind(id)
        .execute(&state.pool)
        .await?;

    if res.rows_affected() == 0 {
        return Err(AppError::not_found("Paket tidak ditemukan"));
    }

    let row = sqlx::query("SELECT * FROM piket_jadwal WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;

    Ok(Json(row_to_piket(&row)))
}

async fn delete_piket(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
) -> Result<Json<serde_json::Value>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let res = sqlx::query("DELETE FROM piket_jadwal WHERE id = ?")
        .bind(id)
        .execute(&state.pool)
        .await?;

    if res.rows_affected() == 0 {
        return Err(AppError::not_found("Paket tidak ditemukan"));
    }

    Ok(Json(json!({ "message": "Paket piket berhasil dihapus" })))
}
