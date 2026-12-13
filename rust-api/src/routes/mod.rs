pub mod absensi;
pub mod auth;
pub mod dakwah;
pub mod dashboard;
pub mod gelar_terpal;
pub mod masukan;
pub mod pengajian;
pub mod pengurus;
pub mod piket;
pub mod sumbangan;
pub mod uang_makan;
pub mod upload_helper;
pub mod users;

use axum::{routing::get, Json, Router};
use chrono::Utc;
use serde_json::json;

use crate::AppState;

async fn health() -> Json<serde_json::Value> {
    Json(json!({
        "status": "OK",
        "engine": "rust-axum",
        "time": Utc::now()
    }))
}

pub fn api_router() -> Router<AppState> {
    Router::new()
        .route("/api/health", get(health))
        .nest("/api/auth", auth::router())
        .nest("/api/dashboard", dashboard::router())
        .nest("/api/pengajian", pengajian::router())
        .nest("/api/gelar-terpal", gelar_terpal::router())
        .nest("/api/users", users::router())
        .nest("/api/absensi", absensi::router())
        .nest("/api/piket", piket::router())
        .nest("/api/sumbangan", sumbangan::router())
        .nest("/api/uang-makan", uang_makan::router())
        .nest("/api/pengurus", pengurus::router())
        .nest("/api/masukan", masukan::router())
        .nest("/api/dakwah", dakwah::router())
}
