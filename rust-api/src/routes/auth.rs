use axum::{
    extract::State,
    http::StatusCode,
    routing::{get, post},
    Json, Router,
};
use serde::Deserialize;
use serde_json::json;
use sqlx::Row;

use crate::{
    auth::{hash_password, sign_token, verify_password, AuthUser},
    error::AppError,
    models::UserDto,
    AppState,
};

#[derive(Deserialize)]
struct LoginReq {
    username: String,
    password: String,
}

#[derive(Deserialize)]
struct RegisterReq {
    username: String,
    password: String,
    nama: String,
    kelas: Option<String>,
}

pub fn router() -> Router<AppState> {
    Router::new()
        .route("/login", post(login))
        .route("/register", post(register))
        .route("/me", get(me))
        .route("/register-status", get(register_status))
}

fn row_to_user(row: &sqlx::mysql::MySqlRow) -> UserDto {
    UserDto {
        id: row.get("id"),
        username: row.get("username"),
        nama: row.get("nama"),
        role: row.get("role"),
        kelas: row.get("kelas"),
        aktif: row.get("aktif"),
        created_at: row.get("created_at"),
    }
}

async fn login(
    State(state): State<AppState>,
    Json(req): Json<LoginReq>,
) -> Result<Json<serde_json::Value>, AppError> {
    let uname = req.username.trim().to_lowercase();
    if uname.is_empty() || req.password.is_empty() {
        return Err(AppError::bad_request("Username dan password wajib diisi"));
    }

    let row = sqlx::query(
        "SELECT id, username, password_hash, nama, role, kelas, aktif, created_at FROM users WHERE username = ?",
    )
    .bind(&uname)
    .fetch_optional(&state.pool)
    .await?
    .ok_or_else(|| AppError::unauthorized("Username atau password salah"))?;

    let aktif: bool = row.get("aktif");
    if !aktif {
        return Err(AppError::forbidden("Akun tidak aktif, hubungi admin"));
    }

    let hash: String = row.get("password_hash");
    if !verify_password(&req.password, &hash) {
        return Err(AppError::unauthorized("Username atau password salah"));
    }

    let user = row_to_user(&row);
    let token = sign_token(user.id, &user.role, &state.config.jwt_secret)?;

    Ok(Json(json!({
        "token": token,
        "user": user
    })))
}

async fn register(
    State(state): State<AppState>,
    Json(req): Json<RegisterReq>,
) -> Result<(StatusCode, Json<serde_json::Value>), AppError> {
    let open: bool = sqlx::query_scalar("SELECT register_terbuka FROM dashboard_settings WHERE id = 1")
        .fetch_optional(&state.pool)
        .await?
        .unwrap_or(false);

    if !open {
        return Err(AppError::forbidden("Pendaftaran sedang ditutup. Hubungi admin."));
    }

    let uname = req.username.trim().to_lowercase();
    let nama = req.nama.trim();
    if uname.len() < 3 || req.password.len() < 6 || nama.is_empty() {
        return Err(AppError::bad_request(
            "Username min 3 karakter, password min 6 karakter, dan nama wajib diisi",
        ));
    }

    let exists: i64 = sqlx::query_scalar("SELECT COUNT(*) FROM users WHERE username = ?")
        .bind(&uname)
        .fetch_one(&state.pool)
        .await?;
    if exists > 0 {
        return Err(AppError::conflict("Username sudah digunakan"));
    }

    let hash = hash_password(&req.password)?;
    let res = sqlx::query(
        "INSERT INTO users (username, password_hash, nama, role, kelas, aktif) VALUES (?, ?, ?, 'ketua_kelas', ?, TRUE)",
    )
    .bind(&uname)
    .bind(&hash)
    .bind(nama)
    .bind(req.kelas.as_deref().map(str::trim).filter(|s| !s.is_empty()))
    .execute(&state.pool)
    .await?;

    let new_id = res.last_insert_id() as i64;
    let row = sqlx::query(
        "SELECT id, username, nama, role, kelas, aktif, created_at FROM users WHERE id = ?",
    )
    .bind(new_id)
    .fetch_one(&state.pool)
    .await?;

    let user = row_to_user(&row);
    let token = sign_token(user.id, &user.role, &state.config.jwt_secret)?;

    Ok((
        StatusCode::CREATED,
        Json(json!({ "token": token, "user": user })),
    ))
}

async fn me(
    auth: AuthUser,
    State(state): State<AppState>,
) -> Result<Json<serde_json::Value>, AppError> {
    let row = sqlx::query(
        "SELECT id, username, nama, role, kelas, aktif, created_at FROM users WHERE id = ?",
    )
    .bind(auth.id)
    .fetch_one(&state.pool)
    .await?;

    Ok(Json(json!({ "user": row_to_user(&row) })))
}

async fn register_status(
    State(state): State<AppState>,
) -> Result<Json<serde_json::Value>, AppError> {
    let open: bool = sqlx::query_scalar("SELECT register_terbuka FROM dashboard_settings WHERE id = 1")
        .fetch_optional(&state.pool)
        .await?
        .unwrap_or(false);

    Ok(Json(json!({ "registerTerbuka": open })))
}
