use axum::{
    extract::{Multipart, Path, State},
    http::StatusCode,
    routing::{get, put},
    Json, Router,
};
use serde_json::json;
use sqlx::Row;

use crate::{
    auth::AuthUser,
    error::AppError,
    models::PengurusDto,
    routes::upload_helper::{delete_upload_by_url, save_image_bytes},
    AppState,
};

pub fn router() -> Router<AppState> {
    Router::new()
        .route("/", get(list_pengurus).post(create_pengurus))
        .route("/:id", put(update_pengurus).delete(delete_pengurus))
}

fn normalize_divisi(raw: &str) -> &'static str {
    match raw.trim().to_lowercase().as_str() {
        "ketua" => "ketua",
        "wakil" => "wakil",
        "media" => "media",
        "pendakwah" => "pendakwah",
        "harian" => "harian",
        _ => "anggota",
    }
}

fn row_to_pengurus(r: &sqlx::mysql::MySqlRow) -> PengurusDto {
    PengurusDto {
        id: r.get("id"),
        nama: r.get("nama"),
        jabatan: r.get("jabatan"),
        divisi: r.try_get("divisi").unwrap_or_else(|_| "anggota".to_string()),
        kelas: r.try_get("kelas").unwrap_or(None),
        foto: r.get("foto"),
        urutan: r.get("urutan"),
    }
}

struct ParsedPengurus {
    nama: String,
    jabatan: String,
    divisi: String,
    kelas: Option<String>,
    urutan: i32,
    foto_url: Option<String>,
}

async fn parse_pengurus_multipart(
    upload_dir: &str,
    mut multipart: Multipart,
) -> Result<ParsedPengurus, AppError> {
    let mut nama = String::new();
    let mut jabatan = String::new();
    let mut divisi = String::from("anggota");
    let mut kelas = String::new();
    let mut urutan: i32 = 0;
    let mut foto_url: Option<String> = None;

    while let Some(field) = multipart
        .next_field()
        .await
        .map_err(|e| AppError::bad_request(format!("Multipart error: {}", e)))?
    {
        let name = field.name().unwrap_or("").to_string();
        match name.as_str() {
            "nama" => nama = field.text().await.unwrap_or_default(),
            "jabatan" => jabatan = field.text().await.unwrap_or_default(),
            "divisi" => divisi = normalize_divisi(&field.text().await.unwrap_or_default()).to_string(),
            "kelas" => kelas = field.text().await.unwrap_or_default(),
            "urutan" => {
                urutan = field.text().await.unwrap_or_default().parse().unwrap_or(0);
            }
            "foto" => {
                let fname = field.file_name().unwrap_or("").to_string();
                let bytes = field
                    .bytes()
                    .await
                    .map_err(|e| AppError::bad_request(format!("Gagal baca foto: {}", e)))?;
                if !fname.is_empty() && !bytes.is_empty() {
                    foto_url = Some(save_image_bytes(upload_dir, &fname, &bytes).await?);
                }
            }
            _ => {}
        }
    }

    Ok(ParsedPengurus {
        nama,
        jabatan,
        divisi,
        kelas: if kelas.trim().is_empty() {
            None
        } else {
            Some(kelas.trim().to_string())
        },
        urutan,
        foto_url,
    })
}

async fn list_pengurus(State(state): State<AppState>) -> Result<Json<Vec<PengurusDto>>, AppError> {
    let rows = sqlx::query("SELECT * FROM pengurus ORDER BY urutan ASC, id ASC")
        .fetch_all(&state.pool)
        .await?;

    Ok(Json(rows.iter().map(row_to_pengurus).collect()))
}

async fn create_pengurus(
    auth: AuthUser,
    State(state): State<AppState>,
    multipart: Multipart,
) -> Result<(StatusCode, Json<PengurusDto>), AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let parsed = parse_pengurus_multipart(&state.config.upload_dir, multipart).await?;

    if parsed.nama.trim().is_empty() || parsed.jabatan.trim().is_empty() {
        return Err(AppError::bad_request("Nama dan jabatan wajib diisi"));
    }

    let res = sqlx::query(
        "INSERT INTO pengurus (nama, jabatan, divisi, kelas, foto, urutan) VALUES (?, ?, ?, ?, ?, ?)",
    )
    .bind(parsed.nama.trim())
    .bind(parsed.jabatan.trim())
    .bind(&parsed.divisi)
    .bind(parsed.kelas.as_deref())
    .bind(parsed.foto_url.as_deref().unwrap_or(""))
    .bind(parsed.urutan)
    .execute(&state.pool)
    .await?;

    let id = res.last_insert_id() as i64;
    let row = sqlx::query("SELECT * FROM pengurus WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;

    Ok((StatusCode::CREATED, Json(row_to_pengurus(&row))))
}

async fn update_pengurus(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
    multipart: Multipart,
) -> Result<Json<PengurusDto>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let existing = sqlx::query("SELECT * FROM pengurus WHERE id = ?")
        .bind(id)
        .fetch_optional(&state.pool)
        .await?
        .ok_or_else(|| AppError::not_found("Pengurus tidak ditemukan"))?;

    let old_foto: String = existing.get("foto");
    let parsed = parse_pengurus_multipart(&state.config.upload_dir, multipart).await?;

    let final_nama = if parsed.nama.trim().is_empty() {
        existing.get::<String, _>("nama")
    } else {
        parsed.nama.trim().to_string()
    };
    let final_jabatan = if parsed.jabatan.trim().is_empty() {
        existing.get::<String, _>("jabatan")
    } else {
        parsed.jabatan.trim().to_string()
    };
    let final_foto = match parsed.foto_url {
        Some(ref u) => {
            delete_upload_by_url(&state.config.upload_dir, &old_foto).await;
            u.clone()
        }
        None => old_foto,
    };

    sqlx::query(
        "UPDATE pengurus SET nama = ?, jabatan = ?, divisi = ?, kelas = ?, foto = ?, urutan = ? WHERE id = ?",
    )
    .bind(final_nama)
    .bind(final_jabatan)
    .bind(&parsed.divisi)
    .bind(parsed.kelas.as_deref())
    .bind(final_foto)
    .bind(parsed.urutan)
    .bind(id)
    .execute(&state.pool)
    .await?;

    let updated = sqlx::query("SELECT * FROM pengurus WHERE id = ?")
        .bind(id)
        .fetch_one(&state.pool)
        .await?;

    Ok(Json(row_to_pengurus(&updated)))
}

async fn delete_pengurus(
    auth: AuthUser,
    Path(id): Path<i64>,
    State(state): State<AppState>,
) -> Result<Json<serde_json::Value>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let existing = sqlx::query("SELECT foto FROM pengurus WHERE id = ?")
        .bind(id)
        .fetch_optional(&state.pool)
        .await?
        .ok_or_else(|| AppError::not_found("Pengurus tidak ditemukan"))?;
    let foto: String = existing.get("foto");

    sqlx::query("DELETE FROM pengurus WHERE id = ?")
        .bind(id)
        .execute(&state.pool)
        .await?;

    delete_upload_by_url(&state.config.upload_dir, &foto).await;

    Ok(Json(json!({ "message": "Pengurus berhasil dihapus" })))
}
