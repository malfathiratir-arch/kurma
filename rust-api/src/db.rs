use std::borrow::Cow;

#[cfg(all(feature = "mysql", feature = "postgres"))]
compile_error!("Enable only one of the `mysql` or `postgres` features.");

#[cfg(not(any(feature = "mysql", feature = "postgres")))]
compile_error!("Enable either the `mysql` or `postgres` feature.");

#[cfg(feature = "mysql")]
pub type DbPool = sqlx::MySqlPool;
#[cfg(feature = "mysql")]
pub type DbRow = sqlx::mysql::MySqlRow;

#[cfg(feature = "postgres")]
pub type DbPool = sqlx::PgPool;
#[cfg(feature = "postgres")]
pub type DbRow = sqlx::postgres::PgRow;

pub async fn connect_pool(database_url: &str) -> Result<DbPool, sqlx::Error> {
    #[cfg(feature = "mysql")]
    {
        sqlx::mysql::MySqlPoolOptions::new()
            .max_connections(15)
            .connect(database_url)
            .await
    }
    #[cfg(feature = "postgres")]
    {
        sqlx::postgres::PgPoolOptions::new()
            .max_connections(10)
            .connect(database_url)
            .await
    }
}

/// Rewrite `?` positional placeholders outside single-quoted string literals to `$1`, `$2`, ... for PostgreSQL.
pub fn sql(raw: &str) -> Cow<'_, str> {
    #[cfg(feature = "mysql")]
    {
        Cow::Borrowed(raw)
    }
    #[cfg(feature = "postgres")]
    {
        if !raw.contains('?') {
            return Cow::Borrowed(raw);
        }
        let mut out = String::with_capacity(raw.len() + 16);
        let mut in_single = false;
        let mut idx = 1usize;
        let mut prev_escape = false;

        for ch in raw.chars() {
            if in_single {
                out.push(ch);
                if ch == '\'' && !prev_escape {
                    in_single = false;
                }
                prev_escape = ch == '\\' && !prev_escape;
            } else if ch == '\'' {
                in_single = true;
                prev_escape = false;
                out.push(ch);
            } else if ch == '?' {
                out.push('$');
                out.push_str(&idx.to_string());
                idx += 1;
            } else {
                out.push(ch);
            }
        }
        Cow::Owned(out)
    }
}

#[macro_export]
macro_rules! q {
    ($sql:expr $(,)?) => {
        sqlx::query(&$crate::db::sql($sql))
    };
}

#[macro_export]
macro_rules! q_scalar {
    ($ty:ty, $sql:expr $(,)?) => {
        sqlx::query_scalar::<_, $ty>(&$crate::db::sql($sql))
    };
}

#[macro_export]
macro_rules! exec_insert_id {
    ($pool:expr, $sql:expr $(, $arg:expr)* $(,)?) => {{
        #[cfg(feature = "mysql")]
        {
            sqlx::query(&$crate::db::sql($sql))
                $(.bind($arg))*
                .execute($pool)
                .await
                .map(|res| res.last_insert_id() as i64)
        }
        #[cfg(feature = "postgres")]
        {
            let pg_sql = format!("{} RETURNING id", $crate::db::sql($sql));
            sqlx::query_scalar::<_, i64>(&pg_sql)
                $(.bind($arg))*
                .fetch_one($pool)
                .await
        }
    }};
}
