use std::path::Path;
use uuid::Uuid;

use crate::error::AppError;

pub async fn save_image_bytes(
    upload_dir: &str,
    original_name: &str,
    bytes: &[u8],
) -> Result<String, AppError> {
    if bytes.is_empty() {
        return Err(AppError::bad_request("File gambar kosong"));
    }
    if bytes.len() > 15 * 1024 * 1024 {
        return Err(AppError::bad_request("Ukuran file maksimal 15MB"));
    }

    tokio::fs::create_dir_all(upload_dir)
        .await
        .map_err(|e| AppError::internal(format!("Gagal membuat folder upload: {}", e)))?;

    let raw_ext = Path::new(original_name)
        .extension()
        .and_then(|e| e.to_str())
        .map(|e| e.to_lowercase());

    let ext = match raw_ext.as_deref() {
        Some(e) if matches!(e, "jpg" | "jpeg" | "png" | "gif" | "webp" | "heic" | "jfif") => {
            if e == "jfif" { "jpg".to_string() } else { e.to_string() }
        }
        None if bytes.starts_with(&[0x89, 0x50, 0x4E, 0x47]) => "png".to_string(),
        None if bytes.starts_with(&[0xFF, 0xD8, 0xFF]) => "jpg".to_string(),
        None if bytes.starts_with(b"GIF") => "gif".to_string(),
        None if bytes.starts_with(b"RIFF") => "webp".to_string(),
        _ => return Err(AppError::bad_request("Format file harus jpg, jpeg, png, gif, atau webp")),
    };

    let filename = format!("{}.{}", Uuid::new_v4(), ext);
    let dest = Path::new(upload_dir).join(&filename);
    tokio::fs::write(&dest, bytes)
        .await
        .map_err(|e| AppError::internal(format!("Gagal menyimpan file: {}", e)))?;

    Ok(format!("/uploads/{}", filename))
}

pub async fn delete_upload_by_url(upload_dir: &str, url: &str) {
    if let Some(filename) = url.strip_prefix("/uploads/") {
        if !filename.contains("..") && !filename.contains('/') && !filename.contains('\\') {
            let path = Path::new(upload_dir).join(filename);
            let _ = tokio::fs::remove_file(path).await;
        }
    }
}
