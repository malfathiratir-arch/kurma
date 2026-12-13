use axum::{
    extract::{Path, State},
    http::StatusCode,
    routing::{get, patch},
    Json, Router,
};
use serde::Deserialize;
use serde_json::json;
use sqlx::Row;

use crate::{
    auth::{hash_password, AuthUser},
    error::AppError,
    models::UserDto,
    AppState,
};

#[derive(Deserialize)]
struct CreateUserReq {
    username: String,
    password: String,
    nama: String,
    role: Option<String>,
    kelas: Option<String>,
    aktif: Option<bool>,
}

#[derive(Deserialize)]
struct UpdateUserReq {
    username: Option<String>,
    password: Option<String>,
    nama: Option<String>,
    role: Option<String>,
    kelas: Option<String>,
    aktif: Option<bool>,
}

pub fn router() -> Router<AppState> {
    Router::new()
        .route("/", get(list_users).post(create_user))
        .route("/:id", axum::routing::put(update_user).delete(delete_user))
        .route("/:id/toggle-aktif", patch(toggle_aktif))
}

fn row_to_user(r: &sqlx::mysql::MySqlRow) -> UserDto {
    UserDto {
        id: r.get("id"),
        username: r.get("username"),
        nama: r.get("nama"),
        role: r.get("role"),
        kelas: r.get("kelas"),
        aktif: r.get("aktif"),
        created_at: r.get("created_at"),
    }
}

async fn list_users(
    auth: AuthUser,
    State(state): State<AppState>,
) -> Result<Json<Vec<UserDto>>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let rows = sqlx::query(
        "SELECT id, username, nama, role, kelas, aktif, created_at FROM users ORDER BY created_at DESC",
    )
    .fetch_all(&state.pool)
    .await?;

    Ok(Json(rows.iter().map(row_to_user).collect()))
}

async fn create_user(
    auth: AuthUser,
    State(state): State<AppState>,
    Json(req): Json<CreateUserReq>,
) -> Result<(StatusCode, Json<UserDto>), AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let uname = req.username.trim().to_lowercase();
    let nama = req.nama.trim();
    if uname.len() < 3 || req.password.len() < 6 || nama.is_empty() {
        return Err(AppError::bad_request(
            "Username min 3 karakter, password min 6 karakter, dan nama wajib diisi",
        ));
    }

    let role = req.role.unwrap_or_else(|| "ketua_kelas".to_string());
    if !matches!(role.as_str(), "admin" | "panitia" | "ketua_kelas") {
        return Err(AppError::bad_request("Role tidak valid"));
    }
    if matches!(role.as_str(), "admin" | "panitia") && auth.role != "admin" {
        return Err(AppError::forbidden("Hanya admin yang bisa membuat akun panitia/admin"));
    }

    let exists: i64 = sqlx::query_scalar("SELECT COUNT(*) FROM users WHERE username = ?")
        .bind(&uname)
        .fetch_one(&state.pool)
        .await?;
    if exists > 0 {
        return Err(AppError::conflict("Username sudah digunakan"));
    }

    let hash = hash_password(&req.password)?;
    let aktif = req.aktif.unwrap_or(true);

    let res = sqlx::query(
        "INSERT INTO users (username, password_hash, nama, role, kelas, aktif) VALUES (?, ?, ?, ?, ?, ?)",
    )
    .bind(&uname)
    .bind(&hash)
    .bind(nama)
    .bind(&role)
    .bind(req.kelas.as_deref().map(str::trim).filter(|s| !s.is_empty()))
    .bind(aktif)
    .execute(&state.pool)
    .await?;

    let id = res.last_insert_id() as i64;
    let row = sqlx::query(
        "SELECT id, username, nama, role, kelas, aktif, created_at FROM users WHERE id = ?",
    )
    .bind(id)
    .fetch_one(&state.pool)
    .await?;

    Ok((StatusCode::CREATED, Json(row_to_user(&row))))
}

async fn update_user(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
    Json(req): Json<UpdateUserReq>,
) -> Result<Json<UserDto>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let row = sqlx::query(
        "SELECT id, username, password_hash, nama, role, kelas, aktif, created_at FROM users WHERE id = ?",
    )
    .bind(id)
    .fetch_optional(&state.pool)
    .await?
    .ok_or_else(|| AppError::not_found("User tidak ditemukan"))?;

    let cur_role: String = row.get("role");
    let new_role = req.role.unwrap_or(cur_role);
    if !matches!(new_role.as_str(), "admin" | "panitia" | "ketua_kelas") {
        return Err(AppError::bad_request("Role tidak valid"));
    }
    if matches!(new_role.as_str(), "admin" | "panitia") && auth.role != "admin" {
        return Err(AppError::forbidden("Hanya admin yang bisa mengubah role ini"));
    }

    let new_username = req
        .username
        .map(|s| s.trim().to_lowercase())
        .filter(|s| !s.is_empty())
        .unwrap_or_else(|| row.get("username"));
    let new_nama = req
        .nama
        .map(|s| s.trim().to_string())
        .filter(|s| !s.is_empty())
        .unwrap_or_else(|| row.get("nama"));
    let new_kelas = req.kelas.or_else(|| row.get("kelas"));
    let new_aktif = req.aktif.unwrap_or_else(|| row.get("aktif"));
    let new_hash = match req.password.as_deref() {
        Some(p) if p.len() >= 6 => hash_password(p)?,
        _ => row.get("password_hash"),
    };

    sqlx::query(
        "UPDATE users SET username = ?, password_hash = ?, nama = ?, role = ?, kelas = ?, aktif = ? WHERE id = ?",
    )
    .bind(new_username)
    .bind(new_hash)
    .bind(new_nama)
    .bind(new_role)
    .bind(new_kelas)
    .bind(new_aktif)
    .bind(id)
    .execute(&state.pool)
    .await?;

    let updated = sqlx::query(
        "SELECT id, username, nama, role, kelas, aktif, created_at FROM users WHERE id = ?",
    )
    .bind(id)
    .fetch_one(&state.pool)
    .await?;

    Ok(Json(row_to_user(&updated)))
}

async fn delete_user(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
) -> Result<Json<serde_json::Value>, AppError> {
    auth.require_roles(&["admin"])?;

    if id == auth.id {
        return Err(AppError::bad_request("Tidak bisa menghapus akun sendiri"));
    }

    let res = sqlx::query("DELETE FROM users WHERE id = ?")
        .bind(id)
        .execute(&state.pool)
        .await?;

    if res.rows_affected() == 0 {
        return Err(AppError::not_found("User tidak ditemukan"));
    }

    Ok(Json(json!({ "message": "User dihapus" })))
}

async fn toggle_aktif(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
) -> Result<Json<serde_json::Value>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let res = sqlx::query("UPDATE users SET aktif = NOT aktif WHERE id = ?")
        .bind(id)
        .execute(&state.pool)
        .await?;

    if res.rows_affected() == 0 {
        return Err(AppError::not_found("User tidak ditemukan"));
    }

    let row = sqlx::query(
        "SELECT id, username, nama, role, kelas, aktif, created_at FROM users WHERE id = ?",
    )
    .bind(id)
    .fetch_one(&state.pool)
    .await?;
    let user = row_to_user(&row);
    let msg = if user.aktif { "Akun diaktifkan" } else { "Akun dinonaktifkan" };

    Ok(Json(json!({ "user": user, "message": msg })))
}
