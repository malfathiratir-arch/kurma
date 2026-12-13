FROM rust:1-slim-bookworm AS builder
WORKDIR /app

# Cache dependencies separately for faster rebuilds (PostgreSQL for Render cloud)
COPY Cargo.toml ./
RUN mkdir -p src && echo "fn main() {}" > src/main.rs
RUN cargo build --release --no-default-features --features postgres && rm -rf src

# Build actual source
COPY migrations ./migrations
COPY src ./src
RUN touch src/main.rs && cargo build --release --no-default-features --features postgres

FROM debian:bookworm-slim
WORKDIR /app
RUN apt-get update && apt-get install -y --no-install-recommends ca-certificates && rm -rf /var/lib/apt/lists/*
COPY --from=builder /app/target/release/kurma-rust-api /usr/local/bin/kurma-rust-api
RUN mkdir -p /app/uploads
EXPOSE 8080
CMD ["kurma-rust-api"]
