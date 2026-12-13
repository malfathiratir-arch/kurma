use chrono::{DateTime, NaiveDate, Utc};
use serde::{de::DeserializeOwned, Deserialize, Deserializer, Serialize};
use sqlx::Row;

use crate::db::DbRow;

/// Treats explicit JSON `null` gracefully as `T::default()` (prevents 422 when empty strings arrive as `null`).
pub fn null_as_default<'de, D, T>(deserializer: D) -> Result<T, D::Error>
where
    T: Default + Deserialize<'de>,
    D: Deserializer<'de>,
{
    let opt = Option::<T>::deserialize(deserializer)?;
    Ok(opt.unwrap_or_default())
}

/// MariaDB represents JSON columns as LONGTEXT over wire protocol, while MySQL 8 uses JSON.
/// This helper safely decodes both representations.
pub fn parse_json_col<T: DeserializeOwned + Default>(row: &DbRow, col: &str) -> T {
    if let Ok(s) = row.try_get::<String, _>(col) {
        if let Ok(val) = serde_json::from_str::<T>(&s) {
            return val;
        }
    }
    if let Ok(v) = row.try_get::<serde_json::Value, _>(col) {
        if let Ok(val) = serde_json::from_value::<T>(v) {
            return val;
        }
    }
    T::default()
}

#[derive(Clone, Debug, Serialize, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct UserDto {
    pub id: i64,
    pub username: String,
    pub nama: String,
    pub role: String,
    pub kelas: Option<String>,
    pub aktif: bool,
    pub created_at: DateTime<Utc>,
}

#[derive(Clone, Debug, Serialize, Deserialize, Default)]
#[serde(rename_all = "camelCase")]
pub struct KontakInfo {
    #[serde(default, deserialize_with = "null_as_default")]
    pub email: String,
    #[serde(default, deserialize_with = "null_as_default")]
    pub telepon: String,
    #[serde(default, deserialize_with = "null_as_default")]
    pub whatsapp: String,
    #[serde(default, deserialize_with = "null_as_default")]
    pub instagram: String,
    #[serde(default, deserialize_with = "null_as_default")]
    pub alamat: String,
}

#[derive(Clone, Debug, Serialize, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct DashboardFotoDto {
    pub id: i64,
    pub kategori: String,
    pub url: String,
    pub public_id: String,
    pub title: String,
    pub desc: String,
}

#[derive(Clone, Debug, Serialize, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct DashboardDto {
    pub nama_organisasi: String,
    pub motto: String,
    pub deskripsi: String,
    pub kontak_info: KontakInfo,
    pub register_terbuka: bool,
    pub show_masukan: bool,
    pub foto_banner: Vec<DashboardFotoDto>,
    pub foto_galeri: Vec<DashboardFotoDto>,
    pub foto_aktivitas: Vec<DashboardFotoDto>,
}

#[derive(Clone, Debug, Serialize, Deserialize, Default)]
#[serde(rename_all = "camelCase")]
pub struct JadwalItem {
    #[serde(default, deserialize_with = "null_as_default")]
    pub waktu: String,
    #[serde(default, deserialize_with = "null_as_default")]
    pub kegiatan: String,
    #[serde(default, deserialize_with = "null_as_default")]
    pub keterangan: String,
}

#[derive(Clone, Debug, Serialize, Deserialize, Default)]
#[serde(rename_all = "camelCase")]
pub struct PersonilItem {
    #[serde(default, deserialize_with = "null_as_default")]
    pub nama: String,
    #[serde(default, deserialize_with = "null_as_default")]
    pub kelas: String,
    #[serde(default, deserialize_with = "null_as_default")]
    pub jabatan: String,
    #[serde(default, deserialize_with = "null_as_default")]
    pub tugas: String,
}

#[derive(Clone, Debug, Serialize, Deserialize, Default)]
#[serde(rename_all = "camelCase")]
pub struct PembagianRuangItem {
    #[serde(default, deserialize_with = "null_as_default")]
    pub nama_ruang: String,
    #[serde(default, deserialize_with = "null_as_default")]
    pub lantai: String,
    #[serde(default, deserialize_with = "null_as_default")]
    pub kelas: Vec<String>,
    #[serde(default, deserialize_with = "null_as_default")]
    pub pemateri: String,
    #[serde(default, deserialize_with = "null_as_default")]
    pub pendamping: String,
    #[serde(default, deserialize_with = "null_as_default")]
    pub pendamping_list: Vec<String>,
}

#[derive(Clone, Debug, Serialize, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct KomentarDto {
    pub id: i64,
    pub pengajian_id: i64,
    pub user_id: i64,
    pub nama: String,
    pub kelas: Option<String>,
    pub isi: String,
    pub created_at: DateTime<Utc>,
}

#[derive(Clone, Debug, Serialize, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct PengajianDto {
    pub id: i64,
    pub tanggal: NaiveDate,
    pub tema: String,
    pub lokasi: String,
    pub status: String,
    pub daftar_kelas: Vec<String>,
    pub jadwal: Vec<JadwalItem>,
    pub panitia: Vec<PersonilItem>,
    pub petugas: Vec<PersonilItem>,
    pub pendamping: Vec<PersonilItem>,
    pub pembimbing: Vec<PersonilItem>,
    pub pembagian_ruang: Vec<PembagianRuangItem>,
    pub foto: Vec<String>,
    pub catatan: Option<String>,
    pub komentar: Vec<KomentarDto>,
    pub created_at: DateTime<Utc>,
}

#[derive(Clone, Debug, Serialize, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct GelarTerpalDto {
    pub id: i64,
    pub pengajian_id: i64,
    pub tanggal: NaiveDate,
    pub tema: String,
    pub tanggal_hari: Option<String>,
    pub kelas: String,
    pub lokasi: String,
    pub pendamping: Vec<PersonilItem>,
    pub pembimbing: Vec<PersonilItem>,
    pub panitia: Vec<PersonilItem>,
    pub petugas: Vec<PersonilItem>,
    pub foto: Vec<String>,
    pub catatan: Option<String>,
    pub status: String,
    pub created_at: DateTime<Utc>,
}

#[derive(Clone, Debug, Serialize, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct AbsensiDto {
    pub id: i64,
    pub nama: String,
    pub kelas: String,
    pub rombel: String,
    pub rayon: String,
    pub gender: String,
    pub absensi: [bool; 5],
}

#[derive(Clone, Debug, Serialize, Deserialize, Default)]
#[serde(rename_all = "camelCase")]
pub struct PetugasPiketItem {
    #[serde(default, deserialize_with = "null_as_default")]
    pub nis: String,
    #[serde(default, deserialize_with = "null_as_default")]
    pub nama: String,
    #[serde(default, deserialize_with = "null_as_default")]
    pub rombel: String,
    #[serde(default, deserialize_with = "null_as_default")]
    pub rayon: String,
    #[serde(default = "default_ikhwan", deserialize_with = "null_as_default")]
    pub gender: String,
    #[serde(default = "default_umum", deserialize_with = "null_as_default")]
    pub tugas: String,
}

fn default_ikhwan() -> String { "Ikhwan".to_string() }
fn default_umum() -> String { "Umum".to_string() }

#[derive(Clone, Debug, Serialize, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct PiketDto {
    pub id: i64,
    pub tanggal: NaiveDate,
    pub petugas: Vec<PetugasPiketItem>,
    pub created_at: DateTime<Utc>,
}

#[derive(Clone, Debug, Serialize, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct SumbanganDto {
    pub id: i64,
    pub nama: String,
    pub nominal: i64,
    pub tipe: String,
    pub tanggal: NaiveDate,
    pub created_at: DateTime<Utc>,
}

#[derive(Clone, Debug, Serialize, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct UangMakanDto {
    pub id: i64,
    pub user_id: Option<i64>,
    pub nama: String,
    pub nominal: i64,
    pub kelas: String,
    pub admin_input: Option<String>,
    pub tanggal: NaiveDate,
    pub created_at: DateTime<Utc>,
}

#[derive(Clone, Debug, Serialize, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct PengurusDto {
    pub id: i64,
    pub nama: String,
    pub jabatan: String,
    pub divisi: String,
    pub kelas: Option<String>,
    pub foto: String,
    pub urutan: i32,
}

#[derive(Clone, Debug, Serialize, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct MasukanDto {
    pub id: i64,
    pub nama: String,
    pub rombel: String,
    pub masukan: String,
    pub tanggal: NaiveDate,
    pub is_visible: bool,
}

#[derive(Clone, Debug, Serialize, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct DakwahDto {
    pub id: i64,
    pub judul: String,
    pub pemateri: String,
    pub deskripsi: String,
    pub youtube_id: Option<String>,
    pub tanggal: NaiveDate,
}
