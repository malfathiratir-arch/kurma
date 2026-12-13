use axum::{
    async_trait,
    extract::FromRequestParts,
    http::{header::AUTHORIZATION, request::Parts},
};
use chrono::{Duration, Utc};
use jsonwebtoken::{decode, encode, DecodingKey, EncodingKey, Header, Validation};
use serde::{Deserialize, Serialize};
use sqlx::Row;

use crate::{error::AppError, AppState};

#[derive(Debug, Serialize, Deserialize)]
pub struct Claims {
    pub sub: i64,
    pub role: String,
    pub exp: usize,
}

#[derive(Clone, Debug)]
pub struct AuthUser {
    pub id: i64,
    pub username: String,
    pub nama: String,
    pub role: String,
    pub kelas: Option<String>,
}

impl AuthUser {
    pub fn require_roles(&self, allowed: &[&str]) -> Result<(), AppError> {
        if allowed.contains(&self.role.as_str()) {
            Ok(())
        } else {
            Err(AppError::forbidden(format!(
                "Akses ditolak: role '{}' tidak memiliki izin.",
                self.role
            )))
        }
    }
}

pub fn sign_token(user_id: i64, role: &str, secret: &str) -> Result<String, AppError> {
    let exp = (Utc::now() + Duration::days(30)).timestamp() as usize;
    let claims = Claims {
        sub: user_id,
        role: role.to_string(),
        exp,
    };
    encode(
        &Header::default(),
        &claims,
        &EncodingKey::from_secret(secret.as_bytes()),
    )
    .map_err(|e| AppError::internal(format!("JWT encode error: {}", e)))
}

pub fn hash_password(plain: &str) -> Result<String, AppError> {
    bcrypt::hash(plain, 10).map_err(|e| AppError::internal(format!("Hash error: {}", e)))
}

pub fn verify_password(plain: &str, hashed: &str) -> bool {
    bcrypt::verify(plain, hashed).unwrap_or(false)
}

#[async_trait]
impl FromRequestParts<AppState> for AuthUser {
    type Rejection = AppError;

    async fn from_request_parts(
        parts: &mut Parts,
        state: &AppState,
    ) -> Result<Self, Self::Rejection> {
        let auth_header = parts
            .headers
            .get(AUTHORIZATION)
            .and_then(|v| v.to_str().ok())
            .ok_or_else(|| AppError::unauthorized("Token tidak ditemukan, silakan login"))?;

        let token = auth_header
            .strip_prefix("Bearer ")
            .ok_or_else(|| AppError::unauthorized("Format token tidak valid"))?;

        let decoded = decode::<Claims>(
            token,
            &DecodingKey::from_secret(state.config.jwt_secret.as_bytes()),
            &Validation::default(),
        )
        .map_err(|_| AppError::unauthorized("Sesi berakhir atau token tidak valid"))?;

        let row = sqlx::query(
            "SELECT id, username, nama, role, kelas, aktif FROM users WHERE id = ?",
        )
        .bind(decoded.claims.sub)
        .fetch_optional(&state.pool)
        .await?
        .ok_or_else(|| AppError::unauthorized("User sudah tidak terdaftar"))?;

        let aktif: bool = row.get("aktif");
        if !aktif {
            return Err(AppError::forbidden("Akun tidak aktif, hubungi admin"));
        }

        Ok(AuthUser {
            id: row.get("id"),
            username: row.get("username"),
            nama: row.get("nama"),
            role: row.get("role"),
            kelas: row.get("kelas"),
        })
    }
}
