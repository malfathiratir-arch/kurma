use std::env;

#[derive(Clone, Debug)]
pub struct AppConfig {
    pub port: u16,
    pub database_url: String,
    pub jwt_secret: String,
    pub upload_dir: String,
}

impl AppConfig {
    pub fn from_env() -> Self {
        let port = env::var("PORT")
            .ok()
            .and_then(|p| p.parse().ok())
            .unwrap_or(8088);

        let database_url = env::var("DATABASE_URL")
            .unwrap_or_else(|_| "mysql://root@127.0.0.1:3306/kurma_modern".to_string());

        let jwt_secret = env::var("JWT_SECRET")
            .unwrap_or_else(|_| "kurma_modern_rust_jwt_secret_2026_change_in_prod".to_string());

        let upload_dir = env::var("UPLOAD_DIR")
            .unwrap_or_else(|_| "./uploads".to_string());

        Self {
            port,
            database_url,
            jwt_secret,
            upload_dir,
        }
    }
}
