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

use crate::{auth::AuthUser, error::AppError, models::{null_as_default, DakwahDto}, AppState};

#[derive(Deserialize)]
#[serde(rename_all = "camelCase")]
struct CreateDakwahReq {
    judul: String,
    #[serde(default, deserialize_with = "null_as_default")]
    pemateri: String,
    deskripsi: String,
    youtube_id: Option<String>,
    tanggal: Option<NaiveDate>,
}

pub fn router() -> Router<AppState> {
    Router::new()
        .route("/", get(list_dakwah).post(create_dakwah))
        .route("/:id", delete(delete_dakwah))
}

fn row_to_dakwah(r: &sqlx::mysql::MySqlRow) -> DakwahDto {
    DakwahDto {
        id: r.get("id"),
        judul: r.get("judul"),
        pemateri: r.get("pemateri"),
        deskripsi: r.get("deskripsi"),
        youtube_id: r.get("youtube_id"),
        tanggal: r.get("tanggal"),
    }
}

async fn list_dakwah(State(state): State<AppState>) -> Result<Json<Vec<DakwahDto>>, AppError> {
    let rows = sqlx::query("SELECT * FROM dakwah_posts ORDER BY tanggal DESC, id DESC")
        .fetch_all(&state.pool)
        .await?;

    Ok(Json(rows.iter().map(row_to_dakwah).collect()))
}

async fn create_dakwah(
    auth: AuthUser,
    State(state): State<AppState>,
    Json(req): Json<CreateDakwahReq>,
) -> Result<(StatusCode, Json<DakwahDto>), AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    if req.judul.trim().is_empty() || req.deskripsi.trim().is_empty() {
        return Err(AppError::bad_request("Judul dan deskripsi wajib diisi"));
    }

    let tanggal = req.tanggal.unwrap_or_else(|| Utc::now().date_naive());
    let res = sqlx::query(
        "INSERT INTO dakwah_posts (judul, pemateri, deskripsi, youtube_id, tanggal) VALUES (?, ?, ?, ?, ?)",
    )
    .bind(req.judul.trim())
    .bind(req.pemateri.trim())
    .bind(req.deskripsi.trim())
    .bind(req.youtube_id.as_deref().map(str::trim).filter(|s| !s.is_empty()))
    .bind(tanggal)
    .execute(&state.pool)
    .await?;

    let id = res.last_insert_id() as i64;
    let row = sqlx::query("SELECT * FROM dakwah_posts WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;

    Ok((StatusCode::CREATED, Json(row_to_dakwah(&row))))
}

async fn delete_dakwah(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
) -> Result<Json<serde_json::Value>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let res = sqlx::query("DELETE FROM dakwah_posts WHERE id = ?")
        .bind(id)
        .execute(&state.pool)
        .await?;
    if res.rows_affected() == 0 {
        return Err(AppError::not_found("Materi dakwah tidak ditemukan"));
    }

    Ok(Json(json!({ "message": "Materi dakwah dihapus" })))
}
