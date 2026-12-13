use axum::{
    extract::{Path, State},
    http::StatusCode,
    routing::{delete, get, patch},
    Json, Router,
};
use chrono::Utc;
use serde::Deserialize;
use serde_json::json;
use sqlx::Row;

use crate::{auth::AuthUser, error::AppError, models::MasukanDto, AppState};

#[derive(Deserialize)]
struct CreateMasukanReq {
    nama: String,
    rombel: String,
    masukan: String,
}

#[derive(Deserialize)]
#[serde(rename_all = "camelCase")]
struct SettingReq {
    show_masukan: bool,
}

pub fn router() -> Router<AppState> {
    Router::new()
        .route("/", get(list_masukan).post(create_masukan))
        .route("/setting", get(get_setting).patch(update_setting))
        .route("/:id/toggle", patch(toggle_visible))
        .route("/:id", delete(delete_masukan))
}

fn row_to_masukan(r: &sqlx::mysql::MySqlRow) -> MasukanDto {
    MasukanDto {
        id: r.get("id"),
        nama: r.get("nama"),
        rombel: r.get("rombel"),
        masukan: r.get("masukan"),
        tanggal: r.get("tanggal"),
        is_visible: r.get("is_visible"),
    }
}

async fn list_masukan(State(state): State<AppState>) -> Result<Json<Vec<MasukanDto>>, AppError> {
    let rows = sqlx::query("SELECT * FROM masukan ORDER BY tanggal DESC, id DESC")
        .fetch_all(&state.pool)
        .await?;

    Ok(Json(rows.iter().map(row_to_masukan).collect()))
}

async fn create_masukan(
    State(state): State<AppState>,
    Json(req): Json<CreateMasukanReq>,
) -> Result<(StatusCode, Json<MasukanDto>), AppError> {
    if req.nama.trim().is_empty() || req.rombel.trim().is_empty() || req.masukan.trim().is_empty() {
        return Err(AppError::bad_request("Nama, rombel, dan masukan wajib diisi"));
    }

    let today = Utc::now().date_naive();
    let res = sqlx::query(
        "INSERT INTO masukan (nama, rombel, masukan, tanggal, is_visible) VALUES (?, ?, ?, ?, TRUE)",
    )
    .bind(req.nama.trim())
    .bind(req.rombel.trim())
    .bind(req.masukan.trim())
    .bind(today)
    .execute(&state.pool)
    .await?;

    let id = res.last_insert_id() as i64;
    let row = sqlx::query("SELECT * FROM masukan WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;

    Ok((StatusCode::CREATED, Json(row_to_masukan(&row))))
}

async fn toggle_visible(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
) -> Result<Json<MasukanDto>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let res = sqlx::query("UPDATE masukan SET is_visible = NOT is_visible WHERE id = ?")
        .bind(id)
        .execute(&state.pool)
        .await?;
    if res.rows_affected() == 0 {
        return Err(AppError::not_found("Masukan tidak ditemukan"));
    }

    let row = sqlx::query("SELECT * FROM masukan WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;

    Ok(Json(row_to_masukan(&row)))
}

async fn delete_masukan(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
) -> Result<Json<serde_json::Value>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let res = sqlx::query("DELETE FROM masukan WHERE id = ?")
        .bind(id)
        .execute(&state.pool)
        .await?;
    if res.rows_affected() == 0 {
        return Err(AppError::not_found("Masukan tidak ditemukan"));
    }

    Ok(Json(json!({ "message": "Masukan berhasil dihapus" })))
}

async fn get_setting(State(state): State<AppState>) -> Result<Json<serde_json::Value>, AppError> {
    let show: bool = sqlx::query_scalar("SELECT show_masukan FROM dashboard_settings WHERE id = 1")
        .fetch_optional(&state.pool)
        .await?
        .unwrap_or(true);

    Ok(Json(json!({ "showMasukan": show })))
}

async fn update_setting(
    auth: AuthUser,
    State(state): State<AppState>,
    Json(req): Json<SettingReq>,
) -> Result<Json<serde_json::Value>, AppError> {
    auth.require_roles(&["admin"])?;

    sqlx::query("UPDATE dashboard_settings SET show_masukan = ? WHERE id = 1")
        .bind(req.show_masukan)
        .execute(&state.pool)
        .await?;

    Ok(Json(json!({
        "showMasukan": req.show_masukan,
        "message": if req.show_masukan { "Kotak masukan diaktifkan" } else { "Kotak masukan dimatikan" }
    })))
}
