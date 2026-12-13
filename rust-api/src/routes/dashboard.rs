use axum::{
    extract::{Multipart, Path, State},
    routing::{delete, get, patch, post, put},
    Json, Router,
};
use serde::Deserialize;
use serde_json::json;
use sqlx::Row;

use crate::{
    auth::AuthUser,
    error::AppError,
    models::{DashboardDto, DashboardFotoDto, KontakInfo},
    routes::upload_helper::{delete_upload_by_url, save_image_bytes},
    AppState,
};

#[derive(Deserialize)]
#[serde(rename_all = "camelCase")]
struct UpdateDashboardReq {
    nama_organisasi: Option<String>,
    motto: Option<String>,
    deskripsi: Option<String>,
    kontak_info: Option<KontakInfo>,
}

#[derive(Deserialize)]
struct DeleteFotoReq {
    id: Option<i64>,
    url: Option<String>,
}

#[derive(Deserialize)]
struct PatchFotoReq {
    id: i64,
    title: Option<String>,
    desc: Option<String>,
}

pub fn router() -> Router<AppState> {
    Router::new()
        .route("/", get(get_dashboard).put(update_dashboard))
        .route("/toggle-register", patch(toggle_register))
        .route("/toggle-masukan", patch(toggle_masukan))
        .route("/foto", delete(delete_foto).patch(patch_foto))
        .route("/:jenis", post(upload_foto))
}

async fn load_dashboard(pool: &sqlx::MySqlPool) -> Result<DashboardDto, AppError> {
    let row = sqlx::query(
        "SELECT nama_organisasi, motto, deskripsi, kontak_email, kontak_telepon, kontak_whatsapp, kontak_instagram, kontak_alamat, register_terbuka, show_masukan
         FROM dashboard_settings WHERE id = 1",
    )
    .fetch_one(pool)
    .await?;

    let fotos = sqlx::query(
        "SELECT id, kategori, url, public_id, title, description FROM dashboard_fotos ORDER BY id DESC",
    )
    .fetch_all(pool)
    .await?;

    let mut foto_banner = Vec::new();
    let mut foto_galeri = Vec::new();
    let mut foto_aktivitas = Vec::new();

    for f in fotos {
        let kategori: String = f.get("kategori");
        let dto = DashboardFotoDto {
            id: f.get("id"),
            kategori: kategori.clone(),
            url: f.get("url"),
            public_id: f.get("public_id"),
            title: f.get("title"),
            desc: f.get("description"),
        };
        match kategori.as_str() {
            "banner" => foto_banner.push(dto),
            "galeri" => foto_galeri.push(dto),
            _ => foto_aktivitas.push(dto),
        }
    }

    Ok(DashboardDto {
        nama_organisasi: row.get("nama_organisasi"),
        motto: row.get("motto"),
        deskripsi: row.get("deskripsi"),
        kontak_info: KontakInfo {
            email: row.get("kontak_email"),
            telepon: row.get("kontak_telepon"),
            whatsapp: row.get("kontak_whatsapp"),
            instagram: row.get("kontak_instagram"),
            alamat: row.get("kontak_alamat"),
        },
        register_terbuka: row.get("register_terbuka"),
        show_masukan: row.get("show_masukan"),
        foto_banner,
        foto_galeri,
        foto_aktivitas,
    })
}

async fn get_dashboard(State(state): State<AppState>) -> Result<Json<DashboardDto>, AppError> {
    Ok(Json(load_dashboard(&state.pool).await?))
}

async fn update_dashboard(
    auth: AuthUser,
    State(state): State<AppState>,
    Json(req): Json<UpdateDashboardReq>,
) -> Result<Json<DashboardDto>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let cur = load_dashboard(&state.pool).await?;
    let nama_organisasi = req.nama_organisasi.unwrap_or(cur.nama_organisasi);
    let motto = req.motto.unwrap_or(cur.motto);
    let deskripsi = req.deskripsi.unwrap_or(cur.deskripsi);
    let kontak = req.kontak_info.unwrap_or(cur.kontak_info);

    sqlx::query(
        "UPDATE dashboard_settings
         SET nama_organisasi = ?, motto = ?, deskripsi = ?,
             kontak_email = ?, kontak_telepon = ?, kontak_whatsapp = ?, kontak_instagram = ?, kontak_alamat = ?
         WHERE id = 1",
    )
    .bind(nama_organisasi.trim())
    .bind(motto.trim())
    .bind(deskripsi.trim())
    .bind(kontak.email.trim())
    .bind(kontak.telepon.trim())
    .bind(kontak.whatsapp.trim())
    .bind(kontak.instagram.trim())
    .bind(kontak.alamat.trim())
    .execute(&state.pool)
    .await?;

    Ok(Json(load_dashboard(&state.pool).await?))
}

async fn toggle_register(
    auth: AuthUser,
    State(state): State<AppState>,
) -> Result<Json<serde_json::Value>, AppError> {
    auth.require_roles(&["admin"])?;

    sqlx::query("UPDATE dashboard_settings SET register_terbuka = NOT register_terbuka WHERE id = 1")
        .execute(&state.pool)
        .await?;

    let open: bool = sqlx::query_scalar("SELECT register_terbuka FROM dashboard_settings WHERE id = 1")
        .fetch_one(&state.pool)
        .await?;

    Ok(Json(json!({
        "registerTerbuka": open,
        "message": if open { "Pendaftaran Ketua Kelas dibuka" } else { "Pendaftaran Ketua Kelas ditutup" }
    })))
}

async fn toggle_masukan(
    auth: AuthUser,
    State(state): State<AppState>,
) -> Result<Json<serde_json::Value>, AppError> {
    auth.require_roles(&["admin"])?;

    sqlx::query("UPDATE dashboard_settings SET show_masukan = NOT show_masukan WHERE id = 1")
        .execute(&state.pool)
        .await?;

    let show: bool = sqlx::query_scalar("SELECT show_masukan FROM dashboard_settings WHERE id = 1")
        .fetch_one(&state.pool)
        .await?;

    Ok(Json(json!({
        "showMasukan": show,
        "message": if show { "Kotak masukan diaktifkan" } else { "Kotak masukan dinonaktifkan" }
    })))
}

async fn upload_foto(
    auth: AuthUser,
    Path(jenis): Path<String>,
    State(state): State<AppState>,
    mut multipart: Multipart,
) -> Result<Json<DashboardDto>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    let kategori = match jenis.as_str() {
        "foto-banner" => "banner",
        "foto-galeri" => "galeri",
        "foto-aktivitas" => "aktivitas",
        _ => return Err(AppError::bad_request("Jenis foto tidak valid")),
    };

    let mut title = String::new();
    let mut desc = String::new();
    let mut saved_url: Option<String> = None;

    while let Some(field) = multipart
        .next_field()
        .await
        .map_err(|e| AppError::bad_request(format!("Multipart error: {}", e)))?
    {
        let name = field.name().unwrap_or("").to_string();
        if name == "title" {
            title = field.text().await.unwrap_or_default();
        } else if name == "desc" {
            desc = field.text().await.unwrap_or_default();
        } else if name == "foto" {
            let file_name = field.file_name().unwrap_or("upload.jpg").to_string();
            let bytes = field
                .bytes()
                .await
                .map_err(|e| AppError::bad_request(format!("Gagal baca file: {}", e)))?;
            saved_url = Some(save_image_bytes(&state.config.upload_dir, &file_name, &bytes).await?);
        }
    }

    let url = saved_url.ok_or_else(|| AppError::bad_request("Tidak ada file yang diupload"))?;

    sqlx::query(
        "INSERT INTO dashboard_fotos (kategori, url, public_id, title, description) VALUES (?, ?, ?, ?, ?)",
    )
    .bind(kategori)
    .bind(&url)
    .bind(&url)
    .bind(title.trim())
    .bind(desc.trim())
    .execute(&state.pool)
    .await?;

    Ok(Json(load_dashboard(&state.pool).await?))
}

async fn delete_foto(
    auth: AuthUser,
    State(state): State<AppState>,
    Json(req): Json<DeleteFotoReq>,
) -> Result<Json<DashboardDto>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    if let Some(id) = req.id {
        let row = sqlx::query("SELECT url FROM dashboard_fotos WHERE id = ?")
            .bind(id)
            .fetch_optional(&state.pool)
            .await?
            .ok_or_else(|| AppError::not_found("Foto tidak ditemukan"))?;
        let url: String = row.get("url");
        sqlx::query("DELETE FROM dashboard_fotos WHERE id = ?")
            .bind(id)
            .execute(&state.pool)
            .await?;
        delete_upload_by_url(&state.config.upload_dir, &url).await;
    } else if let Some(url) = req.url {
        sqlx::query("DELETE FROM dashboard_fotos WHERE url = ?")
            .bind(&url)
            .execute(&state.pool)
            .await?;
        delete_upload_by_url(&state.config.upload_dir, &url).await;
    } else {
        return Err(AppError::bad_request("ID atau URL foto wajib diisi"));
    }

    Ok(Json(load_dashboard(&state.pool).await?))
}

async fn patch_foto(
    auth: AuthUser,
    State(state): State<AppState>,
    Json(req): Json<PatchFotoReq>,
) -> Result<Json<DashboardDto>, AppError> {
    auth.require_roles(&["admin", "panitia"])?;

    sqlx::query(
        "UPDATE dashboard_fotos SET title = COALESCE(?, title), description = COALESCE(?, description) WHERE id = ?",
    )
    .bind(req.title)
    .bind(req.desc)
    .bind(req.id)
    .execute(&state.pool)
    .await?;

    Ok(Json(load_dashboard(&state.pool).await?))
}
